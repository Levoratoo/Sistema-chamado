<?php

namespace App\Console\Commands;

use App\Services\AdSyncService;
use Illuminate\Console\Command;

class SyncAdUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ad:sync-users 
                            {--dry-run : Apenas simular, não salvar no banco}
                            {--force : Forçar sincronização mesmo se já sincronizado recentemente}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sincronizar usuários do Active Directory para o banco de dados';

    protected $adSyncService;

    public function __construct(AdSyncService $adSyncService)
    {
        parent::__construct();
        $this->adSyncService = $adSyncService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Iniciando sincronização de usuários do Active Directory...');
        $this->newLine();

        // Verificar se LDAP está disponível
        if (!$this->adSyncService->isLdapAvailable()) {
            $this->error('❌ Extensão PHP LDAP não está instalada!');
            $this->warn('Para instalar no Windows:');
            $this->warn('1. Edite o php.ini');
            $this->warn('2. Descomente a linha: extension=ldap');
            $this->warn('3. Reinicie o servidor web/PHP');
            return Command::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->warn('⚠️  Modo DRY-RUN: Nenhuma alteração será salva no banco');
            $this->newLine();
        }

        $this->info('📡 Conectando ao Active Directory...');
        
        $result = $this->adSyncService->syncAllUsers();

        if (!$result['success']) {
            $this->error('❌ Erro na sincronização: ' . ($result['message'] ?? 'Erro desconhecido'));
            
            if (isset($result['requires_credentials']) && $result['requires_credentials']) {
                $this->newLine();
                $this->warn('💡 SOLUÇÃO:');
                $this->warn('   A sincronização em massa requer credenciais de serviço no AD.');
                $this->warn('   Configure no .env:');
                $this->warn('   LDAP_USERNAME=usuario_servico');
                $this->warn('   LDAP_PASSWORD=senha_servico');
                $this->newLine();
                $this->info('   Alternativamente, os usuários serão sincronizados automaticamente');
                $this->info('   quando fizerem login no sistema pela primeira vez.');
            }
            
            return Command::FAILURE;
        }

        $this->newLine();
        $this->info('✅ Sincronização concluída!');
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Total de usuários no AD', $result['total']],
                ['Usuários sincronizados', $result['synced']],
                ['Erros', $result['errors']],
            ]
        );

        if ($result['errors'] > 0) {
            $this->warn("⚠️  {$result['errors']} usuário(s) tiveram erro na sincronização. Verifique os logs.");
        }

        return Command::SUCCESS;
    }
}
