# 2026-12-02 — Usuarios desde el rol, login al buscador y «Sistemas» en lugar de «dashboard»

## Qué se pidió
Detalles de usabilidad que venían pateándose:
1. Al crear un rol había que entrar usuario por usuario para dárselo. Se quiere elegir los usuarios desde el propio rol.
2. Después del login se caía en el espacio de Sistemas (`/home/dashboard`). Se quiere caer en el buscador de la plataforma.
3. Ese espacio se llamaba «dashboard» (y «Dashboard Personal» en el título). Pasa a llamarse **Sistemas**, como Capacitaciones se llama
   Capacitaciones. Y la pantalla se sentía sobrecargada: mejor orden y aire, sin perder íconos ni color.

## Qué se hizo

1. **Usuarios del rol** — componente Livewire `App\Livewire\Usuarios\Roles\Usuarios`: buscador (nombre, usuario, legajo; 10 resultados)
   para agregar y lista de quienes tienen el rol con «Quitar». Se usa en dos lugares:
   - el modal «Usuarios (N)» de cada rol en el detalle del módulo (`Usuarios\Modulos\Show\RoleUsers`), que antes era una tabla de solo
     lectura. El componente se monta recién al abrir el modal y el conteo del botón se actualiza al agregar/quitar;
   - Editar Rol (desde el listado de roles), rehecho con `x-page-header` y botón a Permisos.
   Ver la lista depende del permiso de la pantalla que lo incluye; agregar y quitar exigen `Usuarios/Roles/Editar` (en la vista y en cada
   acción). Pasan por `User::sincronizarRoles()` con los roles actuales ± este: queda el registro en el historial del usuario y no se tocan
   sus otros roles. El listado de roles muestra la cantidad de usuarios; crear un rol vuelve a su edición si se puede editar roles.
   Tests: `RolUsuariosTest`.
2. **Login** — `config/fortify.php`: `home` pasa de `/home/dashboard` a `/` (el buscador). Si el login vino de una página protegida, Fortify
   sigue llevando a esa página (`intended`).
3. **Sistemas** — ruta `home.sistemas` (`/home/sistemas`), `HomeController::sistemas()`, vista `home/sistemas.blade.php`. `/home/dashboard`
   redirige por nombre de ruta (`redirect()->route('home.sistemas')`, no URL fija, para que respete la subcarpeta de la instalación). Los
   componentes `App\Livewire\Dashboard\*` pasan a `App\Livewire\Sistemas\*` (vistas en `livewire/sistemas/`). Títulos «Dashboard Personal»
   → «Sistemas» y «Capacitaciones» (Mis Capacitaciones conserva su vista tal cual). Se borró
   `App\Livewire\Home\Dashboard\Inventario\FirmarEntrega` y su vista: no se usaba en ningún lado (la firma vive en `MiInventario`).
   Tests: `HomeSistemasTest`.
4. **Rediseño** — misma estructura (nuevo ticket + mi inventario a la izquierda, mis tickets a la derecha). Cada tarjeta tiene cabecera con
   ícono de color (verde ticket nuevo, azul tickets, naranja inventario) y una línea de ayuda, sin gradientes. El inventario pasa de tabla a
   lista con el ícono de la categoría, código, fecha de entrega y estado en una fila. Los tickets son filas con código de color, y de los
   cerrados se ven los últimos 5 con opción de desplegar el resto.
