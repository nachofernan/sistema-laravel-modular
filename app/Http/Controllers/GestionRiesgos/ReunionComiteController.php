<?php

namespace App\Http\Controllers\GestionRiesgos;

use App\Http\Controllers\Controller;
use App\Models\GestionRiesgos\ReunionComite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * ABM de las reuniones del comité y su ficha con lo resuelto en cada una (D-061). Acceso: ver
 * ReunionComitePolicy (coordinación del comité y admin).
 */
class ReunionComiteController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ReunionComite::class);

        $reuniones = ReunionComite::withCount('actualizaciones')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(20);

        return view('gestionriesgos.reunion-comite.index', compact('reuniones'));
    }

    public function create()
    {
        $this->authorize('create', ReunionComite::class);

        return view('gestionriesgos.reunion-comite.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', ReunionComite::class);

        $reunion = ReunionComite::create($this->validar($request));

        return redirect()->route('gestionriesgos.reuniones-comite.show', $reunion)->with('ok', 'Reunión de comité creada.');
    }

    /**
     * Ficha de la reunión: todo lo que quedó asociado a ella (aprobaciones, cambios y bajas
     * establecidos por el comité, cargas de comité posteriores), agrupado por tipo de elemento.
     */
    public function show(ReunionComite $reunion)
    {
        $this->authorize('view', $reunion);

        $actualizaciones = $reunion->actualizaciones()
            ->with(['actualizable', 'user'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $porTipo = $actualizaciones->groupBy('actualizable_type');

        return view('gestionriesgos.reunion-comite.show', compact('reunion', 'porTipo'));
    }

    public function edit(ReunionComite $reunion)
    {
        $this->authorize('update', $reunion);

        return view('gestionriesgos.reunion-comite.edit', compact('reunion'));
    }

    public function update(Request $request, ReunionComite $reunion)
    {
        $this->authorize('update', $reunion);

        $reunion->update($this->validar($request, $reunion));

        return redirect()->route('gestionriesgos.reuniones-comite.show', $reunion)->with('ok', 'Reunión de comité actualizada.');
    }

    public function destroy(ReunionComite $reunion)
    {
        $this->authorize('delete', $reunion);

        $reunion->delete();

        return redirect()->route('gestionriesgos.reuniones-comite.index')->with('ok', 'Reunión de comité eliminada.');
    }

    private function validar(Request $request, ?ReunionComite $reunion = null): array
    {
        return $request->validate([
            'numero' => ['required', 'string', 'max:20', Rule::unique('gestionriesgos.reuniones_comite', 'numero')->ignore($reunion)],
            'fecha' => 'required|date|before_or_equal:today',
        ], [
            'numero.required' => 'Ingresá el número de la reunión.',
            'numero.max' => 'El número no puede superar 20 caracteres.',
            'numero.unique' => 'Ya hay una reunión de comité con ese número.',
            'fecha.required' => 'Ingresá la fecha de la reunión.',
            'fecha.date' => 'La fecha no es válida.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
        ]);
    }
}
