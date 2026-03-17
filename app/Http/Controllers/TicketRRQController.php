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

class TicketRRQController extends Controller
{
    public function create(Request $request)
    {
        $areas = Area::where('active', true)->get();
        $categories = Category::where('active', true)->get();
        
        // Buscar o tipo de solicitação específico
        $requestType = RequestType::where('slug', 'rrq-reclamacao-qualidade')->first();
        
        return view('tickets.create-rrq', compact('areas', 'categories', 'requestType'));
    }

    public function store(Request $request, SlaCalculationService $slaService, NotificationService $notificationService)
    {
        $request->validate([
            'resumo' => 'required|string|max:255',
            'prioridade' => 'nullable|string|in:critica,planejado',
        ]);

        $user = $request->user();

        $ticket = DB::transaction(function () use ($request, $user, $slaService, $notificationService) {
            // Buscar área Logística - tentar exato primeiro, depois LIKE, depois criar se não existir
            $area = Area::where('name', 'Logística')->first();
            
            if (!$area) {
                $area = Area::where('name', 'LIKE', '%Logística%')->first();
            }
            
            if (!$area) {
                $area = Area::where('name', 'LIKE', '%RR%')->first();
            }
            
            if (!$area) {
                $area = Area::where('name', 'LIKE', '%Reclamação%')->first();
            }
            
            if (!$area) {
                // Criar área Logística se não existir
                $area = Area::firstOrCreate(
                    ['name' => 'Logística'],
                    ['active' => true]
                );
            }

            // Buscar categoria padrão
            $category = Category::where('active', true)->first();
            if (!$category) {
                $category = Category::create([
                    'name' => 'RRQ - Reclamação de Qualidade',
                    'description' => 'Categoria para reclamações de qualidade',
                    'active' => true,
                ]);
            }

            // Calcular SLA baseado na prioridade
            $priority = $request->input('prioridade', 'planejado');
            $priorityLevel = $priority === 'critica' ? 'high' : 'medium';
            $slaData = $slaService->calculateSlaForTicket('rrq-reclamacao-qualidade', $priorityLevel, $category->id);

            // Converter prioridade
            $prioridadeNome = $priority === 'critica' ? 'Crítica (24hs)' : 'Planejado (48hs)';

            // Montar descrição completa com rótulos em negrito
            $fullDescription = "<strong>Resumo:</strong> " . Sanitizer::sanitize($request->input('resumo')) . "\n\n";
            $fullDescription .= "<strong>Prioridade:</strong> " . $prioridadeNome . "\n";

            $ticket = Ticket::create([
                'code' => $this->generateCode(),
                'title' => 'RRQ - ' . Sanitizer::sanitize($request->input('resumo')),
                'description' => $fullDescription,
                'area_id' => $area->id,
                'category_id' => $category->id,
                'requester_id' => $user->id,
                'status' => 'open',
                'priority' => $priorityLevel,
                'request_type' => 'rrq-reclamacao-qualidade',
                'respond_by' => $slaData['respond_by'],
                'due_at' => $slaData['due_at'],
                'last_status_change_at' => now(),
            ]);

            // Log do evento
            TicketEventService::log(
                $ticket,
                $user,
                'created',
                null,
                'open',
                [
                    'resumo' => $request->input('resumo'),
                    'prioridade' => $prioridadeNome,
                ]
            );

            // Notificar área de RR
            $notificationService->notifyTicketCreated($ticket);

            return $ticket;
        });

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'RRQ criado com sucesso!');
    }

    private function generateCode(): string
    {
        return 'TK' . str_pad(Ticket::count() + 1, 6, '0', STR_PAD_LEFT);
    }
}
