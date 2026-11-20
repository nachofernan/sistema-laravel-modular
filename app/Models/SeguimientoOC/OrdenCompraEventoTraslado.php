<?php

namespace App\Models\SeguimientoOC;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un evento intermedio del traslado a cargo de BAESA («En distribución», «Retirado de la planta»...): texto libre y
 * fecha opcional, que si está va entre el retiro y la entrega en Central. El orden en la línea lo da
 * OrdenCompra::lineaDeTiempo().
 */
class OrdenCompraEventoTraslado extends Model
{
    protected $connection = 'seguimientooc';

    protected $table = 'orden_compra_eventos_traslado';

    protected $fillable = [
        'orden_compra_id',
        'descripcion',
        'fecha',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function ordenCompra(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class);
    }

    /** Cómo queda en el historial: «En distribución (15/11/2026)» o «... (sin fecha)». */
    public function textoDelHistorial(): string
    {
        return $this->descripcion.' ('.($this->fecha?->format('d/m/Y') ?? 'sin fecha').')';
    }
}
