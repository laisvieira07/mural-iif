<?php
declare(strict_types=1);

// ==================================================
// 1. PROTEÇÃO DO ENDPOINT
// Cada operação exige uma sessão autenticada; alterações também exigem token CSRF.
// ==================================================
require_once __DIR__ . '/../config/autenticacao.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

// ==================================================
// 2. FUNÇÕES DA API
// Centraliza respostas JSON, leitura de dados e validação das tarefas.
// ==================================================

/** Envia uma resposta JSON com o código HTTP adequado e encerra a requisição. */
function responder_json(array $dados, int $codigo = 200): void
{
  http_response_code($codigo);
  echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

/** Lê o corpo JSON enviado pelo JavaScript e rejeita conteúdos malformados. */
function ler_json(): array
{
  $dados = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
  if (!is_array($dados)) {
    throw new JsonException('O corpo da requisição deve ser um objeto JSON.');
  }

  return $dados;
}

/** Confere se os textos da tarefa estão preenchidos e dentro dos limites do formulário. */
function validar_tarefa(array $dados): array
{
  $campos = [
    'title' => ['Título', 70],
    'description' => ['Descrição', 260],
    'owner' => ['Responsável', 50],
  ];
  $resultado = [];

  foreach ($campos as $campo => [$rotulo, $limite]) {
    $valor = isset($dados[$campo]) && is_string($dados[$campo])
      ? trim($dados[$campo])
      : '';
    if ($valor === '' || mb_strlen($valor, 'UTF-8') > $limite) {
      throw new InvalidArgumentException(
        "{$rotulo} é obrigatório e deve ter no máximo {$limite} caracteres."
      );
    }
    $resultado[$campo] = $valor;
  }

  return $resultado;
}

/** Confirma a existência de uma tarefa antes de atualizá-la ou removê-la. */
function tarefa_existe(PDO $pdo, int $id): bool
{
  $consulta = $pdo->prepare('SELECT id FROM tarefas WHERE id = :id');
  $consulta->execute(['id' => $id]);
  return $consulta->fetch() !== false;
}

/** Lê e valida o identificador enviado nas operações sobre uma tarefa existente. */
function id_tarefa(array $dados): int
{
  $id = filter_var($dados['id'] ?? null, FILTER_VALIDATE_INT);
  if ($id === false || $id < 1) {
    throw new InvalidArgumentException('Identificador de tarefa inválido.');
  }

  return $id;
}

// ==================================================
// 3. AUTENTICAÇÃO E TOKEN CSRF
// A listagem é somente leitura; todas as demais ações precisam ser POST autenticado.
// ==================================================
if (!isset($_SESSION['usuario']['id'])) {
  responder_json(['erro' => 'Sua sessão expirou. Entre novamente.'], 401);
}

$acao = $_GET['acao'] ?? '';
$metodoEsperado = $acao === 'listar' ? 'GET' : 'POST';
if ($_SERVER['REQUEST_METHOD'] !== $metodoEsperado) {
  responder_json(['erro' => 'Método não permitido.'], 405);
}

if ($metodoEsperado === 'POST'
  && !csrf_valido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
  responder_json(['erro' => 'A validação de segurança falhou. Atualize a página e tente novamente.'], 403);
}

// ==================================================
// 4. OPERAÇÕES DO QUADRO COMPARTILHADO
// Consultas preparadas mantêm o quadro único e associam cada registro ao seu criador.
// ==================================================
try {
  // Abre a conexão somente depois de confirmar a sessão e a validação CSRF.
  require_once __DIR__ . '/../config/conexao.php';

  switch ($acao) {
    case 'listar':
      // Consulta tarefas de todos os integrantes e inclui o nome de quem as publicou.
      $consulta = $pdo->query(
        'SELECT t.id, t.titulo AS title, t.descricao AS description,
                t.responsavel AS owner, t.status, t.criado_por,
                u.nome AS creator_name, t.data_criacao, t.data_atualizacao
         FROM tarefas t
         INNER JOIN usuarios u ON u.id = t.criado_por
         ORDER BY t.data_criacao DESC, t.id DESC'
      );
      responder_json(['tarefas' => $consulta->fetchAll()]);

    case 'criar':
      $tarefa = validar_tarefa(ler_json());
      // O autor vem da sessão; assim não é possível falsificar o criador no navegador.
      $inserir = $pdo->prepare(
        'INSERT INTO tarefas (titulo, descricao, responsavel, status, criado_por)
         VALUES (:titulo, :descricao, :responsavel, :status, :criado_por)'
      );
      $inserir->execute([
        'titulo' => $tarefa['title'],
        'descricao' => $tarefa['description'],
        'responsavel' => $tarefa['owner'],
        'status' => 'pending',
        'criado_por' => (int) $_SESSION['usuario']['id'],
      ]);
      responder_json(['mensagem' => 'Tarefa publicada no mural.'], 201);

    case 'editar':
      $dados = ler_json();
      $id = id_tarefa($dados);
      $tarefa = validar_tarefa($dados);
      if (!tarefa_existe($pdo, $id)) {
        responder_json(['erro' => 'A tarefa não foi encontrada.'], 404);
      }
      // Atualiza os campos do mesmo registro, mantendo criador e status.
      $atualizar = $pdo->prepare(
        'UPDATE tarefas
         SET titulo = :titulo, descricao = :descricao, responsavel = :responsavel
         WHERE id = :id'
      );
      $atualizar->execute([
        'titulo' => $tarefa['title'],
        'descricao' => $tarefa['description'],
        'responsavel' => $tarefa['owner'],
        'id' => $id,
      ]);
      responder_json(['mensagem' => 'Tarefa atualizada.']);

    case 'status':
      $dados = ler_json();
      $id = id_tarefa($dados);
      $status = $dados['status'] ?? '';
      if (!in_array($status, ['pending', 'completed'], true)) {
        throw new InvalidArgumentException('Status de tarefa inválido.');
      }
      if (!tarefa_existe($pdo, $id)) {
        responder_json(['erro' => 'A tarefa não foi encontrada.'], 404);
      }
      // Permite que qualquer integrante autenticado conclua ou reabra a tarefa da equipe.
      $atualizar = $pdo->prepare('UPDATE tarefas SET status = :status WHERE id = :id');
      $atualizar->execute(['status' => $status, 'id' => $id]);
      responder_json(['mensagem' => 'Status atualizado.']);

    case 'excluir':
      $id = id_tarefa(ler_json());
      $excluir = $pdo->prepare('DELETE FROM tarefas WHERE id = :id');
      $excluir->execute(['id' => $id]);
      if ($excluir->rowCount() === 0) {
        responder_json(['erro' => 'A tarefa não foi encontrada.'], 404);
      }
      responder_json(['mensagem' => 'Tarefa excluída.']);

    default:
      responder_json(['erro' => 'Operação não encontrada.'], 404);
  }
} catch (JsonException $erro) {
  responder_json(['erro' => 'Os dados enviados não estão em um formato válido.'], 400);
} catch (InvalidArgumentException $erro) {
  responder_json(['erro' => $erro->getMessage()], 422);
} catch (PDOException $erro) {
  // Registra detalhes apenas no log do servidor, nunca na resposta enviada ao navegador.
  error_log('MuralIF: falha na operação do banco de dados: ' . $erro->getMessage());
  responder_json(['erro' => 'Não foi possível salvar os dados agora. Tente novamente.'], 500);
} catch (RuntimeException $erro) {
  // Falhas de configuração do ambiente também são registradas sem expor credenciais.
  error_log('MuralIF: configuração do banco de dados incompleta.');
  responder_json(['erro' => 'O serviço de dados não está configurado corretamente.'], 500);
}
