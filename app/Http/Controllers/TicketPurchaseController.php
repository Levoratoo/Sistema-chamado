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

class TicketPurchaseController extends Controller
{
    public function create(Request $request)
    {
        $areas = Area::where('active', true)->get();
        $categories = Category::where('active', true)->get();
        
        // Buscar o tipo de solicitação específico
        $requestType = RequestType::where('slug', 'solicitacao-compra')->first();
        
        return view('tickets.create-purchase', compact('areas', 'categories', 'requestType'));
    }

    public function store(Request $request, SlaCalculationService $slaService, NotificationService $notificationService)
    {
        // Proteção contra reenvio de formulário
        $submissionKey = 'ticket_submission_' . md5($request->input('titulo') . $request->input('descricao_item') . $request->user()->id);
        
        if ($request->session()->has($submissionKey)) {
            $ticketId = $request->session()->get($submissionKey);
            $ticket = Ticket::find($ticketId);
            
            if ($ticket) {
                return redirect()->route('tickets.show', $ticket)
                    ->with('info', 'Este chamado já foi criado anteriormente.');
            }
        }

        $request->validate([
            'titulo' => 'required|string|max:255',
            'centro_custo' => 'required|string|max:255',
            'setor' => 'required|string|max:255',
            'descricao_item' => 'required|string',
            'codigo_item' => 'nullable|string|max:255',
            'quantidade' => 'nullable|integer|min:1',
            'data_desejada' => 'nullable|date|after_or_equal:today',
            'aprovador' => 'nullable|string|max:255',
            'observacao' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240', // 10MB max
        ]);

        $user = $request->user();

        // Verificar duplicação: mesmo título + descrição + usuário nos últimos 5 minutos
        $recentTicket = Ticket::where('requester_id', $user->id)
            ->where('title', Sanitizer::sanitize($request->input('titulo')))
            ->where('request_type', 'solicitacao-compra')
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
                    'name' => 'Solicitação de Compra',
                    'description' => 'Categoria para solicitações de compra',
                    'active' => true,
                ]);
            }

            // Calcular SLA
            $slaData = $slaService->calculateSlaForTicket('solicitacao-compra', 'medium', $category->id);

            // Mapear centro de custo e setor para nomes legíveis
            $centroCustoMap = [
                'administracao-vendas' => 'Administração de Vendas',
                'administrativo-producao' => 'Administrativo Produção',
                'alca' => 'Alça',
                'almoxarifado' => 'Almoxarifado',
                'comercial-marketing' => 'Comercial e Marketing',
                'compras' => 'Compras',
                'controladoria' => 'Controladoria',
                'corte-vinco-automatico' => 'Corte Vinco Automático',
                'desbobinadeira' => 'Desbobinadeira',
                'desenvolvimento-tinta' => 'Desenvolvimento de Tinta',
                'destaque' => 'Destaque',
                'embalagem' => 'Embalagem',
                'engenharia' => 'Engenharia',
                'expedicao' => 'Expedição',
                'faturamento' => 'Faturamento',
                'financeiro' => 'Financeiro',
                'fiscal' => 'Fiscal',
                'gofragem' => 'Gofragem',
                'guardanapo-sachet' => 'Guardanapo Sachet',
                'guilhotina' => 'Guilhotina',
                'impressora-5-cores' => 'Impressora 5 cores',
                'impressora-flexo-feva' => 'Impressora Flexo Feva',
                'impressora-flexografica' => 'Impressora Flexográfica',
                'impressora-miraflex' => 'Impressora Miraflex',
                'limpeza-administrativa' => 'Limpeza administrativa',
                'manutencao' => 'Manutenção',
                'patch' => 'Patch',
                'pcp' => 'PCP',
                'planejamento' => 'Planejamento',
                'pre-impressao' => 'Pré-Impressão',
                'qualidade' => 'Qualidade',
                'recepcao' => 'Recepção',
                'recursos-humanos' => 'Recursos Humanos',
                'saco-fundo-quadrado' => 'Saco Fundo Quadrado',
                'sacoleira-newport' => 'Sacoleira Newport',
                'seguranca-trabalho' => 'Segurança do Trabalho',
                'tecnologia-informacao' => 'Tecnologia Informação',
                'transporte' => 'Transporte',
                'venda-varejo' => 'Venda Varejo',
                'vendas' => 'Vendas',
                'zeladoria' => 'Zeladoria',
                'weisul-administracao' => 'Weisul - Administração',
                'weisul-direcao-geral' => 'Weisul - Direção Geral',
                'weisul-comercial' => 'Weisul - Comercial',
                'weisul-agro-producao-agricola' => 'Weisul Agro - Produção Agrícola',
                'weisul-agro-manutencao' => 'Weisul Agro - Manutenção',
                'weisul-agro-administracao' => 'Weisul Agro - Administração',
                'weisul-agro-armazem-safrista-soja' => 'Weisul Agro - Armazém Safrista Soja',
                'weisul-agro-prod-agric-safrista-soja' => 'Weisul Agro - Prod. Agríc. Safrista Soja',
                'weisul-agro-refeitorio' => 'Weisul Agro - Refeitório',
                'weisul-agro-armazem' => 'Weisul Agro - Armazém',
            ];
            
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
            
            $centroCustoNome = $centroCustoMap[$request->input('centro_custo')] ?? ucfirst(str_replace('-', ' ', $request->input('centro_custo')));
            $setorNome = $setorMap[$request->input('setor')] ?? ucfirst(str_replace('-', ' ', $request->input('setor')));

            // Montar descrição completa com TODOS os campos
            $fullDescription = Sanitizer::sanitizeWithFormatting($request->input('descricao_item') ?? '');
            
            $informacoesAdicionais = [];
            
            // Campos obrigatórios
            if ($request->input('centro_custo')) {
                $informacoesAdicionais[] = "<strong>Centro de Custo:</strong> " . $centroCustoNome;
            }
            if ($request->input('setor')) {
                $informacoesAdicionais[] = "<strong>Setor:</strong> " . $setorNome;
            }
            if ($request->input('codigo_item')) {
                $informacoesAdicionais[] = "<strong>Código do Item:</strong> " . Sanitizer::sanitize($request->input('codigo_item'));
            }
            if ($request->input('quantidade')) {
                $informacoesAdicionais[] = "<strong>Quantidade:</strong> " . $request->input('quantidade');
            }
            if ($request->input('data_desejada')) {
                $dataFormatada = \Carbon\Carbon::parse($request->input('data_desejada'))->format('d/m/Y');
                $informacoesAdicionais[] = "<strong>Data desejada:</strong> " . $dataFormatada;
            }
            if ($request->input('aprovador')) {
                $informacoesAdicionais[] = "<strong>Aprovador:</strong> " . Sanitizer::sanitize($request->input('aprovador'));
            }
            if ($request->input('observacao')) {
                $informacoesAdicionais[] = "<strong>Observações:</strong> " . Sanitizer::sanitizeWithFormatting($request->input('observacao') ?? '');
            }
            
            if (!empty($informacoesAdicionais)) {
                $fullDescription .= "\n\n" . implode("\n", $informacoesAdicionais);
            }

            $ticket = Ticket::create([
                'code' => $this->generateCode(),
                'title' => Sanitizer::sanitize($request->input('titulo')),
                'description' => $fullDescription,
                'area_id' => $comprasArea->id,
                'category_id' => $category->id,
                'requester_id' => $user->id,
                'status' => 'open',
                'priority' => 'medium',
                'request_type' => 'solicitacao-compra',
                'respond_by' => $slaData['respond_by'],
                'due_at' => $request->input('data_desejada') ? 
                    \Carbon\Carbon::parse($request->input('data_desejada')) : 
                    $slaData['due_at'],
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
                    'centro_custo' => $request->input('centro_custo'),
                    'setor' => $request->input('setor'),
                    'codigo_item' => $request->input('codigo_item'),
                    'quantidade' => $request->input('quantidade'),
                    'data_desejada' => $request->input('data_desejada'),
                    'aprovador' => $request->input('aprovador'),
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
            ->with('success', 'Solicitação de compra criada com sucesso!')
            ->setStatusCode(303);
    }

    private function generateCode(): string
    {
        return 'TK' . str_pad(Ticket::count() + 1, 6, '0', STR_PAD_LEFT);
    }
}
