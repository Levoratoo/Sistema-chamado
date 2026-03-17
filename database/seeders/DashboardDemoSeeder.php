<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketEvaluation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = CarbonImmutable::now();
        $start = $now->subDays(30);

        $areas = Area::query()->where('active', true)->get();
        if ($areas->isEmpty()) {
            $areas = collect([Area::query()->firstOrCreate(['name' => 'Geral'], ['active' => true])]);
        }

        $categories = Category::query()->where('active', true)->get();
        if ($categories->isEmpty()) {
            $categories = collect([Category::query()->firstOrCreate(['name' => 'Geral'], ['active' => true])]);
        }

        $requesters = User::query()->get();
        if ($requesters->isEmpty()) {
            $requesters = collect([User::factory()->create()]);
        }

        $assignees = User::query()
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['atendente', 'admin', 'gestor']))
            ->with('areas')
            ->get();

        $requestTypes = [
            'geral',
            'sistemas-programas',
            'equipamentos-perifericos',
            'internet-comunicacao',
            'liberacao-acessos',
            'reembolso',
            'adiantamento',
            'pagamento-geral',
            'solicitacao-compra',
            'solicitacao-amostra',
            'abertura-vaga',
            'beneficios',
            'layout',
            'mockup',
            'rrq-reclamacao-qualidade',
        ];

        $priorities = ['low', 'medium', 'high', 'critical'];

        // Distribuição para “parecer real” no dashboard
        $statusWeights = [
            Ticket::STATUS_FINALIZED => 55,
            Ticket::STATUS_IN_PROGRESS => 25,
            Ticket::STATUS_OPEN => 15,
            Ticket::STATUS_WAITING_USER => 5,
        ];

        // Mantém códigos únicos, contínuos por ano
        $year = (int) $now->format('Y');
        $lastCode = Ticket::query()
            ->whereYear('created_at', $year)
            ->where('code', 'like', "CH-{$year}-%")
            ->orderByDesc('id')
            ->value('code');

        $sequence = 1;
        if ($lastCode && preg_match('/^CH-\d{4}-(\d{6})$/', $lastCode, $m)) {
            $sequence = (int) $m[1] + 1;
        }

        DB::transaction(function () use (
            $now,
            $start,
            $areas,
            $categories,
            $requesters,
            $assignees,
            $requestTypes,
            $priorities,
            $statusWeights,
            $year,
            &$sequence
        ) {
            // 1) “Volume” de tickets para popular dashboards
            $totalToCreate = 320;

            for ($i = 0; $i < $totalToCreate; $i++) {
                $area = $areas->random();
                $category = $categories->random();
                $requester = $requesters->random();

                $createdAt = CarbonImmutable::instance(fake()->dateTimeBetween($start, $now));
                $priority = $priorities[array_rand($priorities)];
                $requestType = $requestTypes[array_rand($requestTypes)];
                $status = $this->weightedPick($statusWeights);

                // SLA “executivo”: 7 dias a partir da criação
                $respondBy = $createdAt->addDay();
                $dueAt = $createdAt->addDays(7);

                $assignee = $this->pickAssigneeForArea($assignees, $area->id);

                $code = sprintf('CH-%d-%06d', $year, $sequence++);

                $ticket = Ticket::query()->create([
                    'code' => $code,
                    'title' => $this->makeTitle($requestType, $area->name),
                    'description' => $this->makeDescription($requestType, $area->name, $priority),
                    'area_id' => $area->id,
                    'category_id' => $category->id,
                    'priority' => $priority,
                    'status' => $status,
                    'requester_id' => $requester->id,
                    'opened_on_behalf_of' => fake()->boolean(10) ? $requesters->random()->id : null,
                    'assignee_id' => $assignee?->id,
                    'assigned_at' => $assignee ? $createdAt->addMinutes(fake()->numberBetween(1, 180)) : null,
                    'started_at' => $status === Ticket::STATUS_IN_PROGRESS && $assignee
                        ? $createdAt->addMinutes(fake()->numberBetween(30, 480))
                        : null,
                    'first_response_at' => $assignee
                        ? $createdAt->addMinutes(fake()->numberBetween(15, 600))
                        : null,
                    'respond_by' => $respondBy,
                    'due_at' => $dueAt,
                    'last_status_change_at' => $createdAt,
                    'request_type' => $requestType === 'geral' ? null : $requestType,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                // Finalizados: resolved_at coerente (com parte fora do SLA)
                if ($status === Ticket::STATUS_FINALIZED) {
                    $onTime = fake()->boolean(80);
                    $onTimeEnd = $dueAt->lessThan($now) ? $dueAt : $now;
                    $lateEnd = $dueAt->addDays(5)->lessThan($now) ? $dueAt->addDays(5) : $now;

                    $resolvedAt = $onTime
                        ? CarbonImmutable::instance(fake()->dateTimeBetween(
                            $createdAt->addHours(1),
                            $onTimeEnd->lessThan($createdAt->addHours(1)) ? $createdAt->addHours(1) : $onTimeEnd
                        ))
                        : CarbonImmutable::instance(fake()->dateTimeBetween(
                            $dueAt->addMinutes(5),
                            $lateEnd->lessThan($dueAt->addMinutes(5)) ? $dueAt->addMinutes(5) : $lateEnd
                        ));

                    $resolverId = $assignee?->id ?? $this->pickAnyResolverId($assignees);

                    $ticket->forceFill([
                        'resolved_at' => $resolvedAt,
                        'closed_at' => $resolvedAt,
                        'resolution_by' => $resolverId,
                        'resolution_summary' => 'Chamado concluído (dados demo).',
                        'last_status_change_at' => $resolvedAt,
                        'updated_at' => $resolvedAt,
                    ])->save();

                    // Avaliação (para “Satisfação” no dashboard)
                    if (!TicketEvaluation::hasUserEvaluated($ticket->id, $requester->id)) {
                        TicketEvaluation::query()->create([
                            'ticket_id' => $ticket->id,
                            'user_id' => $requester->id,
                            'rating' => $this->weightedPick([5 => 35, 4 => 40, 3 => 15, 2 => 7, 1 => 3]),
                            'comment' => fake()->boolean(60) ? fake()->sentence() : null,
                            'evaluated_at' => $resolvedAt->addMinutes(fake()->numberBetween(10, 600)),
                            'created_at' => $resolvedAt->addMinutes(1),
                            'updated_at' => $resolvedAt->addMinutes(1),
                        ]);
                    }
                }

                // Comentários (para encher timeline/visual)
                $commentsToCreate = fake()->numberBetween(0, 4);
                for ($c = 0; $c < $commentsToCreate; $c++) {
                    $author = fake()->boolean(70) ? $requester : ($assignee ?? $requester);
                    TicketComment::query()->create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $author->id,
                        'body' => fake()->paragraphs(fake()->numberBetween(1, 3), true),
                        'is_internal' => $author->id !== $requester->id ? fake()->boolean(25) : false,
                        'created_at' => $createdAt->addMinutes(fake()->numberBetween(5, 8000)),
                        'updated_at' => $createdAt,
                    ]);
                }
            }

            // 2) Garante alertas do “ExecutiveDashboard”
            // Overdue: created_at < now-7 e não finalizado
            $this->ensureOverdueTickets($areas, $categories, $requesters, $assignees, $now, $year, $sequence);

            // Near due (executivo): created_at entre 6 e 7 dias atrás e não finalizado
            $this->ensureNearDueTickets($areas, $categories, $requesters, $assignees, $now, $year, $sequence);

            // Near due (dashboard principal): due_at nas próximas 2 horas e não finalizado
            $this->ensureDueAtNext2HoursTickets($areas, $categories, $requesters, $assignees, $now, $year, $sequence);
        });
    }

    private function ensureOverdueTickets($areas, $categories, $requesters, $assignees, CarbonImmutable $now, int $year, int &$sequence): void
    {
        $need = max(0, 8 - Ticket::query()
            ->where('status', '!=', Ticket::STATUS_FINALIZED)
            ->where('created_at', '<', $now->subDays(7))
            ->count());

        for ($i = 0; $i < $need; $i++) {
            $createdAt = $now->subDays(fake()->numberBetween(8, 20))->subHours(fake()->numberBetween(0, 23));
            $area = $areas->random();
            $assignee = $this->pickAssigneeForArea($assignees, $area->id);
            Ticket::query()->create([
                'code' => sprintf('CH-%d-%06d', $year, $sequence++),
                'title' => 'Chamado atrasado (SLA)',
                'description' => 'Gerado para alimentar alertas de SLA no dashboard.',
                'area_id' => $area->id,
                'category_id' => $categories->random()->id,
                'priority' => fake()->randomElement(['high', 'critical']),
                'status' => fake()->randomElement([Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_WAITING_USER]),
                'requester_id' => $requesters->random()->id,
                'assignee_id' => $assignee?->id,
                'assigned_at' => $assignee ? $createdAt->addMinutes(30) : null,
                'respond_by' => $createdAt->addDay(),
                'due_at' => $createdAt->addDays(7),
                'last_status_change_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    private function ensureNearDueTickets($areas, $categories, $requesters, $assignees, CarbonImmutable $now, int $year, int &$sequence): void
    {
        $need = max(0, 8 - Ticket::query()
            ->where('status', '!=', Ticket::STATUS_FINALIZED)
            ->where('created_at', '>=', $now->subDays(7))
            ->where('created_at', '<=', $now->subDays(6))
            ->count());

        for ($i = 0; $i < $need; $i++) {
            // entre 6 e 7 dias atrás
            $createdAt = $now->subDays(6)->subHours(fake()->numberBetween(0, 23))->subMinutes(fake()->numberBetween(0, 59));
            $area = $areas->random();
            $assignee = $this->pickAssigneeForArea($assignees, $area->id);
            Ticket::query()->create([
                'code' => sprintf('CH-%d-%06d', $year, $sequence++),
                'title' => 'Chamado próximo do vencimento',
                'description' => 'Gerado para alimentar alertas de SLA no dashboard executivo.',
                'area_id' => $area->id,
                'category_id' => $categories->random()->id,
                'priority' => fake()->randomElement(['medium', 'high']),
                'status' => fake()->randomElement([Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_WAITING_USER]),
                'requester_id' => $requesters->random()->id,
                'assignee_id' => $assignee?->id,
                'assigned_at' => $assignee ? $createdAt->addMinutes(20) : null,
                'respond_by' => $createdAt->addDay(),
                'due_at' => $createdAt->addDays(7),
                'last_status_change_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    private function ensureDueAtNext2HoursTickets($areas, $categories, $requesters, $assignees, CarbonImmutable $now, int $year, int &$sequence): void
    {
        $need = max(0, 6 - Ticket::query()
            ->where('status', '!=', Ticket::STATUS_FINALIZED)
            ->whereNotNull('due_at')
            ->where('due_at', '>', $now)
            ->where('due_at', '<=', $now->addHours(2))
            ->count());

        for ($i = 0; $i < $need; $i++) {
            $area = $areas->random();
            $createdAt = $now->subDays(fake()->numberBetween(0, 6))->subHours(fake()->numberBetween(0, 12));
            $dueAt = $now->addMinutes(fake()->numberBetween(10, 110));
            $assignee = $this->pickAssigneeForArea($assignees, $area->id);

            Ticket::query()->create([
                'code' => sprintf('CH-%d-%06d', $year, $sequence++),
                'title' => 'Chamado vencendo em breve',
                'description' => 'Gerado para alimentar o card de “próximos do vencimento” no dashboard.',
                'area_id' => $area->id,
                'category_id' => $categories->random()->id,
                'priority' => fake()->randomElement(['medium', 'high', 'critical']),
                'status' => fake()->randomElement([Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS]),
                'requester_id' => $requesters->random()->id,
                'assignee_id' => $assignee?->id,
                'assigned_at' => $assignee ? $createdAt->addMinutes(15) : null,
                'respond_by' => $createdAt->addDay(),
                'due_at' => $dueAt,
                'last_status_change_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    private function pickAnyResolverId($assignees): ?int
    {
        return $assignees->isNotEmpty() ? $assignees->random()->id : null;
    }

    private function pickAssigneeForArea($assignees, int $areaId): ?User
    {
        if ($assignees->isEmpty()) {
            return null;
        }

        $match = $assignees->filter(function (User $u) use ($areaId) {
            return $u->areas->pluck('id')->contains($areaId);
        });

        return ($match->isNotEmpty() ? $match : $assignees)->random();
    }

    private function weightedPick(array $weights): string|int
    {
        $total = array_sum($weights);
        $roll = random_int(1, max(1, $total));
        $running = 0;
        foreach ($weights as $value => $weight) {
            $running += $weight;
            if ($roll <= $running) {
                return is_numeric($value) ? (int) $value : $value;
            }
        }
        return array_key_first($weights);
    }

    private function makeTitle(string $requestType, string $areaName): string
    {
        $base = match ($requestType) {
            'sistemas-programas' => 'Problema em sistema',
            'equipamentos-perifericos' => 'Equipamento com falha',
            'internet-comunicacao' => 'Conectividade / internet',
            'liberacao-acessos' => 'Solicitação de acesso',
            'reembolso' => 'Solicitação de reembolso',
            'adiantamento' => 'Solicitação de adiantamento',
            'pagamento-geral' => 'Solicitação de pagamento',
            'solicitacao-compra' => 'Solicitação de compra',
            'solicitacao-amostra' => 'Solicitação de amostra',
            'abertura-vaga' => 'Abertura de vaga',
            'beneficios' => 'Ajuste de benefícios',
            'layout' => 'Solicitação de layout',
            'mockup' => 'Solicitação de mockup',
            'rrq-reclamacao-qualidade' => 'Reclamação de qualidade',
            default => 'Chamado geral',
        };

        return "{$base} - {$areaName}";
    }

    private function makeDescription(string $requestType, string $areaName, string $priority): string
    {
        $id = Str::upper(Str::random(6));
        return "Chamado (dados demo) - {$id}\n\n"
            . "Área: {$areaName}\n"
            . "Tipo: {$requestType}\n"
            . "Prioridade: {$priority}\n\n"
            . fake()->paragraphs(2, true);
    }
}

