<?php

require_once 'sessao.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';
$pagina_atual = basename($_SERVER['PHP_SELF']);
$total_carrinho = isset($_SESSION["carrinho"]) ? count($_SESSION["carrinho"]) : 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bar do Terceirão - Lanches, Bebidas e Cantina</title>

  <link rel="stylesheet" href="css/global.css">
  <link rel="stylesheet" href="css/style.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="top-container">
      <a href="perfil/perfil.php" class="logo">
        <div class="logo-icon">
          <img src="<?php echo obterFotoPerfil(); ?>" alt="Foto de <?php echo htmlspecialchars($sessao_nome); ?>">
        </div>

        <div class="logo-text">
          <span class="titulo"><?php echo htmlspecialchars($sessao_nome); ?></span>
        </div>
      </a>

      <nav class="nav-links">
        <a href="index.php" class="nav-link <?= $pagina_atual == 'index.php' ? 'active' : '' ?>">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Inicio</span>
        </a>

        <a href="cardapio/cardapio.php" class="nav-link <?= $pagina_atual == 'cardapio.php' ? 'active' : '' ?>">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
            <path d="M7 2v20"/>
            <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          </svg>
          <span>Cardapio</span>
        </a>

        <a href="sugestoes/sugestoes.php" class="nav-link <?= $pagina_atual == 'sugestoes.php' ? 'active' : '' ?>">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestoes</span>
        </a>

        <a href="carrinho/carrinho.php" class="nav-link cart-link <?= $pagina_atual == 'carrinho.php' ? 'active' : '' ?>">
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
          <a href="admin/admin.php" class="nav-link <?= $pagina_atual == 'admin.php' ? 'active' : '' ?>">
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
        <a href="logout.php" class="btn-logout" title="Sair da conta">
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
    <a href="index.php" class="mobile-link active">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span>Inicio</span>
    </a>

    <a href="cardapio/cardapio.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
        <path d="M7 2v20"/>
        <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
      </svg>
      <span>Cardapio</span>
    </a>

    <a href="sugestoes/sugestoes.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
      </svg>
      <span>Sugestoes</span>
    </a>

    <a href="carrinho/carrinho.php" class="mobile-link">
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
      <a href="admin/admin.php" class="mobile-link <?= $pagina_atual == 'admin.php' ? 'active' : '' ?>">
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

<!-- Carrossel Hero -->
<section class="carousel">
  <div class="carousel-container">
    <div class="carousel-track">
      <div class="carousel-slide active">
        <div class="slide-overlay"></div>
        <img src="img/pizza.jpg" alt="Pizza deliciosa">
      </div>

      <div class="carousel-slide">
        <div class="slide-overlay"></div>
        <img src="img/hamburguer.jpeg" alt="Hamburguer saboroso">
      </div>

      <div class="carousel-slide">
        <div class="slide-overlay"></div>
        <img src="img/cachorroquente.jpg" alt="Cachorro quente saboroso">
      </div>
    </div>

    <button class="carousel-btn prev" id="prevBtn" aria-label="Slide anterior">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m15 18-6-6 6-6"/>
      </svg>
    </button>

    <button class="carousel-btn next" id="nextBtn" aria-label="Proximo slide">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m9 18 6-6-6-6"/>
      </svg>
    </button>

    <div class="carousel-dots">
      <button class="dot active" data-slide="0" aria-label="Ir para slide 1"></button>
      <button class="dot" data-slide="1" aria-label="Ir para slide 2"></button>
      <button class="dot" data-slide="2" aria-label="Ir para slide 3"></button>
    </div>
  </div>
</section>

<!-- Conteúdo Principal -->
<main class="main-content">
  <div class="content-container">

    <!-- Seção 1: Introdução -->
    <section class="intro-section">
      <div class="section-header">
        <span class="section-tag">A Nossa Essência</span>
        <h2 class="section-title-elegant">Tradição, Sabor e Energia</h2>
        <div class="title-divider"></div>
      </div>

      <div class="grid-two-columns">
        <div class="text-block">
          <p class="lead-paragraph">
            O <strong>Bar do Terceirão</strong> nasceu da paixão por unir os estudantes e oferecer uma pausa deliciosa durante a jornada escolar. Cada receita é preparada com carinho para alimentar não apenas o corpo, mas também os momentos inesquecíveis que passamos juntos.
          </p>

          <p class="normal-paragraph">
            Combinamos a agilidade que a rotina escolar exige com o sabor reconfortante de lanches feitos na hora. Desde a nossa famosa pizza artesanal até os pastéis assados no capricho, garantimos a máxima qualidade em cada detalhe.
          </p>

          <ul class="styled-list">
            <li>
              <span class="list-icon">✓</span>
              <div>
                <strong>Ingredientes Frescos:</strong> Selecionados diariamente com foco em qualidade.
              </div>
            </li>

            <li>
              <span class="list-icon">✓</span>
              <div>
                <strong>Preparado por Estudantes:</strong> Toda a energia e entusiasmo do terceirão no seu prato.
              </div>
            </li>

            <li>
              <span class="list-icon">✓</span>
              <div>
                <strong>Rapidez e Praticidade:</strong> Peça online e retire sem filas na cantina.
              </div>
            </li>
          </ul>
        </div>

        <div class="photo-block">
          <div class="photo-placeholder-wrapper">
            <img src="img/100651.jpg" alt="Foto do Bar do Terceirão" class="main-photo">
          </div>
        </div>
      </div>
    </section>

    <!-- Seção 2: Destaques de Recursos -->
    <section class="features-section">
      <div class="features-grid">
        <div class="feature-card">
          <h3 class="feature-title">Cardápio Variado</h3>
          <p class="feature-desc">De salgados tradicionais a pizzas e opções saudáveis para agradar todos os paladares da nossa escola.</p>
        </div>

        <div class="feature-card">
          <h3 class="feature-title">Agilidade Extra</h3>
          <p class="feature-desc">Evite filas! Faça o seu pedido online pelo nosso sistema e retire assim que o sinal do recreio tocar.</p>
        </div>

        <div class="feature-card">
          <h3 class="feature-title">Fundo de Formatura</h3>
          <p class="feature-desc">Toda a arrecadação das vendas é destinada para a nossa tão sonhada viagem e festa de formatura do terceirão!</p>
        </div>
      </div>
    </section>

  </div>
</main>

<!-- Footer -->
<footer class="site-footer" id="footer">
  <div class="footer-accent-line"></div>

  <div class="footer-inner">
    <div class="footer-grid">

      <!-- Coluna 1: Marca e Descrição -->
      <div class="footer-col footer-brand-col">
        <div class="footer-brand">
          <span class="footer-logo-text">Bar do Terceirão</span>
        </div>

        <p class="footer-brand-desc">
          Sabor, energia e união. Cada lanche contribui para a nossa formatura. Feito por estudantes, para estudantes.
        </p>

        <div class="footer-socials">
          <a href="#" class="footer-social-link" aria-label="Instagram" title="Instagram">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
              <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
              <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
            </svg>
          </a>

          <a href="#" class="footer-social-link" aria-label="WhatsApp" title="WhatsApp">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
              <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
          </a>

          <a href="#" class="footer-social-link" aria-label="Facebook" title="Facebook">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
            </svg>
          </a>
        </div>
      </div>

      <!-- Coluna 2: Links Rápidos -->
      <div class="footer-col">
        <h4 class="footer-col-title">Navegação</h4>

        <ul class="footer-links">
          <li><a href="index.php">Início</a></li>
          <li><a href="cardapio/cardapio.php">Cardápio</a></li>
          <li><a href="sugestoes/sugestoes.php">Sugestões</a></li>
          <li><a href="carrinho.php">Carrinho</a></li>
          <li><a href="contato.php">Contato</a></li>
        </ul>
      </div>

      <!-- Coluna 3: Newsletter -->
      <div class="footer-col">
        <h4 class="footer-col-title">Fique por dentro</h4>

        <p class="footer-newsletter-desc">Receba novidades do cardápio e promoções especiais.</p>

        <form class="footer-newsletter-form" onsubmit="event.preventDefault();">
          <input type="email" placeholder="Seu e-mail" class="footer-newsletter-input" aria-label="E-mail para newsletter" required>

          <button type="submit" class="footer-newsletter-btn" aria-label="Inscrever-se">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="m5 12 7-7 7 7"/>
              <path d="M12 19V5"/>
            </svg>
          </button>
        </form>
      </div>

    </div>
  </div>

  <!-- Barra de Copyright -->
  <div class="footer-bottom">
    <div class="footer-bottom-inner">
      <span class="footer-copy">&copy; <?php echo date('Y'); ?> Bar do Terceirão. Todos os direitos reservados.</span>

      <div class="footer-bottom-links">
        <a href="#">Privacidade</a>
        <span class="footer-dot">·</span>
        <a href="#">Termos</a>
      </div>
    </div>
  </div>
</footer>

<script src="js/script.js"></script>

</body>
</html>
