<?php

namespace App\Models\SeguimientoOC;

use App\Models\Proveedores\Proveedor;
use App\Models\User;
use App\Models\Usuarios\Area;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenCompra extends Model
{
    use HasFactory;

    protected $connection = 'seguimientooc';

    protected $table = 'ordenes_compra';

    protected $fillable = [
        'numero_oc',
        'tipo',
        'area_id',
        'user_id',
        'proveedor_id',
        'entrega_a_cargo_de',
        'fecha_oc_suscripta',
        'fecha_inicio_obra',
        'fecha_fin_obra',
        'fecha_fin_real_obra',
        'fecha_pedido_documentacion',
        'fecha_ok_rrhh',
        'fecha_ok_seh',
        'fecha_ok_ma',
        'fecha_ok_tesoreria',
        'fecha_ok_legales',
        'poliza_adjudicacion',
        'poliza_adjudicacion_numero',
        'poliza_adjudicacion_fecha',
        'poliza_adjudicacion_vencimiento',
        'poliza_adjudicacion_observaciones',
        'poliza_reparo',
        'poliza_reparo_numero',
        'poliza_reparo_fecha',
        'poliza_reparo_fecha_devolucion',
        'poliza_reparo_devolucion_ok_proveedor',
        'poliza_reparo_observaciones',
        'poliza_anticipo',
        'observaciones',
    ];

    protected $casts = [
        'fecha_oc_suscripta' => 'date',
        'fecha_inicio_obra' => 'date',
        'fecha_fin_obra' => 'date',
        'fecha_fin_real_obra' => 'date',
        'fecha_pedido_documentacion' => 'date',
        'fecha_ok_rrhh' => 'date',
        'fecha_ok_seh' => 'date',
        'fecha_ok_ma' => 'date',
        'fecha_ok_tesoreria' => 'date',
        'fecha_ok_legales' => 'date',
        'poliza_adjudicacion' => 'boolean',
        'poliza_adjudicacion_fecha' => 'date',
        'poliza_adjudicacion_vencimiento' => 'date',
        'poliza_reparo' => 'boolean',
        'poliza_reparo_fecha' => 'date',
        'poliza_reparo_fecha_devolucion' => 'date',
        'poliza_reparo_devolucion_ok_proveedor' => 'date',
        'poliza_anticipo' => 'boolean',
    ];

    /**
     * Proveedor de la OC (base proveedores; se resuelve en Eloquent, sin join).
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * Área (gerencia) dueña de la OC (base usuarios).
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Usuario que cargó la OC (base usuarios).
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
