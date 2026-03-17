<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateTicketDescriptionsBold extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:update-descriptions-bold {--dry-run : Apenas mostra o que seria atualizado sem fazer alterações}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Atualiza as descrições dos tickets existentes adicionando negrito nos rótulos dos campos';

    /**
     * Mapeamento de rótulos para adicionar negrito
     */
    protected $fieldLabels = [
        // RR (RRI, RRQ, RRL)
        'Resumo:',
        'Prioridade:',
        'Ocorrência:',
        'Produto:',
        'Nome do Cliente:',
        'Código do Cliente:',
        'Contato:',
        'Telefone:',
        'Nota Fiscal - Remessa:',
        'Nota Fiscal - Fatura:',
        'Tipo de Reclamação:',
        'Descrição:',
        'Ação Imediata - Financeiro:',
        'Ação Imediata - Logística:',
        'Transportadora:',
        'Data para Ficar Pronto:',
        
        // Amostra
        'Motivo:',
        'Cliente:',
        'Setor:',
        'Quantidade:',
        'Data desejada:',
        'Medidas:',
        'Cor/Impressão:',
        'Acabamento:',
        'Acondicionamento:',
        'Fornecedor:',
        'Observações:',
        
        // Compra
        'Centro de Custo:',
        'Código do Item:',
        'Aprovador:',
        
        // Sistemas
        'Sistema:',
        'Impacto:',
        'Empresa:',
        
        // Medidas Disciplinares
        'Justificativa:',
        'Gestor:',
        'Nome do Colaborador:',
        'Tipo da Medida Disciplinar:',
        'Data da Aplicação:',
        
        // Outros campos RH
        'Nome do Gestor Solicitante:',
        
        // Impressão
        'Título:',
        'Tipo de Impressão:',
        'Impressão Customizada:',
        'Quantidade de Impressões:',
        
        // Pré-Impressão
        'Solicitação Pré:',
        'Produto:',
        'Cálculo / Opção:',
        'Furo de Fita:',
        'Cor da Alça:',
        'Cores:',
        'Embalagem para Transporte:',
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->info('🔍 Modo DRY-RUN: Nenhuma alteração será feita no banco de dados.');
            $this->newLine();
        }

        $this->info('📝 Atualizando descrições dos tickets com rótulos em negrito...');
        $this->newLine();

        $tickets = Ticket::whereNotNull('description')
            ->where('description', '!=', '')
            ->get();

        $updated = 0;
        $skipped = 0;

        $progressBar = $this->output->createProgressBar($tickets->count());
        $progressBar->start();

        foreach ($tickets as $ticket) {
            $originalDescription = $ticket->description;
            $updatedDescription = $this->addBoldToLabels($originalDescription);

            // Verifica se houve mudança
            if ($originalDescription !== $updatedDescription) {
                if (!$dryRun) {
                    $ticket->update(['description' => $updatedDescription]);
                }
                $updated++;
            } else {
                $skipped++;
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        if ($dryRun) {
            $this->info("✅ Análise concluída:");
            $this->info("   - Tickets que seriam atualizados: {$updated}");
            $this->info("   - Tickets que não precisam de atualização: {$skipped}");
            $this->newLine();
            $this->warn('💡 Execute sem --dry-run para aplicar as alterações.');
        } else {
            $this->info("✅ Atualização concluída!");
            $this->info("   - Tickets atualizados: {$updated}");
            $this->info("   - Tickets sem alterações: {$skipped}");
        }

        return Command::SUCCESS;
    }

    /**
     * Adiciona negrito nos rótulos dos campos
     */
    protected function addBoldToLabels(string $description): string
    {
        $updated = $description;

        foreach ($this->fieldLabels as $label) {
            // Padrão: "Label: " no início da linha ou após quebra de linha
            // Não deve já estar em negrito
            $pattern = '/(?<!<strong>)(?<!<\/strong>)(^|\n)(' . preg_quote($label, '/') . ')/m';
            $replacement = '$1<strong>$2</strong>';
            
            // Verifica se já está em negrito
            if (strpos($updated, "<strong>{$label}</strong>") === false) {
                $updated = preg_replace($pattern, $replacement, $updated);
            }
        }

        return $updated;
    }
}
