<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\BaseAuditoriaVacia;

abstract class TestCase extends BaseTestCase
{
    use BaseAuditoriaVacia;
    use DatabaseTransactions;

    // Envuelve cada test en transacciones por conexión y las revierte al terminar.
    // Así los tests corren contra las bases de desarrollo sin dejar datos.
    protected $connectionsToTransact = [
        'mysql',
        'usuarios',
        'tickets',
        'inventario',
        'documentos',
        'adminip',
        'capacitaciones',
        'proveedores',
        'concursos',
        'automotores',
        'despacho',
        'seguimientooc',
        'auditoria',
    ];
}
