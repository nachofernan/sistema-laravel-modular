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
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * Reporte de traslados: las OC (de servicio o de material) que ve el usuario cuya entrega está a cargo de BAESA y tienen
 * fecha de retiro, acotadas por esa fecha («Salida»). «Llegada» es la entrega en Central. «Valor en Dólares» sale vacía:
 * no hay campo en la OC, se completa a mano directamente en el Excel. El total del período sigue sumando «Valor Carga»
 * tal como está, sin distinguir moneda. Cubierto por: ExportTrasladosTest.
 */
class TrasladosExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithHeadings, WithMapping
{
    use Exportable;

    private ?array $proveedores = null;

    private ?array $sedes = null;

    private int $filas = 0;

    private float $total = 0;

    public function __construct(
        private User $usuario,
        private ?Carbon $desde = null,
        private ?Carbon $hasta = null,
    ) {}

    public function collection(): Collection
    {
        $ordenes = OrdenCompra::visiblesPara($this->usuario)
            ->where('entrega_a_cargo_de', 'baesa')
            ->whereNotNull('fecha_retiro')
            ->with('ordenCompraSedes')
            ->when($this->desde, fn ($q) => $q->whereDate('fecha_retiro', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha_retiro', '<=', $this->hasta))
            ->orderBy('fecha_retiro')
            ->orderBy('id')
            ->get();

        // Las relaciones con otras bases se resuelven en bloque, sin joins.
        $this->proveedores = Proveedor::whereIn('id', $ordenes->pluck('proveedor_id')->filter())->get()->keyBy('id')->all();
        $this->sedes = Sede::whereIn('id', $ordenes->pluck('ordenCompraSedes')->flatten()->pluck('sede_id'))->get()->keyBy('id')->all();
        $this->filas = $ordenes->count();
        $this->total = (float) $ordenes->sum('importe');

        return $ordenes;
    }

    /** La tabla arranca en la fila 4: arriba van el título y una fila de aire. */
    public function startCell(): string
    {
        return 'A4';
    }

    public function headings(): array
    {
        return ['OC', 'Proveedor', 'Salida', 'Llegada', 'Moneda', 'Valor Carga', 'Valor en Dólares', 'Origen', 'Destino', 'Transporte'];
    }

    public function map($oc): array
    {
        $destino = $oc->ordenCompraSedes
            ->map(fn ($pivote) => $this->sedes[$pivote->sede_id]->nombre ?? null)
            ->filter()
            ->implode(' / ');

        return [
            $oc->numero_oc,
            $this->proveedores[$oc->proveedor_id]->razonsocial ?? null,
            $oc->fecha_retiro?->format('d/m/Y'),
            $oc->fecha_entrega_central?->format('d/m/Y'),
            $oc->moneda ?? 'USD',
            (float) $oc->importe,
            null, // Valor en dólares: se completa a mano en el Excel, no hay campo en la OC.
            $oc->lugar_retiro,
            $destino,
            OrdenCompra::TRASLADOS_BAESA[$oc->traslado_baesa] ?? null,
        ];
    }

    /** Título con el período («inicio» si no hay tope inferior, hoy si no hay tope superior). */
    public function titulo(): string
    {
        $desde = $this->desde?->format('d/m/Y') ?? 'inicio';
        $hasta = ($this->hasta ?? now())->format('d/m/Y');

        return "TRASLADOS - {$desde} al {$hasta}";
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $evento) {
                $hoja = $evento->sheet->getDelegate();
                $ultimaFila = $this->filas + 4;
                $filaTotal = $ultimaFila + 1;

                $hoja->setCellValue('A2', $this->titulo());
                $hoja->mergeCells('A2:J2');
                $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(13);
                $hoja->getStyle('A2')->getAlignment()->setHorizontal('center');

                $hoja->getStyle("A4:J{$ultimaFila}")->applyFromArray([
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => 'thin']],
                ]);
                $hoja->getStyle('A4:J4')->getFont()->setBold(true);

                // Total del período: la suma de los importes (USD), debajo de la columna de valor.
                $hoja->setCellValue("D{$filaTotal}", 'Total del período');
                $hoja->setCellValue("E{$filaTotal}", 'USD');
                $hoja->setCellValue("F{$filaTotal}", $this->total);
                $hoja->getStyle("D{$filaTotal}:F{$filaTotal}")->getFont()->setBold(true);
                $hoja->getStyle("D{$filaTotal}")->getAlignment()->setHorizontal('right');
            },
        ];
    }
}
