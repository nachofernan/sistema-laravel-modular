<?php

namespace App\Models\SeguimientoOC;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un cambio de una columna de una OC: quién, cuándo, qué había antes y qué hay ahora.
 * Lo escribe OrdenCompra (ver booted() y asignarSedes()); no se edita a mano.
 */
class OrdenCompraHistorial extends Model
{
    public const UPDATED_AT = null;

    protected $connection = 'seguimientooc';

    protected $table = 'orden_compra_historial';

    protected $fillable = [
        'orden_compra_id',
        'user_id',
        'columna',
        'antes',
        'despues',
    ];

    /** Nombre legible de cada columna, para mostrar el historial. */
    public const ETIQUETAS = [
        'numero_oc' => 'Número de OC',
        'legajo_electronico' => 'Legajo electrónico',
        'importe' => 'Importe',
        'proveedor_contacto_email' => 'Mail de contacto del proveedor',
        'tipo' => 'Tipo',
        'estado' => 'Estado',
        'area_id' => 'Área',
        'user_id' => 'Cargada por',
        'proveedor_id' => 'Proveedor',
        'sedes' => 'Sedes',
        'observaciones' => 'Observaciones',
        'archivo' => 'Archivo PDF',
        'entrega_a_cargo_de' => 'Entrega a cargo de',
        'fecha_oc_suscripta' => 'OC suscripta',
        'fecha_inicio_obra' => 'Inicio de obra (según OC)',
        'fecha_inicio_real_obra' => 'Inicio real de obra',
        'fecha_fin_obra' => 'Fin de obra (según OC)',
        'fecha_fin_real_obra' => 'Fin real de obra (act prov)',
        'fecha_pedido_documentacion' => 'Pedido de documentación',
        'fecha_ok_rrhh' => 'OK RRHH',
        'fecha_limite_ingreso_planta' => 'Límite de ingreso a planta (RRHH)',
        'fecha_ok_seh' => 'OK Seguridad e Higiene',
        'fecha_ok_ma' => 'OK Medio Ambiente',
        'fecha_ok_tesoreria' => 'OK Tesorería',
        'fecha_ok_legales' => 'OK Legales (Legales → Producción)',
        'fecha_legales_proveedor_produccion' => 'Legales: proveedor → Producción',
        'fecha_legales_produccion_legales' => 'Legales: Producción → Legales',
        'pedido_documentacion_archivo' => 'PDF del pedido de documentación',
        'poliza_adjudicacion_devolucion_archivo' => 'Póliza de adjudicación: correo de devolución',
        'poliza_reparo_devolucion_archivo' => 'Póliza de fondo de reparo: correo de devolución',
        'ok_rrhh_archivo' => 'PDF del OK RRHH',
        'ok_seh_archivo' => 'PDF del OK Seguridad e Higiene',
        'ok_ma_archivo' => 'PDF del OK Medio Ambiente',
        'ok_tesoreria_archivo' => 'PDF del OK Tesorería',
        'ok_legales_archivo' => 'PDF del OK Legales',
        'legales_proveedor_produccion_archivo' => 'PDF de Legales: proveedor → Producción',
        'legales_produccion_legales_archivo' => 'PDF de Legales: Producción → Legales',
        'requiere_ok_rrhh' => 'Se necesita OK de RRHH',
        'requiere_ok_seh' => 'Se necesita OK de Seguridad e Higiene',
        'requiere_ok_ma' => 'Se necesita OK de Medio Ambiente',
        'requiere_ok_tesoreria' => 'Se necesita OK de Tesorería',
        'requiere_ok_legales' => 'Se necesita OK de Legales',
        'poliza_adjudicacion' => 'Póliza de adjudicación (requerida)',
        'poliza_adjudicacion_numero' => 'Póliza de adjudicación: número',
        'poliza_adjudicacion_fecha' => 'Póliza de adjudicación: fecha',
        // Columna eliminada el 2026-10-23 (ahora se calcula); la etiqueta queda para leer los cambios viejos.
        'poliza_adjudicacion_vencimiento' => 'Póliza de adjudicación: vencimiento',
        'poliza_adjudicacion_devolucion_ok_proveedor' => 'Póliza de adjudicación: devolución confirmada',
        'poliza_adjudicacion_observaciones' => 'Póliza de adjudicación: observaciones',
        'poliza_reparo' => 'Póliza de fondo de reparo (requerida)',
        'poliza_reparo_numero' => 'Póliza de fondo de reparo: número',
        'poliza_reparo_fecha' => 'Póliza de fondo de reparo: fecha',
        'poliza_reparo_devolucion_ok_proveedor' => 'Póliza de fondo de reparo: devolución confirmada',
        'poliza_reparo_observaciones' => 'Póliza de fondo de reparo: observaciones',
        'anticipo_financiero' => 'Anticipo financiero',
        'anticipo_fecha_pago' => 'Anticipo financiero: fecha de pago',
        'fecha_entrega' => 'Fecha de entrega',
        'estado_seguimiento' => 'Estado de seguimiento',
        'lugar_retiro' => 'Lugar de retiro',
        'peso_dimensiones' => 'Peso y dimensiones',
        'traslado_baesa' => 'Traslado de BAESA',
        'transportista_nombre' => 'Transportista',
        'evento_traslado' => 'Evento del traslado',
        'fecha_retiro' => 'Fecha de retiro',
        'fecha_entrega_central' => 'Fecha de entrega en Central',
        'horario_entrega' => 'Horario de entrega',
        'contacto_envio_telefono' => 'Contacto de envío: teléfono',
        'contacto_envio_email' => 'Contacto de envío: mail',
    ];

    public function ordenCompra(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class);
    }

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->columna] ?? $this->columna;
    }
}
