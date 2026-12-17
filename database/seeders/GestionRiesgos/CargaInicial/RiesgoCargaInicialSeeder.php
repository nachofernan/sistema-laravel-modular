<?php

namespace Database\Seeders\GestionRiesgos\CargaInicial;

use App\Enums\GestionRiesgos\RespuestaRiesgo;
use App\Models\GestionRiesgos\Dimension;
use App\Models\GestionRiesgos\Riesgo;
use App\Models\GestionRiesgos\Sede;
use Database\Seeders\GestionRiesgos\DimensionSeeder;
use Illuminate\Database\Seeder;

/**
 * Crea los 161 riesgos de Riesgos.csv. Arrancan todos en estado "aprobado"
 * (decisión de negocio, ver docs/reconstruccion.md): representan controles y
 * planes que ya funcionan hoy en la empresa, no un borrador a revalidar. Los 8
 * riesgos sin impacto/probabilidad en el Excel (111, 142-148) quedan en 1/1, el
 * mínimo (D-076), pendientes de completar por el negocio. La columna `codigo` del CSV viene
 * vacía y se ignora: los riesgos no llevan código.
 */
class RiesgoCargaInicialSeeder extends Seeder
{
    use LeeCsv;

    public function run(): void
    {
        $estadoAprobadoId = MapeoCargaInicial::estado('aprobado');
        // El Excel no trae sede: la carga inicial deja cada riesgo en todas (D-029).
        $sedeIds = Sede::pluck('id')->all();
        // Tampoco trae dimensión: se infiere del tipo, una sola y sin fundamento (D-032).
        $dimensionIdPorNombre = Dimension::pluck('id', 'nombre');

        foreach ($this->filasCsv('Riesgos.csv') as $fila) {
            [$csvId, , $nombre, $descripcion, $impacto, $probabilidad, $respuestaTxt, $fundamento, $tipoTxt, $areaTxt, $userTxt, $mayorCriticidadTxt] = $fila;

            $tipoRiesgoId = is_numeric($tipoTxt)
                ? MapeoCargaInicial::$tipoRiesgoIdPorCsvId[(int) $tipoTxt]
                : MapeoCargaInicial::$tipoRiesgoIdPorCsvId[1]; // "estrategico" (fila 69) → Operacional

            $riesgo = Riesgo::create([
                'nombre' => $nombre,
                'carga_inicial' => true,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'impacto' => $impacto !== '' ? max(1, (int) $impacto) : 1,
                'probabilidad' => $probabilidad !== '' ? max(1, (int) $probabilidad) : 1,
                'mayor_criticidad' => strtoupper($mayorCriticidadTxt) === 'SI',
                'respuesta' => RespuestaRiesgo::from(strtolower(trim($respuestaTxt))),
                'fundamento' => $fundamento !== '' ? $fundamento : null,
                'tipo_riesgo_id' => $tipoRiesgoId,
                'estado_id' => $estadoAprobadoId,
                'user_id' => MapeoCargaInicial::usuario($userTxt),
                'area_id' => MapeoCargaInicial::area($areaTxt),
            ]);
            $riesgo->sedes()->sync($sedeIds);
            $riesgo->dimensiones()->sync([$dimensionIdPorNombre[DimensionSeeder::paraTipo($riesgo->tipoRiesgo?->nombre)]]);

            MapeoCargaInicial::$riesgoIdPorCsvId[(int) $csvId] = $riesgo->id;
        }
    }
}
