
<?php

// Recupera as configurações do banco pelas variáveis de ambiente.
$host = getenv("DB_HOST") ?: "localhost";
$port = getenv("DB_PORT") ?: "3307";
$database = getenv("DB_NAME") ?: "ecosp_db";
$user = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "";

$appEnv = getenv("APP_ENV") ?: "development";
$sslCa = getenv("DB_SSL_CA") ?: "";

// Configurações do PDO.
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

try {

    // Configura TLS quando houver um certificado CA informado.
    if ($sslCa !== "") {

        if (!is_readable($sslCa)) {
            throw new RuntimeException(
                "Arquivo de certificado CA não encontrado ou sem permissão de leitura."
            );
        }

        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;

        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;

    } elseif ($appEnv === "production") {

        // Impede conexão sem configuração TLS em produção.
        throw new RuntimeException(
            "Certificado CA obrigatório em ambiente de produção."
        );
    }

    // Cria a conexão com o banco.
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

    $pdo = new PDO(
        $dsn,
        $user,
        $password,
        $options
    );

} catch (Throwable $e) {

    // Registra o erro detalhado apenas nos logs do servidor.
    error_log("Erro na conexão com o banco: " . $e->getMessage());

    http_response_code(500);

    header("Content-Type: application/json; charset=UTF-8");

    echo json_encode([
        "erro" => "Erro ao conectar com o banco de dados."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}
