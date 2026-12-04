<?php

namespace App\Livewire\GestionRiesgos\Riesgo\Show\Concerns;

use App\Models\GestionRiesgos\Actualizacion;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * Elegir con qué rol se guarda un cambio cuando el usuario es gerente y comité
 * (D-052): sobre algo aprobado de su subárbol, "Enviar como propuesta" (nace
 * en borrador, como la de cualquier responsable primario, D-072) o "Establecer como comité" (nace aprobada,
 * se aplica y guarda N° y fecha del comité). Cuando el cambio igual se va a
 * establecer como comité (comité puro, o doble rol fuera de su subárbol), el
 * mismo modal sólo confirma y pide N° y fecha (D-053). El botón de guardar llama
 * a pedirGuardar(); el modal (gestionriesgos.partials.elegir-rol-modal) llama a
 * guardarComo(), que termina en el guardar() del componente. Requiere `$estadoModelo` y que el componente cargue
 * `$areaModelo` (Actualizacion::areaDe()) al renderizar.
 * Tests: DobleRolGerenteComiteTest.
 */
trait EligeRol
{
    public bool $eligiendoRol = false;

    public bool $comoComite = false;

    public array $comite = ['reunion_id' => null];

    #[Locked]
    public ?int $areaModelo = null;

    /** Si guardar tiene que preguntar con qué rol: doble rol, aprobado y de su subárbol. */
    public function requiereElegirRol(): bool
    {
        return Auth::user()->eligeRolEn($this->estadoModelo, $this->areaModelo);
    }

    /**
     * Si el cambio se establece como comité sin opción de propuesta: algo aprobado
     * que edita quien tiene el rol de comité y no tiene que elegir (D-053).
     */
    public function estableceComoComite(): bool
    {
        return $this->estadoModelo === 'aprobado'
            && Auth::user()->esComite()
            && ! $this->requiereElegirRol();
    }

    /**
     * Lo que llama el botón de guardar: abre el modal si hay que elegir rol o
     * confirmar el comité, y si no guarda directo.
     * Tests: el_comite_confirma_la_reunion_al_editar_lo_aprobado.
     */
    public function pedirGuardar(): void
    {
        if (($this->requiereElegirRol() || $this->estableceComoComite()) && $this->guardaCambiosParaComite()) {
            // Primero el formulario: si algo falla, el error se ve donde se carga y no
            // detrás del modal de rol (D-067).
            if ($this->validarAntesDeGuardar()) {
                $this->abrirElegirRol();
            }

            return;
        }

        $this->guardar();
    }

    /**
     * Lo que guardar() valida antes de registrar, para correrlo antes de preguntar el rol: lanza
     * la ValidationException del formulario o devuelve false si dejó otro error (p. ej. «No hay
     * cambios»). Cada componente lo redefine con el mismo método que usa su guardar().
     * Test: el_formulario_se_valida_antes_de_preguntar_el_rol.
     */
    protected function validarAntesDeGuardar(): bool
    {
        return true;
    }

    /** Si lo que se guarda lleva comité. Lo redefine quien también guarda notas sueltas. */
    protected function guardaCambiosParaComite(): bool
    {
        return true;
    }

    public function abrirElegirRol(): void
    {
        $this->resetErrorBag('comite');
        $this->comite = ['reunion_id' => null];
        $this->eligiendoRol = true;
    }

    public function guardarComo(string $como): void
    {
        $this->comoComite = $como === 'comite' && ($this->requiereElegirRol() || $this->estableceComoComite());
        if ($this->comoComite) {
            $this->validate(Actualizacion::reglasComite(), Actualizacion::mensajesComite());
        }
        $this->eligiendoRol = false;

        try {
            $this->guardar();
        } finally {
            $this->comoComite = false;
        }
    }

    /** Misma regla que Actualizacion::registrarCambioCampos(), para el texto, el botón y el guardado. */
    private function estadoParaActualizacion(): int
    {
        return Actualizacion::estadoInicialParaCambio(Auth::user(), $this->estadoModelo, $this->areaModelo, $this->comoComite);
    }

    /** Lo que se pasa como $comoComite a Actualizacion::registrar*(): null si es una propuesta. */
    private function comiteElegido(): ?array
    {
        return $this->comoComite && Auth::user()->esComite() ? $this->comite : null;
    }

    /** N° y fecha del comité para las actualizaciones que el componente crea a mano. */
    private function columnasComiteElegido(): array
    {
        return Actualizacion::columnasComiteSiAplica($this->estadoParaActualizacion(), $this->comiteElegido());
    }
}
