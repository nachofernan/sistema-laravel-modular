<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompra;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Tarjeta "Entrega" del detalle de una OC de materiales, con su modal: fecha de entrega, estado de seguimiento, lugar
 * de retiro, peso y dimensiones, horario y contacto de envío/distribución, y quién entrega; si la entrega está a
 * cargo de BAESA, además el traslado y sus dos fechas. Quién entrega (proveedor o BAESA) también se puede cambiar
 * desde la ficha principal (/edit).
 */
class Entrega extends Component
{
    use EditaOrdenCompra;

    private const CAMPOS = [
        'entrega_a_cargo_de', 'fecha_entrega', 'estado_seguimiento', 'lugar_retiro', 'peso_dimensiones',
        'horario_entrega', 'contacto_envio_telefono', 'contacto_envio_email',
    ];

    /** Solo se muestran y se guardan cuando la entrega está a cargo de BAESA. */
    private const CAMPOS_BAESA = ['traslado_baesa', 'fecha_retiro', 'fecha_entrega_central'];

    private const FECHAS = ['fecha_entrega', 'fecha_retiro', 'fecha_entrega_central'];

    public ?string $entrega_a_cargo_de = null;

    public ?string $fecha_entrega = null;

    public ?string $estado_seguimiento = null;

    public ?string $lugar_retiro = null;

    public ?string $peso_dimensiones = null;

    /** Horario y contacto de quien efectivamente entrega/traslada: puede no ser el proveedor registrado. */
    public ?string $horario_entrega = null;

    public ?string $contacto_envio_telefono = null;

    public ?string $contacto_envio_email = null;

    public ?string $traslado_baesa = null;

    public ?string $fecha_retiro = null;

    public ?string $fecha_entrega_central = null;

    protected array $messages = [
        'entrega_a_cargo_de.in' => 'Quién entrega tiene que ser el proveedor o BAESA.',
        'fecha_entrega.date' => 'La fecha de entrega no es válida.',
        'fecha_retiro.date' => 'La fecha de retiro no es válida.',
        'fecha_entrega_central.date' => 'La fecha de entrega en Central no es válida.',
        'estado_seguimiento.in' => 'El estado elegido no es válido.',
        'traslado_baesa.in' => 'El traslado elegido no es válido.',
        'lugar_retiro.max' => 'El lugar de retiro no puede superar los 255 caracteres.',
        'peso_dimensiones.max' => 'El peso y dimensiones no puede superar los 255 caracteres.',
        'horario_entrega.max' => 'El horario no puede superar los 255 caracteres.',
        'contacto_envio_telefono.max' => 'El teléfono no puede superar los 255 caracteres.',
        'contacto_envio_email.max' => 'El mail no puede superar los 255 caracteres.',
    ];

    public function editar(): void
    {
        $this->resetErrorBag();

        foreach ([...self::CAMPOS, ...self::CAMPOS_BAESA] as $campo) {
            $this->$campo = in_array($campo, self::FECHAS, true)
                ? $this->aFechaDeInput($this->oc->$campo)
                : $this->oc->$campo;
        }

        $this->open = true;
    }

    /**
     * Guarda los datos de la entrega, incluido quién entrega. Los de BAESA solo se tocan si la entrega queda a su cargo:
     * si no, quedan como estaban.
     * Cubierto por: el_modal_de_entrega_guarda_y_deja_el_cambio_en_el_historial y
     * el_modal_de_entrega_no_toca_los_datos_de_baesa_si_entrega_el_proveedor.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $this->validate([
            'entrega_a_cargo_de' => ['nullable', 'in:proveedor,baesa'],
            'fecha_entrega' => ['nullable', 'date'],
            'estado_seguimiento' => ['nullable', Rule::in(array_keys(OrdenCompra::ESTADOS_SEGUIMIENTO))],
            'lugar_retiro' => ['nullable', 'string', 'max:255'],
            'peso_dimensiones' => ['nullable', 'string', 'max:255'],
            'horario_entrega' => ['nullable', 'string', 'max:255'],
            'contacto_envio_telefono' => ['nullable', 'string', 'max:255'],
            'contacto_envio_email' => ['nullable', 'string', 'max:255'],
            'traslado_baesa' => ['nullable', Rule::in(array_keys(OrdenCompra::TRASLADOS_BAESA))],
            'fecha_retiro' => ['nullable', 'date'],
            'fecha_entrega_central' => ['nullable', 'date'],
        ]);

        $campos = $this->entrega_a_cargo_de === 'baesa' ? [...self::CAMPOS, ...self::CAMPOS_BAESA] : self::CAMPOS;

        $this->oc->update(collect($campos)->mapWithKeys(fn ($campo) => [$campo => $this->$campo ?: null])->all());

        $this->cerrarYAvisar();
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.entrega');
    }
}
