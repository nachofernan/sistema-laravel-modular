<?php

namespace App\Livewire\Sistemas;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MiInventario extends Component
{
    public $elementos;

    protected $listeners = ['inventarioActualizado' => 'cargarElementos'];

    public function mount()
    {
        $this->cargarElementos();
    }

    public function cargarElementos()
    {
        $this->elementos = User::find(Auth::id())->elementos();
    }

    public function firmarEntrega($elementoId)
    {
        $elemento = $this->elementos->find($elementoId);

        if (! $elemento ||
            ! $elemento->entregaActual() ||
            $elemento->entregaActual()->user_id !== Auth::id() ||
            $elemento->entregaActual()->fecha_devolucion ||
            $elemento->entregaActual()->fecha_firma) {
            return;
        }

        $elemento->entregaActual()->update([
            'fecha_firma' => now(),
        ]);

        $this->cargarElementos();

        session()->flash('mensaje_verde', 'Entrega firmada correctamente');
    }

    public function render()
    {
        return view('livewire.sistemas.mi-inventario');
    }
}
