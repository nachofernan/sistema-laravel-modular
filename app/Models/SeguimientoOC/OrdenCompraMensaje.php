<?php

namespace App\Models\SeguimientoOC;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un mensaje de la charla sobre una OC. Queda fijo: no hay forma de editarlo ni de borrarlo desde el módulo.
 */
class OrdenCompraMensaje extends Model
{
    public const UPDATED_AT = null;

    protected $connection = 'seguimientooc';

    protected $table = 'orden_compra_mensajes';

    protected $fillable = [
        'orden_compra_id',
        'user_id',
        'mensaje',
    ];

    public function ordenCompra(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
