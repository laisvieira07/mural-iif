<?php
declare(strict_types=1);

// ==================================================
// 1. DADOS DE ACESSO AO MYSQL
// Lê as credenciais do ambiente, evitando guardar senhas do banco no código público.
// ==================================================
$servidor = getenv('MURALIF_DB_HOST') ?: '127.0.0.1';
$banco = getenv('MURALIF_DB_NAME') ?: 'muralif';
$usuarioBanco = getenv('MURALIF_DB_USER');
$senhaBanco = getenv('MURALIF_DB_PASSWORD');

if ($usuarioBanco === false || $senhaBanco === false) {
  throw new RuntimeException(
    'Configure MURALIF_DB_USER e MURALIF_DB_PASSWORD no ambiente do servidor.'
  );
}

// ==================================================
// 2. CONEXÃO PDO
// Usa UTF-8, consultas preparadas nativas e exceções explícitas para erros.
// ==================================================
$pdo = new PDO(
  "mysql:host={$servidor};dbname={$banco};charset=utf8mb4",
  $usuarioBanco,
  $senhaBanco,
  [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]
);
