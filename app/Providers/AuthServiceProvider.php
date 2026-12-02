<?php

namespace App\Providers;

use App\Models\Auditoria\Actualizacion;
use App\Models\Auditoria\Control;
use App\Models\Auditoria\Objetivo;
use App\Models\Auditoria\PlanAccion;
use App\Models\Auditoria\ReunionComite;
use App\Models\Auditoria\RevisionInicial;
use App\Models\Auditoria\Riesgo;
use App\Models\Auditoria\Tarea;
use App\Policies\Auditoria\ActualizacionPolicy;
use App\Policies\Auditoria\ControlPolicy;
use App\Policies\Auditoria\ObjetivoPolicy;
use App\Policies\Auditoria\PlanAccionPolicy;
use App\Policies\Auditoria\ReunionComitePolicy;
use App\Policies\Auditoria\RevisionInicialPolicy;
use App\Policies\Auditoria\RiesgoPolicy;
use App\Policies\Auditoria\TareaPolicy;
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

        // Super-admin: pasa todo, salvo las policies de Auditoría. Esas además de permisos
        // chequean el ciclo de estados (no se valida lo aprobado, no se aprueba un borrador), así
        // que un `true` ciego lo rompería: ahí decide la policy, y el superadmin entra como
        // Auditoria/Admin (UsuarioAuditoria::esAdminAuditoria()).
        // Test: el_superadmin_no_saltea_el_ciclo_de_estados_de_auditoria.
        Gate::before(function ($user, $ability, $arguments = []) {
            if ($this->esAbilityDeAuditoria($arguments)) {
                return null;
            }

            return $user->isSuperAdmin() ? true : null;
        });
    }

    /** Si el primer argumento del chequeo es un modelo (o clase) del módulo Auditoría. */
    private function esAbilityDeAuditoria(array $arguments): bool
    {
        $objetivo = $arguments[0] ?? null;
        $clase = is_object($objetivo) ? $objetivo::class : $objetivo;

        return is_string($clase) && str_starts_with($clase, 'App\\Models\\Auditoria\\');
    }
}
