<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestAdConnection extends Command
{
    protected $signature = 'ad:test-connection';
    protected $description = 'Testar conexão com Active Directory e listar alguns usuários';

    public function handle()
    {
        if (!extension_loaded('ldap')) {
            $this->error('❌ Extensão LDAP não está instalada!');
            return Command::FAILURE;
        }

        $this->info('🔍 Testando conexão com Active Directory...');
        $this->newLine();

        $hosts = [
            env('LDAP_SERVER_1', '192.168.1.41'),
            env('LDAP_SERVER_2', '192.168.1.50'),
        ];

        $port = env('LDAP_PORT', 389);
        $baseDn = env('LDAP_BASE_DN', 'DC=prtbg,DC=local');

        foreach ($hosts as $host) {
            $this->info("Tentando conectar em {$host}:{$port}...");
            
            try {
                $connection = @ldap_connect("ldap://{$host}:{$port}");
                
                if (!$connection) {
                    $this->warn("  ❌ Não foi possível conectar");
                    continue;
                }

                ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
                ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);
                ldap_set_option($connection, LDAP_OPT_NETWORK_TIMEOUT, 5);

                // Tentar bind anônimo
                $bind = @ldap_bind($connection);
                
                if (!$bind) {
                    $error = ldap_error($connection);
                    $this->warn("  ❌ Bind anônimo falhou: {$error}");
                    $this->warn("  💡 Pode ser necessário configurar LDAP_USERNAME e LDAP_PASSWORD");
                    ldap_close($connection);
                    continue;
                }

                $this->info("  ✅ Conectado com sucesso!");
                $this->newLine();

                // Testar diferentes Base DNs
                $testDns = [
                    $baseDn,
                    "CN=Users,{$baseDn}",
                    "OU=Users,{$baseDn}",
                ];

                foreach ($testDns as $testDn) {
                    $this->info("  Testando Base DN: {$testDn}");
                    
                    // Busca simples
                    $filter = '(objectClass=user)';
                    $attributes = ['sAMAccountName', 'displayName', 'mail'];
                    
                    $search = @ldap_search($connection, $testDn, $filter, $attributes, 0, 10);
                    
                    if ($search) {
                        $entries = @ldap_get_entries($connection, $search);
                        
                        if ($entries && $entries['count'] > 0) {
                            $this->info("  ✅ Encontrados {$entries['count']} usuário(s)!");
                            $this->newLine();
                            $this->table(
                                ['Login', 'Nome', 'Email'],
                                array_slice(array_map(function($entry) {
                                    return [
                                        $entry['samaccountname'][0] ?? 'N/A',
                                        $entry['displayname'][0] ?? 'N/A',
                                        $entry['mail'][0] ?? 'N/A',
                                    ];
                                }, array_slice($entries, 0, min(5, $entries['count']))), 0, 5)
                            );
                            
                            ldap_close($connection);
                            return Command::SUCCESS;
                        } else {
                            $this->warn("  ⚠️  Nenhum usuário encontrado");
                        }
                    } else {
                        $error = ldap_error($connection);
                        $this->warn("  ⚠️  Erro na busca: {$error}");
                    }
                }

                ldap_close($connection);
            } catch (\Exception $e) {
                $this->error("  ❌ Erro: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->error('❌ Não foi possível conectar ou encontrar usuários');
        $this->warn('💡 Verifique:');
        $this->warn('   - Firewall permitindo portas 389/636');
        $this->warn('   - IPs dos servidores AD corretos');
        $this->warn('   - Base DN correta');
        $this->warn('   - Se precisa de credenciais (LDAP_USERNAME/LDAP_PASSWORD)');

        return Command::FAILURE;
    }
}
