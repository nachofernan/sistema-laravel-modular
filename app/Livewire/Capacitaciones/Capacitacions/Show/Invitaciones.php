<?php

namespace App\Livewire\Capacitaciones\Capacitacions\Show;

use App\Helpers\EmailHelper;
use App\Mail\Capacitaciones\InvitacionCapacitacion;
use App\Models\Capacitaciones\Invitacion;
use App\Models\User;
use App\Models\Usuarios\Sede;
use Livewire\Component;

class Invitaciones extends Component
{
    public $capacitacion;

    public $open = false;

    public $selectedUsers = [];

    public $search = '';

    public $sedeId = '';

    public $mensaje = '';

    public function abrir()
    {
        $this->search = '';
        $this->sedeId = '';
        $this->selectedUsers = [];
        $this->open = true;
    }

    public function agregar()
    {
        if (count($this->selectedUsers) > 0) {
            foreach ($this->selectedUsers as $userId) {
                Invitacion::create([
                    'user_id' => $userId,
                    'capacitacion_id' => $this->capacitacion->id,
                    'tipo' => 'presencial',
                ]);
            }
            $this->search = '';
            $this->sedeId = '';
            $this->selectedUsers = [];
            $this->open = false;
        }
    }

    /**
     * Encola el mail de invitación para todos los invitados de la capacitación.
     * No lleva registro de envíos previos: cada clic reenvía a todos.
     * Test: "enviar invitaciones encola un correo por invitado con email"
     */
    public function enviarInvitaciones()
    {
        $this->authorize('Capacitaciones/Capacitaciones/Editar');

        $invitaciones = $this->capacitacion->invitaciones()->with('usuario', 'capacitacion')->get();

        $encolados = 0;
        foreach ($invitaciones as $invitacion) {
            $encolados += $this->encolarInvitacion($invitacion);
        }

        $this->mensaje = "Se encolaron {$encolados} invitaciones.";
    }

    /**
     * Encola el mail de invitación para una sola persona, a demanda.
     * Test: "enviar invitacion individual encola un solo correo"
     */
    public function enviarInvitacion($invitacion_id)
    {
        $this->authorize('Capacitaciones/Capacitaciones/Editar');

        $invitacion = $this->capacitacion->invitaciones()->with('usuario', 'capacitacion')->findOrFail($invitacion_id);

        $this->mensaje = $this->encolarInvitacion($invitacion)
            ? "Invitación encolada para {$invitacion->usuario->realname}."
            : "No se encoló: {$invitacion->usuario->realname} no tiene un email válido.";
    }

    private function encolarInvitacion(Invitacion $invitacion): int
    {
        if (! $invitacion->usuario?->email) {
            return 0;
        }

        return EmailHelper::enviarNotificacion(
            [$invitacion->usuario->email],
            new InvitacionCapacitacion($invitacion),
            'Invitación capacitación: '.$this->capacitacion->nombre
        );
    }

    public function quitar($invitacion_id)
    {
        Invitacion::destroy($invitacion_id);
    }

    public function presente($invitacion_id)
    {
        $invitacion = Invitacion::find($invitacion_id);
        $invitacion->presente ? $invitacion->update(['presente' => '0']) : $invitacion->update(['presente' => '1']);
    }

    /**
     * Marca a todos los invitados de la capacitación como presentes.
     * Test: "marcar todos presentes pone presente a cada invitado"
     */
    public function marcarTodosPresentes()
    {
        $this->authorize('Capacitaciones/Capacitaciones/Editar');

        $this->capacitacion->invitaciones()->update(['presente' => 1]);
        $this->capacitacion->unsetRelation('invitaciones');
    }

    public function cambiarTipo($invitacion_id, $nuevoTipo)
    {
        $invitacion = Invitacion::find($invitacion_id);
        $invitacion->update(['tipo' => $nuevoTipo]);
    }

    public function render()
    {
        $invitados = $this->capacitacion->invitaciones->pluck('user_id');
        $query = User::whereNotIn('id', $invitados)
            ->where('legajo', '>', 0);

        if (trim($this->search) !== '') {
            $texto = trim($this->search);
            $query->where(function ($q) use ($texto) {
                $q->where('legajo', 'like', "%$texto%")
                    ->orWhere('realname', 'like', "%$texto%");
            });
        }

        if (! empty($this->sedeId)) {
            $query->where('sede_id', $this->sedeId);
        }

        $usuarios = $query->orderBy('legajo')->get();
        $sedes = Sede::orderBy('nombre')->get();

        return view('livewire.capacitaciones.capacitacions.show.invitaciones', compact('usuarios', 'sedes'));
    }
}
