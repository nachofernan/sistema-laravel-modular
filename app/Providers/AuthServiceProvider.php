<?php

namespace App\Providers;

use App\Models\GestionRiesgos\Actualizacion;
use App\Models\GestionRiesgos\Control;
use App\Models\GestionRiesgos\Objetivo;
use App\Models\GestionRiesgos\PlanAccion;
use App\Models\GestionRiesgos\ReunionComite;
use App\Models\GestionRiesgos\RevisionInicial;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Tarea;
use App\Policies\GestionRiesgos\ActualizacionPolicy;
use App\Policies\GestionRiesgos\ControlPolicy;
use App\Policies\GestionRiesgos\ObjetivoPolicy;
use App\Policies\GestionRiesgos\PlanAccionPolicy;
use App\Policies\GestionRiesgos\ReunionComitePolicy;
use App\Policies\GestionRiesgos\RevisionInicialPolicy;
use App\Policies\GestionRiesgos\RiesgoPolicy;
use App\Policies\GestionRiesgos\TareaPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Riesgo::class => RiesgoPolicy::class,
        Control::class => ControlPolicy::class,
        Objetivo::class => ObjetivoPolicy::class,
        PlanAccion::class => PlanAccionPolicy::class,
        Tarea::class => TareaPolicy::class,
        Actualizacion::class => ActualizacionPolicy::class,
        RevisionInicial::class => RevisionInicialPolicy::class,
        ReunionComite::class => ReunionComitePolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Super-admin: pasa todo, salvo las policies de Gestión de Riesgos. Esas además de permisos
        // chequean el ciclo de estados (no se valida lo aprobado, no se aprueba un borrador), así
        // que un `true` ciego lo rompería: ahí decide la policy, y el superadmin entra como
        // GestionRiesgos/Admin (UsuarioGestionRiesgos::esAdminGestionRiesgos()).
        // Test: el_superadmin_no_saltea_el_ciclo_de_estados_de_gestion_de_riesgos.
        Gate::before(function ($user, $ability, $arguments = []) {
            if ($this->esAbilityDeGestionRiesgos($arguments)) {
                return null;
            }

            return $user->isSuperAdmin() ? true : null;
        });
    }

    /** Si el primer argumento del chequeo es un modelo (o clase) del módulo Gestión de Riesgos. */
    private function esAbilityDeGestionRiesgos(array $arguments): bool
    {
        $objetivo = $arguments[0] ?? null;
        $clase = is_object($objetivo) ? $objetivo::class : $objetivo;

        return is_string($clase) && str_starts_with($clase, 'App\\Models\\GestionRiesgos\\');
    }
}
