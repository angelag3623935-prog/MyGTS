<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

try {
    $db = new Database();
    $conn = $db->conectar();

    // Consulta alineada a las columnas reales de paradas_transporte
    $stmt = $conn->prepare("SELECT id, nombre, latitud, longitud, tipo_transporte FROM paradas_transporte");
    $stmt->execute();
    
    $paradas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Mapeo opcional para adaptar las columnas requeridas por el frontend sin romper MySQL
    $data = array_map(function($p) {
        return [
            'id' => $p['id'],
            'nombre' => $p['nombre'],
            'latitud' => (float)$p['latitud'],
            'longitud' => (float)$p['longitud'],
            'direccion' => 'Tipo: ' . $p['tipo_transporte'], // Adaptado para mostrarse en el panel
            'codigo' => 'ID-' . $p['id']
        ];
    }, $paradas);

    // status 'ok' para que main.js lo procese correctamente
    echo json_encode([
        'status' => 'ok',
        'data' => $data
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'mensaje' => 'Error al consultar la base de datos: ' . $e->getMessage()
    ]);
}