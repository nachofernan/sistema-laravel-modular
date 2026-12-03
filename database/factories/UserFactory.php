<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Sede;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Jetstream\Features;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'realname' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'remember_token' => Str::random(10),
            'profile_photo_path' => null,
            'current_team_id' => null,
            'legajo' => $this->faker->unique()->numberBetween(1000, 999999),
            'interno' => $this->faker->optional()->numberBetween(100, 999),
            'visible' => $this->faker->boolean(),
            // Para que 'area_id' y 'sede_id' sean nulleables de forma aleatoria, puedes usar faker->optional()
            'area_id' => $this->faker->optional()->randomElement([Area::factory(), null]),
            'sede_id' => $this->faker->optional()->randomElement([Sede::factory(), null]),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function sinArea(): static
    {
        // legajo null: el faker de legajo puede chocar con los legajos reales de la base de dev.
        return $this->state(['area_id' => null, 'legajo' => null]);
    }

    /**
     * Usuario de Gestión de Riesgos: GestionRiesgos/Acceso (solo lectura) más el rol dado. Sin área salvo que
     * se pase una en create(). Los roles los crea `php artisan gestionriesgos:instalar`.
     */
    public function conRolGestionRiesgos(string $rol): static
    {
        return $this->sinArea()->afterCreating(
            fn (User $user) => $user->assignRole([User::ROL_GESTIONRIESGOS_ACCESO, $rol])
        );
    }

    public function colaborador(): static
    {
        return $this->conRolGestionRiesgos(User::ROL_GESTIONRIESGOS_COLABORADOR);
    }

    public function responsablePrimario(): static
    {
        return $this->conRolGestionRiesgos(User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO);
    }

    public function comite(): static
    {
        return $this->conRolGestionRiesgos(User::ROL_GESTIONRIESGOS_COMITE);
    }

    public function auditor(): static
    {
        return $this->conRolGestionRiesgos(User::ROL_GESTIONRIESGOS_AUDITOR);
    }

    public function oficialCumplimiento(): static
    {
        return $this->conRolGestionRiesgos(User::ROL_GESTIONRIESGOS_OFICIAL_CUMPLIMIENTO);
    }

    public function adminGestionRiesgos(): static
    {
        return $this->conRolGestionRiesgos(User::ROL_GESTIONRIESGOS_ADMIN);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user should have a personal team.
     */
    public function withPersonalTeam(?callable $callback = null): static
    {
        if (! Features::hasTeamFeatures()) {
            return $this->state([]);
        }

        return $this->has(
            Team::factory()
                ->state(fn (array $attributes, User $user) => [
                    'name' => $user->name.'\'s Team',
                    'user_id' => $user->id,
                    'personal_team' => true,
                ])
                ->when(is_callable($callback), $callback),
            'ownedTeams'
        );
    }
}
