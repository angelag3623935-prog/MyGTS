<?php

/* ESTO Abre y entrega una conexion PDO hacia MySQL, usando las credenciales guardadas en el .env. */

require_once __DIR__ . '/env.php';

// Cargar las variables del archivo .env
cargarEnv(__DIR__ . '/../.env');

class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private string $charset;

    public function __construct()
    {
        $this->host     = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $this->dbName   = $_ENV['DB_NAME'] ?? 'ExpoCarrera';
        $this->username = $_ENV['DB_USER'] ?? 'root';
        $this->password = $_ENV['DB_PASS'] ?? '';
        $this->charset  = $_ENV['DB_CHARSET'] ?? 'utf8mb4';
    }

    public function conectar(): PDO
    {
        $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset={$this->charset}";

        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            return new PDO($dsn, $this->username, $this->password, $opciones);
        } catch (PDOException $error) {
            error_log('Error de conexión a la base de datos: ' . $error->getMessage());

            // Devolver un JSON válido en lugar de texto plano con die()
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'message' => 'Error de conexión MySQL: ' . $error->getMessage()
            ]);
            exit;
        }
    }
}