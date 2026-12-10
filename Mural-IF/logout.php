<?php
declare(strict_types=1);

// ==================================================
// 1. ENCERRAMENTO SEGURO DA SESSÃO
// Aceita somente POST com token CSRF, remove os dados e invalida o cookie.
// ==================================================
require_once __DIR__ . '/config/autenticacao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit('Método não permitido.');
}

if (!csrf_valido($_POST['csrf_token'] ?? null)) {
  http_response_code(403);
  exit('A validação de segurança falhou. Atualize a página e tente novamente.');
}

$_SESSION = [];
$parametrosCookie = session_get_cookie_params();
setcookie(session_name(), '', [
  'expires' => time() - 42000,
  'path' => $parametrosCookie['path'],
  'domain' => $parametrosCookie['domain'],
  'secure' => $parametrosCookie['secure'],
  'httponly' => $parametrosCookie['httponly'],
  'samesite' => $parametrosCookie['samesite'] ?? 'Lax',
]);
session_destroy();

header('Location: login.php');
exit;
