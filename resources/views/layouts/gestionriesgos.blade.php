{{--
    Layout del módulo Gestión de Riesgos dentro de plataforma: hereda el layout con sidebar y le suma lo
    propio del módulo (mensajes flash, modales de detalle globales, stack de scripts). Las vistas
    del módulo extienden este layout y llenan la sección 'gestionriesgos'; cada una decide su ancho
    (cabecera <x-page-header> a todo el ancho, fichas en max-w-7xl, formularios en max-w-4xl),
    como el resto de los módulos. La navegación del módulo vive en config/sidebar.php (entrada
    'gestionriesgos').
--}}
@extends('layouts.app-sidebar')

@section('content')
    @if (session('ok'))
        <div class="pb-5">
            <div class="rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm font-medium">
                {{ session('ok') }}
            </div>
        </div>
    @endif
    @if (session('error'))
        <div class="pb-5">
            <div class="rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm font-medium">
                {{ session('error') }}
            </div>
        </div>
    @endif

    @yield('gestionriesgos')

    @livewire('gestion-riesgos.modal.detalle-riesgo')
    @livewire('gestion-riesgos.modal.detalle-control')
    @livewire('gestion-riesgos.modal.detalle-objetivo')
    @livewire('gestion-riesgos.modal.detalle-plan')
    @livewire('gestion-riesgos.modal.detalle-tarea')

    @stack('scripts')
@endsection
