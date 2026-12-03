<?php

namespace App\Models\GestionRiesgos;

// Alias de compatibilidad — usar Estado directamente en código nuevo.
class EstadoRiesgo extends Estado
{
    protected $connection = 'gestionriesgos';
}
