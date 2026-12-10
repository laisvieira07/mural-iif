<?php
declare(strict_types=1);

// Confere a sessão antes de entregar o quadro e obtém os dados do integrante autenticado.
require_once __DIR__ . '/config/autenticacao.php';
exigir_autenticacao();
header('Cache-Control: no-store, private');
$usuario = usuario_atual();
$partesNome = preg_split('/\s+/', trim($usuario['nome'])) ?: [];
$iniciais = '';
foreach (array_slice($partesNome, 0, 2) as $parteNome) {
  $iniciais .= mb_strtoupper(mb_substr($parteNome, 0, 1, 'UTF-8'), 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#4935a5">
  <meta name="csrf-token" content="<?= h(token_csrf()) ?>">
  <title>MuralIF | Quadro Digital</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="#" aria-label="MuralIF - início">
        <span class="brand-mark">M</span>
        <span class="brand-name">Mural<span>IF</span><small>ORGANIZAÇÃO EM UM SÓ LUGAR</small></span>
      </a>

      <div class="side-label">MENU PRINCIPAL</div>
      <nav class="side-nav" aria-label="Menu principal">
        <button class="nav-link active" data-view="all"><span class="nav-icon">▦</span> Visão geral</button>
        <button class="nav-link" data-view="pending"><span class="nav-icon">◷</span> Pendentes <span class="nav-count" id="pendingNavCount">0</span></button>
        <button class="nav-link" data-view="completed"><span class="nav-icon">✓</span> Concluídas</button>
      </nav>

      <div class="sidebar-bottom">
        <div class="tip-card">
          <span class="tip-spark">✦</span>
          <strong>Um passo de cada vez!</strong>
          <p>Organize suas tarefas e acompanhe cada conquista.</p>
        </div>
        <div class="profile">
          <div class="avatar"><?= h($iniciais) ?></div>
          <div><strong><?= h($usuario['nome']) ?></strong><small>Mural da equipe</small></div>
          <form action="logout.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(token_csrf()) ?>">
            <button class="profile-dots" type="submit" aria-label="Sair da conta" title="Sair">•••</button>
          </form>
        </div>
      </div>
    </aside>

    <main class="main-content">
      <header class="topbar">
        <button class="mobile-menu" id="mobileMenu" aria-label="Abrir menu">☰</button>
        <div class="breadcrumb">Espaço de trabalho <span>/</span> <strong id="breadcrumbTitle">Visão geral</strong></div>
        <div class="topbar-right">
          <span class="today-label" id="todayLabel"></span>
          <div class="top-avatar" title="<?= h($usuario['nome']) ?>"><?= h($iniciais) ?></div>
        </div>
      </header>

      <section class="page">
        <div class="welcome-row">
          <div>
            <div class="eyebrow"><span class="eyebrow-dot"></span> SEU ESPAÇO DE ORGANIZAÇÃO</div>
            <h1 id="pageTitle">Bom dia! <span class="wave">✦</span></h1>
            <p class="subtitle">Acompanhe os recados e mantenha tudo em ordem.</p>
          </div>
          <button class="primary-btn" id="openModal"><span>＋</span> Nova tarefa</button>
        </div>

        <section class="stats-grid" aria-label="Resumo das tarefas">
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon purple">▦</span><span class="stat-caption">TOTAL DE TAREFAS</span></div>
            <div class="stat-number" id="totalCount">0</div>
            <div class="stat-foot">Registros no mural</div>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon orange">◷</span><span class="stat-caption">PENDENTES</span></div>
            <div class="stat-number" id="pendingCount">0</div>
            <div class="stat-foot">Precisam de atenção</div>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span class="stat-icon green">✓</span><span class="stat-caption">CONCLUÍDAS</span></div>
            <div class="stat-number" id="completedCount">0</div>
            <div class="stat-foot">Tarefas finalizadas</div>
          </article>
        </section>

        <section class="board-section">
          <div class="board-heading">
            <div>
              <h2 id="boardTitle">Mural de tarefas</h2>
              <p id="boardSubtitle">Veja tudo o que está acontecendo na equipe.</p>
            </div>
            <label class="search-box">
              <span>⌕</span>
              <input type="search" id="searchInput" placeholder="Buscar tarefa..." aria-label="Buscar tarefa">
            </label>
          </div>

          <div class="filter-row">
            <div class="filter-tabs" role="group" aria-label="Filtrar tarefas">
              <button class="filter-tab active" data-filter="all">Todas <span id="allTabCount">0</span></button>
              <button class="filter-tab" data-filter="pending">Pendentes <span id="pendingTabCount">0</span></button>
              <button class="filter-tab" data-filter="completed">Concluídas <span id="completedTabCount">0</span></button>
            </div>
            <span class="sort-label">Mais recentes primeiro <span>⌄</span></span>
          </div>

          <div class="task-grid" id="taskGrid" aria-live="polite"></div>
          <div class="empty-state hidden" id="emptyState">
            <div class="empty-icon">✦</div>
            <h3>Nenhuma tarefa por aqui</h3>
            <p>Que tal adicionar um recado para começar a organizar o mural?</p>
            <button class="secondary-btn" id="emptyAddBtn">＋ Criar primeira tarefa</button>
          </div>
        </section>

        <footer class="footer"><span> MuralIF</span> · Quadro Digital de Tarefas e Recados <span class="footer-right">Feito para organizar melhor. ✦</span></footer>
      </section>
    </main>
  </div>

  <div class="modal-backdrop hidden" id="modalBackdrop">
    <section class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <div class="modal-header">
        <div><span class="modal-kicker" id="modalKicker">NOVO REGISTRO</span><h2 id="modalTitle">Adicionar tarefa</h2><p>Preencha os dados para publicar no mural.</p></div>
        <button class="close-btn" id="closeModal" aria-label="Fechar">×</button>
      </div>
      <form id="taskForm">
        <label class="form-field">Título <span>*</span>
          <input id="taskTitle" name="title" maxlength="70" placeholder="Ex.: Preparar apresentação" required>
        </label>
        <label class="form-field">Descrição <span>*</span>
          <textarea id="taskDescription" name="description" rows="4" maxlength="260" placeholder="Descreva o que precisa ser feito..." required></textarea>
        </label>
        <label class="form-field">Responsável <span>*</span>
          <input id="taskOwner" name="owner" maxlength="50" placeholder="Nome de quem ficará responsável" required>
        </label>
        <div class="form-note"><span>ⓘ</span> Os campos com * são obrigatórios.</div>
        <div class="modal-actions">
          <button type="button" class="cancel-btn" id="cancelModal">Cancelar</button>
          <button type="submit" class="primary-btn" id="taskSubmit">Publicar tarefa <span>→</span></button>
        </div>
      </form>
    </section>
  </div>
  <div class="toast" id="toast" role="status"></div>
  <script src="assets/js/script.js"></script>
</body>
</html>
