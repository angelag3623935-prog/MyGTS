<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/database.php';

function jsonOutput(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Cambiamos el $status por defecto a 200 para que JS lea el JSON sin colapsar la petición HTTP
function jsonError(string $mensaje, int $status = 200): void
{
    jsonOutput(['status' => 'error', 'mensaje' => $mensaje], $status);
}