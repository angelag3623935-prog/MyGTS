<?php

require_once __DIR__ . '/../config/init.php';

$origen     = trim($_GET['origen'] ?? '');
$destino    = trim($_GET['destino'] ?? '');
$transporte = trim($_GET['transporte'] ?? 'bus');

if ($origen === '' || $destino === '') {
    jsonError('Los parámetros "origen" y "destino" son obligatorios.');
}

try {
    $db = (new Database())->conectar();

    // Buscar rutas que pasen por paradas con nombres similares
    $stmt = $db->prepare("
        SELECT DISTINCT r.id, r.nombre, r.tipo_transporte, r.color_mapa,
                        rp.orden, rp.tiempo_desde_inicio,
                        p.id AS parada_id, p.nombre AS parada_nombre,
                        p.latitud, p.longitud
        FROM rutas r
        JOIN rutas_paradas rp ON rp.ruta_id = r.id
        JOIN paradas p ON p.id = rp.parada_id
        WHERE r.activa = 1
          AND (p.nombre LIKE :destino OR p.direccion LIKE :destino2)
          AND (:transporte = '' OR r.tipo_transporte LIKE :tTransp)
        ORDER BY r.nombre, rp.orden
        LIMIT 30
    ");
    $likeDestino = "%{$destino}%";
    $likeTransp  = "%{$transporte}%";
    $stmt->bindParam(':destino', $likeDestino, PDO::PARAM_STR);
    $stmt->bindParam(':destino2', $likeDestino, PDO::PARAM_STR);
    $stmt->bindParam(':tTransp', $likeTransp, PDO::PARAM_STR);
    $stmt->bindParam(':transporte', $transporte, PDO::PARAM_STR);
    $stmt->execute();
    $rutas = $stmt->fetchAll();

    // Puntos de seguridad cercanos
    $stmtSeg = $db->query("
        SELECT id, latitud, longitud, tipo, descripcion, fuente
        FROM puntos_seguridad
        WHERE activo = 1
        ORDER BY fecha DESC
        LIMIT 5
    ");
    $seguridad = $stmtSeg->fetchAll();

    jsonOutput([
        'status'           => 'ok',
        'origen'           => $origen,
        'destino'          => $destino,
        'transporte'       => $transporte,
        'rutas'            => $rutas,
        'puntos_seguridad' => $seguridad,
    ]);
} catch (PDOException $e) {
    error_log('buscar_ruta: ' . $e->getMessage());
    jsonError('Error al consultar la base de datos.', 500);
}
