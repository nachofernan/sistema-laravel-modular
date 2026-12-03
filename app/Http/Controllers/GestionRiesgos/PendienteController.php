<?php

namespace App\Http\Controllers\GestionRiesgos;

use App\Http\Controllers\Controller;
use App\Services\GestionRiesgos\PendientesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Pantalla "Pendientes": todo lo que el usuario logueado tiene que validar o
 * aprobar. El armado (qué entra, en qué cola y pestaña, con qué permisos) vive
 * en PendientesService, que comparte con el orden del día de la próxima reunión
 * de comité (D-070).
 */
class PendienteController extends Controller
{
    public function index(Request $request, PendientesService $pendientes)
    {
        $user = $request->user();
        abort_unless($user->esResponsablePrimario() || $user->esComite(), 403);

        return view('gestionriesgos.pendiente.index', $pendientes->paraUsuario($user));
    }

    /**
     * Genera el mismo listado de index() en PDF, para llevar impreso a una
     * reunión. Sin acciones ni interactividad, sólo lectura.
     */
    public function pdf(Request $request, PendientesService $pendientes)
    {
        $user = $request->user();
        abort_unless($user->esResponsablePrimario() || $user->esComite(), 403);

        $pdf = Pdf::loadView('gestionriesgos.pendiente.pdf', ['user' => $user] + $pendientes->paraUsuario($user));

        return $pdf->download('pendientes-'.now()->format('Y-m-d').'.pdf');
    }
}
