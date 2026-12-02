<?php

namespace Tests\Feature\Usuarios;

use App\Models\Usuarios\Modulo;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ModuloTest extends TestCase
{
    #[Test]
    public function puede_obtener_estados_de_modulo()
    {
        // Este test verifica que se pueden obtener los estados posibles de un módulo
        $estados = Modulo::getEstados();
        $this->assertIsArray($estados);
    }
}
