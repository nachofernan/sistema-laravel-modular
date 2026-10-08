@if ($pdf)
    <a href="{{ route('seguimientooc.ordenes-compra.ok-archivo', [$oc->id, $clave]) }}" target="_blank"
       class="block mt-1 text-xs text-blue-600 hover:text-blue-800 truncate" title="{{ $pdf->file_name }}">📄 {{ $pdf->file_name }}</a>
@endif
