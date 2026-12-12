<?php

define('REQUER_ADMIN', true);
require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Administrador';
$msg_sucesso = '';
$msg_erro = '';

// Exclusão de sugestão via admin
if (isset($_GET['deletar'])) {
  $id_del = intval($_GET['deletar']);

  if ($id_del > 0) {
    mysqli_query($conexao, "DELETE FROM avaliacao WHERE id_sugestao = $id_del");

    if (mysqli_query($conexao, "DELETE FROM sugestao WHERE id_sugestao = $id_del")) {
      $msg_sucesso = "Sugestão #$id_del removida com sucesso!";
    } else {
      $msg_erro = "Erro ao remover sugestão: " . mysqli_error($conexao);
    }
  }
}

// Filtros
$filtro_visibilidade = isset($_GET['visibilidade']) ? $_GET['visibilidade'] : 'todas';
$filtro_busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

$condicoes = [];

if ($filtro_visibilidade === 'publica') {
  $condicoes[] = "s.selecao = '1'";
} elseif ($filtro_visibilidade === 'privada') {
  $condicoes[] = "s.selecao = '0'";
}

if (!empty($filtro_busca)) {
  $busca_escaped = mysqli_real_escape_string($conexao, $filtro_busca);
  $condicoes[] = "(s.ideia LIKE '%$busca_escaped%' OR c.nome LIKE '%$busca_escaped%' OR s.usuario LIKE '%$busca_escaped%')";
}

$where_clause = '';
if (!empty($condicoes)) {
  $where_clause = "WHERE " . implode(" AND ", $condicoes);
}

$sql_sugestoes = "SELECT s.*, c.nome AS autor_nome, c.foto_perfil
                  FROM sugestao s
                  LEFT JOIN cadastro c ON s.usuario = c.matricula
                  $where_clause
                  ORDER BY s.id_sugestao DESC";
$res_sugestoes = mysqli_query($conexao, $sql_sugestoes);

// Contadores
$total_publicas = 0;
$total_privadas = 0;
$res_c = mysqli_query($conexao, "SELECT selecao, COUNT(*) as qtd FROM sugestao GROUP BY selecao");

if ($res_c) {
  while ($r = mysqli_fetch_assoc($res_c)) {
    if ($r['selecao'] == '1') $total_publicas = (int)$r['qtd'];
    if ($r['selecao'] == '0') $total_privadas = (int)$r['qtd'];
  }
}

$total_todas = $total_publicas + $total_privadas;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Moderação de Sugestões - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/admin.css">
  <link rel="stylesheet" href="../css/dashboard.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="top-container">
      <a href="admin.php" class="logo">
        <div class="logo-icon">
          <img src="<?php echo obterFotoPerfil('../'); ?>" alt="Foto de <?php echo htmlspecialchars($sessao_nome); ?>">
        </div>

        <div class="logo-text">
          <span class="titulo"><?php echo htmlspecialchars($sessao_nome); ?></span>
        </div>
      </a>

      <nav class="nav-links">
        <a href="../index.php" class="nav-link">Início</a>
        <a href="../cardapio/cardapio.php" class="nav-link">Cardápio</a>
        <a href="../sugestoes/sugestoes.php" class="nav-link">Sugestões</a>
        <a href="admin.php" class="nav-link active">Administração</a>
      </nav>

      <div class="topbar-actions">
        <a href="../logout.php" class="btn-logout" title="Sair da conta">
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

<main class="main" style="max-width: 1100px; margin: 0 auto; padding: 24px;">

  <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 24px; flex-wrap:wrap; gap:12px;">
    <div>
      <h1 style="font-size: 1.8rem; font-weight: 700; color: #0f172a;">Painel de Moderação de Sugestões</h1>
      <p style="color:#64748b; font-size: 0.95rem;">Modere ideias enviadas pelos estudantes, remova conteúdos indevidos e analise votos.</p>
    </div>

    <a href="admin.php" class="btn-primary" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
      ← Voltar ao Painel Geral
    </a>
  </div>

  <?php if (!empty($msg_sucesso)): ?>
    <div style="background:#dcfce7; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:20px; font-weight:600;">
      ✓ <?php echo htmlspecialchars($msg_sucesso); ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($msg_erro)): ?>
    <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:10px; margin-bottom:20px; font-weight:600;">
      ⚠ <?php echo htmlspecialchars($msg_erro); ?>
    </div>
  <?php endif; ?>

  <!-- Barra de Filtros -->
  <div class="filter-bar">
    <div class="filter-tabs">
      <a href="?visibilidade=todas&busca=<?php echo urlencode($filtro_busca); ?>" class="filter-pill <?php echo ($filtro_visibilidade === 'todas') ? 'active' : ''; ?>">
        Todas (<?php echo $total_todas; ?>)
      </a>

      <a href="?visibilidade=publica&busca=<?php echo urlencode($filtro_busca); ?>" class="filter-pill <?php echo ($filtro_visibilidade === 'publica') ? 'active' : ''; ?>">
        Públicas (<?php echo $total_publicas; ?>)
      </a>

      <a href="?visibilidade=privada&busca=<?php echo urlencode($filtro_busca); ?>" class="filter-pill <?php echo ($filtro_visibilidade === 'privada') ? 'active' : ''; ?>">
        Privadas (<?php echo $total_privadas; ?>)
      </a>
    </div>

    <form action="" method="GET" class="search-box">
      <input type="hidden" name="visibilidade" value="<?php echo htmlspecialchars($filtro_visibilidade); ?>">
      <input type="text" name="busca" class="search-input" placeholder="Buscar ideia, aluno ou matrícula..." value="<?php echo htmlspecialchars($filtro_busca); ?>">
      <button type="submit" class="btn-search">Buscar</button>

      <?php if (!empty($filtro_busca)): ?>
        <a href="?visibilidade=<?php echo htmlspecialchars($filtro_visibilidade); ?>" style="padding:8px 12px; background:#f1f5f9; color:#64748b; border-radius:8px; text-decoration:none; font-size:0.85rem; font-weight:600; display:flex; align-items:center;">Limpar</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Listagem das Sugestões -->
  <?php if ($res_sugestoes && mysqli_num_rows($res_sugestoes) > 0): ?>
    <?php while ($s = mysqli_fetch_assoc($res_sugestoes)): ?>
      <?php
        $sug_id = (int)$s['id_sugestao'];

        $q_likes = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) as c FROM avaliacao WHERE id_sugestao = $sug_id AND tipo = 'like'"));
        $q_dislikes = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) as c FROM avaliacao WHERE id_sugestao = $sug_id AND tipo = 'dislike'"));
        $q_curtir = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) as c FROM avaliacao WHERE id_sugestao = $sug_id AND tipo = 'curtir'"));

        $foto_autor = '../img/fotode-perfil.jpg';
        if (!empty($s['foto_perfil']) && file_exists(dirname(__DIR__) . '/perfil/uploads/' . $s['foto_perfil'])) {
          $foto_autor = '../perfil/uploads/' . htmlspecialchars($s['foto_perfil']);
        }
      ?>

      <div class="card-sug-item">
        <div style="flex:1;">
          <div class="sug-autor-box">
            <img src="<?php echo $foto_autor; ?>" alt="Foto" class="sug-autor-foto">

            <div>
              <div class="sug-autor-nome"><?php echo htmlspecialchars($s['autor_nome'] ?? 'Aluno'); ?></div>
              <div class="sug-autor-mat">Matrícula: <?php echo htmlspecialchars($s['usuario']); ?> • #<?php echo $sug_id; ?></div>
            </div>

            <div style="margin-left: 10px;">
              <?php if ($s['selecao'] == '1'): ?>
                <span class="badge badge-admin">Pública</span>
              <?php else: ?>
                <span class="badge badge-user">Privada (Só Cantina/Admin)</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="sug-texto">
            "<?php echo nl2br(htmlspecialchars($s['ideia'])); ?>"
          </div>

          <div class="sug-meta">
            <span class="voto-badge" style="color:#16a34a;">👍 <?php echo $q_likes['c'] ?? 0; ?> likes</span>
            <span class="voto-badge" style="color:#dc2626;">👎 <?php echo $q_dislikes['c'] ?? 0; ?> dislikes</span>
            <span class="voto-badge" style="color:#e11d48;">❤️ <?php echo $q_curtir['c'] ?? 0; ?> amei</span>
          </div>
        </div>

        <div>
          <a href="dashboard_sugestoes.php?deletar=<?php echo $sug_id; ?>" class="btn-del-sug" onclick="return confirm('Deseja excluir a sugestão #<?php echo $sug_id; ?>?');">
            🗑️ Excluir Sugestão
          </a>
        </div>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div style="background:#fff; border-radius:14px; border:1px solid #e2e8f0; padding:60px; text-align:center; color:#94a3b8;">
      <p style="font-size:1.1rem; font-weight:600; color:#64748b; margin-bottom:8px;">Nenhuma sugestão encontrada.</p>
      <p>Tente alterar os filtros de busca ou aguarde novas ideias dos alunos.</p>
    </div>
  <?php endif; ?>

</main>

</body>
</html>
