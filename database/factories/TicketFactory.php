<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketFactory extends Factory
{
    public function definition(): array
    {
        $now = CarbonImmutable::now();

        $category = Category::inRandomOrder()->first()
            ?? Category::query()->firstOrCreate(
                ['name' => 'Geral'],
                ['active' => true]
            );

        $area = Area::inRandomOrder()->first()
            ?? Area::query()->firstOrCreate(
                ['name' => 'Geral'],
                ['active' => true]
            );

        $requester = User::inRandomOrder()->first() ?? User::factory()->create();
        $assigneeIds = User::whereHas('role', function ($q) {
            $q->whereIn('name', ['atendente', 'gestor', 'admin']);
        })->pluck('id')->all();
        $assigneeCandidates = !empty($assigneeIds) ? $assigneeIds : [null];

        $status = $this->faker->randomElement([
            Ticket::STATUS_OPEN,
            Ticket::STATUS_IN_PROGRESS,
            Ticket::STATUS_WAITING_USER,
            Ticket::STATUS_FINALIZED,
        ]);

        $createdAt = $this->faker->dateTimeBetween('-30 days', 'now');
        $createdAtImmutable = CarbonImmutable::instance($createdAt);
        $dueAt = $createdAtImmutable->addDays(7);
        $respondBy = $createdAtImmutable->addDay();

        $resolvedAt = null;
        $closedAt = null;
        if ($status === Ticket::STATUS_FINALIZED) {
            $end = $dueAt->addDays(3)->lessThan($now) ? $dueAt->addDays(3) : $now;
            $start = $createdAtImmutable->addMinutes(10);
            if ($end->lessThan($start)) {
                $end = $start;
            }

            $resolvedAt = $this->faker->dateTimeBetween($start, $end);
            $closedAt = $resolvedAt;
        }

        return [
            'code' => 'CH-' . now()->year . '-' . str_pad($this->faker->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'title' => $this->faker->sentence(),
            'description' => $this->faker->paragraphs(3, true),
            'area_id' => $area->id,
            'category_id' => $category->id,
            'priority' => $this->faker->randomElement(['low', 'medium', 'high', 'critical']),
            'status' => $status,
            'requester_id' => $requester->id,
            'assignee_id' => $this->faker->optional(0.7)->randomElement($assigneeCandidates),
            'respond_by' => $respondBy,
            'due_at' => $dueAt,
            'resolved_at' => $resolvedAt,
            'closed_at' => $closedAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }
}


















