<?php

use App\Services\GestionRiesgos\ContadoresMenu;

return [

    /*
    |--------------------------------------------------------------------------
    | Configuración del Sidebar
    |--------------------------------------------------------------------------
    |
    | Este archivo define la estructura del sidebar de navegación.
    | Permite agregar, modificar o quitar módulos de forma centralizada.
    |
    | NOTA: Los módulos se ordenan por el campo 'order' en orden ascendente.
    |
    | NOTA: Un ítem de submenú puede llevar 'contador' => [Clase::class, 'metodo'] para mostrar una
    | pastilla con un número (ver SidebarService::getContador()).
    |
    | NOTA: Los módulos se muestran en el sidebar si el usuario tiene permiso para ver al menos uno de sus submenús.
    |
    | IMPORTANTE: Editar la configuración de los módulos en el servicio SidebarService!!!
    |
    */

    'modules' => [

        // Módulos con submenú
        'usuarios' => [
            'name' => 'Usuarios',
            'type' => 'dropdown',
            'permission_check' => ['Usuarios/Usuarios/Ver', 'Usuarios/Areas/Ver', 'Usuarios/Sedes/Ver', 'Usuarios/Modulos/Ver'],
            'icon' => 'users', // Opcional para futuras mejoras
            'order' => 10,
            'submenu' => [
                [
                    'name' => 'Usuarios',
                    'route' => 'usuarios.users.index',
                    'permission' => 'Usuarios/Usuarios/Ver',
                    'active_when' => 'usuarios.users.*',
                    'exclude_when' => 'usuarios.users.trashed',
                ],
                [
                    'name' => 'Borrados',
                    'route' => 'usuarios.users.trashed',
                    'permission' => 'Usuarios/Usuarios/Eliminar',
                    'active_when' => 'usuarios.users.trashed',
                ],
                [
                    'name' => 'Areas',
                    'route' => 'usuarios.areas.index',
                    'permission' => 'Usuarios/Areas/Ver',
                    'active_when' => 'usuarios.areas.*',
                ],
                [
                    'name' => 'Sedes',
                    'route' => 'usuarios.sedes.index',
                    'permission' => 'Usuarios/Sedes/Ver',
                    'active_when' => 'usuarios.sedes.*',
                ],
                [
                    'name' => 'Módulos',
                    'route' => 'usuarios.modulos.index',
                    'permission' => 'Usuarios/Modulos/Ver',
                    'active_when' => 'usuarios.modulos.*',
                ],
                [
                    'name' => 'Cola de Correos',
                    'route' => 'usuarios.email-queue.index',
                    'permission' => 'Usuarios/Modulos/Ver',
                    'active_when' => 'usuarios.email-queue.*',
                ],
            ],
        ],

        'proveedores' => [
            'name' => 'Proveedores',
            'type' => 'dropdown',
            'permission_check' => ['Proveedores/Proveedores/Ver', 'Proveedores/DocumentoTipos/Ver', 'Proveedores/Rubros/Ver'],
            'order' => 20,
            'submenu' => [
                [
                    'name' => 'Proveedores',
                    'route' => 'proveedores.proveedors.index',
                    'permission' => 'Proveedores/Proveedores/Ver',
                    'active_when' => 'proveedores.proveedors.*',
                    'exclude_when' => 'proveedores.proveedors.eliminados',
                ],
                [
                    'name' => 'Exportar Excel',
                    'route' => 'proveedores.proveedors.export',
                    'permission' => 'Proveedores/Proveedores/Ver',
                    'type' => 'action', // No se marca como activo
                ],
                [
                    'name' => 'Eliminados',
                    'route' => 'proveedores.proveedors.eliminados',
                    'permission' => 'Proveedores/Proveedores/EditarEstado',
                    'active_when' => 'proveedores.proveedors.eliminados',
                ],
                [
                    'name' => 'Validaciones',
                    'route' => 'proveedores.validacions.index',
                    'permission' => 'Proveedores/Proveedores/EditarEstado',
                    'active_when' => 'proveedores.validacions.*',
                ],
                [
                    'name' => 'Tipos de Documentos',
                    'route' => 'proveedores.documento_tipos.index',
                    'permission' => 'Proveedores/DocumentoTipos/Ver',
                    'active_when' => 'proveedores.documento_tipos.*',
                ],
                [
                    'name' => 'Rubros y Subrubros',
                    'route' => 'proveedores.rubros.index',
                    'permission' => 'Proveedores/Rubros/Ver',
                    'active_when' => 'proveedores.rubros.*',
                ],
                [
                    'name' => 'Usuarios Externos',
                    'route' => 'proveedores.externos.index',
                    'permission' => 'Proveedores/Externos/Ver',
                    'active_when' => 'proveedores.externos.*',
                ],
                [
                    'name' => 'Crear Anexo Solped',
                    'route' => 'proveedores.anexosolped',
                    'permission' => 'Proveedores/Proveedores/Ver',
                    'active_when' => 'proveedores.anexosolped',
                ],
            ],
        ],

        'concursos' => [
            'name' => 'Concursos',
            'type' => 'dropdown',
            'permission_check' => ['Concursos/Concursos/Ver', 'Concursos/DocumentoTipos/Ver'],
            'order' => 30,
            'submenu' => [
                [
                    'name' => 'Concursos Activos',
                    'route' => 'concursos.concursos.index',
                    'permission' => 'Concursos/Concursos/Ver',
                    'active_when' => function () {
                        return request()->routeIs('concursos.concursos.index') ||
                               (request()->routeIs('concursos.concursos.show') && request()->route('concurso')?->estado_id <= 3) ||
                               request()->routeIs('concursos.concursos.create');
                    },
                ],
                [
                    'name' => 'Calendario',
                    'route' => 'concursos.calendario',
                    'permission' => 'Concursos/Concursos/Ver',
                    'active_when' => 'concursos.calendario*',
                ],
                [
                    'name' => 'Concursos Terminados',
                    'route' => 'concursos.concursos.terminados',
                    'permission' => 'Concursos/Concursos/Ver',
                    'active_when' => function () {
                        return request()->routeIs('concursos.concursos.terminados') ||
                               (request()->routeIs('concursos.concursos.show') && request()->route('concurso')?->estado_id > 3);
                    },
                ],
                [
                    'name' => 'Tipos de Documentos',
                    'route' => 'concursos.documento_tipos.index',
                    'permission' => 'Concursos/DocumentoTipos/Ver',
                    'active_when' => 'concursos.documento_tipos.*',
                ],
            ],
        ],

        'inventario' => [
            'name' => 'Inventario',
            'type' => 'dropdown',
            'permission_check' => ['Inventario/Elementos/Ver', 'Inventario/Categorias/Ver', 'Inventario/Usuarios/Ver', 'Inventario/Perifericos/Ver'],
            'order' => 40,
            'submenu' => [
                [
                    'name' => 'Inventario',
                    'route' => 'inventario.elementos.index',
                    'permission' => 'Inventario/Elementos/Ver',
                    'active_when' => 'inventario.elementos.*',
                ],
                [
                    'name' => 'Categorias',
                    'route' => 'inventario.categorias.index',
                    'permission' => 'Inventario/Categorias/Ver',
                    'active_when' => 'inventario.categorias.*',
                ],
                [
                    'name' => 'Usuarios',
                    'route' => 'inventario.users.index',
                    'permission' => 'Inventario/Usuarios/Ver',
                    'active_when' => 'inventario.users.*',
                ],
                [
                    'name' => 'Periféricos',
                    'route' => 'inventario.perifericos.index',
                    'permission' => 'Inventario/Perifericos/Ver',
                    'active_when' => 'inventario.perifericos.*',
                ],
            ],
        ],

        'documentos' => [
            'name' => 'Documentos',
            'type' => 'dropdown',
            'permission_check' => ['Documentos/Documentos/Ver', 'Documentos/Categorias/Ver'],
            'order' => 50,
            'submenu' => [
                [
                    'name' => 'Documentos',
                    'route' => 'documentos.documentos.index',
                    'permission' => 'Documentos/Documentos/Ver',
                    'active_when' => 'documentos.documentos.*',
                ],
                [
                    'name' => 'Categorias',
                    'route' => 'documentos.categorias.index',
                    'permission' => 'Documentos/Categorias/Ver',
                    'active_when' => 'documentos.categorias.*',
                ],
            ],
        ],

        'automotores' => [
            'name' => 'Automotores',
            'type' => 'dropdown',
            'permission_check' => ['Automotores/Vehículos/Ver', 'Automotores/COPRES/Ver'],
            'order' => 55,
            'submenu' => [
                [
                    'name' => 'Vehículos',
                    'route' => 'automotores.vehiculos.index',
                    'permission' => 'Automotores/Vehículos/Ver',
                    'active_when' => 'automotores.vehiculos.*',
                ],
                [
                    'name' => 'COPRES',
                    'route' => 'automotores.copres.index',
                    'permission' => 'Automotores/COPRES/Ver',
                    'active_when' => 'automotores.copres.*',
                ],
            ],
        ],

        'despacho' => [
            'name' => 'Despacho',
            'type' => 'dropdown',
            'permission_check' => ['Despacho/Visor/Ver', 'Despacho/Maquinas/Ver', 'Despacho/CargaPRN/Ver'],
            'order' => 56,
            'submenu' => [
                [
                    'name' => 'Visor',
                    'route' => 'despacho.visor',
                    'permission' => 'Despacho/Visor/Ver',
                    'active_when' => 'despacho.visor*',
                ],
                [
                    'name' => 'Maquinas',
                    'route' => 'despacho.maquinas',
                    'permission' => 'Despacho/Maquinas/Ver',
                    'active_when' => 'despacho.maquinas*',
                ],
                [
                    'name' => 'Carga PRN',
                    'route' => 'despacho.carga-prn',
                    'permission' => 'Despacho/CargaPRN/Ver',
                    'active_when' => 'despacho.carga-prn*',
                ],
            ],
        ],

        // Servicios y materiales son dos listados. Fuera de ellos (detalle, edición, alta) la subsección se marca según el
        // tipo de la OC, que el controlador deja anotado en el request (OrdenCompraController::marcarTipoEnElSidebar).
        'seguimientooc' => [
            'name' => 'Seguimiento OC',
            'type' => 'dropdown',
            'permission_check' => ['SeguimientoOC/OC/Ver'],
            'order' => 57,
            'submenu' => [
                [
                    'name' => 'Servicios',
                    'route' => 'seguimientooc.servicios.index',
                    'permission' => 'SeguimientoOC/OC/Ver',
                    'active_when' => function () {
                        return request()->routeIs('seguimientooc.servicios.*') ||
                               request()->attributes->get('seguimientooc_tipo') === 'servicio';
                    },
                ],
                [
                    'name' => 'Materiales',
                    'route' => 'seguimientooc.materiales.index',
                    'permission' => 'SeguimientoOC/OC/Ver',
                    'active_when' => function () {
                        return request()->routeIs('seguimientooc.materiales.*') ||
                               request()->attributes->get('seguimientooc_tipo') === 'material';
                    },
                ],
            ],
        ],

        'gestionriesgos' => [
            'name' => 'Gestión de Riesgos',
            'type' => 'dropdown',
            'permission_check' => ['GestionRiesgos/Riesgos/Ver'],
            'order' => 58,
            'submenu' => [
                ['name' => 'Panel', 'route' => 'gestionriesgos.panel.index', 'permission' => 'GestionRiesgos/Riesgos/Ver', 'active_when' => 'gestionriesgos.panel.*'],
                ['name' => 'Objetivos', 'route' => 'gestionriesgos.objetivos.index', 'permission' => 'GestionRiesgos/Objetivos/Ver', 'active_when' => 'gestionriesgos.objetivos.*'],
                ['name' => 'Riesgos', 'route' => 'gestionriesgos.riesgos.index', 'permission' => 'GestionRiesgos/Riesgos/Ver', 'active_when' => 'gestionriesgos.riesgos.*'],
                ['name' => 'Controles', 'route' => 'gestionriesgos.controles.index', 'permission' => 'GestionRiesgos/Controles/Ver', 'active_when' => 'gestionriesgos.controles.*'],
                ['name' => 'Planes de Acción', 'route' => 'gestionriesgos.planes.index', 'permission' => 'GestionRiesgos/Planes/Ver', 'active_when' => ['gestionriesgos.planes.*', 'gestionriesgos.tareas.*']],
                ['name' => 'Vencimientos', 'route' => 'gestionriesgos.vencimientos.index', 'permission' => 'GestionRiesgos/Tareas/Ver', 'active_when' => 'gestionriesgos.vencimientos.*', 'contador' => [ContadoresMenu::class, 'vencimientos']],
                ['name' => 'Interno', 'route' => 'gestionriesgos.interno.index', 'permission' => 'GestionRiesgos/Riesgos/Editar', 'active_when' => 'gestionriesgos.interno.*'],
                ['name' => 'Pendientes', 'route' => 'gestionriesgos.pendientes.index', 'permission' => ['GestionRiesgos/Riesgos/Validar', 'GestionRiesgos/Riesgos/Aprobar'], 'active_when' => 'gestionriesgos.pendientes.*', 'contador' => [ContadoresMenu::class, 'pendientes']],
                ['name' => 'Reuniones de comité', 'route' => 'gestionriesgos.reuniones-comite.index', 'permission' => 'GestionRiesgos/Riesgos/Ver', 'active_when' => 'gestionriesgos.reuniones-comite.*'],
                // La ruta existe sólo con config('gestionriesgos.revision_inicial.activa').
                ['name' => 'Revisión inicial', 'route' => 'gestionriesgos.revision-inicial.index', 'permission' => 'GestionRiesgos/Riesgos/Ver', 'active_when' => 'gestionriesgos.revision-inicial.*'],
            ],
        ],

        // Módulos de enlace directo
        'tickets' => [
            'name' => 'Tickets',
            'type' => 'link',
            'permission_check' => ['Tickets/Tickets/Ver'],
            'route' => 'tickets.tickets.index',
            'active_when' => 'tickets.tickets.*',
            'order' => 60,
        ],

        'capacitaciones' => [
            'name' => 'Capacitaciones',
            'type' => 'link',
            'permission_check' => ['Capacitaciones/Capacitaciones/Ver'],
            'route' => 'capacitaciones.capacitacions.index',
            'active_when' => 'capacitaciones.capacitacions.*',
            'order' => 70,
        ],

        'adminip' => [
            'name' => 'Admin IP',
            'type' => 'link',
            'permission_check' => ['AdminIP/IPS/Ver'],
            'route' => 'adminip.ips.index',
            'active_when' => 'adminip.ips.*',
            'order' => 90,
            'module_name' => 'AdminIP', // Nombre específico en BD si difiere
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuración de Indicadores de Estado
    |--------------------------------------------------------------------------
    */

    'maintenance_indicator' => [
        'enabled' => true,
        'style' => 'icon', // 'dot', 'badge', 'icon'
        'position' => 'right', // 'right', 'left'
    ],
];
