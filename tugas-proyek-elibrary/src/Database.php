<?php

declare(strict_types=1);

/**
 * Pengelola koneksi PDO untuk Sistem E-Library Kampus (db_elib_D121241001).
 * Menggunakan akun hak akses terkecil (elib_1001) dan prepared statements asli.
 */
class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private string $charset = 'utf8mb4';
    private ?PDO $pdo = null;

    public function __construct()
    {
        $this->host = $this->readEnv('ELIB_DB_HOST', '127.0.0.1');
        $this->dbName = $this->readEnv('ELIB_DB_NAME', 'db_elib_D121241001');
        $this->username = $this->readEnv('ELIB_DB_USER', 'elib_1001');
        $this->password = $this->readEnv('ELIB_DB_PASS', 'ganti_dengan_sandi');
    }

    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                $this->host,
                $this->dbName,
                $this->charset
            );

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            } catch (PDOException $e) {
                error_log('E-Library Database Connection Error: ' . $e->getMessage());
                http_response_code(500);
                exit('Sistem mengalami kegagalan teknis saat menghubungkan basis data.');
            }
        }

        return $this->pdo;
    }

    private function readEnv(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return $value;
    }
}
