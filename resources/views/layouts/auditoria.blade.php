{{--
    Layout del módulo Auditoría dentro de plataforma: hereda el layout con sidebar y le suma lo
    propio del módulo (mensajes flash, modales de detalle globales, stack de scripts). Las vistas
    del módulo extienden este layout y llenan la sección 'auditoria'; cada una decide su ancho
    (cabecera <x-page-header> a todo el ancho, fichas en max-w-7xl, formularios en max-w-4xl),
    como el resto de los módulos. La navegación del módulo vive en config/sidebar.php (entrada
    'auditoria').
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

    @yield('auditoria')

    @livewire('auditoria.modal.detalle-riesgo')
    @livewire('auditoria.modal.detalle-control')
    @livewire('auditoria.modal.detalle-objetivo')
    @livewire('auditoria.modal.detalle-plan')
    @livewire('auditoria.modal.detalle-tarea')

    @stack('scripts')
@endsection
