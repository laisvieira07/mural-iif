<?php
declare(strict_types=1);

// ==================================================
// 1. PREPARAÇÃO DA TELA DE LOGIN
// Abre uma sessão segura e envia integrantes já autenticados ao quadro.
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
$matricula = '';

// ==================================================
// 2. AUTENTICAÇÃO DO INTEGRANTE
// Busca a matrícula com consulta preparada e compara a senha com password_verify().
// ==================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $matricula = isset($_POST['matricula']) && is_string($_POST['matricula'])
    ? trim($_POST['matricula'])
    : '';
  $senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';

  if (!csrf_valido($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $erro = 'A validação de segurança falhou. Atualize a página e tente novamente.';
  } elseif (!preg_match('/^\d{14}$/', $matricula) || $senha === '') {
    $erro = 'Matrícula ou senha inválida.';
  } else {
    $consulta = $pdo->prepare(
      'SELECT id, nome, matricula, senha FROM usuarios WHERE matricula = :matricula'
    );
    $consulta->execute(['matricula' => $matricula]);
    $usuario = $consulta->fetch();

    // A mesma resposta é usada para matrícula inexistente e senha incorreta.
    if (!$usuario || !password_verify($senha, $usuario['senha'])) {
      $erro = 'Matrícula ou senha inválida.';
    } else {
      // Troca o identificador para impedir que uma sessão antiga seja reutilizada.
      session_regenerate_id(true);
      $_SESSION['usuario'] = [
        'id' => (int) $usuario['id'],
        'nome' => $usuario['nome'],
        'matricula' => $usuario['matricula'],
      ];
      unset($_SESSION['csrf_token']);
      token_csrf();
      header('Location: index.php');
      exit;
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
  <title>Login | MuralIF</title>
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
      <span class="modal-kicker">SEU ESPAÇO DE ORGANIZAÇÃO</span>
      <h1>Acessar o MuralIF</h1>
      <p>Entre para acompanhar as tarefas da equipe.</p>
    </div>
    <?php if (($_GET['cadastro'] ?? '') === 'ok'): ?>
      <p class="auth-message success" role="status">Conta criada com sucesso. Agora você já pode entrar.</p>
    <?php endif; ?>
    <?php if ($erro !== ''): ?>
      <p class="auth-message error" role="alert"><?= h($erro) ?></p>
    <?php endif; ?>
    <form method="post" action="login.php" class="auth-form">
      <input type="hidden" name="csrf_token" value="<?= h(token_csrf()) ?>">
      <label class="form-field">Matrícula do IF <span>*</span>
        <input name="matricula" inputmode="numeric" pattern="[0-9]{14}" maxlength="14" autocomplete="username" value="<?= h($matricula) ?>" placeholder="Sua matrícula de 14 números" required>
      </label>
      <label class="form-field">Senha <span>*</span>
        <input type="password" name="senha" autocomplete="current-password" placeholder="Sua senha" required>
      </label>
      <button type="submit" class="primary-btn auth-submit">Entrar <span>→</span></button>
    </form>
    <p class="auth-switch">Ainda não tem uma conta? <a href="cadastro.php">Criar cadastro</a></p>
  </main>
</body>
</html>
