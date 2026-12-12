<?php

require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';

// Dados do usuário logado na sessão
$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';
$sessao_matricula = !empty($_SESSION['matricula']) ? $_SESSION['matricula'] : '';

// Busca dados completos do usuário no banco
$mat = mysqli_real_escape_string($conexao, $sessao_matricula);
$usuario = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT * FROM cadastro WHERE matricula = '$mat'"));

// Foto de perfil do usuário (ou padrão)
$foto_src = '../img/fotode-perfil.jpg';

if (!empty($usuario['foto_perfil']) && file_exists(__DIR__ . '/uploads/' . $usuario['foto_perfil'])) {
  $foto_src = 'uploads/' . htmlspecialchars($usuario['foto_perfil']);
}

// Busca sugestões do usuário
$resultado_sugestoes = mysqli_query(
  $conexao,
  "SELECT s.*,
    (SELECT COUNT(*) FROM avaliacao WHERE id_sugestao = s.id_sugestao AND tipo = 'like') AS total_like,
    (SELECT COUNT(*) FROM avaliacao WHERE id_sugestao = s.id_sugestao AND tipo = 'dislike') AS total_dislike,
    (SELECT COUNT(*) FROM avaliacao WHERE id_sugestao = s.id_sugestao AND tipo = 'curtir') AS total_curtir
  FROM sugestao s
  WHERE s.usuario = '$mat'
  ORDER BY s.id_sugestao DESC"
);

$sugestoes = mysqli_fetch_all($resultado_sugestoes, MYSQLI_ASSOC);
$total_sugestoes = count($sugestoes);

$publicas = [];
$privadas = [];
$total_likes = 0;

foreach ($sugestoes as $s) {
  if ($s['selecao'] == '1') {
    $publicas[] = $s;
  } else {
    $privadas[] = $s;
  }

  $total_likes += $s['total_like'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Perfil de <?php echo htmlspecialchars($sessao_nome); ?> — Bar do Terceirão</title>
  <meta name="description" content="Veja o perfil de <?php echo htmlspecialchars($sessao_nome); ?> no Bar do Terceirão.">

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/perfil.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="top-container">
      <a href="perfil.php" class="logo">
        <div class="logo-icon">
          <img id="navbarFotoPerfil" src="<?php echo $foto_src; ?>" alt="Foto de <?php echo htmlspecialchars($sessao_nome); ?>">
        </div>

        <div class="logo-text">
          <span class="titulo"><?php echo htmlspecialchars($sessao_nome); ?></span>
        </div>
      </a>

      <nav class="nav-links">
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

        <a href="../carrinho/carrinho.php" class="nav-link cart-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span>Carrinho</span>
        </a>

        <?php if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] == 1): ?>
          <a href="../admin/admin.php" class="nav-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="9" rx="1"/>
              <rect x="14" y="3" width="7" height="5" rx="1"/>
              <rect x="14" y="12" width="7" height="9" rx="1"/>
              <rect x="3" y="16" width="7" height="5" rx="1"/>
            </svg>
            <span>Dashboard</span>
          </a>
        <?php endif; ?>
      </nav>

      <div class="topbar-actions">
        <a href="../logout.php" class="btn-logout" title="Sair da conta">
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
          </svg>
        </a>

        <button class="mobile-menu-btn" id="menuBtn" aria-label="Abrir menu">
          <span class="hamburger-line"></span>
          <span class="hamburger-line"></span>
          <span class="hamburger-line"></span>
        </button>
      </div>
    </div>
  </div>
</header>

<div class="mobile-menu-overlay" id="menuOverlay"></div>

<nav class="mobile-menu" id="mobileMenu">
  <div class="mobile-menu-header">
    <span class="mobile-menu-title">Menu</span>

    <button class="mobile-menu-close" id="menuClose" aria-label="Fechar menu">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 6 6 18"/>
        <path d="m6 6 12 12"/>
      </svg>
    </button>
  </div>

  <div class="mobile-menu-links">
    <?php if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] == 1): ?>
      <a href="../admin/admin.php" class="mobile-link">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="9" rx="1"/>
          <rect x="14" y="3" width="7" height="5" rx="1"/>
          <rect x="14" y="12" width="7" height="9" rx="1"/>
          <rect x="3" y="16" width="7" height="5" rx="1"/>
        </svg>
        <span>Dashboard</span>
      </a>
    <?php endif; ?>

    <a href="../index.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span>Início</span>
    </a>

    <a href="../sugestoes/sugestoes.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
      </svg>
      <span>Sugestões</span>
    </a>

    <a href="perfil.php" class="mobile-link active">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="8" r="5"/>
        <path d="M20 21a8 8 0 1 0-16 0"/>
      </svg>
      <span>Perfil</span>
    </a>

    <a href="../logout.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      <span>Sair</span>
    </a>
  </div>
</nav>

<div class="perfil-wrapper">

  <!-- CAPA -->
  <div class="perfil-cover">
    <div class="perfil-cover-overlay"></div>
  </div>

  <!-- HERO: Avatar + Nome -->
  <div class="perfil-hero">
    <?php if (isset($_GET['foto_ok'])): ?>
      <div style="background: rgba(34, 197, 94, 0.15); border: 1px solid #22c55e; color: #15803d; padding: 10px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 600; font-size: 0.9rem;">
        Foto de perfil atualizada com sucesso!
      </div>
    <?php elseif (isset($_GET['foto_erro'])): ?>
      <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #b91c1c; padding: 10px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 600; font-size: 0.9rem;">
        <?php echo htmlspecialchars($_GET['foto_erro']); ?>
      </div>
    <?php endif; ?>

    <div class="perfil-hero-inner">
      <div class="perfil-avatar-wrap">
        <div class="perfil-avatar">
          <img id="avatarFotoPerfil" src="<?php echo $foto_src; ?>" alt="Foto de perfil de <?php echo htmlspecialchars($sessao_nome); ?>">
        </div>
        <span class="perfil-status-dot" title="Online"></span>
      </div>

      <!-- Botão de alterar foto de perfil -->
      <form id="formFotoPerfil" action="upload.php" method="post" enctype="multipart/form-data" class="perfil-upload-form" onsubmit="return false;">
        <label for="fileToUpload" class="perfil-upload-btn" title="Alterar foto de perfil">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
            <circle cx="12" cy="13" r="4"/>
          </svg>
          Alterar Foto
        </label>

        <input type="file" name="fileToUpload" id="fileToUpload" accept="image/*" style="display:none;" onchange="abrirAjusteFoto(this)">
      </form>

      <div class="perfil-identity">
        <h1 class="perfil-nome"><?php echo htmlspecialchars($sessao_nome); ?></h1>

        <p class="perfil-matricula">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="5" width="20" height="14" rx="2"/>
            <line x1="2" y1="10" x2="22" y2="10"/>
          </svg>
          Matrícula: <?php echo htmlspecialchars($sessao_matricula); ?>
        </p>
      </div>
    </div>
  </div>

  <!-- BODY: 3 colunas -->
  <div class="perfil-body">

    <!-- Coluna esquerda: Sobre -->
    <aside class="perfil-sidebar-left">

      <!-- Estatísticas -->
      <div class="perfil-card">
        <h2 class="perfil-card-title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="20" x2="18" y2="10"/>
            <line x1="12" y1="20" x2="12" y2="4"/>
            <line x1="6" y1="20" x2="6" y2="14"/>
          </svg>
          Estatísticas
        </h2>

        <div class="perfil-stats-grid">
          <div class="stat-box">
            <div class="stat-box-num"><?php echo $total_sugestoes; ?></div>
            <div class="stat-box-label">Ideias</div>
          </div>

          <div class="stat-box">
            <div class="stat-box-num"><?php echo count($publicas); ?></div>
            <div class="stat-box-label">Públicas</div>
          </div>

          <div class="stat-box">
            <div class="stat-box-num"><?php echo count($privadas); ?></div>
            <div class="stat-box-label">Privadas</div>
          </div>

          <div class="stat-box">
            <div class="stat-box-num"><?php echo $total_likes; ?></div>
            <div class="stat-box-label">Curtidas</div>
          </div>
        </div>
      </div>

      <!-- Informações -->
      <div class="perfil-card">
        <h2 class="perfil-card-title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
          </svg>
          Sobre
        </h2>

        <ul class="perfil-info-list">
          <li class="perfil-info-item">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="8" r="5"/>
              <path d="M20 21a8 8 0 1 0-16 0"/>
            </svg>
            <?php echo htmlspecialchars($sessao_nome); ?>
          </li>

          <li class="perfil-info-item">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2"/>
              <line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
            <?php echo htmlspecialchars($sessao_matricula); ?>
          </li>

          <li class="perfil-info-item">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <?php echo ($usuario['tipo_usuario'] == 1) ? 'Administrador' : 'Usuário'; ?>
          </li>
        </ul>
      </div>

    </aside>

    <!-- Coluna central: Ideias -->
    <main class="perfil-main">

      <div class="perfil-tabs" role="tablist">
        <button class="perfil-tab active" id="tab-todas" onclick="mostrarTab('todas')" role="tab" aria-selected="true">
          Todas (<?php echo $total_sugestoes; ?>)
        </button>

        <button class="perfil-tab" id="tab-publicas" onclick="mostrarTab('publicas')" role="tab">
          Públicas (<?php echo count($publicas); ?>)
        </button>

        <button class="perfil-tab" id="tab-privadas" onclick="mostrarTab('privadas')" role="tab">
          Privadas (<?php echo count($privadas); ?>)
        </button>
      </div>

      <h2 class="perfil-section-title">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-1H1a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2z"/>
        </svg>
        Ideias Fornecidas
        <span class="count-badge"><?php echo $total_sugestoes; ?></span>
      </h2>

      <div id="lista-sugestoes">
        <?php if (empty($sugestoes)): ?>
          <div class="perfil-empty">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/>
              <line x1="8" y1="12" x2="16" y2="12"/>
            </svg>
            <p>Você ainda não enviou nenhuma ideia.</p>
            <p style="margin-top:8px;font-size:0.82rem;">
              <a href="../sugestoes/sugestoes.php" style="color:var(--primary);text-decoration:none;font-weight:600;">Enviar primeira sugestão →</a>
            </p>
          </div>
        <?php else: ?>
          <?php $i = 1; foreach ($sugestoes as $sug): ?>
            <article class="perfil-sugestao-card" data-visib="<?php echo ($sug['selecao'] == '1') ? 'publica' : 'privada'; ?>" style="animation-delay: <?php echo ($i - 1) * 0.05; ?>s">
              <div class="sugestao-left">
                <div class="sugestao-num"><?php echo $i; ?></div>

                <div>
                  <div class="sugestao-text"><?php echo htmlspecialchars($sug['ideia']); ?></div>

                  <div class="sugestao-meta">
                    <?php if ($sug['selecao'] != '1'): ?>
                      <span class="sugestao-privado">
                        <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <rect x="3" y="11" width="18" height="11" rx="2"/>
                          <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        Privado
                      </span>
                    <?php else: ?>
                      <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="2" y1="12" x2="22" y2="12"/>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                      </svg>
                      Público
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </article>
          <?php $i++; endforeach; ?>
        <?php endif; ?>
      </div>

    </main>

    <!-- Coluna direita: TimeLapse -->
    <aside class="perfil-sidebar-right">

      <div class="perfil-card timelapse-section">
        <h2 class="perfil-card-title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="12 6 12 12 16 14"/>
          </svg>
          TimeLapse
        </h2>

        <?php if (empty($sugestoes)): ?>
          <p style="font-size:0.82rem;color:var(--text-muted);">Nenhuma atividade ainda.</p>
        <?php else: ?>
          <?php foreach (array_slice($sugestoes, 0, 8) as $sug): ?>
            <div class="timelapse-item">
              <span class="timelapse-dot"></span>

              <div>
                <strong style="font-size:0.82rem;color:var(--text);">
                  "<?php echo htmlspecialchars(mb_strtolower(mb_substr($sug['ideia'], 0, 28, 'UTF-8'), 'UTF-8')); ?><?php echo mb_strlen($sug['ideia'], 'UTF-8') > 28 ? '...' : ''; ?>"
                </strong>

                <div style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">
                  Postado &bull; Ideia #<?php echo $sug['id_sugestao']; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Link rápido para sugestões -->
      <div class="perfil-card" style="text-align:center;">
        <h2 class="perfil-card-title" style="justify-content:center;">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 5v14"/>
            <path d="M5 12h14"/>
          </svg>
          Nova Ideia
        </h2>

        <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:14px;">Tem uma ideia nova? Envie sua sugestão!</p>

        <a
          href="../sugestoes/sugestoes.php"
          style="display:inline-block;background:var(--primary);color:#fff;text-decoration:none;padding:10px 22px;border-radius:var(--radius-full);font-size:0.88rem;font-weight:600;transition:all var(--transition);box-shadow:0 2px 8px rgba(26,95,60,0.3);"
          onmouseover="this.style.background='var(--primary-dark)';this.style.transform='translateY(-2px)'"
          onmouseout="this.style.background='var(--primary)';this.style.transform='none'"
        >
          Enviar Sugestão →
        </a>
      </div>

    </aside>

  </div>

</div>

<!-- MODAL DE AJUSTE / RECORTE DE FOTO -->
<div class="crop-modal-overlay" id="cropModal">
  <div class="crop-modal-card">
    <div class="crop-modal-header">
      <h3 class="crop-modal-title">Ajustar Foto de Perfil</h3>

      <button type="button" class="crop-modal-close" onclick="fecharAjusteFoto()" aria-label="Fechar">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <div class="crop-viewport-wrapper" id="cropViewport" title="Clique e arraste para posicionar">
      <canvas id="cropCanvas" width="280" height="280"></canvas>
    </div>

    <div class="crop-hint">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="5 9 2 12 5 15"></polyline>
        <polyline points="9 5 12 2 15 5"></polyline>
        <polyline points="15 19 12 22 9 19"></polyline>
        <polyline points="19 9 22 12 19 15"></polyline>
        <line x1="2" y1="12" x2="22" y2="12"></line>
        <line x1="12" y1="2" x2="12" y2="22"></line>
      </svg>
      Arraste a foto para enquadrar no círculo
    </div>

    <div class="crop-controls">
      <button type="button" class="crop-zoom-btn" onclick="ajustarZoom(-0.15)" title="Diminuir Zoom">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
      </button>

      <input type="range" class="crop-zoom-slider" id="cropZoomSlider" min="0.5" max="3" step="0.01" value="1" title="Ajustar Zoom">

      <button type="button" class="crop-zoom-btn" onclick="ajustarZoom(0.15)" title="Aumentar Zoom">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/>
          <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
      </button>

      <button type="button" class="crop-rotate-btn" onclick="girarFoto()" title="Girar 90°">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
        </svg>
      </button>
    </div>

    <div class="crop-footer-actions">
      <button type="button" class="btn-crop-cancelar" onclick="fecharAjusteFoto()">Cancelar</button>

      <button type="button" class="btn-crop-salvar" id="btnSalvarFoto" onclick="salvarFotoAjustada()">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
        Salvar Foto
      </button>
    </div>
  </div>
</div>

<script>
// Menu mobile
const menuBtn = document.getElementById('menuBtn');
const menuOverlay = document.getElementById('menuOverlay');
const mobileMenu = document.getElementById('mobileMenu');
const menuClose = document.getElementById('menuClose');

function openMenu() {
  mobileMenu.classList.add('open');
  menuOverlay.classList.add('open');
}

function closeMenu() {
  mobileMenu.classList.remove('open');
  menuOverlay.classList.remove('open');
}

if (menuBtn) {
  menuBtn.addEventListener('click', openMenu);
}

if (menuClose) {
  menuClose.addEventListener('click', closeMenu);
}

if (menuOverlay) {
  menuOverlay.addEventListener('click', closeMenu);
}

// Filtro de tabs
function mostrarTab(tipo) {
  document.querySelectorAll('.perfil-tab').forEach(b => b.classList.remove('active'));

  const tabBtn = document.getElementById('tab-' + tipo);
  if (tabBtn) tabBtn.classList.add('active');

  document.querySelectorAll('.perfil-sugestao-card').forEach(card => {
    const v = card.dataset.visib;

    if (tipo === 'todas') {
      card.style.display = '';
    } else if (tipo === 'publicas') {
      card.style.display = (v === 'publica') ? '' : 'none';
    } else {
      card.style.display = (v === 'privada') ? '' : 'none';
    }
  });
}

// Editor de recorte / ajuste de foto de perfil
let cropImg = new Image();
let cropX = 0;
let cropY = 0;
let cropBaseScale = 1;
let cropZoom = 1;
let cropRotation = 0;
let isDragging = false;
let dragStartX = 0;
let dragStartY = 0;

function obterElementosCrop() {
  return {
    modal: document.getElementById('cropModal'),
    canvas: document.getElementById('cropCanvas'),
    slider: document.getElementById('cropZoomSlider'),
    viewport: document.getElementById('cropViewport'),
    btnSalvar: document.getElementById('btnSalvarFoto'),
    input: document.getElementById('fileToUpload')
  };
}

function abrirAjusteFoto(input) {
  if (!input.files || !input.files[0]) return;

  const file = input.files[0];

  if (!file.type.startsWith('image/')) {
    alert('Por favor, selecione um arquivo de imagem válido.');
    input.value = '';
    return;
  }

  const reader = new FileReader();

  reader.onload = function (e) {
    cropImg = new Image();

    cropImg.onload = function () {
      cropRotation = 0;
      cropZoom = 1;
      cropX = 0;
      cropY = 0;

      const els = obterElementosCrop();
      if (els.slider) els.slider.value = 1;

      const canvasSize = 280;
      cropBaseScale = Math.max(canvasSize / cropImg.width, canvasSize / cropImg.height);

      if (els.modal) els.modal.classList.add('ativo');
      desenharCrop();
    };

    cropImg.src = e.target.result;
  };

  reader.readAsDataURL(file);
}

function fecharAjusteFoto() {
  const els = obterElementosCrop();
  if (els.modal) els.modal.classList.remove('ativo');
  if (els.input) els.input.value = '';
}

function desenharCrop() {
  const els = obterElementosCrop();
  if (!els.canvas) return;

  const ctx = els.canvas.getContext('2d');
  const w = els.canvas.width;
  const h = els.canvas.height;

  ctx.clearRect(0, 0, w, h);

  ctx.save();
  ctx.translate(w / 2, h / 2);
  ctx.translate(cropX, cropY);
  ctx.rotate((cropRotation * Math.PI) / 180);

  const currentScale = cropBaseScale * cropZoom;
  ctx.scale(currentScale, currentScale);
  ctx.drawImage(cropImg, -cropImg.width / 2, -cropImg.height / 2);
  ctx.restore();
}

function ajustarZoom(delta) {
  let novoZoom = cropZoom + delta;
  novoZoom = Math.max(0.5, Math.min(3, novoZoom));
  cropZoom = novoZoom;

  const els = obterElementosCrop();
  if (els.slider) els.slider.value = novoZoom;

  desenharCrop();
}

function girarFoto() {
  cropRotation = (cropRotation + 90) % 360;

  const isRotated = (cropRotation === 90 || cropRotation === 270);
  const imgW = isRotated ? cropImg.height : cropImg.width;
  const imgH = isRotated ? cropImg.width : cropImg.height;

  cropBaseScale = Math.max(280 / imgW, 280 / imgH);
  desenharCrop();
}

document.addEventListener('DOMContentLoaded', function () {
  const els = obterElementosCrop();

  if (els.slider) {
    els.slider.addEventListener('input', function () {
      cropZoom = parseFloat(this.value);
      desenharCrop();
    });
  }

  if (els.viewport) {
    els.viewport.addEventListener('mousedown', function (e) {
      isDragging = true;
      dragStartX = e.clientX - cropX;
      dragStartY = e.clientY - cropY;
    });

    window.addEventListener('mousemove', function (e) {
      if (!isDragging) return;
      cropX = e.clientX - dragStartX;
      cropY = e.clientY - dragStartY;
      desenharCrop();
    });

    window.addEventListener('mouseup', function () {
      isDragging = false;
    });

    els.viewport.addEventListener('touchstart', function (e) {
      if (e.touches.length === 1) {
        isDragging = true;
        dragStartX = e.touches[0].clientX - cropX;
        dragStartY = e.touches[0].clientY - cropY;
      }
    }, { passive: false });

    window.addEventListener('touchmove', function (e) {
      if (!isDragging || e.touches.length !== 1) return;
      cropX = e.touches[0].clientX - dragStartX;
      cropY = e.touches[0].clientY - dragStartY;
      desenharCrop();
    }, { passive: false });

    window.addEventListener('touchend', function () {
      isDragging = false;
    });

    els.viewport.addEventListener('wheel', function (e) {
      e.preventDefault();
      const delta = e.deltaY < 0 ? 0.08 : -0.08;
      ajustarZoom(delta);
    }, { passive: false });
  }
});

function salvarFotoAjustada() {
  const els = obterElementosCrop();
  if (!els.btnSalvar) return;

  els.btnSalvar.disabled = true;
  els.btnSalvar.innerHTML = `
    <svg class="spinner" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 0.8s linear infinite;">
      <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
      <path d="M12 2a10 10 0 0 1 10 10"></path>
    </svg>
    Salvando...
  `;

  const exportSize = 400;
  const exportCanvas = document.createElement('canvas');
  exportCanvas.width = exportSize;
  exportCanvas.height = exportSize;

  const exportCtx = exportCanvas.getContext('2d');
  const ratio = exportSize / 280;

  exportCtx.save();
  exportCtx.translate(exportSize / 2, exportSize / 2);
  exportCtx.translate(cropX * ratio, cropY * ratio);
  exportCtx.rotate((cropRotation * Math.PI) / 180);

  const finalScale = cropBaseScale * cropZoom * ratio;
  exportCtx.scale(finalScale, finalScale);
  exportCtx.drawImage(cropImg, -cropImg.width / 2, -cropImg.height / 2);
  exportCtx.restore();

  exportCanvas.toBlob(function (blob) {
    if (!blob) {
      alert('Não foi possível processar a imagem.');
      els.btnSalvar.disabled = false;
      els.btnSalvar.innerHTML = 'Salvar Foto';
      return;
    }

    const formData = new FormData();
    formData.append('fileToUpload', blob, 'avatar.jpg');
    formData.append('is_ajax', '1');

    fetch('upload.php', {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(response => response.json())
      .then(data => {
        if (data.sucesso) {
          const timestamp = Date.now();
          const novaUrl = 'uploads/' + data.foto + '?t=' + timestamp;

          const avatarEl = document.getElementById('avatarFotoPerfil');
          if (avatarEl) avatarEl.src = novaUrl;

          const navbarEl = document.getElementById('navbarFotoPerfil');
          if (navbarEl) navbarEl.src = novaUrl;

          fecharAjusteFoto();

          const alertDiv = document.createElement('div');
          alertDiv.style.cssText = 'position:fixed;top:90px;right:20px;background:#22c55e;color:#fff;padding:12px 20px;border-radius:10px;font-weight:600;font-size:0.9rem;box-shadow:0 4px 14px rgba(0,0,0,0.25);z-index:9999;transition:all 0.3s;';
          alertDiv.textContent = 'Foto de perfil atualizada com sucesso!';
          document.body.appendChild(alertDiv);

          setTimeout(() => {
            alertDiv.style.opacity = '0';
            alertDiv.style.transform = 'translateY(-10px)';
            setTimeout(() => alertDiv.remove(), 300);
          }, 3000);
        } else {
          alert(data.erro || 'Ocorreu um erro ao salvar a foto.');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Erro de conexão ao enviar a foto.');
      })
      .finally(() => {
        els.btnSalvar.disabled = false;
        els.btnSalvar.innerHTML = `
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"/>
          </svg>
          Salvar Foto
        `;
      });
  }, 'image/jpeg', 0.92);
}
</script>

</body>
</html>
