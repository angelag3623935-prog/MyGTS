<?php

/*  El usuario/contraseña de la base de datos NO queda visible en el codigo que se sube al repositorio (no debo de recalcarlo pero por si la mosca). Cada integrante (o cada servidor: local, hosting final) puede tener SU PROPIO .env con sus propias credenciales, sin tocar ni una línea de PHP.  */

/*  Para que quede claro, dejando el aviso. El env seria como la clave local de la maquina para permitir el acceso a las funciones  */
function cargarEnv(string $rutaArchivo): void
{
    if (!file_exists($rutaArchivo)) {
        throw new RuntimeException(
            "No se encontró el archivo .env en: {$rutaArchivo}. " .
            "Copia .env.example como .env y coloca tus propias credenciales."
        );
    }

    $lineas = file($rutaArchivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lineas as $linea) {
        $linea = trim($linea);

        // Soportar formato export KEY=val
        if (str_starts_with($linea, 'export ')) {
            $linea = substr($linea, 7);
        }

        // Ignorar lineas vacias y comentarios (empiezan con #)
        if ($linea === '' || strpos($linea, '#') === 0) {
            continue;
        }

        // Ignorar lineas mal formadas que no tengan un "="
        if (strpos($linea, '=') === false) {
            continue;
        }

        [$clave, $valor] = explode('=', $linea, 2);
        $clave = trim($clave);
        $valor = trim($valor);

        // Recortar comentarios inline (ej: DB_HOST=localhost # mi server)
        if (($pos = strpos($valor, '#')) !== false) {
            $valor = substr($valor, 0, $pos);
        }
        $valor = trim($valor);

        // Quitar comillas si las traen, ej: DB_USER="root"
        $valor = trim($valor, "\"'");

        // Guardar la variable para poder leerla luego con getenv('CLAVE')
        putenv("{$clave}={$valor}");
        $_ENV[$clave] = $valor;
    }
}
