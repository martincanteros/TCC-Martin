<?php

define('REQUER_ADMIN', true);
require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Administrador';
$msg_sucesso = '';
$msg_erro = '';

// Ação Rápida: Desbloquear usuário
if (isset($_GET['desbloquear'])) {
  $id_desbloquear = intval($_GET['desbloquear']);

  if ($id_desbloquear > 0) {
    $sql_desblock = "UPDATE cadastro SET tentativas_falhas = 0 WHERE id_cadastro = $id_desbloquear";

    if (mysqli_query($conexao, $sql_desblock)) {
      $msg_sucesso = "Usuário desbloqueado com sucesso!";
    } else {
      $msg_erro = "Erro ao desbloquear usuário: " . mysqli_error($conexao);
    }
  }
}

// Ação Rápida: Alterar status de pedido
if (isset($_GET['atualizar_pedido']) && isset($_GET['novo_status'])) {
  $id_ped = intval($_GET['atualizar_pedido']);
  $novo_st = mysqli_real_escape_string($conexao, $_GET['novo_status']);

  if ($id_ped > 0 && !empty($novo_st)) {
    $sql_up_ped = "UPDATE encomenda SET status = '$novo_st' WHERE id_encomenda = $id_ped";

    if (mysqli_query($conexao, $sql_up_ped)) {
      $msg_sucesso = "Status do pedido #$id_ped atualizado para '$novo_st'!";
    } else {
      $msg_erro = "Erro ao atualizar pedido: " . mysqli_error($conexao);
    }
  }
}

// Ação Rápida: Excluir sugestão diretamente pelo admin
if (isset($_GET['excluir_sugestao'])) {
  $id_sug_del = intval($_GET['excluir_sugestao']);

  if ($id_sug_del > 0) {
    mysqli_query($conexao, "DELETE FROM avaliacao WHERE id_sugestao = $id_sug_del");

    if (mysqli_query($conexao, "DELETE FROM sugestao WHERE id_sugestao = $id_sug_del")) {
      $msg_sucesso = "Sugestão #$id_sug_del removida com sucesso!";
    } else {
      $msg_erro = "Erro ao excluir sugestão: " . mysqli_error($conexao);
    }
  }
}

// Mensagens passadas via URL
if (isset($_GET['sucesso'])) {
  if ($_GET['sucesso'] === 'cadastrado') $msg_sucesso = "Cadastro realizado com sucesso!";
  if ($_GET['sucesso'] === 'editado') $msg_sucesso = "Dados atualizados com sucesso!";
  if ($_GET['sucesso'] === 'deletado') $msg_sucesso = "Registro excluído com sucesso!";
}

if (isset($_GET['erro'])) {
  $msg_erro = htmlspecialchars($_GET['erro']);
}

// ==========================================
// CONSULTAS PARA OS KPIS DO DASHBOARD
// ==========================================
$total_usuarios = 0;
$res_tu = mysqli_query($conexao, "SELECT COUNT(*) AS total FROM cadastro WHERE tipo_usuario = 0");
if ($res_tu && $row = mysqli_fetch_assoc($res_tu)) {
  $total_usuarios = (int)$row['total'];
}

$total_admins = 0;
$res_ta = mysqli_query($conexao, "SELECT COUNT(*) AS total FROM cadastro WHERE tipo_usuario = 1");
if ($res_ta && $row = mysqli_fetch_assoc($res_ta)) {
  $total_admins = (int)$row['total'];
}

$total_produtos = 0;
$res_tp = mysqli_query($conexao, "SELECT COUNT(*) AS total FROM produto");
if ($res_tp && $row = mysqli_fetch_assoc($res_tp)) {
  $total_produtos = (int)$row['total'];
}

$total_sugestoes = 0;
$res_ts = mysqli_query($conexao, "SELECT COUNT(*) AS total FROM sugestao");
if ($res_ts && $row = mysqli_fetch_assoc($res_ts)) {
  $total_sugestoes = (int)$row['total'];
}

$total_pedidos = 0;
$total_faturado = 0.0;
$res_ped = mysqli_query($conexao, "SELECT COUNT(*) AS total, COALESCE(SUM(preco_total), 0) AS faturado FROM encomenda");
if ($res_ped && $row = mysqli_fetch_assoc($res_ped)) {
  $total_pedidos = (int)$row['total'];
  $total_faturado = (float)$row['faturado'];
}

// Consultas das tabelas
$sql_usuarios = "SELECT * FROM cadastro WHERE tipo_usuario = 0 ORDER BY nome ASC";
$resultado_usuarios = mysqli_query($conexao, $sql_usuarios);

$sql_admins = "SELECT * FROM cadastro WHERE tipo_usuario = 1 ORDER BY nome ASC";
$resultado_admins = mysqli_query($conexao, $sql_admins);

$sql_prods = "SELECT * FROM produto ORDER BY id_produto DESC LIMIT 8";
$resultado_prods = mysqli_query($conexao, $sql_prods);

$sql_sug = "SELECT s.*, c.nome AS autor_nome
            FROM sugestao s
            LEFT JOIN cadastro c ON s.usuario = c.matricula
            ORDER BY s.id_sugestao DESC
            LIMIT 6";
$resultado_sug = mysqli_query($conexao, $sql_sug);

$sql_encomendas = "SELECT e.*, c.nome AS cliente_nome, c.matricula AS cliente_matricula
                   FROM encomenda e
                   LEFT JOIN cadastro c ON e.id_cadastro = c.id_cadastro
                   ORDER BY e.id_encomenda DESC
                   LIMIT 8";
$resultado_encomendas = mysqli_query($conexao, $sql_encomendas);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Painel de Administração - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/admin.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
body {
  padding-top: 80px;
  background-color: #f8fafc;
  font-family: 'Outfit', sans-serif;
}

.admin-dashboard-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 28px;
  flex-wrap: wrap;
  gap: 16px;
}

.hero-title-box h1 {
  font-size: 1.85rem;
  font-weight: 700;
  color: #0f172a;
  display: flex;
  align-items: center;
  gap: 12px;
}

.hero-title-box p {
  color: #64748b;
  font-size: 0.95rem;
  margin-top: 4px;
}

.admin-quick-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.btn-action-hero {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: #16a34a;
  color: #fff;
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  box-shadow: 0 2px 8px rgba(22, 163, 74, 0.25);
}

.btn-action-hero:hover {
  background: #15803d;
  transform: translateY(-1px);
}

.btn-action-secondary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: #fff;
  color: #1e293b;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
}

.btn-action-secondary:hover {
  background: #f1f5f9;
  border-color: #94a3b8;
}

/* Notificações */
.admin-alert {
  padding: 14px 20px;
  border-radius: 12px;
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.95rem;
  font-weight: 500;
}

.admin-alert-sucesso {
  background-color: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.admin-alert-erro {
  background-color: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

/* Navegação das seções do Admin */
.admin-tabs-nav {
  display: flex;
  gap: 8px;
  margin-bottom: 28px;
  border-bottom: 2px solid #e2e8f0;
  padding-bottom: 8px;
  overflow-x: auto;
}

.tab-btn {
  background: none;
  border: none;
  padding: 10px 18px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.95rem;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
}

.tab-btn:hover {
  color: #16a34a;
  background: #f0fdf4;
}

.tab-btn.active {
  color: #16a34a;
  background: #dcfce7;
}

.admin-tab-pane {
  display: none;
}

.admin-tab-pane.active {
  display: block;
}

/* Cards e tabelas */
.card-tabela {
  background: #fff;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
  overflow: hidden;
  margin-bottom: 36px;
}

.card-tabela-header {
  padding: 18px 24px;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #fff;
}

.card-tabela-titulo {
  font-size: 1.15rem;
  font-weight: 700;
  color: #0f172a;
  display: flex;
  align-items: center;
  gap: 10px;
}

.table-responsive {
  width: 100%;
  overflow-x: auto;
}

.tabela-custom {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.tabela-custom th {
  background: #f8fafc;
  padding: 12px 20px;
  font-size: 0.78rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  border-bottom: 1px solid #e2e8f0;
}

.tabela-custom td {
  padding: 14px 20px;
  font-size: 0.9rem;
  color: #334155;
  border-bottom: 1px solid #f1f5f9;
}

.tabela-custom tbody tr:hover {
  background: #f8fafc;
}

.badge-status {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 99px;
  font-size: 0.75rem;
  font-weight: 600;
}

.badge-bloqueado {
  background: #fee2e2;
  color: #b91c1c;
}

.badge-ativo {
  background: #dcfce7;
  color: #15803d;
}

.acoes-tabela {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn-acao {
  font-size: 0.85rem;
  font-weight: 600;
  text-decoration: none;
  padding: 4px 8px;
  border-radius: 6px;
  transition: all 0.15s ease;
}

.btn-acao-edit {
  color: #16a34a;
  background: #f0fdf4;
}

.btn-acao-edit:hover {
  background: #dcfce7;
}

.btn-acao-desbloquear {
  color: #d97706;
  background: #fffbeb;
}

.btn-acao-desbloquear:hover {
  background: #fef3c7;
}

.btn-acao-del {
  color: #dc2626;
  background: #fef2f2;
}

.btn-acao-del:hover {
  background: #fee2e2;
}

.grid-produtos-preview {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 16px;
  padding: 24px;
}

.card-prod-mini {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  transition: transform 0.2s, box-shadow 0.2s;
}

.card-prod-mini:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

.prod-mini-img {
  width: 100%;
  height: 120px;
  object-fit: cover;
  background: #f1f5f9;
}

.prod-mini-body {
  padding: 12px;
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.prod-mini-nome {
  font-weight: 700;
  font-size: 0.95rem;
  color: #0f172a;
  margin-bottom: 4px;
}

.prod-mini-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 8px;
  font-size: 0.85rem;
}
  </style>
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="top-container">
      <a href="../perfil/perfil.php" class="logo">
        <div class="logo-icon">
          <img src="<?php echo obterFotoPerfil('../'); ?>" alt="Foto de <?php echo htmlspecialchars($sessao_nome); ?>">
        </div>

        <div class="logo-text">
          <span class="titulo"><?php echo htmlspecialchars($sessao_nome); ?></span>
        </div>
      </a>

      <nav class="nav-links" aria-label="Navegação principal">
        <a href="../index.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Início</span>
        </a>

        <a href="../cardapio/cardapio.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
            <path d="M7 2v20"/>
            <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          </svg>
          <span>Cardápio</span>
        </a>

        <a href="../sugestoes/sugestoes.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestões</span>
        </a>

        <a href="../carrinho/carrinho.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span>Carrinho</span>
        </a>

        <a href="admin.php" class="nav-link active">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="7" height="9" rx="1"/>
            <rect x="14" y="3" width="7" height="5" rx="1"/>
            <rect x="14" y="12" width="7" height="9" rx="1"/>
            <rect x="3" y="16" width="7" height="5" rx="1"/>
          </svg>
          <span>Dashboard</span>
        </a>
      </nav>

      <div class="topbar-actions">
        <a href="../logout.php" class="btn-logout" title="Sair da conta" aria-label="Sair da conta">
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
          </svg>
        </a>
      </div>
    </div>
  </div>
</header>

<main class="main" style="max-width: 1240px; margin: 0 auto; padding: 24px;">

  <!-- Hero do Dashboard -->
  <div class="admin-dashboard-hero">
    <div class="hero-title-box">
      <h1>
        <span>Painel de Administração</span>
        <span class="badge badge-admin" style="font-size: 0.8rem; padding: 4px 12px;">Admin Geral</span>
      </h1>
      <p>Bem-vindo(a), <strong><?php echo htmlspecialchars($sessao_nome); ?></strong>! Gerencie usuários, produtos, pedidos e modere sugestões.</p>
    </div>

    <div class="admin-quick-actions">
      <a href="cadastrar_admin.php" class="btn-action-hero">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="8.5" cy="7" r="4"/>
          <line x1="20" y1="8" x2="20" y2="14"/>
          <line x1="23" y1="11" x2="17" y2="11"/>
        </svg>
        + Novo Usuário/Admin
      </a>

      <a href="../cardapio/criar_pedido.php" class="btn-action-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 5v14"/>
          <path d="M5 12h14"/>
        </svg>
        Gerenciar Produtos
      </a>

      <a href="dashboard_sugestoes.php" class="btn-action-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
        </svg>
        Moderar Sugestões
      </a>
    </div>
  </div>

  <!-- Mensagens de Feedback -->
  <?php if (!empty($msg_sucesso)): ?>
    <div class="admin-alert admin-alert-sucesso">
      <span>✓ <?php echo htmlspecialchars($msg_sucesso); ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#166534;font-size:1.1rem;">✕</button>
    </div>
  <?php endif; ?>

  <?php if (!empty($msg_erro)): ?>
    <div class="admin-alert admin-alert-erro">
      <span>⚠ <?php echo htmlspecialchars($msg_erro); ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;color:#991b1b;font-size:1.1rem;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Grid de KPIs -->
  <section class="kpi-grid">
    <div class="metric-card">
      <div class="metric-label">Usuários Cadastrados</div>
      <div class="metric-value"><?php echo $total_usuarios; ?></div>
      <div class="metric-footer">
        <span class="delta pos">Ativos</span>
        <span class="metric-sub">Estudantes</span>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Administradores</div>
      <div class="metric-value"><?php echo $total_admins; ?></div>
      <div class="metric-footer">
        <span class="delta pos">Equipe</span>
        <span class="metric-sub">Gestores do sistema</span>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Produtos no Cardápio</div>
      <div class="metric-value"><?php echo $total_produtos; ?></div>
      <div class="metric-footer">
        <a href="../cardapio/criar_pedido.php" style="color:#16a34a; font-size:12px; font-weight:600; text-decoration:none;">+ Adicionar item</a>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Pedidos & Faturamento</div>
      <div class="metric-value" style="font-size: 1.55rem;">R$ <?php echo number_format($total_faturado, 2, ',', '.'); ?></div>
      <div class="metric-footer">
        <span class="delta pos"><?php echo $total_pedidos; ?> pedidos</span>
        <span class="metric-sub">Cantina</span>
      </div>
    </div>
  </section>

  <!-- Abas de Navegação -->
  <div class="admin-tabs-nav">
    <button class="tab-btn active" onclick="trocarAba(event, 'tab-usuarios')">
      👥 Alunos / Usuários (<?php echo $total_usuarios; ?>)
    </button>

    <button class="tab-btn" onclick="trocarAba(event, 'tab-admins')">
      🛡️ Administradores (<?php echo $total_admins; ?>)
    </button>

    <button class="tab-btn" onclick="trocarAba(event, 'tab-produtos')">
      🍕 Cardápio & Estoque (<?php echo $total_produtos; ?>)
    </button>

    <button class="tab-btn" onclick="trocarAba(event, 'tab-pedidos')">
      📦 Encomendas & Vendas (<?php echo $total_pedidos; ?>)
    </button>

    <button class="tab-btn" onclick="trocarAba(event, 'tab-sugestoes')">
      💬 Sugestões Recentes (<?php echo $total_sugestoes; ?>)
    </button>
  </div>

  <!-- ABA 1: USUÁRIOS COMUNS -->
  <div id="tab-usuarios" class="admin-tab-pane active">
    <section class="card-tabela">
      <div class="card-tabela-header">
        <div>
          <div class="card-tabela-titulo">Usuários Cadastrados (Alunos)</div>
          <span class="table-section-sub">Total de <?php echo $total_usuarios; ?> estudante(s) registrados</span>
        </div>

        <a href="cadastrar_admin.php?tipo=0" class="btn-primary" style="text-decoration:none;">+ Cadastrar Usuário</a>
      </div>

      <div class="table-responsive">
        <table class="tabela-custom">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Matrícula</th>
              <th>Status</th>
              <th>Erros de Login</th>
              <th>Última Tentativa</th>
              <th style="text-align: right;">Opções</th>
            </tr>
          </thead>

          <tbody>
            <?php if ($resultado_usuarios && mysqli_num_rows($resultado_usuarios) > 0): ?>
              <?php while ($u = mysqli_fetch_assoc($resultado_usuarios)): ?>
                <?php $bloqueado = ($u['tentativas_falhas'] >= 5); ?>

                <tr>
                  <td>
                    <div style="font-weight: 600; color: #0f172a;"><?php echo htmlspecialchars($u['nome']); ?></div>
                    <div style="font-size: 0.8rem; color: #94a3b8;">ID: #<?php echo $u['id_cadastro']; ?></div>
                  </td>

                  <td class="td-mono"><?php echo htmlspecialchars($u['matricula']); ?></td>

                  <td>
                    <?php if ($bloqueado): ?>
                      <span class="badge-status badge-bloqueado">Bloqueado (≥ 5 falhas)</span>
                    <?php else: ?>
                      <span class="badge-status badge-ativo">Ativo</span>
                    <?php endif; ?>
                  </td>

                  <td><?php echo (int)$u['tentativas_falhas']; ?> / 5</td>

                  <td style="color:#64748b; font-size:0.85rem;">
                    <?php echo !empty($u['ultimo_erro']) ? htmlspecialchars($u['ultimo_erro']) : '—'; ?>
                  </td>

                  <td style="text-align: right;">
                    <div class="acoes-tabela" style="justify-content: flex-end;">
                      <?php if ($u['tentativas_falhas'] > 0): ?>
                        <a href="admin.php?desbloquear=<?php echo $u['id_cadastro']; ?>" class="btn-acao btn-acao-desbloquear" title="Zerar falhas e desbloquear">
                          🔓 Desbloquear
                        </a>
                      <?php endif; ?>

                      <a href="editaradmin.php?id=<?php echo $u['id_cadastro']; ?>" class="btn-acao btn-acao-edit" title="Editar dados">
                        ✏️ Editar
                      </a>

                      <a href="deletar_admin.php?id_cadastro=<?php echo $u['id_cadastro']; ?>" class="btn-acao btn-acao-del" onclick="return confirm('Tem certeza que deseja excluir o usuário <?php echo htmlspecialchars(addslashes($u['nome'])); ?>?');" title="Excluir">
                        🗑️ Excluir
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center; padding: 40px; color:#94a3b8;">Nenhum usuário cadastrado até o momento.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- ABA 2: ADMINISTRADORES -->
  <div id="tab-admins" class="admin-tab-pane">
    <section class="card-tabela">
      <div class="card-tabela-header">
        <div>
          <div class="card-tabela-titulo">Administradores do Sistema</div>
          <span class="table-section-sub">Usuários com privilégio de acesso ao painel de administração</span>
        </div>

        <a href="cadastrar_admin.php?tipo=1" class="btn-primary" style="text-decoration:none;">+ Novo Administrador</a>
      </div>

      <div class="table-responsive">
        <table class="tabela-custom">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Matrícula</th>
              <th>Nível</th>
              <th>Erros de Login</th>
              <th>Última Tentativa</th>
              <th style="text-align: right;">Opções</th>
            </tr>
          </thead>

          <tbody>
            <?php if ($resultado_admins && mysqli_num_rows($resultado_admins) > 0): ?>
              <?php while ($adm = mysqli_fetch_assoc($resultado_admins)): ?>
                <?php $eh_o_proprio = (isset($_SESSION['id_cadastro']) && $_SESSION['id_cadastro'] == $adm['id_cadastro']); ?>

                <tr>
                  <td>
                    <div style="font-weight: 600; color: #0f172a;">
                      <?php echo htmlspecialchars($adm['nome']); ?>
                      <?php if ($eh_o_proprio): ?>
                        <span style="font-size:0.75rem; background:#dcfce7; color:#15803d; padding:2px 8px; border-radius:99px; margin-left:6px;">Você</span>
                      <?php endif; ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #94a3b8;">ID: #<?php echo $adm['id_cadastro']; ?></div>
                  </td>

                  <td class="td-mono"><?php echo htmlspecialchars($adm['matricula']); ?></td>

                  <td>
                    <span class="badge badge-admin">Administrador</span>
                  </td>

                  <td><?php echo (int)$adm['tentativas_falhas']; ?> / 5</td>

                  <td style="color:#64748b; font-size:0.85rem;">
                    <?php echo !empty($adm['ultimo_erro']) ? htmlspecialchars($adm['ultimo_erro']) : '—'; ?>
                  </td>

                  <td style="text-align: right;">
                    <div class="acoes-tabela" style="justify-content: flex-end;">
                      <?php if ($adm['tentativas_falhas'] > 0): ?>
                        <a href="admin.php?desbloquear=<?php echo $adm['id_cadastro']; ?>" class="btn-acao btn-acao-desbloquear" title="Desbloquear">
                          🔓 Desbloquear
                        </a>
                      <?php endif; ?>

                      <a href="editaradmin.php?id=<?php echo $adm['id_cadastro']; ?>" class="btn-acao btn-acao-edit" title="Editar">
                        ✏️ Editar
                      </a>

                      <?php if (!$eh_o_proprio): ?>
                        <a href="deletar_admin.php?id_cadastro=<?php echo $adm['id_cadastro']; ?>" class="btn-acao btn-acao-del" onclick="return confirm('Deseja realmente remover o administrador <?php echo htmlspecialchars(addslashes($adm['nome'])); ?>?');" title="Excluir">
                          🗑️ Excluir
                        </a>
                      <?php else: ?>
                        <span style="font-size:0.8rem; color:#94a3b8; font-style:italic;">Conta ativa</span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center; padding: 40px; color:#94a3b8;">Nenhum administrador encontrado.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- ABA 3: PRODUTOS E CARDÁPIO -->
  <div id="tab-produtos" class="admin-tab-pane">
    <section class="card-tabela">
      <div class="card-tabela-header">
        <div>
          <div class="card-tabela-titulo">Produtos no Cardápio</div>
          <span class="table-section-sub">Visualize e gerencie os lanches, bebidas e preços da cantina</span>
        </div>

        <div style="display:flex; gap:10px;">
          <a href="../cardapio/cardapio.php" class="btn-action-secondary" style="font-size:0.85rem;">Ver Cardápio</a>
          <a href="../cardapio/criar_pedido.php" class="btn-primary" style="text-decoration:none;">+ Adicionar Produto</a>
        </div>
      </div>

      <div class="grid-produtos-preview">
        <?php if ($resultado_prods && mysqli_num_rows($resultado_prods) > 0): ?>
          <?php while ($p = mysqli_fetch_assoc($resultado_prods)): ?>
            <?php
              $img_src = '../img/fotode-perfil.jpg';
              if (!empty($p['imagem']) && file_exists(dirname(__DIR__) . '/img/' . $p['imagem'])) {
                $img_src = '../img/' . htmlspecialchars($p['imagem']);
              }
            ?>

            <div class="card-prod-mini">
              <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($p['nome']); ?>" class="prod-mini-img">

              <div class="prod-mini-body">
                <div>
                  <div class="prod-mini-nome"><?php echo htmlspecialchars($p['nome']); ?></div>
                  <div style="font-size: 0.85rem; color: #16a34a; font-weight:700;">
                    R$ <?php echo number_format((float)$p['preco'], 2, ',', '.'); ?>
                  </div>
                </div>

                <div class="prod-mini-meta">
                  <span style="color:#64748b;">Estoque: <strong><?php echo (int)$p['quantidade']; ?> un</strong></span>
                  <a href="../cardapio/criar_pedido.php?editar=<?php echo $p['id_produto']; ?>" class="btn-acao btn-acao-edit" style="font-size:0.8rem;">
                    Editar
                  </a>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color:#94a3b8;">
            Nenhum produto cadastrado no banco de dados.
          </div>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <!-- ABA 4: ENCOMENDAS E PEDIDOS -->
  <div id="tab-pedidos" class="admin-tab-pane">
    <section class="card-tabela">
      <div class="card-tabela-header">
        <div>
          <div class="card-tabela-titulo">Encomendas & Pedidos Recentes</div>
          <span class="table-section-sub">Acompanhe as compras feitas pelos alunos pelo sistema</span>
        </div>
      </div>

      <div class="table-responsive">
        <table class="tabela-custom">
          <thead>
            <tr>
              <th># Pedido</th>
              <th>Cliente / Matrícula</th>
              <th>Data & Hora</th>
              <th>Total</th>
              <th>Status</th>
              <th style="text-align: right;">Atualizar Status</th>
            </tr>
          </thead>

          <tbody>
            <?php if ($resultado_encomendas && mysqli_num_rows($resultado_encomendas) > 0): ?>
              <?php while ($ped = mysqli_fetch_assoc($resultado_encomendas)): ?>
                <?php
                  $st = $ped['status'] ?? 'Pendente';
                  $badge_class = 'badge-pendente';
                  if (stripos($st, 'pago') !== false) $badge_class = 'badge-pago';
                  if (stripos($st, 'entregue') !== false) $badge_class = 'badge-admin';
                ?>

                <tr>
                  <td class="td-bold">#<?php echo $ped['id_encomenda']; ?></td>

                  <td>
                    <div style="font-weight:600; color:#0f172a;">
                      <?php echo htmlspecialchars($ped['cliente_nome'] ?? 'Cliente'); ?>
                    </div>
                    <div style="font-size:0.8rem; color:#94a3b8;">
                      Matrícula: <?php echo htmlspecialchars($ped['cliente_matricula'] ?? '—'); ?>
                    </div>
                  </td>

                  <td style="color:#64748b; font-size:0.85rem;">
                    <?php echo !empty($ped['data']) ? date('d/m/Y', strtotime($ped['data'])) : '—'; ?> às <?php echo htmlspecialchars($ped['hora'] ?? ''); ?>
                  </td>

                  <td style="font-weight:700; color:#16a34a;">
                    R$ <?php echo number_format((float)$ped['preco_total'], 2, ',', '.'); ?>
                  </td>

                  <td>
                    <span class="badge <?php echo $badge_class; ?>">
                      <?php echo htmlspecialchars($st); ?>
                    </span>
                  </td>

                  <td style="text-align: right;">
                    <div class="acoes-tabela" style="justify-content: flex-end;">
                      <?php if ($st !== 'Entregue'): ?>
                        <a href="admin.php?atualizar_pedido=<?php echo $ped['id_encomenda']; ?>&novo_status=Entregue" class="btn-acao btn-acao-edit" title="Marcar como entregue">
                          ✓ Entregue
                        </a>
                      <?php endif; ?>

                      <?php if ($st !== 'Pago via PIX'): ?>
                        <a href="admin.php?atualizar_pedido=<?php echo $ped['id_encomenda']; ?>&novo_status=Pago" class="btn-acao btn-acao-desbloquear" title="Confirmar pagamento">
                          💲 Pago
                        </a>
                      <?php endif; ?>

                      <?php if ($st !== 'Cancelado'): ?>
                        <a href="admin.php?atualizar_pedido=<?php echo $ped['id_encomenda']; ?>&novo_status=Cancelado" class="btn-acao btn-acao-del" onclick="return confirm('Deseja cancelar o pedido #<?php echo $ped['id_encomenda']; ?>?');" title="Cancelar pedido">
                          ✕ Cancelar
                        </a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center; padding: 40px; color:#94a3b8;">Nenhum pedido registrado ainda.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- ABA 5: SUGESTÕES -->
  <div id="tab-sugestoes" class="admin-tab-pane">
    <section class="card-tabela">
      <div class="card-tabela-header">
        <div>
          <div class="card-tabela-titulo">Moderação de Sugestões</div>
          <span class="table-section-sub">Ideias e feedbacks enviados pelos alunos</span>
        </div>

        <div style="display:flex; gap:10px;">
          <a href="../sugestoes/sugestoes.php" class="btn-action-secondary" style="font-size:0.85rem;">Ver Fórum</a>
          <a href="dashboard_sugestoes.php" class="btn-primary" style="text-decoration:none;">Painel Completo</a>
        </div>
      </div>

      <div class="table-responsive">
        <table class="tabela-custom">
          <thead>
            <tr>
              <th># ID</th>
              <th>Autor / Aluno</th>
              <th>Sugestão (Ideia)</th>
              <th>Visibilidade</th>
              <th style="text-align: right;">Ações de Moderação</th>
            </tr>
          </thead>

          <tbody>
            <?php if ($resultado_sug && mysqli_num_rows($resultado_sug) > 0): ?>
              <?php while ($s = mysqli_fetch_assoc($resultado_sug)): ?>
                <tr>
                  <td class="td-mono">#<?php echo $s['id_sugestao']; ?></td>

                  <td>
                    <div style="font-weight: 600; color: #0f172a;">
                      <?php echo htmlspecialchars($s['autor_nome'] ?? $s['usuario']); ?>
                    </div>
                    <div style="font-size:0.8rem; color:#94a3b8;">
                      Matrícula: <?php echo htmlspecialchars($s['usuario']); ?>
                    </div>
                  </td>

                  <td style="max-width: 400px; color: #1e293b;">
                    <?php echo htmlspecialchars($s['ideia']); ?>
                  </td>

                  <td>
                    <?php if ($s['selecao'] == '1'): ?>
                      <span class="badge badge-admin">Pública</span>
                    <?php else: ?>
                      <span class="badge badge-user">Privada</span>
                    <?php endif; ?>
                  </td>

                  <td style="text-align: right;">
                    <a href="admin.php?excluir_sugestao=<?php echo $s['id_sugestao']; ?>" class="btn-acao btn-acao-del" onclick="return confirm('Deseja excluir esta sugestão?');">
                      🗑️ Remover Sugestão
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" style="text-align:center; padding: 40px; color:#94a3b8;">Nenhuma sugestão encontrada.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

</main>

<script>
function trocarAba(evt, tabId) {
  const panes = document.querySelectorAll('.admin-tab-pane');
  panes.forEach(pane => pane.classList.remove('active'));

  const tabBtns = document.querySelectorAll('.tab-btn');
  tabBtns.forEach(btn => btn.classList.remove('active'));

  const targetPane = document.getElementById(tabId);
  if (targetPane) {
    targetPane.classList.add('active');
  }

  if (evt && evt.currentTarget) {
    evt.currentTarget.classList.add('active');
  }
}
</script>

</body>
</html>
