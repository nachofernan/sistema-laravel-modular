<?php

/*
 * Bootstrap de PHPUnit. Antes del primer test se fija si las bases *_testing están al día con las
 * migraciones y la base mínima (huella en storage/framework/testing/bases.hash). Si cambió algo, o es
 * la primera vez, las rearma con `tests:preparar-bases`; si no, sigue en el acto.
 *
 * Corre después de que PHPUnit aplicó los <env> de phpunit.xml, así que el proceso hijo hereda los
 * DB_DATABASE_*=..._testing. Igual el comando y TestCase se niegan a tocar una base que no sea *_testing.
 */

use App\Console\Commands\TestsPrepararBases;

require __DIR__.'/../vendor/autoload.php';

$raiz = dirname(__DIR__);
$archivoHuella = $raiz.'/'.TestsPrepararBases::ARCHIVO_HUELLA;
$huellaGuardada = is_file($archivoHuella) ? trim((string) file_get_contents($archivoHuella)) : '';

if ($huellaGuardada !== TestsPrepararBases::huella($raiz)) {
    fwrite(STDOUT, "\n  Las bases *_testing no están al día: rearmándolas (tests:preparar-bases)...\n");

    // artisan, al bootear, ya lee `modulos` (routes/web.php): las bases tienen que existir aunque
    // sea vacías antes de llamarlo. El .env aporta credenciales; los nombres *_testing vienen de
    // phpunit.xml (Dotenv inmutable no los pisa).
    Dotenv\Dotenv::createImmutable($raiz)->safeLoad();
    $bases = array_filter($_ENV, fn ($valor, $clave) => str_starts_with($clave, 'DB_DATABASE'), ARRAY_FILTER_USE_BOTH);
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s', $_ENV['DB_HOST'] ?? '127.0.0.1', $_ENV['DB_PORT'] ?? '3306'),
        $_ENV['DB_USERNAME'] ?? 'root',
        $_ENV['DB_PASSWORD'] ?? '',
    );
    foreach ($bases as $base) {
        if (str_ends_with($base, '_testing') && preg_match('/^[a-z0-9_]+$/', $base)) {
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$base}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    }
    // Andamio para que el boot no falle: el comando tira esta base y la rearma con la migración real.
    $usuarios = $bases['DB_DATABASE_USUARIOS'] ?? '';
    if (str_ends_with($usuarios, '_testing') && preg_match('/^[a-z0-9_]+$/', $usuarios)) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$usuarios}`.`modulos` (nombre varchar(255), estado varchar(20))");
    }
    $pdo = null;

    $proceso = proc_open(
        [PHP_BINARY, $raiz.'/artisan', 'tests:preparar-bases', '--env=testing', '--no-interaction'],
        [1 => STDOUT, 2 => STDERR],
        $tuberias,
        $raiz,
    );
    $codigo = proc_close($proceso);

    if ($codigo !== 0) {
        fwrite(STDERR, "\n  No se pudieron preparar las bases de test (código {$codigo}). ¿Está levantada la MySQL de XAMPP?\n\n");
        exit(1);
    }
}
