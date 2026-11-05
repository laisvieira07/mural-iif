// MuralIF - funcionalidades do mural
const CHAVE = "muralif_tarefas_v1";
const $ = (seletor) => document.querySelector(seletor);

const exemplos = [
  { id: 1, title: "Organizar os materiais da equipe", description: "Reunir os arquivos do projeto em uma pasta compartilhada.", owner: "Maria Fonseca", status: "pending" },
  { id: 2, title: "Revisar a estrutura do projeto", description: "Conferir as etapas e as responsabilidades da equipe.", owner: "Laura Eveli", status: "pending" },
  { id: 3, title: "Definir as informações do mural", description: "Listar os campos necessários para cada tarefa.", owner: "Laís Alves", status: "completed" },
  { id: 4, title: "Preparar a apresentação", description: "Montar os slides sobre o projeto e suas funcionalidades.", owner: "Ryan Talisson", status: "pending" }
];

let tarefas = JSON.parse(localStorage.getItem(CHAVE) || "null") || exemplos;
let filtro = "all";

const grade = $("#taskGrid");
const modal = $("#modalBackdrop");
const formulario = $("#taskForm");

function salvar() {
  localStorage.setItem(CHAVE, JSON.stringify(tarefas));
}

function seguro(texto) {
  return String(texto).replace(/[&<>"']/g, caractere => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
  })[caractere]);
}

function mostrarAviso(mensagem) {
  const aviso = $("#toast");
  aviso.textContent = mensagem;
  aviso.classList.add("show");
  clearTimeout(mostrarAviso.tempo);
  mostrarAviso.tempo = setTimeout(() => aviso.classList.remove("show"), 2200);
}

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
    const correspondeBusca = `${t.title} ${t.description} ${t.owner}`.toLowerCase().includes(busca);
    return correspondeStatus && correspondeBusca;
  });

  grade.innerHTML = lista.map(t => `
    <article class="task-card ${t.status === "completed" ? "is-completed" : ""}">
      <div class="task-card-top">
        <span class="status ${t.status}">${t.status === "pending" ? "● Pendente" : "✓ Concluída"}</span>
        <button class="task-menu" data-acao="excluir" data-id="${t.id}" aria-label="Excluir tarefa">⋯</button>
      </div>
      <h3>${seguro(t.title)}</h3>
      <p class="task-description">${seguro(t.description)}</p>
      <div class="task-card-bottom">
        <div class="owner">
          <span class="owner-avatar">${seguro(t.owner.trim().split(" ").map(n => n[0]).slice(0, 2).join("").toUpperCase())}</span>
          <span class="owner-name">${seguro(t.owner)}</span>
        </div>
        <div class="card-actions">
          <button class="card-action" data-acao="status" data-id="${t.id}">${t.status === "pending" ? "Concluir" : "Reabrir"}</button>
          <button class="card-action delete" data-acao="excluir" data-id="${t.id}">Excluir</button>
        </div>
      </div>
    </article>
  `).join("");

  const vazio = lista.length === 0;
  $("#emptyState").classList.toggle("hidden", !vazio);
  grade.classList.toggle("hidden", vazio);
  $("#emptyState h3").textContent = busca ? "Nenhum resultado encontrado" : "Nenhuma tarefa por aqui";
  $("#emptyState p").textContent = busca
    ? "Tente pesquisar usando outro termo."
    : "Que tal adicionar um recado para começar a organizar o mural?";
  $("#emptyAddBtn").classList.toggle("hidden", Boolean(busca));
}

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

function abrirModal() {
  modal.classList.remove("hidden");
  document.body.style.overflow = "hidden";
  $("#taskTitle").focus();
}

function fecharModal() {
  modal.classList.add("hidden");
  document.body.style.overflow = "";
  formulario.reset();
}

// Abrir e fechar o formulário
$("#openModal").addEventListener("click", abrirModal);
$("#emptyAddBtn").addEventListener("click", abrirModal);
$("#closeModal").addEventListener("click", fecharModal);
$("#cancelModal").addEventListener("click", fecharModal);
modal.addEventListener("click", e => {
  if (e.target === modal) fecharModal();
});
document.addEventListener("keydown", e => {
  if (e.key === "Escape") fecharModal();
});

// Cadastrar uma tarefa
formulario.addEventListener("submit", e => {
  e.preventDefault();
  tarefas.unshift({
    id: Date.now(),
    title: $("#taskTitle").value.trim(),
    description: $("#taskDescription").value.trim(),
    owner: $("#taskOwner").value.trim(),
    status: "pending"
  });

  salvar();
  fecharModal();
  $("#searchInput").value = "";
  mudarFiltro("all");
  mostrarAviso("Tarefa publicada no mural!");
});

// Concluir, reabrir ou excluir tarefas
grade.addEventListener("click", e => {
  const botao = e.target.closest("[data-acao]");
  if (!botao) return;

  const id = Number(botao.dataset.id);
  const tarefa = tarefas.find(t => t.id === id);
  if (!tarefa) return;

  if (botao.dataset.acao === "status") {
    tarefa.status = tarefa.status === "pending" ? "completed" : "pending";
    mostrarAviso("Status atualizado!");
  } else if (confirm(`Deseja excluir "${tarefa.title}"?`)) {
    tarefas = tarefas.filter(t => t.id !== id);
    mostrarAviso("Tarefa excluída!");
  } else {
    return;
  }

  salvar();
  atualizar();
});

// Filtros, pesquisa e menu para celular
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

// Data e saudação
const agora = new Date();
$("#todayLabel").textContent = new Intl.DateTimeFormat("pt-BR", {
  weekday: "short", day: "2-digit", month: "long"
}).format(agora);
$("#pageTitle").innerHTML = `${agora.getHours() < 12 ? "Bom dia" : agora.getHours() < 18 ? "Boa tarde" : "Boa noite"}! <span class="wave">✦</span>`;

atualizar();
