<?php

namespace App\Models\SeguimientoOC;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivote OC <-> sede. sede_id apunta a usuarios.sedes: se resuelve en Eloquent, sin join entre bases.
 */
class OrdenCompraSede extends Model
{
    protected $connection = 'seguimientooc';

    protected $table = 'orden_compra_sede';

    public $timestamps = false;

    protected $fillable = [
        'orden_compra_id',
        'sede_id',
    ];

    public function ordenCompra(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class);
    }
}
