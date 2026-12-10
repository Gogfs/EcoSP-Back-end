<?php
require_once __DIR__ . '/cors.php';

// Sessão do cidadão (session_start): mantém e-mail, nome e pontos já resgatados
// mesmo que a página seja atualizada. O saldo em si continua vindo do banco.

// Em HTTPS (o Render fica atrás de proxy, por isso o X-Forwarded-Proto) o cookie
// precisa ser SameSite=None + Secure; com Lax o navegador descarta o cookie em
// requisições entre domínios e a sessão "some" no resgate (HTTP 401).
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => $https ? 'None' : 'Lax'
]);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once '../conexao.php';

function resposta_sessao() {
    if (empty($_SESSION['ecosp_email'])) {
        return ['logged' => false];
    }

    return [
        'logged' => true,
        'email' => $_SESSION['ecosp_email'],
        'name' => $_SESSION['ecosp_name'] ?? '',
        'redeemed' => (int) ($_SESSION['ecosp_redeemed'] ?? 0)
    ];
}

$metodo = $_SERVER['REQUEST_METHOD'];

// Consulta a sessão atual
if ($metodo === 'GET') {
    http_response_code(200);
    echo json_encode(resposta_sessao(), JSON_UNESCAPED_UNICODE);
    exit;
}

// Encerra a sessão
if ($metodo === 'DELETE') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();

    http_response_code(200);
    echo json_encode(['logged' => false]);
    exit;
}

if ($metodo !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST, DELETE');
    echo json_encode(['erro' => 'Método HTTP não permitido.']);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);

if (!is_array($dados)) {
    http_response_code(400);
    echo json_encode(['erro' => 'JSON inválido.']);
    exit;
}

// Registra um resgate de recompensa na sessão
if (($dados['action'] ?? '') === 'redeem') {

    // Se o navegador bloqueou o cookie de terceiros, recupera o cidadão pelo
    // e-mail enviado junto com o resgate (o saldo continua conferido no banco)
    $emailResgate = trim($dados['email'] ?? '');
    if (empty($_SESSION['ecosp_email']) && filter_var($emailResgate, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['ecosp_email'] = $emailResgate;
        $_SESSION['ecosp_redeemed'] = 0;
    }

    if (empty($_SESSION['ecosp_email'])) {
        http_response_code(401);
        echo json_encode(['erro' => 'Sessão expirada. Consulte seu e-mail novamente na tela Extrato de Pontos.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pontos = $dados['points'] ?? null;

    if (!is_numeric($pontos) || (int) $pontos <= 0) {
        http_response_code(422);
        echo json_encode(['erro' => 'Quantidade de pontos inválida.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pontos = (int) $pontos;

    // O saldo é conferido no banco para impedir resgate acima do disponível
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(ecopoints_earned), 0) FROM schedules WHERE citizen_email = ?');
    $stmt->execute([$_SESSION['ecosp_email']]);
    $total = (int) $stmt->fetchColumn();
    $resgatado = (int) ($_SESSION['ecosp_redeemed'] ?? 0);

    if ($total - $resgatado < $pontos) {
        http_response_code(422);
        echo json_encode(['erro' => 'Saldo insuficiente para este resgate.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['ecosp_redeemed'] = $resgatado + $pontos;

    http_response_code(200);
    echo json_encode(resposta_sessao(), JSON_UNESCAPED_UNICODE);
    exit;
}

// Registra o cidadão consultado
$email = trim($dados['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['erro' => 'E-mail inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Ao trocar de e-mail, os resgates da sessão anterior não são aproveitados
if (strcasecmp($email, $_SESSION['ecosp_email'] ?? '') !== 0) {
    session_regenerate_id(true);
    $_SESSION['ecosp_redeemed'] = 0;
}

$_SESSION['ecosp_email'] = $email;
$_SESSION['ecosp_name'] = mb_substr(trim($dados['name'] ?? ''), 0, 150);

http_response_code(200);
echo json_encode(resposta_sessao(), JSON_UNESCAPED_UNICODE);
