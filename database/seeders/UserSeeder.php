<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = Role::all()->keyBy('name');
        $teams = Team::all()->keyBy('name');
        $areas = Area::where('active', true)->get();
        $areasByKey = $areas->keyBy(fn (Area $area) => $this->normalizeAreaKey($area->name));

        $users = [
            [
                'name' => 'Administrador',
                'email' => 'admin@local',
                'login' => 'admin',
                'password' => Hash::make('password'),
                'role_id' => $roles['admin']->id,
                'team_id' => null,
                'areas' => [],
            ],
            [
                'name' => 'Gestor',
                'email' => 'gestor@local',
                'login' => 'gestor',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => null,
                'areas' => ['Financeiro'],
            ],
            [
                'name' => 'Atendente',
                'email' => 'atendente@local',
                'login' => 'atendente',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => null,
                'areas' => ['Financeiro'],
            ],
            [
                'name' => 'Usuario',
                'email' => 'usuario@local',
                'login' => 'usuario',
                'password' => Hash::make('password'),
                'role_id' => $roles['usuario']->id,
                'team_id' => null,
                'areas' => [],
            ],
            [
                'name' => 'Gestor Financeiro',
                'email' => 'gestor.financeiro@local',
                'login' => 'gestor.financeiro',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => null,
                'areas' => ['Financeiro'],
            ],
            [
                'name' => 'Gestor TI',
                'email' => 'gestor.ti@local',
                'login' => 'gestor.ti',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => $teams['TI']->id ?? null,
                'areas' => ['TI'],
            ],
            [
                'name' => 'Gestor Compras',
                'email' => 'gestor.compras@local',
                'login' => 'gestor.compras',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => null,
                'areas' => ['Compras'],
            ],
            [
                'name' => 'Gestor RH',
                'email' => 'gestor.rh@local',
                'login' => 'gestor.rh',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => null,
                'areas' => ['RH'],
            ],
            [
                'name' => 'Gestor Produto',
                'email' => 'gestor.preimpressao@local',
                'login' => 'gestor.preimpressao',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => null,
                'areas' => ['Produto'],
            ],
            [
                'name' => 'Gestor Logistica',
                'email' => 'gestor.reclamacoes@local',
                'login' => 'gestor.reclamacoes',
                'password' => Hash::make('password'),
                'role_id' => $roles['gestor']->id,
                'team_id' => null,
                'areas' => ['Logistica'],
            ],
            [
                'name' => 'Atendente Financeiro',
                'email' => 'atendente.financeiro@local',
                'login' => 'atendente.financeiro',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => null,
                'areas' => ['Financeiro'],
            ],
            [
                'name' => 'Atendente TI',
                'email' => 'atendente.ti@local',
                'login' => 'atendente.ti',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => $teams['TI']->id ?? null,
                'areas' => ['TI'],
            ],
            [
                'name' => 'Atendente Compras',
                'email' => 'atendente.compras@local',
                'login' => 'atendente.compras',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => null,
                'areas' => ['Compras'],
            ],
            [
                'name' => 'Atendente RH',
                'email' => 'atendente.rh@local',
                'login' => 'atendente.rh',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => null,
                'areas' => ['RH'],
            ],
            [
                'name' => 'Atendente Produto',
                'email' => 'atendente.preimpressao@local',
                'login' => 'atendente.preimpressao',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => null,
                'areas' => ['Produto'],
            ],
            [
                'name' => 'Atendente Logistica',
                'email' => 'atendente.reclamacoes@local',
                'login' => 'atendente.reclamacoes',
                'password' => Hash::make('password'),
                'role_id' => $roles['atendente']->id,
                'team_id' => null,
                'areas' => ['Logistica'],
            ],
        ];

        foreach ($users as $userData) {
            $desiredAreas = $userData['areas'] ?? [];
            unset($userData['areas']);

            $user = User::updateOrCreate(
                ['login' => $userData['login']],
                $userData
            );

            if (empty($desiredAreas)) {
                continue;
            }

            $areaIds = collect($desiredAreas)
                ->map(fn (string $name) => $this->normalizeAreaKey($name))
                ->map(fn (string $key) => $areasByKey->get($key)?->id)
                ->filter()
                ->values()
                ->all();

            if (!empty($areaIds)) {
                $user->areas()->sync($areaIds);
            }
        }
    }

    private function normalizeAreaKey(string $value): string
    {
        $normalized = mb_strtolower(trim($value), 'UTF-8');

        $normalized = str_replace(
            ['á', 'à', 'â', 'ã', 'ä', 'é', 'è', 'ê', 'ë', 'í', 'ì', 'î', 'ï', 'ó', 'ò', 'ô', 'õ', 'ö', 'ú', 'ù', 'û', 'ü', 'ç'],
            ['a', 'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'c'],
            $normalized
        );

        return preg_replace('/[^a-z0-9]+/', '', $normalized) ?? '';
    }
}
