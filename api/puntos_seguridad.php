<?php

/*
 * GET /api/puntos_seguridad.php
 * GET /api/puntos_seguridad.php?tipo=seguro (filtro opcional)
 *
 * Devuelve todos los puntos de seguridad.
 */

require_once __DIR__ . '/../config/init.php';

try {
    $db = (new Database())->conectar();
    $tipo = trim($_GET['tipo'] ?? '');

    if ($tipo !== '' && !in_array($tipo, ['seguro', 'moderado', 'inseguro'])) {
        jsonError('El filtro "tipo" debe ser "seguro", "moderado" o "inseguro".');
    }

    if ($tipo !== '') {
        $stmt = $db->prepare("
            SELECT id, latitud, longitud, tipo, descripcion, fuente, fecha
            FROM puntos_seguridad
            WHERE tipo = :tipo
            ORDER BY fecha DESC
        ");
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->execute();
    } else {
        $stmt = $db->query("
            SELECT id, latitud, longitud, tipo, descripcion, fuente, fecha
            FROM puntos_seguridad
            ORDER BY fecha DESC
        ");
    }

    $puntos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatear coordenadas como float
    $data = array_map(function($p) {
        return [
            'id'          => (int)$p['id'],
            'latitud'     => (float)$p['latitud'],
            'longitud'    => (float)$p['longitud'],
            'tipo'        => $p['tipo'],
            'descripcion' => $p['descripcion'],
            'fuente'      => $p['fuente'],
            'fecha'       => $p['fecha']
        ];
    }, $puntos);

    jsonOutput([
        'status' => 'ok',
        'data'   => $data,
    ]);
} catch (PDOException $e) {
    error_log('puntos_seguridad: ' . $e->getMessage());
    jsonError('Error en la base de datos: ' . $e->getMessage());
}