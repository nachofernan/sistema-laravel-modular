<?php

namespace App\Livewire\SeguimientoOC\OrdenesCompra\Formulario;

use App\Models\Proveedores\Proveedor;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Buscador de proveedor del formulario de alta y edición de una OC. No guarda nada: deja el proveedor elegido en un
 * input oculto (proveedor_id) que viaja con el formulario, y es el controlador el que lo valida y lo guarda.
 */
class BuscadorProveedor extends Component
{
    public ?int $proveedorId = null;

    public string $buscar = '';

    public function mount(?int $proveedorId = null): void
    {
        $this->exigirPermiso();

        $this->proveedorId = $proveedorId;
    }

    public function elegir(int $proveedorId): void
    {
        $this->exigirPermiso();

        abort_unless(Proveedor::whereKey($proveedorId)->exists(), 404);

        $this->proveedorId = $proveedorId;
        $this->buscar = '';
    }

    public function quitar(): void
    {
        $this->proveedorId = null;
        $this->buscar = '';
    }

    public function render()
    {
        $this->exigirPermiso();

        return view('livewire.seguimientooc.ordenes-compra.formulario.buscador-proveedor', [
            'elegido' => $this->proveedorId ? Proveedor::find($this->proveedorId) : null,
            'resultados' => $this->resultados(),
        ]);
    }

    /**
     * Hasta ocho proveedores que coincidan por razón social, nombre de fantasía o CUIT; nada hasta escribir dos letras.
     */
    private function resultados(): Collection
    {
        $buscar = trim($this->buscar);

        if (mb_strlen($buscar) < 2) {
            return collect();
        }

        return Proveedor::query()
            ->where(function ($query) use ($buscar) {
                $query->where('razonsocial', 'like', "%$buscar%")
                    ->orWhere('fantasia', 'like', "%$buscar%")
                    ->orWhere('cuit', 'like', "%$buscar%");
            })
            ->orderBy('razonsocial')
            ->limit(8)
            ->get(['id', 'razonsocial', 'fantasia', 'cuit']);
    }

    /**
     * Solo lo usa quien puede cargar o editar OC (el permiso de la ruta no protege al componente).
     * Cubierto por: el_buscador_de_proveedor_rechaza_a_quien_no_puede_cargar_ni_editar.
     */
    private function exigirPermiso(): void
    {
        abort_unless(auth()->user()->canAny(['SeguimientoOC/OC/Crear', 'SeguimientoOC/OC/Editar']), 403);
    }
}
