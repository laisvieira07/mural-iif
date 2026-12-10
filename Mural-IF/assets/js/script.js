// MuralIF - comunicação com o quadro compartilhado no servidor.
// Encontra elementos da página com o mesmo atalho usado pelo restante do script.
const $ = (seletor) => document.querySelector(seletor);

let tarefas = [];
let filtro = "all";
let tarefaEmEdicao = null;
let sincronizacaoAtual = null;

const grade = $("#taskGrid");
const modal = $("#modalBackdrop");
const formulario = $("#taskForm");
const tokenCsrf = $('meta[name="csrf-token"]').content;

// Converte textos recebidos do servidor em texto seguro antes de montar os cartões.
function seguro(texto) {
  return String(texto).replace(/[&<>"']/g, caractere => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
  })[caractere]);
}

// Mostra confirmações e mensagens de erro sem inserir conteúdo HTML vindo do servidor.
function mostrarAviso(mensagem) {
  const aviso = $("#toast");
  aviso.textContent = mensagem;
  aviso.classList.add("show");
  clearTimeout(mostrarAviso.tempo);
  mostrarAviso.tempo = setTimeout(() => aviso.classList.remove("show"), 2800);
}

// Envia ou consulta dados na API e apresenta erros de sessão e validação.
async function requisitar(acao, metodo = "GET", dados = null) {
  const opcoes = { method: metodo, headers: { "Accept": "application/json" } };
  if (metodo === "POST") {
    opcoes.headers["Content-Type"] = "application/json";
    opcoes.headers["X-CSRF-Token"] = tokenCsrf;
    opcoes.body = JSON.stringify(dados);
  }

  const resposta = await fetch(`api/tarefas.php?acao=${encodeURIComponent(acao)}`, opcoes);
  const resultado = await resposta.json();
  if (resposta.status === 401) {
    window.location.assign("login.php?expirada=1");
    throw new Error("Sua sessão expirou. Entre novamente.");
  }
  if (!resposta.ok) {
    throw new Error(resultado.erro || "Não foi possível concluir a operação.");
  }
  return resultado;
}

// Atualiza os contadores, aplica pesquisa e filtro e desenha os cartões do mural.
function atualizar() {
  const pendentes = tarefas.filter(t => t.status === "pending").length;
  const concluidas = tarefas.length - pendentes;

  $("#totalCount").textContent = tarefas.length;
  $("#pendingCount").textContent = pendentes;
  $("#completedCount").textContent = concluidas;
  $("#pendingNavCount").textContent = pendentes;
  $("#allTabCount").textContent = tarefas.length;
  $("#pendingTabCount").textContent = pendentes;
  $("#completedTabCount").textContent = concluidas;

  const busca = $("#searchInput").value.toLowerCase().trim();
  const lista = tarefas.filter(t => {
    const correspondeStatus = filtro === "all" || t.status === filtro;
    const correspondeBusca = `${t.title} ${t.description} ${t.owner} ${t.creator_name}`
      .toLowerCase().includes(busca);
    return correspondeStatus && correspondeBusca;
  });

  grade.innerHTML = lista.map(t => {
    const status = t.status === "completed" ? "completed" : "pending";
    const nomeCriador = seguro(t.creator_name);
    const responsavel = seguro(t.owner);
    const iniciaisResponsavel = t.owner.trim().split(/\s+/).map(n => n[0]).slice(0, 2).join("").toUpperCase();
    return `
      <article class="task-card ${status === "completed" ? "is-completed" : ""}">
        <div class="task-card-top">
          <span class="status ${status}">${status === "pending" ? "● Pendente" : "✓ Concluída"}</span>
          <button class="task-menu" data-acao="editar" data-id="${Number(t.id)}" aria-label="Editar tarefa">⋯</button>
        </div>
        <h3>${seguro(t.title)}</h3>
        <p class="task-description">${seguro(t.description)}</p>
        <div class="task-card-bottom">
          <div class="owner" title="Responsável: ${responsavel} · Criada por: ${nomeCriador}" aria-label="Responsável: ${responsavel}. Criada por: ${nomeCriador}">
            <span class="owner-avatar">${seguro(iniciaisResponsavel)}</span>
            <span class="owner-name">${responsavel}</span>
          </div>
          <div class="card-actions">
            <button class="card-action" data-acao="status" data-id="${Number(t.id)}">${status === "pending" ? "Concluir" : "Reabrir"}</button>
            <button class="card-action delete" data-acao="excluir" data-id="${Number(t.id)}">Excluir</button>
          </div>
        </div>
      </article>
    `;
  }).join("");

  const vazio = lista.length === 0;
  $("#emptyState").classList.toggle("hidden", !vazio);
  grade.classList.toggle("hidden", vazio);
  $("#emptyState h3").textContent = busca ? "Nenhum resultado encontrado" : "Nenhuma tarefa por aqui";
  $("#emptyState p").textContent = busca
    ? "Tente pesquisar usando outro termo."
    : "Que tal adicionar um recado para começar a organizar o mural?";
  $("#emptyAddBtn").classList.toggle("hidden", Boolean(busca));
}

// Busca a lista atual no MySQL para manter todos os integrantes no mesmo quadro.
async function carregarTarefas() {
  if (!sincronizacaoAtual) {
    sincronizacaoAtual = (async () => {
      const resultado = await requisitar("listar");
      tarefas = resultado.tarefas;
      atualizar();
    })();
  }
  const operacaoAtual = sincronizacaoAtual;
  try {
    await operacaoAtual;
  } finally {
    if (sincronizacaoAtual === operacaoAtual) sincronizacaoAtual = null;
  }
}

// Troca o filtro selecionado e mantém os títulos existentes da interface.
function mudarFiltro(novoFiltro) {
  filtro = novoFiltro;
  const nomes = { all: "Visão geral", pending: "Pendentes", completed: "Concluídas" };
  const titulos = { all: "Mural de tarefas", pending: "Tarefas pendentes", completed: "Tarefas concluídas" };
  const descricoes = {
    all: "Veja tudo o que está acontecendo na equipe.",
    pending: "Tarefas que ainda precisam ser realizadas.",
    completed: "Confira tudo o que a equipe já finalizou."
  };

  $("#breadcrumbTitle").textContent = nomes[filtro];
  $("#boardTitle").textContent = titulos[filtro];
  $("#boardSubtitle").textContent = descricoes[filtro];
  document.querySelectorAll("[data-filter]").forEach(b => b.classList.toggle("active", b.dataset.filter === filtro));
  document.querySelectorAll("[data-view]").forEach(b => b.classList.toggle("active", b.dataset.view === filtro));
  atualizar();
}

// Abre o formulário em modo de criação ou edição e mantém os mesmos campos visuais.
function abrirModal(tarefa = null) {
  tarefaEmEdicao = tarefa ? Number(tarefa.id) : null;
  formulario.reset();
  $("#modalTitle").textContent = tarefa ? "Editar tarefa" : "Adicionar tarefa";
  $("#modalKicker").textContent = tarefa ? "ATUALIZAR REGISTRO" : "NOVO REGISTRO";
  $("#taskSubmit").innerHTML = tarefa ? 'Salvar alterações <span>→</span>' : 'Publicar tarefa <span>→</span>';
  if (tarefa) {
    $("#taskTitle").value = tarefa.title;
    $("#taskDescription").value = tarefa.description;
    $("#taskOwner").value = tarefa.owner;
  }
  modal.classList.remove("hidden");
  document.body.style.overflow = "hidden";
  $("#taskTitle").focus();
}

// Fecha o formulário e limpa o estado de edição antes de uma nova tarefa.
function fecharModal() {
  modal.classList.add("hidden");
  document.body.style.overflow = "";
  formulario.reset();
  tarefaEmEdicao = null;
  $("#modalTitle").textContent = "Adicionar tarefa";
  $("#modalKicker").textContent = "NOVO REGISTRO";
  $("#taskSubmit").innerHTML = 'Publicar tarefa <span>→</span>';
}

// Liga os controles existentes para abrir e fechar o formulário de tarefa.
$("#openModal").addEventListener("click", () => abrirModal());
$("#emptyAddBtn").addEventListener("click", () => abrirModal());
$("#closeModal").addEventListener("click", fecharModal);
$("#cancelModal").addEventListener("click", fecharModal);
modal.addEventListener("click", e => {
  if (e.target === modal) fecharModal();
});
document.addEventListener("keydown", e => {
  if (e.key === "Escape" && !modal.classList.contains("hidden")) fecharModal();
});

// Cria ou edita uma tarefa no banco sem recarregar a página.
formulario.addEventListener("submit", async e => {
  e.preventDefault();
  const botao = $("#taskSubmit");
  botao.disabled = true;
  const dados = {
    title: $("#taskTitle").value.trim(),
    description: $("#taskDescription").value.trim(),
    owner: $("#taskOwner").value.trim()
  };
  const editando = tarefaEmEdicao !== null;
  if (editando) dados.id = tarefaEmEdicao;

  try {
    await requisitar(editando ? "editar" : "criar", "POST", dados);
    fecharModal();
    $("#searchInput").value = "";
    mudarFiltro("all");
    await carregarTarefas();
    mostrarAviso(editando ? "Tarefa atualizada!" : "Tarefa publicada no mural!");
  } catch (erro) {
    mostrarAviso(erro.message);
  } finally {
    botao.disabled = false;
  }
});

// Conclui, reabre, edita ou exclui uma tarefa após confirmar a ação destrutiva.
grade.addEventListener("click", async e => {
  const botao = e.target.closest("[data-acao]");
  if (!botao) return;

  const id = Number(botao.dataset.id);
  const tarefa = tarefas.find(t => Number(t.id) === id);
  if (!tarefa) return;

  if (botao.dataset.acao === "editar") {
    abrirModal(tarefa);
    return;
  }

  try {
    if (botao.dataset.acao === "status") {
      const status = tarefa.status === "pending" ? "completed" : "pending";
      await requisitar("status", "POST", { id, status });
      mostrarAviso(status === "completed" ? "Tarefa concluída!" : "Tarefa reaberta!");
    } else if (botao.dataset.acao === "excluir") {
      if (!confirm(`Deseja excluir "${tarefa.title}"?`)) return;
      await requisitar("excluir", "POST", { id });
      mostrarAviso("Tarefa excluída!");
    }
    await carregarTarefas();
  } catch (erro) {
    mostrarAviso(erro.message);
  }
});

// Mantém pesquisa, filtros e menu móvel operando como antes da integração.
document.querySelectorAll("[data-filter], [data-view]").forEach(botao => {
  botao.addEventListener("click", () => {
    mudarFiltro(botao.dataset.filter || botao.dataset.view);
    $("#searchInput").value = "";
    if (window.innerWidth <= 760) $("#sidebar").classList.remove("open");
    atualizar();
  });
});
$("#searchInput").addEventListener("input", atualizar);
$("#mobileMenu").addEventListener("click", () => $("#sidebar").classList.toggle("open"));

// Exibe data e saudação usando o horário local, sem alterar a estrutura da página.
const agora = new Date();
$("#todayLabel").textContent = new Intl.DateTimeFormat("pt-BR", {
  weekday: "short", day: "2-digit", month: "long"
}).format(agora);
$("#pageTitle").innerHTML = `${agora.getHours() < 12 ? "Bom dia" : agora.getHours() < 18 ? "Boa tarde" : "Boa noite"}! <span class="wave">✦</span>`;

// Carrega os dados reais inicialmente e consulta novamente para refletir mudanças da equipe.
carregarTarefas().catch(erro => mostrarAviso(erro.message));
setInterval(() => {
  carregarTarefas().catch(erro => console.error("MuralIF: falha ao sincronizar tarefas.", erro));
}, 12000);
