<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AdSyncService
{
    protected $ldapConnection = null;

    /**
     * Verificar se a extensão LDAP está disponível
     */
    public function isLdapAvailable(): bool
    {
        return extension_loaded('ldap');
    }

    /**
     * Conectar ao Active Directory
     */
    protected function connectToAd(): bool
    {
        if (!$this->isLdapAvailable()) {
            Log::error('Extensão LDAP não está instalada no PHP');
            return false;
        }

        $hosts = [
            config('ldap.connections.default.servers.0', '192.168.1.41'),
            config('ldap.connections.default.servers.1', '192.168.1.50'),
        ];

        $port = config('ldap.connections.default.port', 389);
        $baseDn = config('ldap.connections.default.base_dn', 'DC=prtbg,DC=local');
        $username = config('ldap.connections.default.username');
        $password = config('ldap.connections.default.password');
        
        // Tentar Global Catalog primeiro (porta 3268) se disponível
        $gcPort = 3268;

        // Tentar primeiro com Global Catalog (porta 3268) que geralmente permite buscas anônimas
        foreach ($hosts as $host) {
            // Tentar Global Catalog primeiro
            $portsToTry = [$gcPort, $port];
            
            foreach ($portsToTry as $tryPort) {
                try {
                    $connection = @ldap_connect("ldap://{$host}:{$tryPort}");
                    
                    if (!$connection) {
                        continue;
                    }

                    ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
                    ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);
                    ldap_set_option($connection, LDAP_OPT_NETWORK_TIMEOUT, config('ldap.connections.default.timeout', 5));

                    // Se tem credenciais de serviço, fazer bind
                    if ($username && $password) {
                        // Tentar diferentes formatos de DN para o usuário de serviço
                        $bindDns = [
                            $username,
                            "{$username}@prtbg.local",
                            "CN={$username},CN=Users,{$baseDn}",
                        ];
                        
                        $bind = false;
                        foreach ($bindDns as $bindDn) {
                            $bind = @ldap_bind($connection, $bindDn, $password);
                            if ($bind) {
                                break;
                            }
                        }
                        
                        if (!$bind) {
                            Log::warning("Erro ao fazer bind com credenciais em {$host}:{$tryPort}: " . ldap_error($connection));
                            ldap_close($connection);
                            continue;
                        }
                    } else {
                        // Bind anônimo (pode não funcionar dependendo da configuração do AD)
                        $bind = @ldap_bind($connection);
                        if (!$bind) {
                            Log::warning("Erro ao fazer bind anônimo em {$host}:{$tryPort}: " . ldap_error($connection));
                            ldap_close($connection);
                            continue;
                        }
                    }

                    if ($bind) {
                        $this->ldapConnection = $connection;
                        Log::info("Conectado ao AD em {$host}:{$tryPort}");
                        return true;
                    }

                    ldap_close($connection);
                } catch (\Exception $e) {
                    Log::warning("Erro ao conectar ao AD em {$host}:{$tryPort}: " . $e->getMessage());
                    continue;
                }
            }
        }

        Log::error('Não foi possível conectar a nenhum servidor AD');
        return false;
    }

    /**
     * Buscar usuários no Active Directory
     */
    public function fetchUsersFromAd(): array
    {
        if (!$this->connectToAd()) {
            return [];
        }

        $baseDn = config('ldap.connections.default.base_dn', 'DC=prtbg,DC=local');
        // Filtro mais amplo para buscar todos os usuários ativos
        $filter = config('ldap.connections.default.user_filter', 
            '(&(objectClass=user)(objectCategory=person)(!(userAccountControl:1.2.840.113556.1.4.803:=2))(!(cn=*$)))'
        );
        
        Log::info("Buscando usuários no AD", [
            'base_dn' => $baseDn,
            'filter' => $filter,
        ]);

        $attributes = [
            'sAMAccountName',
            'userPrincipalName',
            'displayName',
            'mail',
            'distinguishedName',
            'objectGUID',
            'memberOf',
            'department',
            'title',
            'telephoneNumber',
        ];

        try {
            // Tentar busca com escopo SUBTREE primeiro
            $search = @ldap_search($this->ldapConnection, $baseDn, $filter, $attributes, 0, 1000);
            
            if (!$search) {
                $error = ldap_error($this->ldapConnection);
                Log::warning("Erro na busca SUBTREE: {$error}. Tentando ONELEVEL...");
                
                // Tentar com escopo ONELEVEL (apenas direto na Base DN)
                $search = @ldap_list($this->ldapConnection, $baseDn, $filter, $attributes, 0, 1000);
                
                if (!$search) {
                    Log::error('Erro ao buscar usuários no AD: ' . ldap_error($this->ldapConnection));
                    return [];
                }
            }

            $entries = @ldap_get_entries($this->ldapConnection, $search);
            
            if (!$entries || $entries['count'] == 0) {
                Log::warning('Nenhum usuário encontrado no AD', [
                    'base_dn' => $baseDn,
                    'filter' => $filter,
                    'ldap_error' => ldap_error($this->ldapConnection),
                ]);
                
                // Tentar busca mais simples sem filtro de conta desabilitada
                $simpleFilter = '(objectClass=user)';
                $simpleSearch = @ldap_search($this->ldapConnection, $baseDn, $simpleFilter, $attributes);
                if ($simpleSearch) {
                    $simpleEntries = @ldap_get_entries($this->ldapConnection, $simpleSearch);
                    if ($simpleEntries && $simpleEntries['count'] > 0) {
                        Log::info("Encontrados {$simpleEntries['count']} usuários com filtro simples");
                        $entries = $simpleEntries;
                    }
                }
                
                if (!$entries || $entries['count'] == 0) {
                    return [];
                }
            }

            $users = [];
            for ($i = 0; $i < $entries['count']; $i++) {
                $entry = $entries[$i];
                
                $users[] = [
                    'sAMAccountName' => $entry['samaccountname'][0] ?? null,
                    'userPrincipalName' => $entry['userprincipalname'][0] ?? null,
                    'displayName' => $entry['displayname'][0] ?? null,
                    'mail' => $entry['mail'][0] ?? null,
                    'distinguishedName' => $entry['distinguishedname'][0] ?? null,
                    'objectGUID' => isset($entry['objectguid'][0]) ? bin2hex($entry['objectguid'][0]) : null,
                    'memberOf' => $this->extractMemberOf($entry),
                    'department' => $entry['department'][0] ?? null,
                    'title' => $entry['title'][0] ?? null,
                    'telephoneNumber' => $entry['telephonenumber'][0] ?? null,
                ];
            }

            return $users;
        } catch (\Exception $e) {
            Log::error('Erro ao buscar usuários no AD: ' . $e->getMessage());
            return [];
        } finally {
            if ($this->ldapConnection) {
                @ldap_close($this->ldapConnection);
            }
        }
    }

    /**
     * Extrair grupos do memberOf
     */
    protected function extractMemberOf(array $entry): array
    {
        if (!isset($entry['memberof']) || !is_array($entry['memberof'])) {
            return [];
        }

        $groups = [];
        $count = $entry['memberof']['count'] ?? 0;
        
        for ($i = 0; $i < $count; $i++) {
            $dn = $entry['memberof'][$i];
            // Extrair CN do DN
            if (preg_match('/CN=([^,]+)/', $dn, $matches)) {
                $groups[] = $matches[1];
            }
        }

        return $groups;
    }

    /**
     * Mapear grupos AD para roles do sistema
     */
    protected function mapAdGroupToRole(array $adGroups): ?int
    {
        $groupRoleMap = config('ldap.group_role_map', [
            'Domain Admins' => 'admin',
            'Administradores' => 'admin',
            'Gestores' => 'gestor',
            'Atendentes' => 'atendente',
            'Usuarios' => 'usuario',
        ]);

        foreach ($adGroups as $group) {
            if (isset($groupRoleMap[$group])) {
                $role = Role::where('name', $groupRoleMap[$group])->first();
                if ($role) {
                    return $role->id;
                }
            }
        }

        // Role padrão: usuario
        $defaultRole = Role::where('name', 'usuario')->first();
        return $defaultRole?->id;
    }

    /**
     * Sincronizar usuário do AD para o banco
     */
    public function syncUser(array $adUser): ?User
    {
        if (empty($adUser['sAMAccountName'])) {
            return null;
        }

        $login = strtolower(trim($adUser['sAMAccountName']));
        $email = $adUser['mail'] ?? $adUser['userPrincipalName'] ?? null;
        $name = $adUser['displayName'] ?? $adUser['sAMAccountName'] ?? 'Usuário AD';
        $adGuid = $adUser['objectGUID'] ?? null;
        $adDn = $adUser['distinguishedName'] ?? null;
        $adGroups = $adUser['memberOf'] ?? [];

        // Buscar ou criar usuário
        $user = User::where('login', $login)
            ->orWhere('ad_guid', $adGuid)
            ->orWhere('ad_dn', $adDn)
            ->first();

        $roleId = $this->mapAdGroupToRole($adGroups);

        if ($user) {
            // Atualizar usuário existente
            $user->update([
                'name' => $name,
                'email' => $email ?? $user->email,
                'login' => $login,
                'ad_guid' => $adGuid ?? $user->ad_guid,
                'ad_dn' => $adDn ?? $user->ad_dn,
                'ad_sync_at' => now(),
                'is_ad_user' => true,
                'role_id' => $roleId ?? $user->role_id, // Manter role atual se não encontrar mapeamento
            ]);
        } else {
            // Criar novo usuário
            $user = User::create([
                'name' => $name,
                'email' => $email ?? "{$login}@prtbg.local",
                'login' => $login,
                'password' => null, // Sem senha local, autenticação via AD
                'ad_guid' => $adGuid,
                'ad_dn' => $adDn,
                'ad_sync_at' => now(),
                'is_ad_user' => true,
                'role_id' => $roleId,
            ]);
        }

        Log::info("Usuário sincronizado: {$login} ({$user->id})");
        return $user;
    }

    /**
     * Sincronizar todos os usuários do AD
     * 
     * NOTA: Se não houver credenciais de serviço, esta função pode não funcionar
     * devido a restrições de permissão no AD. Nesse caso, a sincronização
     * acontece automaticamente no login de cada usuário.
     */
    public function syncAllUsers(): array
    {
        if (!$this->isLdapAvailable()) {
            Log::error('Extensão LDAP não está instalada');
            return ['success' => false, 'message' => 'Extensão LDAP não está instalada'];
        }

        $adUsers = $this->fetchUsersFromAd();
        
        if (empty($adUsers)) {
            $username = config('ldap.connections.default.username');
            $password = config('ldap.connections.default.password');
            
            if (empty($username) || empty($password)) {
                return [
                    'success' => false, 
                    'message' => 'Nenhum usuário encontrado. Isso pode ser devido a falta de credenciais de serviço. Configure LDAP_USERNAME e LDAP_PASSWORD no .env para buscar todos os usuários, ou a sincronização acontecerá automaticamente no login de cada usuário.',
                    'requires_credentials' => true,
                ];
            }
            
            return ['success' => false, 'message' => 'Nenhum usuário encontrado no AD. Verifique Base DN e filtros.'];
        }

        $synced = 0;
        $errors = 0;

        DB::beginTransaction();
        try {
            foreach ($adUsers as $adUser) {
                try {
                    $this->syncUser($adUser);
                    $synced++;
                } catch (\Exception $e) {
                    Log::error("Erro ao sincronizar usuário {$adUser['sAMAccountName']}: " . $e->getMessage());
                    $errors++;
                }
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'synced' => $synced,
                'errors' => $errors,
                'total' => count($adUsers),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erro na sincronização: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Autenticar usuário no AD
     */
    public function authenticate(string $username, string $password): bool
    {
        if (!$this->isLdapAvailable()) {
            return false;
        }

        $hosts = [
            config('ldap.connections.default.servers.0', '192.168.1.41'),
            config('ldap.connections.default.servers.1', '192.168.1.50'),
        ];

        $port = config('ldap.connections.default.port', 389);
        $baseDn = config('ldap.connections.default.base_dn', 'DC=prtbg,DC=local');

        foreach ($hosts as $host) {
            try {
                $connection = @ldap_connect("ldap://{$host}:{$port}");
                
                if (!$connection) {
                    continue;
                }

                ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
                ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);

                // Primeiro, buscar o DN do usuário
                $filter = "(sAMAccountName={$username})";
                $search = @ldap_search($connection, $baseDn, $filter, ['distinguishedName']);
                
                if ($search) {
                    $entries = @ldap_get_entries($connection, $search);
                    
                    if ($entries && $entries['count'] > 0) {
                        $userDn = $entries[0]['distinguishedname'][0];
                        
                        // Tentar bind com o DN encontrado
                        $bind = @ldap_bind($connection, $userDn, $password);
                        
                        if ($bind) {
                            @ldap_close($connection);
                            return true;
                        }
                    }
                }

                // Fallback: tentar com userPrincipalName
                $upn = "{$username}@prtbg.local";
                $bind = @ldap_bind($connection, $upn, $password);
                
                if ($bind) {
                    @ldap_close($connection);
                    return true;
                }

                @ldap_close($connection);
            } catch (\Exception $e) {
                Log::warning("Erro ao autenticar no AD ({$host}): " . $e->getMessage());
                continue;
            }
        }

        return false;
    }

    /**
     * Buscar usuário no AD por login
     * Usa uma conexão autenticada com o próprio usuário para buscar seus dados
     */
    public function findUserInAd(string $username, string $password = null): ?array
    {
        if (!$this->isLdapAvailable()) {
            return null;
        }

        $hosts = [
            config('ldap.connections.default.servers.0', '192.168.1.41'),
            config('ldap.connections.default.servers.1', '192.168.1.50'),
        ];

        $port = config('ldap.connections.default.port', 389);
        $baseDn = config('ldap.connections.default.base_dn', 'DC=prtbg,DC=local');
        $filter = "(sAMAccountName={$username})";
        $attributes = ['sAMAccountName', 'userPrincipalName', 'displayName', 'mail', 'distinguishedName', 'objectGUID', 'memberOf'];

        foreach ($hosts as $host) {
            try {
                $connection = @ldap_connect("ldap://{$host}:{$port}");
                
                if (!$connection) {
                    continue;
                }

                ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
                ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);
                ldap_set_option($connection, LDAP_OPT_NETWORK_TIMEOUT, 5);

                // Se temos senha, autenticar com o próprio usuário para buscar seus dados
                if ($password) {
                    // Primeiro buscar o DN do usuário
                    $serviceUsername = config('ldap.connections.default.username');
                    $servicePassword = config('ldap.connections.default.password');
                    
                    if ($serviceUsername && $servicePassword) {
                        // Usar credenciais de serviço se disponíveis
                        $bindDns = [
                            $serviceUsername,
                            "{$serviceUsername}@prtbg.local",
                            "CN={$serviceUsername},CN=Users,{$baseDn}",
                        ];
                        
                        $bind = false;
                        foreach ($bindDns as $bindDn) {
                            $bind = @ldap_bind($connection, $bindDn, $servicePassword);
                            if ($bind) break;
                        }
                    } else {
                        // Tentar bind com o próprio usuário
                        $userDns = [
                            "{$username}@prtbg.local",
                            "CN={$username},CN=Users,{$baseDn}",
                        ];
                        
                        $bind = false;
                        foreach ($userDns as $userDn) {
                            $bind = @ldap_bind($connection, $userDn, $password);
                            if ($bind) break;
                        }
                    }
                    
                    if (!$bind) {
                        ldap_close($connection);
                        continue;
                    }
                } else {
                    // Bind anônimo (pode não funcionar)
                    $bind = @ldap_bind($connection);
                    if (!$bind) {
                        ldap_close($connection);
                        continue;
                    }
                }

                // Buscar dados do usuário
                $search = @ldap_search($connection, $baseDn, $filter, $attributes);
                
                if ($search) {
                    $entries = @ldap_get_entries($connection, $search);
                    
                    if ($entries && $entries['count'] > 0) {
                        $entry = $entries[0];
                        ldap_close($connection);
                        
                        return [
                            'sAMAccountName' => $entry['samaccountname'][0] ?? null,
                            'userPrincipalName' => $entry['userprincipalname'][0] ?? null,
                            'displayName' => $entry['displayname'][0] ?? null,
                            'mail' => $entry['mail'][0] ?? null,
                            'distinguishedName' => $entry['distinguishedname'][0] ?? null,
                            'objectGUID' => isset($entry['objectguid'][0]) ? bin2hex($entry['objectguid'][0]) : null,
                            'memberOf' => $this->extractMemberOf($entry),
                        ];
                    }
                }

                ldap_close($connection);
            } catch (\Exception $e) {
                Log::error("Erro ao buscar usuário no AD ({$host}): " . $e->getMessage());
                continue;
            }
        }

        return null;
    }
}

