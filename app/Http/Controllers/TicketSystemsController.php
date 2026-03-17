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

class TicketSystemsController extends Controller
{
    public function create(Request $request)
    {
        $areas = Area::where('active', true)->get();
        $categories = Category::where('active', true)->get();
        
        // Buscar o tipo de solicitação específico
        $requestType = RequestType::where('slug', 'sistemas-programas')->first();
        
        return view('tickets.create-systems', compact('areas', 'categories', 'requestType'));
    }

    public function store(Request $request, SlaCalculationService $slaService, NotificationService $notificationService)
    {
        // Proteção contra reenvio de formulário
        $submissionKey = 'ticket_submission_' . md5($request->input('titulo') . $request->input('descricao') . $request->user()->id);
        
        if ($request->session()->has($submissionKey)) {
            // Se já existe uma submissão recente (últimos 5 minutos), redirecionar
            $ticketId = $request->session()->get($submissionKey);
            $ticket = Ticket::find($ticketId);
            
            if ($ticket) {
                return redirect()->route('tickets.show', $ticket)
                    ->with('info', 'Este chamado já foi criado anteriormente.');
            }
        }

        $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'required|string',
            'sistema' => 'nullable|string|max:255',
            'impacto' => 'required|in:baixo,medio,alto,critico',
            'prioridade' => 'nullable|in:baixa,media,alta,critica',
            'data_para_ficar_pronto' => 'nullable|date|after:today',
            'empresa' => 'nullable|string|max:255',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240', // 10MB max
        ]);

        $user = $request->user();

        // Verificar duplicação: mesmo título + descrição + usuário nos últimos 5 minutos
        $recentTicket = Ticket::where('requester_id', $user->id)
            ->where('title', Sanitizer::sanitize($request->input('titulo')))
            ->where('request_type', 'sistemas-programas')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->first();

        if ($recentTicket) {
            return redirect()->route('tickets.show', $recentTicket)
                ->with('warning', 'Um chamado similar foi criado recentemente. Evitando duplicação.');
        }

        $ticket = DB::transaction(function () use ($request, $user, $slaService, $notificationService) {
            // Buscar área TI - tentar exato primeiro, depois LIKE, depois criar se não existir
            $tiArea = Area::where('name', 'TI')->first();
            
            if (!$tiArea) {
                $tiArea = Area::where('name', 'LIKE', '%TI%')->first();
            }
            
            if (!$tiArea) {
                // Criar área TI se não existir
                $tiArea = Area::firstOrCreate(
                    ['name' => 'TI'],
                    ['active' => true]
                );
            }

            // Buscar categoria padrão
            $category = Category::where('active', true)->first();
            if (!$category) {
                $category = Category::create([
                    'name' => 'Sistemas e Programas',
                    'description' => 'Categoria para sistemas e programas',
                    'active' => true,
                ]);
            }

            // Calcular SLA
            $slaData = $slaService->calculateSlaForTicket('sistemas-programas', $request->input('impacto', 'medium'), $category->id);

            // Converter prioridade para formato do banco
            $prioridadeMap = [
                'baixa' => 'low',
                'media' => 'medium',
                'alta' => 'high',
                'critica' => 'critical',
            ];
            $prioridade = $request->input('prioridade');
            $priority = $prioridade ? ($prioridadeMap[$prioridade] ?? 'medium') : ($prioridadeMap[$request->input('impacto', 'medio')] ?? 'medium');

            // Mapear valores para exibição
            $sistemasMap = [
                'metrics' => 'Metrics',
                'mitra' => 'Mitra',
                'wk-radar' => 'WK Radar',
                'wacesso' => 'WAcesso',
                'sistemas-weisul' => 'Sistemas Weisul',
                'office-365' => 'Office 365',
                'windows' => 'Windows',
                'heidelberg' => 'Heidelberg',
                'esko-adobe-corel' => 'Esko / Adobe / Corel',
                'outros' => 'Outros',
            ];

            $impactoMap = [
                'baixo' => 'Baixo',
                'medio' => 'Médio',
                'alto' => 'Alto',
                'critico' => 'Crítico',
            ];

            $prioridadeMapDisplay = [
                'baixa' => 'Baixa',
                'media' => 'Média',
                'alta' => 'Alta',
                'critica' => 'Crítica',
            ];

            $empresasMap = [
                'printbag-embalagens' => 'Printbag Embalagens',
                'weisul-agricola' => 'Weisul Agrícola',
                'weisul-participacoes' => 'Weisul Participações',
                'uw' => 'UW',
            ];

            // Construir descrição completa com todas as informações
            $descricaoCompleta = $request->input('descricao') ?? '';
            
            $informacoesAdicionais = [];
            
            if ($request->input('sistema')) {
                $sistemaNome = $sistemasMap[$request->input('sistema')] ?? ucfirst(str_replace('-', ' ', $request->input('sistema')));
                $informacoesAdicionais[] = "<strong>Sistema:</strong> {$sistemaNome}";
            }
            
            if ($request->input('impacto')) {
                $impactoNome = $impactoMap[$request->input('impacto')] ?? ucfirst($request->input('impacto'));
                $informacoesAdicionais[] = "<strong>Impacto:</strong> {$impactoNome}";
            }
            
            if ($request->input('prioridade')) {
                $prioridadeNome = $prioridadeMapDisplay[$request->input('prioridade')] ?? ucfirst($request->input('prioridade'));
                $informacoesAdicionais[] = "<strong>Prioridade:</strong> {$prioridadeNome}";
            }
            
            if ($request->input('data_para_ficar_pronto')) {
                $dataFormatada = \Carbon\Carbon::parse($request->input('data_para_ficar_pronto'))->format('d/m/Y');
                $informacoesAdicionais[] = "<strong>Data para Ficar Pronto:</strong> {$dataFormatada}";
            }
            
            if ($request->input('empresa')) {
                $empresaNome = $empresasMap[$request->input('empresa')] ?? ucfirst(str_replace('-', ' ', $request->input('empresa')));
                $informacoesAdicionais[] = "<strong>Empresa:</strong> {$empresaNome}";
            }

            if (!empty($informacoesAdicionais)) {
                $descricaoCompleta .= "\n\n" . implode("\n", $informacoesAdicionais);
            }

            $ticket = Ticket::create([
                'code' => $this->generateCode(),
                'title' => Sanitizer::sanitize($request->input('titulo')),
                'description' => Sanitizer::sanitizeWithFormatting($descricaoCompleta),
                'area_id' => $tiArea->id,
                'category_id' => $category->id,
                'requester_id' => $user->id,
                'status' => 'open',
                'priority' => $priority,
                'request_type' => 'sistemas-programas',
                'sistema' => $request->input('sistema'),
                'impacto' => $request->input('impacto'),
                'company' => $request->input('empresa'),
                'respond_by' => $slaData['respond_by'],
                'due_at' => $request->input('data_para_ficar_pronto') ? 
                    \Carbon\Carbon::parse($request->input('data_para_ficar_pronto')) : 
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
            TicketEventService::log($ticket, $user, 'created', null, null, []);

            // Notificar área TI
            $notificationService->notifyTicketCreated($ticket);

            return $ticket;
        });

        // Marcar submissão na sessão para prevenir reenvio (válido por 5 minutos)
        $request->session()->put($submissionKey, $ticket->id);
        $request->session()->put($submissionKey . '_time', now()->timestamp);

        // Redirect 303 (See Other) para evitar reenvio ao pressionar F5 ou voltar
        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Chamado de Sistemas e Programas criado com sucesso!')
            ->setStatusCode(303);
    }

    private function generateCode(): string
    {
        // Garantir código único mesmo em caso de concorrência
        do {
            $code = 'TK' . str_pad(Ticket::count() + 1, 6, '0', STR_PAD_LEFT);
            $exists = Ticket::where('code', $code)->exists();
        } while ($exists);
        
        return $code;
    }
}