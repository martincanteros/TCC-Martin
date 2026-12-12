<?php

require_once dirname(__DIR__) . '/sessao.php';
include '../conexao.php';
require_once __DIR__ . '/carrinho_helper.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';

// Processa alteração de quantidade e remoção
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = isset($_POST["action"]) ? $_POST["action"] : '';
  $codigo = isset($_POST["codigo"]) ? $_POST["codigo"] : '';

  if (!empty($codigo) && isset($_SESSION["carrinho"])) {
    if ($action === 'aumentar') {
      $info_item = decodificarItemCarrinho($codigo, $conexao);
      $estoque_disp = $info_item['estoque'] !== null ? intval($info_item['estoque']) : 999;
      $qtd_item = 0;

      foreach ($_SESSION["carrinho"] as $valor) {
        $dec_val = decodificarItemCarrinho($valor, $conexao);

        if (($info_item['id_produto'] && $dec_val['id_produto'] == $info_item['id_produto']) || ($dec_val['nome'] === $info_item['nome'])) {
          $qtd_item++;
        }
      }

      if ($qtd_item < $estoque_disp) {
        $_SESSION["carrinho"][] = $codigo;
      }
    } elseif ($action === 'diminuir') {
      $qtd_item = 0;

      foreach ($_SESSION["carrinho"] as $valor) {
        if ($valor === $codigo) {
          $qtd_item++;
        }
      }

      if ($qtd_item > 1) {
        foreach ($_SESSION["carrinho"] as $chave => $valor) {
          if ($valor === $codigo) {
            unset($_SESSION["carrinho"][$chave]);
            break;
          }
        }
      }
    } elseif ($action === 'remover_tudo') {
      $info_alvo = decodificarItemCarrinho($codigo, $conexao);

      foreach ($_SESSION["carrinho"] as $chave => $valor) {
        $dec_v = decodificarItemCarrinho($valor, $conexao);

        if (($info_alvo['id_produto'] && $dec_v['id_produto'] == $info_alvo['id_produto']) || ($valor === $codigo)) {
          unset($_SESSION["carrinho"][$chave]);
        }
      }
    }
  }

  header("Location: carrinho.php");
  exit;
}

$carrinho = [];

if (isset($_SESSION["carrinho"]) && !empty($_SESSION["carrinho"])) {
  $carrinho = $_SESSION["carrinho"];
}

// Calcula total e organiza os itens
$itens = [];
$total = 0;

foreach ($carrinho as $codigo) {
  $info = decodificarItemCarrinho($codigo, $conexao);
  $id_prod = $info['id_produto'];
  $nome = $info['nome'];
  $preco = $info['preco'];
  $estoque = $info['estoque'];
  $imagem_prod = $info['imagem'];

  $encontrado = false;

  foreach ($itens as &$item) {
    if (($id_prod && $item['id_produto'] == $id_prod) || ($item['nome'] === $nome)) {
      $item['quantidade']++;
      $item['subtotal'] = $item['quantidade'] * $item['preco'];
      $encontrado = true;
      break;
    }
  }
  unset($item);

  if (!$encontrado) {
    $itens[] = [
      'codigo' => $codigo,
      'id_produto' => $id_prod,
      'nome' => $nome,
      'preco' => $preco,
      'quantidade' => 1,
      'subtotal' => $preco,
      'imagem' => $imagem_prod,
      'estoque' => $estoque
    ];
  }

  $total += $preco;
}

$total_itens = count($carrinho);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Carrinho - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/carrinho.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

  <script>
function fecharAviso() {
  document.getElementById('avisoCarrinho').style.display = 'none';
}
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

        <a href="../sugestoes/sugestoes.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestoes</span>
        </a>

        <a href="../carrinho/carrinho.php" class="nav-link cart-link active">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span>Carrinho</span>
          <?php if ($total_itens > 0): ?>
            <span class="cart-badge"><?php echo $total_itens; ?></span>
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

    <a href="../sugestoes/sugestoes.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
      </svg>
      <span>Sugestoes</span>
    </a>

    <a href="../carrinho/carrinho.php" class="mobile-link active">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="8" cy="21" r="1"/>
        <circle cx="19" cy="21" r="1"/>
        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
      </svg>
      <span>Carrinho</span>
      <?php if ($total_itens > 0): ?>
        <span class="mobile-badge"><?php echo $total_itens; ?></span>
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

<main class="carrinho-pagina">

  <!-- Indicador de etapas -->
  <div class="carrinho-etapas">
    <div class="etapa ativa">
      <span class="etapa-numero">1</span>
      <span>Carrinho</span>
    </div>

    <div class="etapa">
      <span class="etapa-numero">2</span>
      <span>Identificação</span>
    </div>

    <div class="etapa">
      <span class="etapa-numero">3</span>
      <span>Pagamento</span>
    </div>
  </div>

  <?php if (empty($carrinho)): ?>
    <!-- Carrinho Vazio -->
    <div class="carrinho-vazio">
      <div class="carrinho-vazio-icone">
        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8" cy="21" r="1"/>
          <circle cx="19" cy="21" r="1"/>
          <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
        </svg>
      </div>

      <h2>Seu carrinho está vazio</h2>
      <p>Que tal dar uma olhada no nosso cardápio e adicionar alguns itens deliciosos?</p>

      <a href="../cardapio/cardapio.php" class="btn-continuar">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m12 19-7-7 7-7"/>
          <path d="M19 12H5"/>
        </svg>
        Explorar cardápio
      </a>
    </div>

  <?php else: ?>

    <!-- Aviso -->
    <div class="carrinho-aviso" id="avisoCarrinho">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <path d="M12 16v-4"/>
        <path d="M12 8h.01"/>
      </svg>

      <span class="carrinho-aviso-texto">Os produtos no carrinho não estão reservados. Finalize seu pedido antes que o estoque acabe.</span>

      <button class="carrinho-aviso-fechar" onclick="fecharAviso()" aria-label="Fechar aviso">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M18 6 6 18"/>
          <path d="m6 6 12 12"/>
        </svg>
      </button>
    </div>

    <!-- Título com contagem -->
    <div class="carrinho-titulo-secao">
      <h2>Meu Carrinho</h2>
      <span class="carrinho-badge-count"><?php echo $total_itens; ?> <?php echo $total_itens === 1 ? 'item' : 'itens'; ?></span>
    </div>

    <!-- Layout Duas Colunas -->
    <div class="carrinho-layout">
      <!-- Coluna dos Produtos -->
      <div class="carrinho-produtos">
        <div class="produtos-header">
          <span>Produtos</span>
          <span>Quantidade</span>
          <span style="text-align: right;">Valor total</span>
          <span></span>
        </div>

        <?php foreach ($itens as $item): ?>
          <div class="produto-item">
            <div class="produto-info">
              <div class="produto-imagem">
                <?php if (!empty($item['imagem']) && file_exists('../img/' . $item['imagem'])): ?>
                  <img src="../img/<?php echo htmlspecialchars($item['imagem']); ?>" alt="<?php echo htmlspecialchars($item['nome']); ?>">
                <?php else: ?>
                  <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
                    <path d="M7 2v20"/>
                    <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                  </svg>
                <?php endif; ?>
              </div>

              <div class="produto-detalhes">
                <span class="produto-nome"><?php echo htmlspecialchars($item['nome']); ?></span>
                <span class="produto-preco-unitario">Preço: R$ <?php echo number_format($item['preco'], 2, ',', '.'); ?></span>
              </div>
            </div>

            <div class="quantidade-controle">
              <form method="post" action="carrinho.php">
                <input type="hidden" name="action" value="diminuir">
                <input type="hidden" name="codigo" value="<?php echo htmlspecialchars($item['codigo']); ?>">
                <button type="submit" class="quantidade-btn" title="Diminuir quantidade" <?php if ($item['quantidade'] <= 1) { echo 'disabled'; } ?>>−</button>
              </form>

              <span class="quantidade-valor"><?php echo $item['quantidade']; ?></span>

              <form method="post" action="carrinho.php">
                <input type="hidden" name="action" value="aumentar">
                <input type="hidden" name="codigo" value="<?php echo htmlspecialchars($item['codigo']); ?>">
                <button type="submit" class="quantidade-btn" title="Aumentar quantidade" <?php if ($item['estoque'] !== null && $item['quantidade'] >= $item['estoque']) { echo 'disabled'; } ?>>+</button>
              </form>
            </div>

            <?php if ($item['estoque'] !== null && $item['quantidade'] >= $item['estoque']): ?>
              <span style="font-size: 0.75rem; color: #f59e0b; display: block; margin-top: 4px; font-weight: 500;">
                Máx. em estoque (<?php echo $item['estoque']; ?>)
              </span>
            <?php endif; ?>

            <div class="produto-valor-total">
              <span class="valor-principal">R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?></span>
            </div>

            <form method="post" action="carrinho.php">
              <input type="hidden" name="action" value="remover_tudo">
              <input type="hidden" name="codigo" value="<?php echo htmlspecialchars($item['codigo']); ?>">
              <button type="submit" class="btn-remover" title="Remover produto do carrinho">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M3 6h18"/>
                  <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                </svg>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Coluna do Resumo -->
      <aside class="carrinho-resumo">
        <h3 class="resumo-titulo">Resumo</h3>

        <div class="resumo-linha">
          <span class="resumo-label">Valor dos produtos</span>
          <span class="resumo-valor">R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
        </div>

        <hr class="resumo-divider">

        <div class="resumo-linha resumo-total">
          <span class="resumo-label">Total da compra</span>
          <span class="resumo-valor">R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
        </div>

        <a href="pagamento.php" class="btn-finalizar">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect width="20" height="14" x="2" y="5" rx="2"/>
            <line x1="2" x2="22" y1="10" y2="10"/>
          </svg>
          Continuar
        </a>

        <a href="../cardapio/cardapio.php" class="btn-continuar">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m12 19-7-7 7-7"/>
            <path d="M19 12H5"/>
          </svg>
          Continuar comprando
        </a>
      </aside>
    </div>

  <?php endif; ?>

</main>

<script>
const menuBtn = document.getElementById('menuBtn');
const menuClose = document.getElementById('menuClose');
const mobileMenu = document.getElementById('mobileMenu');
const menuOverlay = document.getElementById('menuOverlay');

if (menuBtn) {
  menuBtn.addEventListener('click', () => {
    mobileMenu.classList.add('open');
    menuOverlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  });
}

function closeMenu() {
  mobileMenu.classList.remove('open');
  menuOverlay.classList.remove('open');
  document.body.style.overflow = '';
}

if (menuClose) {
  menuClose.addEventListener('click', closeMenu);
}

if (menuOverlay) {
  menuOverlay.addEventListener('click', closeMenu);
}
</script>

</body>
</html>
