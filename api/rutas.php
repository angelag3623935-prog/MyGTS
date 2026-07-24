<?php

/*
 * GET /api/rutas.php
 * Devuelve la lista de rutas guardadas en la base de datos.
 */

require_once __DIR__ . '/../config/init.php';

try {
    $db = (new Database())->conectar();

    // Consulta a la tabla correcta: rutas_guardadas
    $stmt = $db->query("
        SELECT r.id, r.usuario_id, r.origen, r.destino, r.modo, r.ruta_json, r.fecha, u.nombre AS usuario_nombre
        FROM rutas_guardadas r
        LEFT JOIN usuarios u ON r.usuario_id = u.id
        ORDER BY r.fecha DESC
    ");

    $rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Decodificar el JSON guardado en cada ruta
    foreach ($rutas as &$ruta) {
        if (!empty($ruta['ruta_json'])) {
            $ruta['ruta_json'] = json_decode($ruta['ruta_json'], true);
        }
    }

    jsonOutput([
        'status' => 'ok',
        'data'   => $rutas,
    ]);

} catch (PDOException $e) {
    error_log('rutas: ' . $e->getMessage());
    jsonError('Error al consultar las rutas: ' . $e->getMessage());
}