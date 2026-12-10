<?php
declare(strict_types=1);

// ==================================================
// 1. CONFIGURAÇÃO DA SESSÃO
// Mantém cookies protegidos e impede o reaproveitamento de IDs de sessão inválidos.
// ==================================================
if (session_status() !== PHP_SESSION_ACTIVE) {
  ini_set('display_errors', '0');
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}

// ==================================================
// 2. FUNÇÕES DE SEGURANÇA E SESSÃO
// Reúne as verificações usadas nas páginas e na API do quadro.
// ==================================================

/** Escapa texto antes de incluí-lo em um documento HTML. */
function h(string $valor): string
{
  return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Cria e devolve o token CSRF associado à sessão atual. */
function token_csrf(): string
{
  if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }

  return $_SESSION['csrf_token'];
}

/** Compara o token recebido com o da sessão para bloquear envios externos. */
function csrf_valido(mixed $tokenRecebido): bool
{
  return is_string($tokenRecebido)
    && isset($_SESSION['csrf_token'])
    && hash_equals($_SESSION['csrf_token'], $tokenRecebido);
}

/** Redireciona visitantes não autenticados para a tela de login. */
function exigir_autenticacao(): void
{
  if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
  }
}

/** Devolve o usuário autenticado ou encerra a resposta se a sessão expirou. */
function usuario_atual(): array
{
  if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    http_response_code(401);
    exit('Sessão não autenticada.');
  }

  return $_SESSION['usuario'];
}
