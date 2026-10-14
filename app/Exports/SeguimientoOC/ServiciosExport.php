<?php

namespace App\Exports\SeguimientoOC;

use App\Models\Proveedores\Proveedor;
use App\Models\SeguimientoOC\OrdenCompra;
use App\Models\User;
use App\Models\Usuarios\Sede;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * Reporte de las OC de servicios que ve el usuario (activas y archivadas), acotado por la fecha de suscripción.
 * Mide la gestión de ingreso a planta: la fecha de cada OK de área y los días que tardó cada una desde el pedido de
 * documentación al proveedor; «Tiempo de gestión» es el mayor de los días de las áreas que ya contestaron.
 * Cubierto por: ExportServiciosTest.
 */
class ServiciosExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithMapping
{
    use Exportable;

    private ?array $proveedores = null;

    private ?array $sedes = null;

    private int $filas = 0;

    public function __construct(
        private User $usuario,
        private ?Carbon $desde = null,
        private ?Carbon $hasta = null,
    ) {}

    public function collection(): Collection
    {
        $ordenes = OrdenCompra::visiblesPara($this->usuario)
            ->where('tipo', 'servicio')
            ->with('ordenCompraSedes')
            ->when($this->desde, fn ($q) => $q->whereDate('fecha_oc_suscripta', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha_oc_suscripta', '<=', $this->hasta))
            ->orderBy('fecha_oc_suscripta')
            ->orderBy('id')
            ->get();

        // Las relaciones con otras bases se resuelven en bloque, sin joins.
        $this->proveedores = Proveedor::whereIn('id', $ordenes->pluck('proveedor_id')->filter())->get()->keyBy('id')->all();
        $this->sedes = Sede::whereIn('id', $ordenes->pluck('ordenCompraSedes')->flatten()->pluck('sede_id'))->get()->keyBy('id')->all();
        $this->filas = $ordenes->count();

        return $ordenes;
    }

    public function headings(): array
    {
        return [
            'CENTRAL',
            'N° OC',
            'PROVEEDOR',
            'FECHA SUSCRIPCION',
            'SERV/MAT',
            'COND. ENTREGA A/cargo de',
            'COMUNICACIÓN AL PROVEEDOR',
            'Respuesta RRHH',
            'Respuesta Seg e Hig',
            'Respuesta MA',
            'Póliza FR o Adj.',
            'OK Legales',
            'Anticipo financiero',
            'OK Tesorería',
            'Tiempo de Gestión',
            'Tiempo Gestión Resp RRHH',
            'Tiempo Gestión Resp SH',
            'Tiempo Gestión Resp MA',
            'Tiempo Gestión Legales',
            'Tiempo Gestión Tesorería',
        ];
    }

    public function map($oc): array
    {
        $central = $oc->ordenCompraSedes
            ->map(fn ($pivote) => $this->sedes[$pivote->sede_id]->nombre ?? null)
            ->filter()
            ->implode(' / ');

        return [
            $central,
            $oc->numero_oc,
            $this->proveedores[$oc->proveedor_id]->razonsocial ?? null,
            $oc->fecha_oc_suscripta?->format('d/m/Y'),
            'SERV',
            ['proveedor' => 'PROVEEDOR', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? null,
            $oc->fecha_pedido_documentacion?->format('d/m/Y'),
            $this->celdaDeOk($oc, 'rrhh'),
            $this->celdaDeOk($oc, 'seh'),
            $this->celdaDeOk($oc, 'ma'),
            ($oc->poliza_adjudicacion || $oc->poliza_reparo) ? 'SI' : 'NO',
            $this->celdaDeOk($oc, 'legales'),
            $oc->anticipo_financiero ? 'SI' : 'NO',
            $this->celdaDeOk($oc, 'tesoreria'),
            $oc->tiempoDeGestion(),
            $this->diasDeOkDado($oc, 'rrhh'),
            $this->diasDeOkDado($oc, 'seh'),
            $this->diasDeOkDado($oc, 'ma'),
            $this->diasDeOkDado($oc, 'legales'),
            $this->diasDeOkDado($oc, 'tesoreria'),
        ];
    }

    /** La fecha del OK; «N/A» si el área no se necesita y nunca contestó; vacío si está pendiente. */
    private function celdaDeOk(OrdenCompra $oc, string $area): ?string
    {
        $fecha = $oc->{"fecha_ok_$area"};

        if ($fecha) {
            return $fecha->format('d/m/Y');
        }

        return $oc->{"requiere_ok_$area"} ? null : 'N/A';
    }

    /** Los días que tardó el área, solo si ya dio el OK (las pendientes quedan vacías). */
    private function diasDeOkDado(OrdenCompra $oc, string $area): ?int
    {
        return $oc->{"fecha_ok_$area"} ? $oc->diasDeOk($area) : null;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $evento) {
                $hoja = $evento->sheet->getDelegate();
                $ultimaFila = $this->filas + 1;

                $hoja->getStyle("A1:T{$ultimaFila}")->applyFromArray([
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => 'thin']],
                ]);
                $hoja->getStyle('A1:T1')->getFont()->setBold(true);
            },
        ];
    }
}
