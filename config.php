<?php
// Conexão com o MySQL. Os dados vêm das variáveis de ambiente do Azure App Service
// (Configuração > Variáveis de ambiente): DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_SSL=1

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . getenv('DB_HOST')
         . ';port=' . (getenv('DB_PORT') ?: 3306)
         . ';dbname=' . getenv('DB_NAME')
         . ';charset=utf8mb4';

    $opcoes = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    // Azure Database for MySQL exige SSL
    if (getenv('DB_SSL')) {
        $opcoes[PDO::MYSQL_ATTR_SSL_CA] = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
    }

    try {
        $pdo = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASS'), $opcoes);
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        http_response_code(500);
        exit('Não foi possível conectar ao banco de dados. Confira as variáveis de ambiente.');
    }
    return $pdo;
}

function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function brl($valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}
