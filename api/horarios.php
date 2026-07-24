<?php

/*
 * GET /api/horarios.php?ruta_id=1
 */

require_once __DIR__ . '/../config/init.php';

try {
    $db = (new Database())->conectar();
    $rutaId = trim($_GET['ruta_id'] ?? '');

    if ($rutaId === '') {
        jsonError('El parámetro "ruta_id" es obligatorio.');
    }

    $stmt = $db->prepare("
        SELECT h.dia_semana, h.hora_inicio, h.hora_fin, h.frecuencia_min, h.precio,
               r.nombre AS ruta_nombre
        FROM horarios h
        JOIN rutas r ON r.id = h.ruta_id
        WHERE h.ruta_id = :ruta_id
        ORDER BY FIELD(h.dia_semana, 'lunes','martes','miercoles','jueves','viernes','sabado','domingo'),
                 h.hora_inicio
    ");
    $stmt->bindParam(':ruta_id', $rutaId, PDO::PARAM_INT);
    $stmt->execute();

    jsonOutput([
        'status' => 'ok',
        'data'   => $stmt->fetchAll(),
    ]);
} catch (PDOException $e) {
    error_log('horarios: ' . $e->getMessage());
    jsonError('Error al consultar la base de datos.', 500);
}
