<?php
declare(strict_types=1);

// ==================================================
// 1. PREPARAÇÃO DA TELA DE CADASTRO
// Usa a mesma sessão segura das demais páginas e evita exibir o formulário duas vezes.
// ==================================================
require_once __DIR__ . '/config/autenticacao.php';
header('Cache-Control: no-store, private');

try {
  require_once __DIR__ . '/config/conexao.php';
} catch (PDOException | RuntimeException $excecao) {
  error_log('MuralIF: conexão com o banco indisponível: ' . $excecao->getMessage());
  http_response_code(503);
  exit('O serviço de dados está indisponível. Confira a configuração do banco e tente novamente.');
}

if (isset($_SESSION['usuario'])) {
  header('Location: index.php');
  exit;
}

$erro = '';
$nome = '';
$matricula = '';

// ==================================================
// 2. VALIDAÇÃO E CRIAÇÃO DE CONTA
// Confere os campos no servidor e grava somente a senha protegida por hash.
// ==================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = isset($_POST['nome']) && is_string($_POST['nome']) ? trim($_POST['nome']) : '';
  $matricula = isset($_POST['matricula']) && is_string($_POST['matricula'])
    ? trim($_POST['matricula'])
    : '';
  $senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';
  $confirmacao = isset($_POST['confirmacao']) && is_string($_POST['confirmacao'])
    ? $_POST['confirmacao']
    : '';

  if (!csrf_valido($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $erro = 'A validação de segurança falhou. Atualize a página e tente novamente.';
  } elseif (mb_strlen($nome, 'UTF-8') < 2 || mb_strlen($nome, 'UTF-8') > 120) {
    $erro = 'Informe seu nome completo (de 2 a 120 caracteres).';
  } elseif (!preg_match('/^\d{14}$/', $matricula)) {
    $erro = 'A matrícula deve conter exatamente 14 números.';
  } elseif (mb_strlen($senha, 'UTF-8') < 8 || strlen($senha) > 72) {
    $erro = 'A senha deve ter pelo menos 8 caracteres e no máximo 72 bytes.';
  } elseif ($senha !== $confirmacao) {
    $erro = 'A senha e a confirmação precisam ser iguais.';
  } else {
    $consulta = $pdo->prepare('SELECT id FROM usuarios WHERE matricula = :matricula');
    $consulta->execute(['matricula' => $matricula]);

    if ($consulta->fetch()) {
      $erro = 'Esta matrícula já possui uma conta. Faça login ou confira o número informado.';
    } else {
      try {
        // A matrícula é única no banco; a restrição também cobre cadastros simultâneos.
        $inserir = $pdo->prepare(
          'INSERT INTO usuarios (nome, matricula, senha)
           VALUES (:nome, :matricula, :senha)'
        );
        $inserir->execute([
          'nome' => $nome,
          'matricula' => $matricula,
          'senha' => password_hash($senha, PASSWORD_DEFAULT),
        ]);
        header('Location: login.php?cadastro=ok');
        exit;
      } catch (PDOException $excecao) {
        if ($excecao->getCode() === '23000') {
          $erro = 'Esta matrícula já possui uma conta. Faça login ou confira o número informado.';
        } else {
          error_log('MuralIF: falha ao cadastrar usuário: ' . $excecao->getMessage());
          $erro = 'Não foi possível concluir o cadastro agora. Tente novamente.';
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#167447">
  <title>Cadastro | MuralIF</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-screen">
  <main class="auth-card">
    <a class="brand auth-brand" href="login.php" aria-label="MuralIF">
      <span class="brand-mark">M</span>
      <span class="brand-name">Mural<span>IF</span><small>ORGANIZAÇÃO EM UM SÓ LUGAR</small></span>
    </a>
    <div class="auth-heading">
      <span class="modal-kicker">BEM-VINDO À EQUIPE</span>
      <h1>Criar sua conta</h1>
      <p>Cadastre seus dados para acessar o mural compartilhado.</p>
    </div>
    <?php if ($erro !== ''): ?>
      <p class="auth-message error" role="alert"><?= h($erro) ?></p>
    <?php endif; ?>
    <form method="post" action="cadastro.php" class="auth-form">
      <input type="hidden" name="csrf_token" value="<?= h(token_csrf()) ?>">
      <label class="form-field">Nome completo <span>*</span>
        <input name="nome" maxlength="120" autocomplete="name" value="<?= h($nome) ?>" placeholder="Seu nome completo" required>
      </label>
      <label class="form-field">Matrícula do IF <span>*</span>
        <input name="matricula" inputmode="numeric" pattern="[0-9]{14}" maxlength="14" autocomplete="username" value="<?= h($matricula) ?>" placeholder="Ex.: 20251281000067" required>
      </label>
      <label class="form-field">Senha <span>*</span>
        <input type="password" name="senha" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Pelo menos 8 caracteres" required>
      </label>
      <label class="form-field">Confirme a senha <span>*</span>
        <input type="password" name="confirmacao" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Digite a senha novamente" required>
      </label>
      <button type="submit" class="primary-btn auth-submit">Criar conta <span>→</span></button>
    </form>
    <p class="auth-switch">Já tem uma conta? <a href="login.php">Entrar</a></p>
  </main>
</body>
</html>
