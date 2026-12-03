<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controllers\HasMiddleware;

abstract class Controller implements HasMiddleware
{
    // $this->authorize() en los controladores que autorizan por Policy (módulo Gestión de Riesgos).
    use AuthorizesRequests;

    public static function middleware() {}
}
