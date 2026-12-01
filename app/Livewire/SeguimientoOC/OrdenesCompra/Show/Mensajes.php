<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Show;

use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use Livewire\Component;

/**
 * Tarjeta "Mensajes" del detalle: la charla sobre la OC. Escribe cualquiera con acceso al módulo
 * (no hace falta poder editar) y un mensaje enviado no se edita ni se borra.
 */
class Mensajes extends Component
{
    public OrdenCompra $oc;

    public string $mensaje = '';

    protected array $messages = [
        'mensaje.required' => 'Escribí un mensaje antes de enviarlo.',
        'mensaje.max' => 'El mensaje es demasiado largo (máximo 2000 caracteres).',
    ];

    public function mount(OrdenCompra $oc): void
    {
        $this->oc = $this->ordenVisible($oc);
    }

    /**
     * Agrega un mensaje de quien lo escribe a la charla de la OC.
     * Cubierto por: cualquier_usuario_con_acceso_puede_enviar_un_mensaje_y_queda_a_su_nombre.
     */
    public function enviar(): void
    {
        // El @can de la vista no protege al componente: el chequeo va también acá.
        abort_unless(auth()->user()->can('SeguimientoOC/OC/Ver'), 403);
        $this->oc = $this->ordenVisible($this->oc);

        $this->validate(['mensaje' => ['required', 'string', 'max:2000']]);

        $this->oc->mensajes()->create([
            'user_id' => auth()->id(),
            'mensaje' => trim($this->mensaje),
        ]);

        $this->reset('mensaje');
    }

    public function render()
    {
        // Los últimos 50, del más viejo al más nuevo.
        $mensajes = $this->oc->mensajes()->latest('id')->limit(50)->get()->reverse()->values();

        return view('livewire.seguimientooc.ordenes-compra.show.mensajes', [
            'mensajes' => $mensajes,
            'autores' => User::whereIn('id', $mensajes->pluck('user_id'))->get()->keyBy('id'),
        ]);
    }

    /**
     * La OC solo si el usuario la puede ver (su área o subáreas); si no, 404.
     */
    private function ordenVisible(OrdenCompra $oc): OrdenCompra
    {
        return OrdenCompra::visiblesPara(auth()->user())->findOrFail($oc->id);
    }
}
