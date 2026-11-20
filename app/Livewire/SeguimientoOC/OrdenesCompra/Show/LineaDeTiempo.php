<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompraEventoTraslado;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Línea de tiempo del traslado a cargo de BAESA, dentro de la tarjeta Entrega: del retiro a la entrega en Central, con
 * eventos intermedios de texto libre y fecha opcional. Se agregan, editan y borran con permiso de editar la OC, y cada
 * cambio queda en el historial. En el panel de materiales se ve en chico, sin edición.
 */
class LineaDeTiempo extends Component
{
    use EditaOrdenCompra;

    /** El evento que se está editando; null si el modal es para uno nuevo. */
    public ?int $eventoId = null;

    public string $descripcion = '';

    public ?string $fecha = null;

    protected array $messages = [
        'descripcion.required' => 'Escribí qué pasó en el traslado.',
        'descripcion.max' => 'El evento no puede superar los 255 caracteres.',
        'fecha.date' => 'La fecha del evento no es válida.',
        'fecha.after_or_equal' => 'La fecha del evento no puede ser anterior a la fecha de retiro.',
        'fecha.before_or_equal' => 'La fecha del evento no puede ser posterior a la entrega en Central.',
    ];

    #[On('oc-actualizada')]
    public function refrescar(): void
    {
        // Solo vuelve a dibujar: si se cambiaron el retiro o la entrega en Central desde el modal de Entrega.
    }

    public function agregar(): void
    {
        $this->resetErrorBag();
        $this->reset('eventoId', 'descripcion', 'fecha');
        $this->open = true;
    }

    public function editar(int $id): void
    {
        $evento = $this->eventoDeEstaOc($id);

        $this->resetErrorBag();
        $this->eventoId = $evento->id;
        $this->descripcion = $evento->descripcion;
        $this->fecha = $this->aFechaDeInput($evento->fecha);
        $this->open = true;
    }

    /**
     * Crea o actualiza el evento del modal. La fecha es opcional, pero si está va entre el retiro y la entrega en Central
     * (si esas fechas están cargadas).
     * Cubierto por: un_usuario_con_permiso_agrega_edita_y_borra_un_evento_y_queda_en_el_historial y
     * la_fecha_del_evento_no_puede_ser_anterior_al_retiro_ni_posterior_a_la_entrega_en_central.
     */
    public function guardar(): void
    {
        $this->exigirEdicion();

        $reglasFecha = ['nullable', 'date'];
        if ($this->oc->fecha_retiro) {
            $reglasFecha[] = 'after_or_equal:'.$this->oc->fecha_retiro->format('Y-m-d');
        }
        if ($this->oc->fecha_entrega_central) {
            $reglasFecha[] = 'before_or_equal:'.$this->oc->fecha_entrega_central->format('Y-m-d');
        }

        $this->validate([
            'descripcion' => ['required', 'string', 'max:255'],
            'fecha' => $reglasFecha,
        ]);

        $datos = ['descripcion' => trim($this->descripcion), 'fecha' => $this->fecha ?: null];

        if ($this->eventoId === null) {
            $evento = $this->oc->eventosTraslado()->create($datos);
            $this->oc->registrarCambio('evento_traslado', null, $evento->textoDelHistorial());
        } else {
            $evento = $this->eventoDeEstaOc($this->eventoId);
            $antes = $evento->textoDelHistorial();
            $evento->update($datos);

            if ($antes !== $evento->textoDelHistorial()) {
                $this->oc->registrarCambio('evento_traslado', $antes, $evento->textoDelHistorial());
            }
        }

        $this->cerrarYAvisar();
    }

    /**
     * Cubierto por: un_usuario_con_permiso_agrega_edita_y_borra_un_evento_y_queda_en_el_historial.
     */
    public function borrar(int $id): void
    {
        $this->exigirEdicion();

        $evento = $this->eventoDeEstaOc($id);
        $this->oc->registrarCambio('evento_traslado', $evento->textoDelHistorial(), null);
        $evento->delete();

        $this->dispatch('oc-actualizada');
    }

    public function render()
    {
        return view('livewire.seguimientooc.ordenes-compra.show.linea-de-tiempo', [
            'eventos' => $this->oc->load('eventosTraslado')->lineaDeTiempo(),
        ]);
    }

    /**
     * El evento solo si es de esta OC; si no, 404. Cubierto por: no_se_puede_tocar_un_evento_de_otra_oc.
     */
    private function eventoDeEstaOc(int $id): OrdenCompraEventoTraslado
    {
        return $this->oc->eventosTraslado()->findOrFail($id);
    }
}
