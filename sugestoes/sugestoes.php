<?php

date_default_timezone_set('America/Sao_Paulo');
require_once dirname(__DIR__) . '/sessao.php';
include '../conexao.php';

// Configuração do timer das sugestões (em horas)
define('TEMPO_SUGESTAO_HORAS', 1);
define('TEMPO_SUGESTAO_SEGUNDOS', (int)round(TEMPO_SUGESTAO_HORAS * 3600));

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';
$total_carrinho = isset($_SESSION["carrinho"]) ? count($_SESSION["carrinho"]) : 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $usuario = mysqli_real_escape_string($conexao, $_SESSION["matricula"]);
  $ideia = mysqli_real_escape_string($conexao, $_POST["ideia"]);
  $selecao = mysqli_real_escape_string($conexao, $_POST["selecao"]);

  $sql = "INSERT INTO sugestao (usuario, ideia, selecao, data)
          VALUES ('$usuario', '$ideia', '$selecao', NOW())";

  $resultado = mysqli_query($conexao, $sql);
  $novo_id = mysqli_insert_id($conexao);

  $is_ajax = isset($_POST['ajax'])
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
      'success' => (bool)$resultado,
      'id' => $novo_id,
      'ideia' => htmlspecialchars($_POST["ideia"]),
      'selecao' => $selecao,
      'nome' => htmlspecialchars($sessao_nome),
      'foto' => obterFotoPerfil('../'),
      'expira_ms' => (time() + TEMPO_SUGESTAO_SEGUNDOS) * 1000
    ]);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

// Captura o filtro de busca
$filtro_busca = isset($_GET['busca']) ? mysqli_real_escape_string($conexao, $_GET['busca']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bar do Terceirão - Lanches, Bebidas e Cantina</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/sugestoes.css?v=<?php echo time(); ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

  <script>
async function confirmarExclusao(id) {
  if (!confirm("Deseja realmente excluir sua sugestão?")) return;

  try {
    const resp = await fetch('deletar_sugestoes.php?id=' + id + '&ajax=1', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });

    const data = await resp.json();

    if (data && data.success) {
      const card = document.getElementById('sugestao-' + id);

      if (card) {
        card.classList.add('card-removendo');

        setTimeout(() => {
          card.remove();
          atualizarContadorSugestoes();
        }, 350);
      }

      mostrarToast('Sugestão excluída com sucesso!');
    } else {
      window.location.href = "deletar_sugestoes.php?id=" + id;
    }
  } catch (err) {
    console.error('Erro ao excluir sugestão:', err);
    window.location.href = "deletar_sugestoes.php?id=" + id;
  }
}

function aplicarFiltro() {
  const busca = document.getElementById('inputBusca').value;

  if (busca.trim()) {
    window.location.href = '?busca=' + encodeURIComponent(busca);
  } else {
    window.location.href = 'sugestoes.php';
  }
}

function limparFiltros() {
  window.location.href = 'sugestoes.php';
}

function mostrarToast(mensagem) {
  let toast = document.getElementById('toastSugestoes');

  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toastSugestoes';
    toast.className = 'toast-sucesso';
    toast.innerHTML = `
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
        <polyline points="22 4 12 14.01 9 11.01"/>
      </svg>
      <span class="toast-msg"></span>
    `;
    document.body.appendChild(toast);
  }

  const span = toast.querySelector('.toast-msg') || toast.querySelector('span');
  if (span) span.textContent = mensagem;

  toast.style.animation = 'none';
  void toast.offsetWidth;
  toast.style.animation = '';
}

function atualizarContadorSugestoes() {
  const contador = document.querySelector('.contador-sugestoes');
  const totalCards = document.querySelectorAll('.grade-sugestoes .card-perfil').length;

  if (contador) {
    contador.textContent = 'Mostrando ' + totalCards + ' sugestão(ões)';
  }
}

document.addEventListener('keypress', function (event) {
  if (event.key === 'Enter' && document.activeElement.id === 'inputBusca') {
    aplicarFiltro();
  }
});
  </script>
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

      <nav class="nav-links">
        <a href="../index.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Inicio</span>
        </a>

        <a href="../cardapio/cardapio.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
            <path d="M7 2v20"/>
            <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          </svg>
          <span>Cardapio</span>
        </a>

        <a href="../sugestoes/sugestoes.php" class="nav-link active">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestoes</span>
        </a>

        <a href="../carrinho/carrinho.php" class="nav-link cart-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span>Carrinho</span>
          <?php if ($total_carrinho > 0): ?>
            <span class="cart-badge"><?php echo $total_carrinho; ?></span>
          <?php endif; ?>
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
    <a href="../index.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span>Inicio</span>
    </a>

    <a href="../cardapio/cardapio.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
        <path d="M7 2v20"/>
        <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
      </svg>
      <span>Cardapio</span>
    </a>

    <a href="sugestoes.php" class="mobile-link active">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
      </svg>
      <span>Sugestoes</span>
    </a>

    <a href="../carrinho/carrinho.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="8" cy="21" r="1"/>
        <circle cx="19" cy="21" r="1"/>
        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
      </svg>
      <span>Carrinho</span>
      <?php if ($total_carrinho > 0): ?>
        <span class="mobile-badge"><?php echo $total_carrinho; ?></span>
      <?php endif; ?>
    </a>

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
  </div>
</nav>

<br><br>

<main class="sugestoes-pagina">
  <div class="sugestoes-container">

    <!-- Coluna esquerda: imagem vertical -->
    <aside class="imagem-sidebar-esquerda" aria-label="Imagem institucional">
      <div class="imagem-fixa-wrapper">
        <img src="../img/1terceiro.jpg" alt="Bar do Terceirão" class="imagem-vertical-poster">
      </div>
    </aside>

    <!-- Coluna central: formulário e feed -->
    <div class="sugestoes-conteudo">
      <form action="" method="post" class="form-sugestao">
        <label class="form-label" for="ideia">Digite aqui sua sugestão!</label>

        <div class="campo">
          <input type="text" id="ideia" name="ideia" placeholder="Ex: Adicionar açaí no cardápio" required>
        </div>

        <div class="campo campo-select">
          <select name="selecao" id="selecao" required>
            <option value="" disabled selected>Visibilidade da sugestão</option>
            <option value="1">Público</option>
            <option value="0">Privado</option>
          </select>
        </div>

        <button type="submit" class="btn-enviar">Enviar sugestão</button>
      </form>

      <h2>Sugestões Públicas</h2>

      <div class="grade-sugestoes">
        <?php
          $segundos_limite = TEMPO_SUGESTAO_SEGUNDOS;
          $condicao_tempo = "(s.data >= NOW() - INTERVAL $segundos_limite SECOND)";

          if (!empty($filtro_busca)) {
            $sql_publicas = "SELECT s.*, UNIX_TIMESTAMP(s.data) AS timestamp_criacao, c.nome, c.foto_perfil
                             FROM sugestao s
                             LEFT JOIN cadastro c ON s.usuario = c.matricula
                             WHERE s.selecao = '1' AND $condicao_tempo AND (s.ideia LIKE '%$filtro_busca%' OR c.nome LIKE '%$filtro_busca%')
                             ORDER BY s.id_sugestao DESC";
          } else {
            $sql_publicas = "SELECT s.*, UNIX_TIMESTAMP(s.data) AS timestamp_criacao, c.nome, c.foto_perfil
                             FROM sugestao s
                             LEFT JOIN cadastro c ON s.usuario = c.matricula
                             WHERE s.selecao = '1' AND $condicao_tempo
                             ORDER BY s.id_sugestao DESC";
          }

          $resultado_publicas = mysqli_query($conexao, $sql_publicas);

          if (!$resultado_publicas) {
            die("Erro na consulta: " . mysqli_error($conexao));
          }

          $total_sugestoes = mysqli_num_rows($resultado_publicas);
        ?>

        <?php if ($total_sugestoes == 0): ?>
          <div class="sem-resultados">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/>
              <path d="m21 21-4.35-4.35"/>
            </svg>

            <?php if (!empty($filtro_busca)): ?>
              <p>Nenhuma sugestão encontrada para "<strong><?php echo htmlspecialchars($filtro_busca); ?></strong>"</p>
            <?php else: ?>
              <p>Nenhuma sugestão pública ainda.</p>
            <?php endif; ?>
          </div>

        <?php else: ?>
          <p class="contador-sugestoes">Mostrando <?php echo $total_sugestoes; ?> sugestão(ões)</p>

          <?php while ($dados = mysqli_fetch_assoc($resultado_publicas)): ?>
            <?php
              $idsugestao = $dados["id_sugestao"];

              $like = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM avaliacao WHERE id_sugestao = '$idsugestao' AND tipo = 'like'"));
              $dislike = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM avaliacao WHERE id_sugestao = '$idsugestao' AND tipo = 'dislike'"));
              $curtir = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM avaliacao WHERE id_sugestao = '$idsugestao' AND tipo = 'curtir'"));

              $dono = (isset($_SESSION["matricula"]) && $dados["usuario"] == $_SESSION["matricula"]);
              $is_admin = (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] == 1);

              $user_mat = mysqli_real_escape_string($conexao, $_SESSION["matricula"] ?? '');
              $res_uv = mysqli_query($conexao, "SELECT tipo FROM avaliacao WHERE id_sugestao = '$idsugestao' AND usuario = '$user_mat' ORDER BY id_avaliacao DESC LIMIT 1");

              $user_votes = [];
              while ($uv = mysqli_fetch_assoc($res_uv)) {
                $user_votes[$uv['tipo']] = true;
              }

              $timestamp_criacao = !empty($dados['timestamp_criacao'])
                ? (int)$dados['timestamp_criacao']
                : (!empty($dados['data']) ? strtotime($dados['data']) : time());

              $expira_ms = ($timestamp_criacao + TEMPO_SUGESTAO_SEGUNDOS) * 1000;

              $foto_autor = '../img/fotode-perfil.jpg';
              if (!empty($dados['foto_perfil']) && file_exists(dirname(__DIR__) . '/perfil/uploads/' . $dados['foto_perfil'])) {
                $foto_autor = '../perfil/uploads/' . htmlspecialchars($dados['foto_perfil']);
              }
            ?>

            <article class="card-perfil" id="sugestao-<?php echo $idsugestao; ?>" data-id="<?php echo $idsugestao; ?>" data-expira="<?php echo $expira_ms; ?>">
              <div class="card-foto">
                <img src="<?php echo $foto_autor; ?>" alt="Foto de perfil de <?php echo $dados["nome"]; ?>">

                <?php if ($dono || $is_admin): ?>
                  <div class="card-acoes">
                    <?php if ($dono): ?>
                      <a class="acao acao-editar" href="editarsuge.php?id=<?php echo $idsugestao; ?>" title="Editar" aria-label="Editar">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <path d="M12 20h9"/>
                          <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                        </svg>
                      </a>
                    <?php endif; ?>

                    <a class="acao acao-excluir" href="javascript:confirmarExclusao(<?php echo $idsugestao; ?>)" title="Excluir" aria-label="Excluir">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                      </svg>
                    </a>
                  </div>
                <?php endif; ?>
              </div>

              <div class="card-conteudo">
                <h3 class="card-nome"><?php echo $dados["nome"]; ?></h3>

                <p class="card-desc"><?php echo $dados["ideia"]; ?></p>

                <footer class="card-rodape">
                  <div class="card-stats">
                    <a class="stat stat-like <?php echo !empty($user_votes['like']) ? 'ativo' : ''; ?>" data-id="<?php echo $idsugestao; ?>" data-tipo="like" href="votar.php?id=<?php echo $idsugestao; ?>&tipo=like" title="Curtir">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 10v12"/>
                        <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>
                      </svg>
                      <span><?php echo $like["total"]; ?></span>
                    </a>

                    <a class="stat stat-dislike <?php echo !empty($user_votes['dislike']) ? 'ativo' : ''; ?>" data-id="<?php echo $idsugestao; ?>" data-tipo="dislike" href="votar.php?id=<?php echo $idsugestao; ?>&tipo=dislike" title="Não curtir">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 14V2"/>
                        <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z"/>
                      </svg>
                      <span><?php echo $dislike["total"]; ?></span>
                    </a>
                  </div>

                  <a class="btn-curtir <?php echo !empty($user_votes['curtir']) ? 'ativo' : ''; ?>" data-id="<?php echo $idsugestao; ?>" data-tipo="curtir" href="votar.php?id=<?php echo $idsugestao; ?>&tipo=curtir" title="Amei">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    </svg>
                    <span><?php echo $curtir["total"]; ?></span>
                  </a>
                </footer>
              </div>
            </article>
          <?php endwhile; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Coluna direita: filtro de busca -->
    <aside class="filtros-sidebar">
      <div class="filtros-header">
        <h3>Filtros</h3>

        <?php if (!empty($filtro_busca)): ?>
          <button class="btn-limpar-filtros" onclick="limparFiltros()" title="Limpar filtros">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
              <path d="M3 3v5h5"/>
            </svg>
          </button>
        <?php endif; ?>
      </div>

      <div class="filtro-grupo">
        <label class="filtro-label">Buscar por nome</label>

        <div class="filtro-busca">
          <input type="text" id="inputBusca" class="input-filtro" placeholder="Ex: Açaí, Hambúrguer..." value="<?php echo htmlspecialchars($filtro_busca); ?>">

          <button class="btn-buscar" onclick="aplicarFiltro()" title="Buscar">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/>
              <path d="m21 21-4.35-4.35"/>
            </svg>
          </button>
        </div>
      </div>

      <?php if (!empty($filtro_busca)): ?>
        <div class="filtro-resultado">
          <p class="filtro-info">
            <strong>Buscando por:</strong> "<span><?php echo htmlspecialchars($filtro_busca); ?></span>"
          </p>
        </div>
      <?php endif; ?>
    </aside>

  </div>
</main>

<script>
const TEMPO_SUGESTAO_MS = <?php echo TEMPO_SUGESTAO_SEGUNDOS * 1000; ?>;

function vincularBotoesReacao(elemento) {
  const escopo = elemento || document;

  escopo.querySelectorAll('.stat-like, .stat-dislike, .btn-curtir').forEach(btn => {
    if (btn.dataset.boundAjax) return;
    btn.dataset.boundAjax = 'true';

    btn.addEventListener('click', async function (e) {
      e.preventDefault();

      const id = this.getAttribute('data-id') || (new URL(this.href, window.location.href)).searchParams.get('id');
      const tipo = this.getAttribute('data-tipo') || (new URL(this.href, window.location.href)).searchParams.get('tipo');
      if (!id || !tipo) return;

      this.classList.add('reaction-pop');
      setTimeout(() => this.classList.remove('reaction-pop'), 300);

      try {
        const resp = await fetch(`votar.php?id=${encodeURIComponent(id)}&tipo=${encodeURIComponent(tipo)}&ajax=1`, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const data = await resp.json();

        if (data && data.success) {
          const card = document.getElementById('sugestao-' + id);

          if (card) {
            const likeBtn = card.querySelector('.stat-like');
            const dislikeBtn = card.querySelector('.stat-dislike');
            const curtirBtn = card.querySelector('.btn-curtir');

            if (likeBtn) {
              const s = likeBtn.querySelector('span');
              if (s) s.textContent = data.total_like;
              likeBtn.classList.toggle('ativo', !!data.user_votes.like);
            }

            if (dislikeBtn) {
              const s = dislikeBtn.querySelector('span');
              if (s) s.textContent = data.total_dislike;
              dislikeBtn.classList.toggle('ativo', !!data.user_votes.dislike);
            }

            if (curtirBtn) {
              const s = curtirBtn.querySelector('span');
              if (s) s.textContent = data.total_curtir;
              curtirBtn.classList.toggle('ativo', !!data.user_votes.curtir);
            }
          }
        } else {
          window.location.href = this.href;
        }
      } catch (err) {
        console.error('Erro na requisição de voto:', err);
        window.location.href = this.href;
      }
    });
  });
}

function inserirNovoCardSugestao(data) {
  const grade = document.querySelector('.grade-sugestoes');
  if (!grade) return;

  const semResultados = grade.querySelector('.sem-resultados');
  if (semResultados) {
    semResultados.remove();
  }

  const expiraMs = data.expira_ms || (Date.now() + TEMPO_SUGESTAO_MS);
  const article = document.createElement('article');
  article.className = 'card-perfil card-novo-sugestao';
  article.id = 'sugestao-' + data.id;
  article.setAttribute('data-id', data.id);
  article.setAttribute('data-expira', expiraMs);

  article.innerHTML = `
    <div class="card-foto">
      <img src="${data.foto || '../img/fotode-perfil.jpg'}" alt="Foto de perfil de ${data.nome}">
      <div class="card-acoes">
        <a class="acao acao-editar" href="editarsuge.php?id=${data.id}" title="Editar" aria-label="Editar">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 20h9"/>
            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
          </svg>
        </a>
        <a class="acao acao-excluir" href="javascript:confirmarExclusao(${data.id})" title="Excluir" aria-label="Excluir">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 6h18"/>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
          </svg>
        </a>
      </div>
    </div>
    <div class="card-conteudo">
      <h3 class="card-nome">${data.nome}</h3>
      <p class="card-desc">${data.ideia}</p>
      <footer class="card-rodape">
        <div class="card-stats">
          <a class="stat stat-like" data-id="${data.id}" data-tipo="like" href="votar.php?id=${data.id}&tipo=like" title="Curtir">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M7 10v12"/>
              <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>
            </svg>
            <span>0</span>
          </a>
          <a class="stat stat-dislike" data-id="${data.id}" data-tipo="dislike" href="votar.php?id=${data.id}&tipo=dislike" title="Não curtir">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 14V2"/>
              <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z"/>
            </svg>
            <span>0</span>
          </a>
        </div>
        <a class="btn-curtir" data-id="${data.id}" data-tipo="curtir" href="votar.php?id=${data.id}&tipo=curtir" title="Amei">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
          </svg>
          <span>0</span>
        </a>
      </footer>
    </div>
  `;

  const primeiroCard = grade.querySelector('.card-perfil');
  if (primeiroCard) {
    grade.insertBefore(article, primeiroCard);
  } else {
    grade.appendChild(article);
  }

  vincularBotoesReacao(article);
  atualizarContadorSugestoes();
}

function verificarSugestoesExpiradas() {
  const agora = Date.now();

  document.querySelectorAll('.card-perfil[data-expira]').forEach(card => {
    const expiraEm = parseInt(card.getAttribute('data-expira'), 10);

    if (expiraEm && agora >= expiraEm) {
      card.classList.add('card-removendo');

      setTimeout(() => {
        card.remove();
        atualizarContadorSugestoes();
      }, 350);
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  vincularBotoesReacao(document);
  verificarSugestoesExpiradas();
  setInterval(verificarSugestoesExpiradas, 10000);

  const formSugestao = document.querySelector('.form-sugestao');
  if (formSugestao) {
    formSugestao.addEventListener('submit', async function (e) {
      e.preventDefault();

      const btn = formSugestao.querySelector('.btn-enviar');
      const inputIdeia = document.getElementById('ideia');
      if (!inputIdeia || !inputIdeia.value.trim()) return;

      const originalBtnText = btn ? btn.innerHTML : '';

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = 'Enviando...';
      }

      const formData = new FormData(formSugestao);
      formData.append('ajax', '1');

      try {
        const resp = await fetch('sugestoes.php', {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: formData
        });

        const data = await resp.json();

        if (data && data.success) {
          const foiPublica = data.selecao === '1';
          inputIdeia.value = '';
          mostrarToast(foiPublica ? 'Sugestão enviada com sucesso!' : 'Sugestão privada enviada com sucesso!');

          if (foiPublica) {
            inserirNovoCardSugestao(data);
          }
        } else {
          formSugestao.submit();
        }
      } catch (err) {
        console.error('Erro ao enviar sugestão:', err);
        formSugestao.submit();
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = originalBtnText;
        }
      }
    });
  }
});
</script>

<script src="../js/script.js"></script>

</body>
</html>
