<?php

namespace App\Models\SeguimientoOC;

use App\Models\Proveedores\Proveedor;
use App\Models\User;
use App\Models\Usuarios\Area;
use App\Models\Usuarios\Sede;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class OrdenCompra extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $connection = 'seguimientooc';

    protected $table = 'ordenes_compra';

    protected $fillable = [
        'numero_oc',
        'legajo_electronico',
        'importe',
        'moneda',
        'tipo',
        'estado',
        'area_id',
        'user_id',
        'proveedor_id',
        'proveedor_contacto_email',
        'entrega_a_cargo_de',
        'fecha_entrega',
        'estado_seguimiento',
        'lugar_retiro',
        'peso_dimensiones',
        'traslado_baesa',
        'fecha_retiro',
        'fecha_entrega_central',
        'horario_entrega',
        'contacto_envio_telefono',
        'contacto_envio_email',
        'fecha_oc_suscripta',
        'fecha_inicio_obra',
        'fecha_inicio_real_obra',
        'fecha_fin_obra',
        'fecha_fin_real_obra',
        'fecha_pedido_documentacion',
        'fecha_ok_rrhh',
        'fecha_ok_seh',
        'fecha_ok_ma',
        'fecha_ok_tesoreria',
        'fecha_ok_legales',
        'fecha_legales_proveedor_produccion',
        'fecha_legales_produccion_legales',
        'requiere_ok_rrhh',
        'requiere_ok_seh',
        'requiere_ok_ma',
        'requiere_ok_tesoreria',
        'requiere_ok_legales',
        'poliza_adjudicacion',
        'poliza_adjudicacion_numero',
        'poliza_adjudicacion_fecha',
        'poliza_adjudicacion_vencimiento',
        'poliza_adjudicacion_observaciones',
        'poliza_reparo',
        'poliza_reparo_numero',
        'poliza_reparo_fecha',
        'poliza_reparo_devolucion_ok_proveedor',
        'poliza_reparo_observaciones',
        'anticipo_financiero',
        'anticipo_fecha_pago',
        'observaciones',
    ];

    /** Por defecto se necesitan los cinco OK (igual que el default de la base), también en una OC recién armada en memoria. */
    protected $attributes = [
        'estado' => 'activa',
        'anticipo_financiero' => false,
        'requiere_ok_rrhh' => true,
        'requiere_ok_seh' => true,
        'requiere_ok_ma' => true,
        'requiere_ok_tesoreria' => true,
        'requiere_ok_legales' => true,
    ];

    protected $casts = [
        'importe' => 'decimal:2',
        'fecha_entrega' => 'date',
        'fecha_retiro' => 'date',
        'fecha_entrega_central' => 'date',
        'fecha_oc_suscripta' => 'date',
        'fecha_inicio_obra' => 'date',
        'fecha_inicio_real_obra' => 'date',
        'fecha_fin_obra' => 'date',
        'fecha_fin_real_obra' => 'date',
        'fecha_pedido_documentacion' => 'date',
        'fecha_ok_rrhh' => 'date',
        'fecha_ok_seh' => 'date',
        'fecha_ok_ma' => 'date',
        'fecha_ok_tesoreria' => 'date',
        'fecha_ok_legales' => 'date',
        'fecha_legales_proveedor_produccion' => 'date',
        'fecha_legales_produccion_legales' => 'date',
        'poliza_adjudicacion' => 'boolean',
        'poliza_adjudicacion_fecha' => 'date',
        'poliza_adjudicacion_vencimiento' => 'date',
        'poliza_reparo' => 'boolean',
        'poliza_reparo_fecha' => 'date',
        'poliza_reparo_devolucion_ok_proveedor' => 'date',
        'anticipo_financiero' => 'boolean',
        'anticipo_fecha_pago' => 'date',
        'requiere_ok_rrhh' => 'boolean',
        'requiere_ok_seh' => 'boolean',
        'requiere_ok_ma' => 'boolean',
        'requiere_ok_tesoreria' => 'boolean',
        'requiere_ok_legales' => 'boolean',
    ];

    /**
     * Proveedor de la OC (base proveedores; se resuelve en Eloquent, sin join).
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * Cada cambio de una columna queda en el historial (una fila por columna), sin importar desde dónde
     * se haga. La creación no se registra. Cubierto por: cambiar_tres_campos_registra_tres_filas_en_el_historial.
     */
    protected static function booted(): void
    {
        static::updated(function (OrdenCompra $ordenCompra) {
            foreach (array_keys($ordenCompra->getChanges()) as $columna) {
                if ($columna === 'updated_at') {
                    continue;
                }

                $ordenCompra->registrarCambio(
                    $columna,
                    self::valorLegible($columna, $ordenCompra->getOriginal($columna)),
                    self::valorLegible($columna, $ordenCompra->getAttribute($columna)),
                );
            }
        });
    }

    public function historial(): HasMany
    {
        return $this->hasMany(OrdenCompraHistorial::class);
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(OrdenCompraMensaje::class);
    }

    /**
     * El PDF de la OC: una sola colección de un solo archivo, en el disco del módulo (MediaLibrary).
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('archivo')
            ->useDisk('seguimientooc')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf']);

        // Un PDF opcional por cada OK de área (la respuesta de esa área), en la colección ok_<area>.
        foreach (array_keys(self::AREAS_OK) as $area) {
            $this->addMediaCollection("ok_$area")
                ->useDisk('seguimientooc')
                ->singleFile()
                ->acceptsMimeTypes(['application/pdf']);
        }

        // Otros adjuntos sueltos, también un PDF cada uno (ver ADJUNTOS).
        foreach (array_keys(self::ADJUNTOS) as $coleccion) {
            $this->addMediaCollection($coleccion)
                ->useDisk('seguimientooc')
                ->singleFile()
                ->acceptsMimeTypes(['application/pdf']);
        }
    }

    /** Adjuntos de un solo PDF además del de la OC y los de cada OK: colección de MediaLibrary => nombre para mostrar. */
    public const ADJUNTOS = [
        'pedido_documentacion' => 'Pedido de documentación',
        'poliza_reparo_devolucion' => 'Correo de devolución de la póliza de reparo',
        // Los dos primeros pasos de Legales (el tercero, el OK en sí, es la colección ok_legales de AREAS_OK).
        'legales_proveedor_produccion' => 'Correo de Proveedor a Producción',
        'legales_produccion_legales' => 'Correo de Producción a Legales',
    ];

    public function adjunto(string $coleccion): ?Media
    {
        return $this->getFirstMedia($coleccion);
    }

    /**
     * Olvida los archivos ya cargados en memoria. MediaLibrary decide qué reemplazar mirando esa lista: si quedó vieja,
     * un segundo reemplazo sobre la misma instancia no borra el PDF anterior.
     */
    private function olvidarArchivosCargados(): void
    {
        $this->unsetRelation('media');
    }

    /**
     * Guarda el PDF de uno de los ADJUNTOS (reemplaza al anterior) y lo deja anotado en el historial.
     * Cubierto por: los_adjuntos_de_pedido_y_de_devolucion_se_guardan_y_quedan_en_el_historial.
     */
    public function reemplazarAdjunto(string $coleccion, UploadedFile $pdf): void
    {
        $this->olvidarArchivosCargados();
        $antes = $this->adjunto($coleccion)?->file_name;

        $nuevo = $this->addMedia($pdf)
            ->usingFileName($pdf->getClientOriginalName())
            ->toMediaCollection($coleccion);

        $this->olvidarArchivosCargados();
        $this->registrarCambio("{$coleccion}_archivo", $antes, $nuevo->file_name);
    }

    /**
     * Borra el PDF de uno de los ADJUNTOS y lo deja anotado en el historial.
     * Cubierto por: los_adjuntos_de_pedido_y_de_devolucion_se_guardan_y_quedan_en_el_historial.
     */
    public function quitarAdjunto(string $coleccion): void
    {
        $this->olvidarArchivosCargados();
        $archivo = $this->adjunto($coleccion);

        if (! $archivo) {
            return;
        }

        $nombre = $archivo->file_name;
        $archivo->delete();

        $this->olvidarArchivosCargados();
        $this->registrarCambio("{$coleccion}_archivo", $nombre, null);
    }

    public function archivo(): ?Media
    {
        return $this->getFirstMedia('archivo');
    }

    /**
     * El PDF adjunto al OK de un área (rrhh, seh, ma, tesoreria, legales), si lo hay.
     */
    public function okArchivo(string $area): ?Media
    {
        return $this->getFirstMedia("ok_$area");
    }

    /**
     * Guarda el PDF del OK de un área (reemplaza al anterior) y lo deja anotado en el historial.
     * Cubierto por: subir_el_pdf_de_un_ok_lo_guarda_reemplaza_al_anterior_y_queda_en_el_historial.
     */
    public function reemplazarOkArchivo(string $area, UploadedFile $pdf): void
    {
        $antes = $this->okArchivo($area)?->file_name;

        $nuevo = $this->addMedia($pdf)
            ->usingFileName($pdf->getClientOriginalName())
            ->toMediaCollection("ok_$area");

        $this->registrarCambio("ok_{$area}_archivo", $antes, $nuevo->file_name);
    }

    /**
     * Borra el PDF del OK de un área y lo deja anotado en el historial.
     * Cubierto por: quitar_el_pdf_de_un_ok_lo_borra_y_queda_en_el_historial.
     */
    public function quitarOkArchivo(string $area): void
    {
        $archivo = $this->okArchivo($area);

        if (! $archivo) {
            return;
        }

        $nombre = $archivo->file_name;
        $archivo->delete();

        $this->registrarCambio("ok_{$area}_archivo", $nombre, null);
    }

    /**
     * Guarda el PDF (reemplaza al anterior, si había) y lo deja anotado en el historial.
     * Cubierto por: subir_un_pdf_lo_guarda_reemplaza_al_anterior_y_queda_en_el_historial.
     */
    public function reemplazarArchivo(UploadedFile $pdf): void
    {
        $antes = $this->archivo()?->file_name;

        $nuevo = $this->addMedia($pdf)
            ->usingFileName($pdf->getClientOriginalName())
            ->toMediaCollection('archivo');

        $this->registrarCambio('archivo', $antes, $nuevo->file_name);
    }

    /**
     * Borra el PDF y lo deja anotado en el historial. Cubierto por: quitar_el_pdf_lo_borra_y_queda_en_el_historial.
     */
    public function quitarArchivo(): void
    {
        $archivo = $this->archivo();

        if (! $archivo) {
            return;
        }

        $nombre = $archivo->file_name;
        $archivo->delete();

        $this->registrarCambio('archivo', $nombre, null);
    }

    /**
     * Pasa la OC a «archivada» (queda en el historial). Cubierto por: archivar_y_reactivar_una_oc_queda_en_el_historial.
     */
    public function archivar(): void
    {
        $this->update(['estado' => 'archivada']);
    }

    /**
     * Vuelve la OC a «activa» (queda en el historial). Cubierto por: archivar_y_reactivar_una_oc_queda_en_el_historial.
     */
    public function reactivar(): void
    {
        $this->update(['estado' => 'activa']);
    }

    public function estaArchivada(): bool
    {
        return $this->estado === 'archivada';
    }

    /**
     * La URL del listado al que pertenece la OC: servicios y materiales son dos pantallas distintas.
     */
    public function rutaDelListado(): string
    {
        return route($this->tipo === 'material' ? 'seguimientooc.materiales.index' : 'seguimientooc.servicios.index');
    }

    /** Desde cuántos días antes del inicio de obra un OK pendiente se marca en amarillo y en rojo. Un solo lugar para ajustarlos. */
    public const ALERTA_AMARILLO_DIAS = 15;

    public const ALERTA_ROJO_DIAS = 3;

    /** Lo mismo para materiales: desde cuántos días antes de la fecha de entrega la OC se marca en amarillo y en rojo. */
    public const ALERTA_ENTREGA_AMARILLO_DIAS = 10;

    public const ALERTA_ENTREGA_ROJO_DIAS = 3;

    /** Las áreas externas que dan OK, con el nombre para mostrar. */
    public const AREAS_OK = [
        'rrhh' => 'RRHH',
        'seh' => 'Seguridad e Higiene',
        'ma' => 'Medio Ambiente',
        'tesoreria' => 'Tesorería',
        'legales' => 'Legales',
    ];

    /** El estado de seguimiento de una OC de materiales, en el orden en que avanza. Es de referencia: se elige a mano. */
    public const ESTADOS_SEGUIMIENTO = [
        'pendiente_fecha' => 'Pendiente fecha',
        'pendiente_retiro_proveedor' => 'Pendiente retiro proveedor',
        'pendiente_entrega_al_proveedor' => 'Pendiente entrega al proveedor',
        'pendiente_entrega_del_proveedor' => 'Pendiente entrega del proveedor',
        'pendiente_entrega_central' => 'Pendiente entrega Central',
        'cumplida_parcial' => 'Cumplida (parcial)',
        'cumplida_total' => 'Cumplida (total)',
        'se_dio_de_baja' => 'Se dio de baja',
        'finalizada' => 'Finalizada',
    ];

    /** El color de cada estado de seguimiento (chip del panel y del detalle). Un solo lugar para ajustarlos. */
    public const COLORES_ESTADO_SEGUIMIENTO = [
        'pendiente_fecha' => 'bg-gray-100 text-gray-600',
        'pendiente_retiro_proveedor' => 'bg-pink-100 text-pink-800',
        'pendiente_entrega_al_proveedor' => 'bg-orange-100 text-orange-800',
        'pendiente_entrega_del_proveedor' => 'bg-yellow-100 text-yellow-800',
        'pendiente_entrega_central' => 'bg-blue-100 text-blue-800',
        'cumplida_parcial' => 'bg-teal-100 text-teal-800',
        'cumplida_total' => 'bg-green-100 text-green-800',
        'se_dio_de_baja' => 'bg-red-100 text-red-800',
        'finalizada' => 'bg-purple-100 text-purple-800',
    ];

    /** Cómo se traslada el material cuando la entrega está a cargo de BAESA. */
    public const TRASLADOS_BAESA = [
        'propio' => 'Propio',
        'transportista' => 'Transportista',
        'gestion_local' => 'Gestión local',
        'compra_externa' => 'Comercio exterior',
    ];

    /** Moneda del importe de la OC, a mano. */
    public const MONEDAS = [
        'ARS' => 'Pesos (ARS)',
        'USD' => 'Dólares (USD)',
        'EUR' => 'Euros (EUR)',
    ];

    /**
     * Días entre que BAESA retira el material y lo entrega en la Central; null si falta alguna de las dos fechas.
     * Cubierto por: los_dias_de_traslado_se_calculan_entre_el_retiro_y_la_entrega_en_central.
     */
    public function diasDeTraslado(): ?int
    {
        if ($this->fecha_retiro === null || $this->fecha_entrega_central === null) {
            return null;
        }

        return (int) $this->fecha_retiro->diffInDays($this->fecha_entrega_central, false);
    }

    /**
     * Los OK que se necesitan y todavía no tienen fecha: ['rrhh' => 'RRHH', ...]. Los que no se necesitan no cuentan.
     * Cubierto por: ok_pendientes_lista_solo_los_que_se_necesitan_y_no_tienen_fecha.
     */
    public function okPendientes(): array
    {
        return array_filter(
            self::AREAS_OK,
            fn (string $nombre, string $area) => $this->{"requiere_ok_$area"} && $this->{"fecha_ok_$area"} === null,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Días que tardó un área en dar el OK, contados desde el pedido de documentación al proveedor; si el OK todavía está
     * pendiente, los que van hasta hoy. Null si no hay pedido cargado o si ese OK no se necesita y no se dio.
     * Cubierto por: los_dias_de_cada_ok_se_cuentan_desde_el_pedido_de_documentacion.
     */
    public function diasDeOk(string $area, ?Carbon $hoy = null): ?int
    {
        $ok = $this->{"fecha_ok_$area"};

        if ($this->fecha_pedido_documentacion === null || ($ok === null && ! $this->{"requiere_ok_$area"})) {
            return null;
        }

        return (int) $this->fecha_pedido_documentacion->diffInDays($ok ?? ($hoy ?? now())->copy()->startOfDay(), false);
    }

    /**
     * Tiempo de gestión de la OC: el mayor de los días de las áreas que ya dieron su OK, contados desde el pedido de
     * documentación. Las que siguen pendientes no suman; al contestar otra área, el número crece. Null si ninguna contestó
     * o si no hay pedido cargado. Cubierto por: el_tiempo_de_gestion_es_el_mayor_de_las_areas_que_ya_dieron_el_ok.
     */
    public function tiempoDeGestion(): ?int
    {
        $dias = collect(array_keys(self::AREAS_OK))
            ->filter(fn (string $area) => $this->{"fecha_ok_$area"} !== null)
            ->map(fn (string $area) => $this->diasDeOk($area))
            ->filter(fn ($d) => $d !== null);

        return $dias->isEmpty() ? null : (int) $dias->max();
    }

    /**
     * Los tres pasos de Legales (el proveedor nunca trata con Legales: todo pasa por Producción), cada uno con su fecha, los
     * días que llevó desde el paso anterior (el primero, desde el pedido de documentación) y el PDF adjunto de ese paso (el
     * del tercero vive en la colección ok_legales, el mismo archivo que el OK que se ve en la grilla de áreas).
     * El último es el OK de Legales. Cubierto por: los_tramos_de_legales_cuentan_los_dias_entre_cada_paso.
     */
    public function tramosDeLegales(): array
    {
        $pasos = [
            'Proveedor → Producción' => ['fecha_legales_proveedor_produccion', 'legales_proveedor_produccion'],
            'Producción → Legales' => ['fecha_legales_produccion_legales', 'legales_produccion_legales'],
            'Legales → Producción' => ['fecha_ok_legales', null],
        ];

        $anterior = $this->fecha_pedido_documentacion;
        $tramos = [];

        foreach ($pasos as $nombre => [$columnaFecha, $coleccionPdf]) {
            $fecha = $this->{$columnaFecha};

            $tramos[] = [
                'nombre' => $nombre,
                'fecha' => $fecha,
                'dias' => $anterior && $fecha ? (int) $anterior->diffInDays($fecha, false) : null,
                'pdf' => $coleccionPdf ? $this->adjunto($coleccionPdf) : $this->okArchivo('legales'),
                'coleccion' => $coleccionPdf,
            ];
            $anterior = $fecha;
        }

        return $tramos;
    }

    /** Desde cuántos días antes de la fecha en que se debe devolver la póliza de reparo se marca en amarillo y en rojo. */
    public const ALERTA_REPARO_AMARILLO_DIAS = 15;

    public const ALERTA_REPARO_ROJO_DIAS = 3;

    /**
     * Cuándo se debe devolver la póliza de fondo de reparo: un año después del fin real de la obra. Sin fin real, no se sabe.
     */
    public function fechaDevolucionReparo(): ?Carbon
    {
        return $this->fecha_fin_real_obra?->copy()->addYear();
    }

    /**
     * El aviso de la póliza de reparo: 'amarillo' si faltan 15 días o menos para devolverla, 'rojo' si faltan 3 o menos (o ya
     * venció). Solo si la póliza es requerida y todavía no se confirmó la devolución. No mira si la OC está archivada: vence un
     * año después de terminada la obra. Por ahora se ve solo en el detalle, no en el panel.
     * Cubierto por: el_aviso_de_la_poliza_de_reparo_depende_de_los_dias_que_faltan_para_devolverla.
     */
    public function alertaDeReparo(?Carbon $hoy = null): ?string
    {
        $devolucion = $this->fechaDevolucionReparo();

        if (! $this->poliza_reparo || $this->poliza_reparo_devolucion_ok_proveedor !== null || $devolucion === null) {
            return null;
        }

        $hoy = ($hoy ?? now())->copy()->startOfDay();

        return match (true) {
            $devolucion->lte($hoy->copy()->addDays(self::ALERTA_REPARO_ROJO_DIAS)) => 'rojo',
            $devolucion->lte($hoy->copy()->addDays(self::ALERTA_REPARO_AMARILLO_DIAS)) => 'amarillo',
            default => null,
        };
    }

    /**
     * La alerta de una OC. En servicios compara el inicio de obra con los OK que faltan:
     * 'amarillo' si el inicio está a 15 días o menos; 'rojo' si está a 3 días o menos (o la obra ya empezó).
     * Sin alerta (null): archivada, obra terminada, sin fecha de inicio, o sin ningún OK pendiente.
     * En materiales la regla es la de alertaDeEntrega().
     * Cubierto por: la_alerta_pasa_de_nada_a_amarillo_y_a_rojo_segun_los_dias_al_inicio_de_obra y
     * no_hay_alerta_sin_inicio_de_obra_ni_archivada_ni_con_la_obra_terminada.
     */
    public function alerta(?Carbon $hoy = null): ?string
    {
        if ($this->tipo === 'material') {
            return $this->alertaDeEntrega($hoy);
        }

        if ($this->tipo !== 'servicio' || $this->estaArchivada() || $this->fecha_fin_real_obra !== null
            || $this->fecha_inicio_obra === null || $this->okPendientes() === []) {
            return null;
        }

        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $inicio = $this->fecha_inicio_obra->copy()->startOfDay();

        return match (true) {
            $inicio->lte($hoy->copy()->addDays(self::ALERTA_ROJO_DIAS)) => 'rojo',
            $inicio->lte($hoy->copy()->addDays(self::ALERTA_AMARILLO_DIAS)) => 'amarillo',
            default => null,
        };
    }

    /**
     * La alerta de una OC de materiales: compara la fecha de entrega con hoy. 'amarillo' a 10 días o menos; 'rojo' a 3 días
     * o menos (o ya vencida). Alerta hasta que la OC se archive, sin mirar el estado de seguimiento (la última parte de la entrega
     * puede depender de BAESA y tiene que seguir a la vista), salvo «Se dio de baja». Sin fecha de entrega no alerta.
     * Cubierto por: la_alerta_de_materiales_pasa_a_amarillo_y_a_rojo_segun_los_dias_a_la_fecha_de_entrega y
     * la_alerta_de_materiales_se_apaga_solo_archivada_dada_de_baja_o_sin_fecha.
     */
    private function alertaDeEntrega(?Carbon $hoy = null): ?string
    {
        if ($this->estaArchivada() || $this->estado_seguimiento === 'se_dio_de_baja' || $this->fecha_entrega === null) {
            return null;
        }

        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $entrega = $this->fecha_entrega->copy()->startOfDay();

        return match (true) {
            $entrega->lte($hoy->copy()->addDays(self::ALERTA_ENTREGA_ROJO_DIAS)) => 'rojo',
            $entrega->lte($hoy->copy()->addDays(self::ALERTA_ENTREGA_AMARILLO_DIAS)) => 'amarillo',
            default => null,
        };
    }

    /**
     * Lo mismo que scopeOrdenadasPorUrgencia pero para materiales: rojo, amarillo y el resto según la fecha de entrega; dentro
     * de cada grupo, por fecha de entrega (las sin fecha, al final). Repite en SQL la regla de alertaDeEntrega().
     * Cubierto por: el_orden_por_urgencia_de_entrega_en_la_base_coincide_con_la_alerta.
     */
    public function scopeOrdenadasPorUrgenciaDeEntrega(Builder $query, ?Carbon $hoy = null): Builder
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();

        $enCurso = "tipo = 'material' AND estado = 'activa' AND fecha_entrega IS NOT NULL AND (estado_seguimiento IS NULL OR estado_seguimiento <> 'se_dio_de_baja')";

        return $query
            ->orderByRaw(
                "CASE WHEN $enCurso AND fecha_entrega <= ? THEN 0 WHEN $enCurso AND fecha_entrega <= ? THEN 1 ELSE 2 END",
                [$hoy->copy()->addDays(self::ALERTA_ENTREGA_ROJO_DIAS)->toDateString(), $hoy->copy()->addDays(self::ALERTA_ENTREGA_AMARILLO_DIAS)->toDateString()],
            )
            ->orderByRaw('fecha_entrega IS NULL')
            ->orderBy('fecha_entrega')
            ->orderByDesc('id');
    }

    /**
     * Ordena primero las OC con alerta roja, después las amarillas y al final el resto; dentro de cada grupo, por inicio de obra
     * (las sin fecha de inicio, al final). Repite en SQL la regla de alerta() para poder paginar en la base.
     * Cubierto por: el_orden_por_urgencia_en_la_base_coincide_con_la_alerta.
     */
    public function scopeOrdenadasPorUrgencia(Builder $query, ?Carbon $hoy = null): Builder
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();

        $pendiente = collect(array_keys(self::AREAS_OK))
            ->map(fn (string $area) => "(requiere_ok_$area = 1 AND fecha_ok_$area IS NULL)")
            ->implode(' OR ');
        $enCurso = "tipo = 'servicio' AND estado = 'activa' AND fecha_fin_real_obra IS NULL AND fecha_inicio_obra IS NOT NULL AND ($pendiente)";

        return $query
            ->orderByRaw(
                "CASE WHEN $enCurso AND fecha_inicio_obra <= ? THEN 0 WHEN $enCurso AND fecha_inicio_obra <= ? THEN 1 ELSE 2 END",
                [$hoy->copy()->addDays(self::ALERTA_ROJO_DIAS)->toDateString(), $hoy->copy()->addDays(self::ALERTA_AMARILLO_DIAS)->toDateString()],
            )
            ->orderByRaw('fecha_inicio_obra IS NULL')
            ->orderBy('fecha_inicio_obra')
            ->orderByDesc('id');
    }

    /**
     * Anota un cambio en el historial. El usuario es el logueado; sin sesión (seeder, tinker) queda vacío.
     */
    public function registrarCambio(string $columna, ?string $antes, ?string $despues): void
    {
        $this->historial()->create([
            'user_id' => auth()->id(),
            'columna' => $columna,
            'antes' => $antes,
            'despues' => $despues,
        ]);
    }

    /**
     * Valor tal como se muestra en el historial: fechas dd/mm/aaaa, sí/no, y el proveedor por su razón social.
     */
    private static function valorLegible(string $columna, mixed $valor): ?string
    {
        return match (true) {
            $valor === null => null,
            $valor instanceof Carbon => $valor->format('d/m/Y'),
            is_bool($valor) => $valor ? 'Sí' : 'No',
            $columna === 'proveedor_id' => Proveedor::find($valor)?->razonsocial ?? (string) $valor,
            $columna === 'estado' => ucfirst((string) $valor),
            $columna === 'estado_seguimiento' => self::ESTADOS_SEGUIMIENTO[$valor] ?? (string) $valor,
            $columna === 'traslado_baesa' => self::TRASLADOS_BAESA[$valor] ?? (string) $valor,
            default => (string) $valor,
        };
    }

    /**
     * Área (gerencia) dueña de la OC (base usuarios).
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Limita a las OC del área del usuario y de sus subáreas. Un usuario sin área no ve ninguna.
     * Cubierto por: un_usuario_ve_solo_las_oc_de_su_area_y_subareas.
     */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        $areaIds = $user->area ? [$user->area->id, ...$user->area->descendantIds()] : [];

        return $query->whereIn('area_id', $areaIds);
    }

    /**
     * De los números de OC dados, cuáles están repetidos entre las OC visibles para el usuario (activas y archivadas).
     * Sirve para el aviso «Duplicado»: una sola consulta por pantalla. Los números vacíos nunca cuentan.
     * Cubierto por: el_listado_y_el_detalle_avisan_cuando_el_numero_de_oc_esta_duplicado.
     */
    public static function numerosDuplicados(User $user, iterable $numeros): \Illuminate\Support\Collection
    {
        $numeros = collect($numeros)->filter()->unique()->values();

        if ($numeros->isEmpty()) {
            return collect();
        }

        return static::query()
            ->visiblesPara($user)
            ->whereIn('numero_oc', $numeros)
            ->groupBy('numero_oc')
            ->havingRaw('count(*) > 1')
            ->pluck('numero_oc');
    }

    public function ordenCompraSedes(): HasMany
    {
        return $this->hasMany(OrdenCompraSede::class);
    }

    /**
     * Sedes (centrales) de la OC. Se buscan en la base usuarios con los sede_id de la pivote,
     * sin join entre bases. Cubierto por: la_oc_guarda_y_devuelve_sus_sedes.
     */
    public function sedes(): Collection
    {
        return Sede::whereIn('id', $this->ordenCompraSedes->pluck('sede_id'))->get();
    }

    /**
     * Reemplaza las sedes de la OC por las indicadas. Si cambian (y la OC no es recién creada), deja una sola
     * fila 'sedes' en el historial. Cubierto por: la_oc_guarda_y_devuelve_sus_sedes y
     * cambiar_las_sedes_registra_una_sola_fila_en_el_historial.
     */
    public function asignarSedes(array $sedeIds): void
    {
        $antes = $this->nombresDeSedes();

        $this->ordenCompraSedes()->delete();

        foreach (array_unique($sedeIds) as $sedeId) {
            $this->ordenCompraSedes()->create(['sede_id' => $sedeId]);
        }

        $this->unsetRelation('ordenCompraSedes');

        $despues = $this->nombresDeSedes();

        if (! $this->wasRecentlyCreated && $antes !== $despues) {
            $this->registrarCambio('sedes', $antes ?: null, $despues ?: null);
        }
    }

    private function nombresDeSedes(): string
    {
        return $this->sedes()->pluck('nombre')->sort()->implode(', ');
    }

    /**
     * Usuario que cargó la OC (base usuarios).
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
