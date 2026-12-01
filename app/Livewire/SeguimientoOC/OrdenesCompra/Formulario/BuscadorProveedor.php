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

    /** El que estaba elegido antes de tocar «Cambiar»: queda a la vista para saber cuál era y poder volver a él. */
    public ?int $anteriorId = null;

    public string $buscar = '';

    /** Estado «Eliminado» de un proveedor: no se ofrece en la búsqueda (igual que en Anexo Solped). */
    private const ESTADO_EXCLUIDO = 4;

    public function mount(?int $proveedorId = null): void
    {
        $this->exigirPermiso();

        $this->proveedorId = $proveedorId;
    }

    public function elegir(int $proveedorId): void
    {
        $this->exigirPermiso();

        // Se puede elegir lo que ofrece la búsqueda o volver al que estaba antes (aunque hoy esté excluido).
        $elegible = Proveedor::whereKey($proveedorId)
            ->when($proveedorId !== $this->anteriorId, fn ($query) => $query->where('estado_id', '!=', self::ESTADO_EXCLUIDO))
            ->exists();

        abort_unless($elegible, 404);

        $this->proveedorId = $proveedorId;
        $this->buscar = '';
    }

    /**
     * Saca al proveedor elegido para buscar otro, y lo recuerda como «el anterior».
     * Cubierto por: al_cambiar_de_proveedor_queda_a_la_vista_el_anterior_y_se_puede_volver_a_elegir.
     */
    public function quitar(): void
    {
        $this->anteriorId = $this->proveedorId ?? $this->anteriorId;
        $this->proveedorId = null;
        $this->buscar = '';
    }

    public function render()
    {
        $this->exigirPermiso();

        return view('livewire.seguimientooc.ordenes-compra.formulario.buscador-proveedor', [
            'elegido' => $this->proveedorId ? Proveedor::find($this->proveedorId) : null,
            'anterior' => ! $this->proveedorId && $this->anteriorId ? Proveedor::find($this->anteriorId) : null,
            'resultados' => $this->resultados(),
        ]);
    }

    /**
     * Hasta ocho proveedores que coincidan por razón social, nombre de fantasía o CUIT; nada hasta escribir dos letras.
     * Cubierto por: el_buscador_no_ofrece_proveedores_con_el_estado_excluido.
     */
    private function resultados(): Collection
    {
        $buscar = trim($this->buscar);

        if (mb_strlen($buscar) < 2) {
            return collect();
        }

        return Proveedor::query()
            ->where('estado_id', '!=', self::ESTADO_EXCLUIDO)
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
