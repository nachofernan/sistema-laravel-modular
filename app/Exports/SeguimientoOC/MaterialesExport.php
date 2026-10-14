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
 * Reporte de las OC de materiales que ve el usuario (activas y archivadas), acotado por la fecha de suscripción.
 * Las columnas de retiro y entrega en Central se pintan según quién entrega: amarillo si es BAESA, negro si es el proveedor.
 * Cubierto por: ExportMaterialesTest.
 */
class MaterialesExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithMapping
{
    use Exportable;

    private ?array $proveedores = null;

    private ?array $sedes = null;

    private array $entregasPorFila = [];

    public function __construct(
        private User $usuario,
        private ?Carbon $desde = null,
        private ?Carbon $hasta = null,
    ) {}

    public function collection(): Collection
    {
        $ordenes = OrdenCompra::visiblesPara($this->usuario)
            ->where('tipo', 'material')
            ->with('ordenCompraSedes')
            ->when($this->desde, fn ($q) => $q->whereDate('fecha_oc_suscripta', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha_oc_suscripta', '<=', $this->hasta))
            ->orderBy('fecha_oc_suscripta')
            ->orderBy('id')
            ->get();

        // Las relaciones con otras bases se resuelven en bloque, sin joins.
        $this->proveedores = Proveedor::whereIn('id', $ordenes->pluck('proveedor_id')->filter())->get()->keyBy('id')->all();
        $this->sedes = Sede::whereIn('id', $ordenes->pluck('ordenCompraSedes')->flatten()->pluck('sede_id'))->get()->keyBy('id')->all();

        // Fila 1 es el encabezado: los datos arrancan en la 2.
        $this->entregasPorFila = $ordenes->values()->map(fn ($oc) => $oc->entrega_a_cargo_de)->all();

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
            'FECHA RETIRO',
            'FECHA ENTREGA CENTRAL',
            'TIEMPO DE GESTION',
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
            'MAT',
            ['proveedor' => 'PROVEEDOR', 'baesa' => 'BAESA'][$oc->entrega_a_cargo_de] ?? null,
            $oc->fecha_retiro?->format('d/m/Y'),
            $oc->fecha_entrega_central?->format('d/m/Y'),
            $oc->diasDeTraslado(),
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $evento) {
                $hoja = $evento->sheet->getDelegate();
                $ultimaFila = count($this->entregasPorFila) + 1;

                $hoja->getStyle("A1:I{$ultimaFila}")->applyFromArray([
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => 'thin']],
                ]);
                $hoja->getStyle('A1:I1')->getFont()->setBold(true);

                foreach ($this->entregasPorFila as $indice => $entrega) {
                    $color = ['baesa' => 'FFFF00', 'proveedor' => '000000'][$entrega] ?? null;

                    if ($color) {
                        $hoja->getStyle('G'.($indice + 2).':H'.($indice + 2))->getFill()
                            ->setFillType('solid')
                            ->getStartColor()->setRGB($color);
                    }
                }
            },
        ];
    }
}
