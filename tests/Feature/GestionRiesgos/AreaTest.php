<?php

namespace Tests\Feature\GestionRiesgos;

use App\Models\GestionRiesgos\Area;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Resolución de gerencia sobre el árbol de áreas: Area::esGerencia() y
 * Area::gerencia(), que reemplazan la vieja inferencia por profundidad
 * ("hijo directo de la raíz") por la marca explícita `tipo` = gerencia.
 */
#[Group('gestionriesgos-base')]
class AreaTest extends TestCase
{
    #[Test]
    public function es_gerencia_es_true_solo_para_areas_marcadas(): void
    {
        $gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia', 'area_id' => null]);
        $sector = Area::factory()->create(['nombre' => 'Sector', 'area_id' => $gerencia->id]);

        $this->assertTrue($gerencia->esGerencia());
        $this->assertFalse($sector->esGerencia());
    }

    #[Test]
    public function gerencia_de_un_area_marcada_es_ella_misma(): void
    {
        $gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia', 'area_id' => null]);

        $this->assertEquals($gerencia->id, $gerencia->gerencia()->id);
    }

    #[Test]
    public function gerencia_sube_varios_niveles_hasta_la_primera_marcada(): void
    {
        $comite = Area::factory()->gerencia()->create(['nombre' => 'Comité', 'area_id' => null]);
        $gerencia = Area::factory()->gerencia()->create(['nombre' => 'Gerencia', 'area_id' => $comite->id]);
        $coord = Area::factory()->create(['nombre' => 'Coordinación', 'area_id' => $gerencia->id]);
        $sector = Area::factory()->create(['nombre' => 'Sector', 'area_id' => $coord->id]);

        // Devuelve la gerencia intermedia, no el comité raíz.
        $this->assertEquals($gerencia->id, $sector->gerencia()->id);
    }

    #[Test]
    public function gerencia_del_comite_raiz_marcado_es_si_mismo(): void
    {
        $comite = Area::factory()->gerencia()->create(['nombre' => 'Comité', 'area_id' => null]);

        $this->assertEquals($comite->id, $comite->gerencia()->id);
    }

    #[Test]
    public function gerencia_devuelve_null_si_ningun_ancestro_esta_marcado(): void
    {
        $raiz = Area::factory()->create(['nombre' => 'Raíz', 'area_id' => null]);
        $sector = Area::factory()->create(['nombre' => 'Sector', 'area_id' => $raiz->id]);

        $this->assertNull($sector->gerencia());
        $this->assertNull($raiz->gerencia());
    }
}
