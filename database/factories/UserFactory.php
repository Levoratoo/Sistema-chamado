<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->name();
        $login = Str::lower(Str::slug($name, '.')) . $this->faker->unique()->numberBetween(10, 99);
        $roleId = Role::query()->where('name', 'usuario')->value('id')
            ?? Role::query()->firstOrCreate(['name' => 'usuario'])->id;

        return [
            'name' => $name,
            'email' => $this->faker->unique()->safeEmail(),
            'login' => $login,
            'password' => 'password',
            'role_id' => $roleId,
            'team_id' => null,
        ];
    }
}
