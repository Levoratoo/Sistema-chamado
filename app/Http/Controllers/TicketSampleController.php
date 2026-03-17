<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Area;
use App\Models\Category;
use App\Models\RequestType;
use App\Services\SlaCalculationService;
use App\Services\TicketEventService;
use App\Services\NotificationService;
use App\Helpers\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TicketSampleController extends Controller
{
    public function create(Request $request)
    {
        $areas = Area::where('active', true)->get();
        $categories = Category::where('active', true)->get();
        
        // Buscar o tipo de solicitação específico
        $requestType = RequestType::where('slug', 'solicitacao-amostra')->first();
        
        return view('tickets.create-sample', compact('areas', 'categories', 'requestType'));
    }

    public function store(Request $request, SlaCalculationService $slaService, NotificationService $notificationService)
    {
        // Proteção contra reenvio de formulário
        $submissionKey = 'ticket_submission_' . md5($request->input('motivo') . $request->input('cliente') . $request->input('descricao') . $request->user()->id);
        
        if ($request->session()->has($submissionKey)) {
            $ticketId = $request->session()->get($submissionKey);
            $ticket = Ticket::find($ticketId);
            
            if ($ticket) {
                return redirect()->route('tickets.show', $ticket)
                    ->with('info', 'Este chamado já foi criado anteriormente.');
            }
        }

        $request->validate([
            'motivo' => 'required|string|max:255',
            'cliente' => 'required|string|max:255',
            'setor' => 'required|string|max:255',
            'descricao' => 'required|string',
            'medidas' => 'nullable|string|max:255',
            'cor_impressao' => 'nullable|string|max:255',
            'acabamento' => 'nullable|string|max:255',
            'acondicionamento' => 'nullable|string|max:255',
            'quantidade' => 'required|integer|min:1',
            'fornecedor' => 'nullable|string|max:255',
            'data_desejada' => 'required|date|after_or_equal:today',
            'observacao' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240', // 10MB max
        ]);

        $user = $request->user();

        // Verificar duplicação: mesmo motivo + cliente + descrição + usuário nos últimos 5 minutos
        $recentTicket = Ticket::where('requester_id', $user->id)
            ->where('title', 'LIKE', '%' . Sanitizer::sanitize($request->input('cliente')) . '%')
            ->where('request_type', 'solicitacao-amostra')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->first();

        if ($recentTicket) {
            return redirect()->route('tickets.show', $recentTicket)
                ->with('warning', 'Um chamado similar foi criado recentemente. Evitando duplicação.');
        }

        $ticket = DB::transaction(function () use ($request, $user, $slaService, $notificationService) {
            // Buscar área Compras - tentar exato primeiro, depois LIKE, depois criar se não existir
            $comprasArea = Area::where('name', 'Compras')->first();
            
            if (!$comprasArea) {
                $comprasArea = Area::where('name', 'LIKE', '%Compras%')->first();
            }
            
            if (!$comprasArea) {
                // Criar área Compras se não existir
                $comprasArea = Area::firstOrCreate(
                    ['name' => 'Compras'],
                    ['active' => true]
                );
            }

            // Buscar categoria padrão
            $category = Category::where('active', true)->first();
            if (!$category) {
                $category = Category::create([
                    'name' => 'Solicitação de Amostra',
                    'description' => 'Categoria para solicitações de amostra',
                    'active' => true,
                ]);
            }

            // Calcular SLA
            $slaData = $slaService->calculateSlaForTicket('solicitacao-amostra', 'medium', $category->id);

            // Mapear setor para nome legível
            $setorMap = [
                'almoxarifado' => 'Almoxarifado',
                'comercial' => 'Comercial',
                'compras' => 'Compras',
                'contabilidade' => 'Contabilidade',
                'controladoria' => 'Controladoria',
                'diretoria' => 'Diretoria',
                'engenharia' => 'Engenharia',
                'expedicao' => 'Expedição',
                'faturamento' => 'Faturamento',
                'financeiro' => 'Financeiro',
                'logistica' => 'Logística',
                'manutencao' => 'Manutenção',
                'marketing' => 'Marketing',
                'orcamento' => 'Orçamento',
                'pcp' => 'PCP',
                'pcm' => 'PCM',
                'pre-impressao' => 'Pré-Impressão',
                'producao' => 'Produção',
                'qualidade' => 'Qualidade',
                'recepcao' => 'Recepção',
                'recursos-humanos' => 'Recursos Humanos',
                'seguranca-trabalho' => 'Segurança do Trabalho',
                'ti' => 'TI',
                'vendas' => 'Vendas',
            ];
            
            $setorNome = $setorMap[$request->input('setor')] ?? ucfirst(str_replace('-', ' ', $request->input('setor')));

            // Montar descrição completa com TODOS os campos
            $fullDescription = Sanitizer::sanitizeWithFormatting($request->input('descricao') ?? '');
            
            $informacoesAdicionais = [];
            
            // Campos obrigatórios
            if ($request->input('motivo')) {
                $informacoesAdicionais[] = "<strong>Motivo:</strong> " . Sanitizer::sanitize($request->input('motivo'));
            }
            if ($request->input('cliente')) {
                $informacoesAdicionais[] = "<strong>Cliente:</strong> " . Sanitizer::sanitize($request->input('cliente'));
            }
            if ($request->input('setor')) {
                $informacoesAdicionais[] = "<strong>Setor:</strong> " . $setorNome;
            }
            if ($request->input('quantidade')) {
                $informacoesAdicionais[] = "<strong>Quantidade:</strong> " . $request->input('quantidade');
            }
            if ($request->input('data_desejada')) {
                $dataFormatada = \Carbon\Carbon::parse($request->input('data_desejada'))->format('d/m/Y');
                $informacoesAdicionais[] = "<strong>Data desejada:</strong> " . $dataFormatada;
            }
            
            // Campos opcionais
            if ($request->input('medidas')) {
                $informacoesAdicionais[] = "<strong>Medidas:</strong> " . Sanitizer::sanitize($request->input('medidas'));
            }
            if ($request->input('cor_impressao')) {
                $informacoesAdicionais[] = "<strong>Cor/Impressão:</strong> " . Sanitizer::sanitize($request->input('cor_impressao'));
            }
            if ($request->input('acabamento')) {
                $informacoesAdicionais[] = "<strong>Acabamento:</strong> " . Sanitizer::sanitize($request->input('acabamento'));
            }
            if ($request->input('acondicionamento')) {
                $informacoesAdicionais[] = "<strong>Acondicionamento:</strong> " . Sanitizer::sanitize($request->input('acondicionamento'));
            }
            if ($request->input('fornecedor')) {
                $informacoesAdicionais[] = "<strong>Fornecedor:</strong> " . Sanitizer::sanitize($request->input('fornecedor'));
            }
            if ($request->input('observacao')) {
                $informacoesAdicionais[] = "<strong>Observações:</strong> " . Sanitizer::sanitizeWithFormatting($request->input('observacao') ?? '');
            }
            
            if (!empty($informacoesAdicionais)) {
                $fullDescription .= "\n\n" . implode("\n", $informacoesAdicionais);
            }

            $ticket = Ticket::create([
                'code' => $this->generateCode(),
                'title' => Sanitizer::sanitize('Solicitação de Amostra - ' . $request->input('cliente')),
                'description' => $fullDescription,
                'area_id' => $comprasArea->id,
                'category_id' => $category->id,
                'requester_id' => $user->id,
                'status' => 'open',
                'priority' => 'medium',
                'request_type' => 'solicitacao-amostra',
                'respond_by' => $slaData['respond_by'],
                'due_at' => \Carbon\Carbon::parse($request->input('data_desejada')),
                'last_status_change_at' => now(),
            ]);

            // Processar anexos
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    if ($file && $file->isValid()) {
                        $path = $file->store('tickets/' . $ticket->id);
                        
                        $ticket->attachments()->create([
                            'user_id' => $user->id,
                            'filename' => $file->getClientOriginalName(),
                            'path' => $path,
                            'mime' => $file->getMimeType(),
                            'size' => $file->getSize(),
                        ]);
                    }
                }
            }

            // Log do evento
            TicketEventService::log(
                $ticket,
                $user,
                'created',
                null,
                'open',
                [
                    'motivo' => $request->input('motivo'),
                    'cliente' => $request->input('cliente'),
                    'setor' => $request->input('setor'),
                    'medidas' => $request->input('medidas'),
                    'cor_impressao' => $request->input('cor_impressao'),
                    'acabamento' => $request->input('acabamento'),
                    'acondicionamento' => $request->input('acondicionamento'),
                    'quantidade' => $request->input('quantidade'),
                    'fornecedor' => $request->input('fornecedor'),
                    'data_desejada' => $request->input('data_desejada'),
                ]
            );

            // Notificar área Compras
            $notificationService->notifyNewTicketInQueue($ticket);

            return $ticket;
        });

        // Marcar submissão na sessão para prevenir reenvio (válido por 5 minutos)
        $request->session()->put($submissionKey, $ticket->id);
        $request->session()->put($submissionKey . '_time', now()->timestamp);

        // Redirect 303 (See Other) para evitar reenvio ao pressionar F5 ou voltar
        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Solicitação de amostra criada com sucesso!')
            ->setStatusCode(303);
    }

    private function generateCode(): string
    {
        return 'TK' . str_pad(Ticket::count() + 1, 6, '0', STR_PAD_LEFT);
    }
}
