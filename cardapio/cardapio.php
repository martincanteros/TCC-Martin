<?php

require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';
require_once dirname(__DIR__) . '/carrinho/carrinho_helper.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';
$pagina_atual = basename($_SERVER['PHP_SELF']);

// Adiciona o produto ao carrinho
if ($_POST) {
  $id_produto = isset($_POST["id_produto"]) ? intval($_POST["id_produto"]) : 0;

  if (isset($_POST["nome"]) && isset($_POST["preco"])) {
    $nome_post = trim($_POST["nome"]);
    $preco_post = floatval($_POST["preco"]);

    if ($id_produto > 0) {
      $codigo = $id_produto . "::" . $nome_post . "::" . $preco_post;
    } else {
      $codigo = $nome_post . "-" . $preco_post;
    }
  } else {
    $codigo = isset($_POST["codigo"]) ? $_POST["codigo"] : '';
  }

  $item_info = decodificarItemCarrinho($codigo, $conexao);
  $estoque_disponivel = $item_info['estoque'] !== null ? intval($item_info['estoque']) : 999;

  $is_ajax = isset($_POST['ajax'])
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

  // Se não há estoque disponível, barra adição
  if ($estoque_disponivel <= 0) {
    if ($is_ajax) {
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode([
        'success' => false,
        'mensagem' => 'Este item acabou de esgotar!'
      ]);
      exit;
    }

    header("Location: cardapio.php?esgotado=1");
    exit;
  }

  // Conta quantos já existem no carrinho
  $qtd_ja_carrinho = 0;

  if (isset($_SESSION["carrinho"]) && is_array($_SESSION["carrinho"])) {
    foreach ($_SESSION["carrinho"] as $c_item) {
      $dec_c = decodificarItemCarrinho($c_item, $conexao);

      if (($item_info['id_produto'] && $dec_c['id_produto'] == $item_info['id_produto']) || ($dec_c['nome'] === $item_info['nome'])) {
        $qtd_ja_carrinho++;
      }
    }
  }

  $qtd_desejada = isset($_POST["quantidade"]) ? max(1, intval($_POST["quantidade"])) : 1;
  $qtd_permitida = max(0, min($qtd_desejada, $estoque_disponivel - $qtd_ja_carrinho));

  if ($qtd_permitida <= 0) {
    if ($is_ajax) {
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode([
        'success' => false,
        'mensagem' => 'Limite do estoque atingido no seu carrinho!'
      ]);
      exit;
    }

    header("Location: cardapio.php?limite_estoque=1");
    exit;
  }

  if (!isset($_SESSION["carrinho"])) {
    $_SESSION["carrinho"] = [];
  }

  for ($i = 0; $i < $qtd_permitida; $i++) {
    $_SESSION["carrinho"][] = $codigo;
  }

  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
      'success' => true,
      'total' => count($_SESSION["carrinho"]),
      'nome' => $item_info['nome'],
      'quantidade' => $qtd_permitida
    ]);
    exit;
  }

  header("Location: cardapio.php?adicionado=1");
  exit;
}

$total_carrinho = isset($_SESSION["carrinho"]) ? count($_SESSION["carrinho"]) : 0;

$sqlp = "SELECT * FROM produto WHERE quantidade > 0 ORDER BY id_produto DESC";
$resultadop = mysqli_query($conexao, $sqlp);
$total_prods_disponiveis = $resultadop ? mysqli_num_rows($resultadop) : 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bar do Terceirão - Lanches, Bebidas e Cantina</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/cardapio.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        <a href="../index.php" class="nav-link <?= $pagina_atual == 'index.php' ? 'active' : '' ?>">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Inicio</span>
        </a>

        <a href="cardapio.php" class="nav-link <?= $pagina_atual == 'cardapio.php' ? 'active' : '' ?>">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
            <path d="M7 2v20"/>
            <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          </svg>
          <span>Cardapio</span>
        </a>

        <a href="../sugestoes/sugestoes.php" class="nav-link <?= $pagina_atual == 'sugestoes.php' ? 'active' : '' ?>">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestoes</span>
        </a>

        <a href="../carrinho/carrinho.php" class="nav-link cart-link <?= $pagina_atual == 'carrinho.php' ? 'active' : '' ?>">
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
          <a href="../admin/admin.php" class="nav-link <?= $pagina_atual == 'admin.php' ? 'active' : '' ?>">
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

    <a href="cardapio.php" class="mobile-link active">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
        <path d="M7 2v20"/>
        <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
      </svg>
      <span>Cardapio</span>
    </a>

    <a href="../sugestoes/sugestoes.php" class="mobile-link">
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

<!-- Hero do Cardápio -->
<section class="cardapio-hero">
  <h1 class="cardapio-hero-title">Cardápio</h1>
  <p class="cardapio-hero-desc">Confira todos os lanches e bebidas disponíveis. Escolha, adicione ao carrinho e retire no intervalo!</p>
</section>

<!-- Barra de Admin -->
<?php if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] == 1): ?>
  <div class="cardapio-admin-bar">
    <a href="criar_pedido.php" class="cardapio-admin-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 5v14"/>
        <path d="M5 12h14"/>
      </svg>
      Gerenciar Produtos
    </a>
  </div>
<?php endif; ?>

<!-- Grid de Produtos -->
<div class="cardapio-container">
  <div class="cardapio-grid">
    <?php if ($total_prods_disponiveis > 0): ?>
      <?php while ($linha = mysqli_fetch_assoc($resultadop)): ?>
        <?php
          $id_prod = intval($linha['id_produto']);
          $produto = $linha['nome'];
          $preco = $linha['preco'];
          $estoque_item = intval($linha['quantidade']);
        ?>

        <article class="card-comida">
          <div class="card-foto">
            <?php if (!empty($linha['imagem']) && file_exists('../img/' . $linha['imagem'])): ?>
              <img src="../img/<?php echo htmlspecialchars($linha['imagem']); ?>" alt="<?php echo htmlspecialchars($produto); ?>">
            <?php else: ?>
              <img src="../img/fotode-perfil.jpg" alt="Foto de <?php echo htmlspecialchars($produto); ?>">
            <?php endif; ?>
          </div>

          <div class="card-conteudo">
            <h3 class="card-nome"><?php echo htmlspecialchars($produto); ?></h3>

            <span class="card-preco">
              <span class="card-preco-cifrao">R$</span><?php echo number_format((float)$preco, 2, ',', '.'); ?>
            </span>

            <div class="quantidade-control" data-max="<?php echo $estoque_item; ?>">
              <button type="button" onclick="diminuirQuantidade(this)">−</button>
              <span class="quantidade-valor">1</span>
              <button type="button" onclick="aumentarQuantidade(this)">+</button>
            </div>

            <form method="post" action="">
              <input type="hidden" name="id_produto" value="<?php echo $id_prod; ?>">
              <input type="hidden" name="nome" value="<?php echo htmlspecialchars($linha['nome']); ?>">
              <input type="hidden" name="preco" value="<?php echo htmlspecialchars($linha['preco']); ?>">
              <input type="hidden" name="quantidade" class="input-quantidade" value="1">
              <button type="submit">Adicionar ao carrinho</button>
            </form>
          </div>
        </article>
      <?php endwhile; ?>
    <?php else: ?>
      <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: var(--text-muted);">
        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 14px; opacity: 0.6;">
          <path d="m2 2 20 20"/>
          <path d="M7 2v20"/>
          <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          <path d="M3 2v7c0 1.1.9 2 2 2h4"/>
        </svg>
        <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 6px; color: var(--text-main);">Cardápio Vazio</h3>
        <p style="font-size: 0.95rem;">No momento todos os produtos estão esgotados no estoque. Volte em breve!</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if (isset($_GET['adicionado'])): ?>
  <div class="toast-sucesso" id="toastSucesso">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
      <polyline points="22 4 12 14.01 9 11.01"/>
    </svg>
    <span>Item adicionado ao carrinho!</span>
  </div>
<?php endif; ?>

<script>
function aumentarQuantidade(botao) {
  const container = botao.parentElement;
  const maxEstoque = parseInt(container.getAttribute('data-max'), 10) || 999;
  const valor = container.querySelector('.quantidade-valor');
  let numero = parseInt(valor.textContent, 10) || 1;

  if (numero < maxEstoque) {
    numero++;
    valor.textContent = numero;

    const cardConteudo = container.parentElement;
    const inputQtd = cardConteudo.querySelector('.input-quantidade');
    if (inputQtd) inputQtd.value = numero;
  } else {
    mostrarToastSucesso('Máximo em estoque atingido (' + maxEstoque + ')');
  }
}

function diminuirQuantidade(botao) {
  const container = botao.parentElement;
  const valor = container.querySelector('.quantidade-valor');
  let numero = parseInt(valor.textContent, 10) || 1;

  if (numero > 1) {
    numero--;
    valor.textContent = numero;

    const cardConteudo = container.parentElement;
    const inputQtd = cardConteudo.querySelector('.input-quantidade');
    if (inputQtd) inputQtd.value = numero;
  }
}

function atualizarBadgeCarrinho(total) {
  if (total <= 0) return;

  const cartLink = document.querySelector('.nav-link.cart-link');
  if (cartLink) {
    let badge = cartLink.querySelector('.cart-badge');

    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'cart-badge';
      cartLink.appendChild(badge);
    }

    badge.textContent = total;
    badge.classList.remove('badge-bump');
    void badge.offsetWidth;
    badge.classList.add('badge-bump');
  }

  const mobileCartLink = document.querySelector('.mobile-link[href*="carrinho"]');
  if (mobileCartLink) {
    let badgeMob = mobileCartLink.querySelector('.mobile-badge');

    if (!badgeMob) {
      badgeMob = document.createElement('span');
      badgeMob.className = 'mobile-badge';
      mobileCartLink.appendChild(badgeMob);
    }

    badgeMob.textContent = total;
  }
}

function mostrarToastSucesso(mensagem) {
  let toast = document.getElementById('toastSucesso');

  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toastSucesso';
    toast.className = 'toast-sucesso';
    toast.innerHTML = `
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
        <polyline points="22 4 12 14.01 9 11.01"/>
      </svg>
      <span class="toast-texto"></span>
    `;
    document.body.appendChild(toast);
  }

  const textoSpan = toast.querySelector('.toast-texto') || toast.querySelector('span');
  if (textoSpan) textoSpan.textContent = mensagem;

  toast.style.animation = 'none';
  void toast.offsetWidth;
  toast.style.animation = '';
}

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.card-conteudo form').forEach(form => {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();

      const btn = form.querySelector('button[type="submit"]');
      if (!btn || btn.disabled) return;

      const originalText = btn.innerHTML;
      const formData = new FormData(form);
      formData.append('ajax', '1');

      btn.disabled = true;

      try {
        const resp = await fetch('cardapio.php', {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData
        });

        const data = await resp.json();

        if (data && data.success) {
          atualizarBadgeCarrinho(data.total);

          btn.innerHTML = 'Adicionado! ✓';
          btn.classList.add('btn-adicionado');

          mostrarToastSucesso('Item adicionado ao carrinho!');

          setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('btn-adicionado');
            btn.disabled = false;
          }, 1500);
        } else {
          mostrarToastSucesso(data.mensagem || 'Não foi possível adicionar ao carrinho!');
          btn.disabled = false;
        }
      } catch (err) {
        console.error('Erro ao adicionar ao carrinho:', err);
        form.submit();
      }
    });
  });
});
</script>

<script src="../js/script.js"></script>

</body>
</html>
