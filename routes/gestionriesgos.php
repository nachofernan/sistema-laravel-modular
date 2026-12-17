<?php

use App\Http\Controllers\GestionRiesgos\ActualizacionController;
use App\Http\Controllers\GestionRiesgos\ControlController;
use App\Http\Controllers\GestionRiesgos\InternoController;
use App\Http\Controllers\GestionRiesgos\ObjetivoController;
use App\Http\Controllers\GestionRiesgos\PendienteController;
use App\Http\Controllers\GestionRiesgos\PlanAccionController;
use App\Http\Controllers\GestionRiesgos\ReporteController;
use App\Http\Controllers\GestionRiesgos\ReunionComiteController;
use App\Http\Controllers\GestionRiesgos\RiesgoController;
use App\Http\Controllers\GestionRiesgos\TareaController;
use App\Http\Controllers\GestionRiesgos\VencimientoController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;

// Ya corre dentro del grupo ['auth', 'PasswordExpiryCheck'] de routes/web.php (módulo activo en `modulos`).
// GestionRiesgos/Acceso es el piso (solo lectura); lo que cada uno puede hacer lo deciden las Policies.

Route::prefix('gestionriesgos')->group(function () {
    Route::get('/', function () {
        return redirect()->route('gestionriesgos.panel.index');
    })->name('gestionriesgos');
});

Route::prefix('gestionriesgos')->name('gestionriesgos.')->middleware(['role:GestionRiesgos/Acceso', 'PasswordExpiryCheck'])->group(function () {

    // -------------------------------------------------------------------
    // Panel de situación (mapa de calor, distribución, accesos rápidos)
    // -------------------------------------------------------------------
    Route::view('panel', 'gestionriesgos.panel.index')->name('panel.index');
    Route::get('panel/reporte/{reporte}', [ReporteController::class, 'exportar'])
        ->whereIn('reporte', ['gerencia', 'tipo', 'evolucion', 'planes'])
        ->name('panel.reporte');
    // Manual de usuario: se lee de docs/ para que haya una sola fuente (la que se mantiene al día).
    Route::get('panel/manual', function () {
        $html = Str::markdown(
            File::get(base_path('docs/modulos/gestionriesgos/MANUAL_USUARIO.md')),
            // ids en los títulos sin prefijo, para que anden los links del índice (#6-riesgos)
            ['heading_permalink' => ['id_prefix' => '', 'fragment_prefix' => '', 'apply_id_to_heading' => true, 'insert' => 'none']],
            [new HeadingPermalinkExtension],
        );

        return view('gestionriesgos.panel.manual', compact('html'));
    })->name('panel.manual');

    // -------------------------------------------------------------------
    // Riesgos
    // -------------------------------------------------------------------
    // Sin destroy: la eliminación de un riesgo es una propuesta (D-047).
    Route::resource('riesgos', RiesgoController::class)
        ->parameters(['riesgos' => 'riesgo'])
        ->except('destroy');
    Route::post('riesgos/{riesgo}/eliminacion', [RiesgoController::class, 'proponerEliminacion'])
        ->name('riesgos.eliminacion');
    Route::get('riesgos/{riesgo}/recalcular', [RiesgoController::class, 'recalcular'])
        ->name('riesgos.recalcular');
    Route::post('riesgos/{riesgo}/recalcular', [RiesgoController::class, 'recalcularStore'])
        ->name('riesgos.recalcular.store');
    Route::post('riesgos/{riesgo}/validar', [RiesgoController::class, 'validar'])
        ->name('riesgos.validar');
    Route::post('riesgos/{riesgo}/aprobar', [RiesgoController::class, 'aprobar'])
        ->name('riesgos.aprobar');
    Route::post('riesgos/{riesgo}/rechazar', [RiesgoController::class, 'rechazar'])
        ->name('riesgos.rechazar');
    Route::post('riesgos/{riesgo}/cancelar-envio', [RiesgoController::class, 'cancelarEnvio'])
        ->name('riesgos.cancelar-envio');
    Route::post('riesgos/{riesgo}/actualizaciones', [ActualizacionController::class, 'storeRiesgo'])
        ->name('riesgos.actualizaciones.store');

    // -------------------------------------------------------------------
    // Controles
    // -------------------------------------------------------------------
    Route::resource('controles', ControlController::class)
        ->parameters(['controles' => 'control']);
    Route::post('controles/{control}/eliminacion', [ControlController::class, 'proponerEliminacion'])
        ->name('controles.eliminacion');
    Route::post('controles/{control}/validar', [ControlController::class, 'validar'])
        ->name('controles.validar');
    Route::post('controles/{control}/aprobar', [ControlController::class, 'aprobar'])
        ->name('controles.aprobar');
    Route::post('controles/{control}/rechazar', [ControlController::class, 'rechazar'])
        ->name('controles.rechazar');
    Route::post('controles/{control}/cancelar-envio', [ControlController::class, 'cancelarEnvio'])
        ->name('controles.cancelar-envio');
    Route::get('testeos/{testeo}/adjuntos/{media}', [ControlController::class, 'descargarAdjuntoTesteo'])
        ->name('testeos.adjuntos.download');
    Route::post('controles/{control}/actualizaciones', [ActualizacionController::class, 'storeControl'])
        ->name('controles.actualizaciones.store');

    // -------------------------------------------------------------------
    // Objetivos
    // -------------------------------------------------------------------
    Route::resource('objetivos', ObjetivoController::class)
        ->parameters(['objetivos' => 'objetivo']);
    Route::post('objetivos/{objetivo}/eliminacion', [ObjetivoController::class, 'proponerEliminacion'])
        ->name('objetivos.eliminacion');
    Route::post('objetivos/{objetivo}/validar', [ObjetivoController::class, 'validar'])
        ->name('objetivos.validar');
    Route::post('objetivos/{objetivo}/aprobar', [ObjetivoController::class, 'aprobar'])
        ->name('objetivos.aprobar');
    Route::post('objetivos/{objetivo}/rechazar', [ObjetivoController::class, 'rechazar'])
        ->name('objetivos.rechazar');
    Route::post('objetivos/{objetivo}/cancelar-envio', [ObjetivoController::class, 'cancelarEnvio'])
        ->name('objetivos.cancelar-envio');
    Route::post('objetivos/{objetivo}/actualizaciones', [ActualizacionController::class, 'storeObjetivo'])
        ->name('objetivos.actualizaciones.store');

    // -------------------------------------------------------------------
    // Planes de acción
    // -------------------------------------------------------------------
    Route::resource('planes', PlanAccionController::class)
        ->parameters(['planes' => 'planAccion']);
    Route::post('planes/{planAccion}/eliminacion', [PlanAccionController::class, 'proponerEliminacion'])
        ->name('planes.eliminacion');
    Route::post('planes/{planAccion}/validar', [PlanAccionController::class, 'validar'])
        ->name('planes.validar');
    Route::post('planes/{planAccion}/aprobar', [PlanAccionController::class, 'aprobar'])
        ->name('planes.aprobar');
    Route::post('planes/{planAccion}/rechazar', [PlanAccionController::class, 'rechazar'])
        ->name('planes.rechazar');
    Route::post('planes/{planAccion}/cancelar-envio', [PlanAccionController::class, 'cancelarEnvio'])
        ->name('planes.cancelar-envio');
    Route::post('planes/{planAccion}/actualizaciones', [ActualizacionController::class, 'storePlan'])
        ->name('planes.actualizaciones.store');

    // -------------------------------------------------------------------
    // Tareas
    // -------------------------------------------------------------------
    // Sin index, create ni store: una tarea se crea desde su plan (D-078).
    Route::resource('tareas', TareaController::class)->except(['index', 'create', 'store'])
        ->parameters(['tareas' => 'tarea']);
    Route::post('tareas/{tarea}/eliminacion', [TareaController::class, 'proponerEliminacion'])
        ->name('tareas.eliminacion');
    Route::post('tareas/{tarea}/validar', [TareaController::class, 'validar'])
        ->name('tareas.validar');
    Route::post('tareas/{tarea}/aprobar', [TareaController::class, 'aprobar'])
        ->name('tareas.aprobar');
    Route::post('tareas/{tarea}/rechazar', [TareaController::class, 'rechazar'])
        ->name('tareas.rechazar');
    Route::post('tareas/{tarea}/cancelar-envio', [TareaController::class, 'cancelarEnvio'])
        ->name('tareas.cancelar-envio');
    Route::post('tareas/{tarea}/actualizaciones', [ActualizacionController::class, 'storeTarea'])
        ->name('tareas.actualizaciones.store');

    // -------------------------------------------------------------------
    // Actualizaciones (transiciones de estado)
    // -------------------------------------------------------------------
    Route::post('actualizaciones/{actualizacion}/validar', [ActualizacionController::class, 'validar'])
        ->name('actualizaciones.validar');
    Route::post('actualizaciones/{actualizacion}/aprobar', [ActualizacionController::class, 'aprobar'])
        ->name('actualizaciones.aprobar');
    Route::post('actualizaciones/{actualizacion}/rechazar', [ActualizacionController::class, 'rechazar'])
        ->name('actualizaciones.rechazar');
    Route::get('actualizaciones/{actualizacion}/adjuntos/{media}', [ActualizacionController::class, 'descargarAdjunto'])
        ->name('actualizaciones.adjuntos.download');

    // -------------------------------------------------------------------
    // Reuniones del comité (D-061): ABM y ficha con lo resuelto en cada una;
    // la próxima arma su orden del día desde Pendientes (D-070)
    // -------------------------------------------------------------------
    Route::get('reuniones-comite/{reunion}/orden-del-dia', [ReunionComiteController::class, 'ordenDelDia'])
        ->name('reuniones-comite.orden-del-dia');
    Route::get('reuniones-comite/{reunion}/orden-del-dia.docx', [ReunionComiteController::class, 'ordenDelDiaWord'])
        ->name('reuniones-comite.orden-del-dia-word');
    Route::get('reuniones-comite/{reunion}/documentos/{media}', [ReunionComiteController::class, 'descargarDocumento'])
        ->name('reuniones-comite.documentos.download');
    Route::post('reuniones-comite/{reunion}/realizada', [ReunionComiteController::class, 'marcarRealizada'])
        ->name('reuniones-comite.marcar-realizada');
    Route::delete('reuniones-comite/{reunion}/realizada', [ReunionComiteController::class, 'desmarcarRealizada'])
        ->name('reuniones-comite.desmarcar-realizada');
    Route::resource('reuniones-comite', ReunionComiteController::class)
        ->parameters(['reuniones-comite' => 'reunion']);

    // -------------------------------------------------------------------
    // Pendientes (qué tiene que validar/aprobar el usuario logueado)
    // -------------------------------------------------------------------
    Route::get('pendientes', [PendienteController::class, 'index'])->name('pendientes.index');
    Route::get('pendientes/pdf', [PendienteController::class, 'pdf'])->name('pendientes.pdf');

    // -------------------------------------------------------------------
    // Vencimientos (tareas ordenadas por fecha: vencidas / por vencer)
    // -------------------------------------------------------------------
    Route::get('vencimientos', [VencimientoController::class, 'index'])->name('vencimientos.index');

    // -------------------------------------------------------------------
    // Borrador interno (D-044): panel del área
    // -------------------------------------------------------------------
    Route::get('interno', [InternoController::class, 'index'])->name('interno.index');

    // -------------------------------------------------------------------
    // Revisión de la carga inicial (transitoria, D-024): se apaga con
    // config('gestionriesgos.revision_inicial.activa')
    // -------------------------------------------------------------------
    if (config('gestionriesgos.revision_inicial.activa')) {
        Route::view('revision-inicial', 'gestionriesgos.revision-inicial.index')->name('revision-inicial.index');
    }
});
