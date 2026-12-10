<?php

// Origens autorizadas, separadas por vírgula.
$origensPermitidas = array_filter(
    array_map(
        'trim',
        explode(',', getenv('FRONTEND_ORIGINS') ?: '')
    )
);

$origemRecebida = $_SERVER['HTTP_ORIGIN'] ?? '';

// Autoriza somente as origens cadastradas no Render.
if (
    $origemRecebida !== '' &&
    in_array($origemRecebida, $origensPermitidas, true)
) {
    header('Access-Control-Allow-Origin: ' . $origemRecebida);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Accept, Content-Type');
header('Access-Control-Max-Age: 86400');

// Responde às requisições de preflight antes de acessar o banco.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
