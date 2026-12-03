<?php

namespace Database\Seeders\GestionRiesgos;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles de Gestión de Riesgos de las personas de la carga inicial (revisado con el usuario el 2026-12-01).
 * Todos reciben además GestionRiesgos/Acceso. Sólo suma roles: no le saca a nadie uno que ya tenga,
 * así que re-correrlo es inofensivo. Zuliani no recibe rol: preside el comité pero no usa el sistema.
 * Sólo suma: a quien ya tenía CoordinacionComite (Munafó, Cufré) hay que sacárselo desde Usuarios.
 */
class RolesInicialesSeeder extends Seeder
{
    /** users.id => roles de Gestión de Riesgos (además de Acceso). */
    public const ROLES = [
        // Responsables primarios (ex gerentes)
        135 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Doncheff
        211 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Grassi
        235 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Langus
        354 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Piris
        345 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Pasquale
        427 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Stefanelli
        151 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],  // Fasano
        27 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO],   // Aversa
        // Comité. Mercapidez además es responsable primaria de su coordinación.
        296 => [User::ROL_GESTIONRIESGOS_RESPONSABLE_PRIMARIO, User::ROL_GESTIONRIESGOS_COMITE],  // Mercapidez
        // Asesores de integridad (D-069): proponen planes en riesgos de corrupción, no aprueban.
        310 => [User::ROL_GESTIONRIESGOS_OFICIAL_CUMPLIMIENTO],  // Munafó
        118 => [User::ROL_GESTIONRIESGOS_OFICIAL_CUMPLIMIENTO],  // Cufré
        // Unidad de Auditoría Interna: auditores, y colaboradores para mantener lo de su unidad.
        93 => [User::ROL_GESTIONRIESGOS_AUDITOR, User::ROL_GESTIONRIESGOS_COLABORADOR],   // Castiglioni
        45 => [User::ROL_GESTIONRIESGOS_AUDITOR, User::ROL_GESTIONRIESGOS_COLABORADOR],   // Bayón
        40 => [User::ROL_GESTIONRIESGOS_AUDITOR, User::ROL_GESTIONRIESGOS_COLABORADOR],   // Barbarulo
        // Colaboradores
        56 => [User::ROL_GESTIONRIESGOS_COLABORADOR],    // Biasi
        5 => [User::ROL_GESTIONRIESGOS_COLABORADOR],     // Aieta
        53 => [User::ROL_GESTIONRIESGOS_COLABORADOR],    // Berri
        447 => [User::ROL_GESTIONRIESGOS_COLABORADOR],   // Uva
        442 => [User::ROL_GESTIONRIESGOS_COLABORADOR],   // Torres
        318 => [User::ROL_GESTIONRIESGOS_COLABORADOR],   // Nicolini
        279 => [User::ROL_GESTIONRIESGOS_COLABORADOR],   // Martin
    ];

    public function run(): void
    {
        $usuarios = User::whereIn('id', array_keys(self::ROLES))->get()->keyBy('id');

        foreach (self::ROLES as $id => $roles) {
            if (! $usuario = $usuarios->get($id)) {
                $this->command?->warn("No existe el usuario {$id}: se saltea.");

                continue;
            }

            $usuario->assignRole([User::ROL_GESTIONRIESGOS_ACCESO, ...$roles]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
