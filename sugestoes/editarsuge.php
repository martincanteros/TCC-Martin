<?php

require_once dirname(__DIR__) . '/sessao.php';
include '../conexao.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';
$total_carrinho = isset($_SESSION["carrinho"]) ? count($_SESSION["carrinho"]) : 0;

if (!isset($_GET['id'])) {
  header("Location: sugestoes.php");
  exit();
}

$id_sugestao = $_GET['id'];
$usuario = $_SESSION["matricula"];

// Verifica se a sugestão existe e pertence ao usuário logado
$sql_verificar = "SELECT * FROM sugestao WHERE id_sugestao = '$id_sugestao'";
$resultado_verificar = mysqli_query($conexao, $sql_verificar);

if (mysqli_num_rows($resultado_verificar) == 0) {
  header("Location: sugestoes.php");
  exit();
}

$dados = mysqli_fetch_assoc($resultado_verificar);

if ($dados["usuario"] != $usuario) {
  header("Location: sugestoes.php");
  exit();
}

// Processa o formulário de edição
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $ideia = mysqli_real_escape_string($conexao, $_POST["ideia"]);
  $selecao = mysqli_real_escape_string($conexao, $_POST["selecao"]);

  $sql_update = "UPDATE sugestao
                 SET ideia = '$ideia', selecao = '$selecao', data = NOW()
                 WHERE id_sugestao = '$id_sugestao'";

  if (mysqli_query($conexao, $sql_update)) {
    mysqli_query($conexao, "DELETE FROM avaliacao WHERE id_sugestao = '$id_sugestao'");
    header("Location: sugestoes.php");
    exit();
  }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Sugestão - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/editarsuge.css">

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
        <a href="index.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Inicio</span>
        </a>

        <a href="cardapio.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
            <path d="M7 2v20"/>
            <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          </svg>
          <span>Cardapio</span>
        </a>

        <a href="sugestoes.php" class="nav-link active">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestoes</span>
        </a>

        <a href="carrinho.php" class="nav-link cart-link">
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
      </nav>

      <div class="topbar-actions">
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
    <a href="index.php" class="mobile-link">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span>Inicio</span>
    </a>

    <a href="cardapio.php" class="mobile-link">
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

    <a href="carrinho.php" class="mobile-link">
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
  </div>
</nav>

<main class="editar-sugestao">
  <section class="editar-card" aria-labelledby="editar-titulo">
    <header class="editar-cabecalho">
      <p class="editar-contexto">Sugestões</p>
      <h1 id="editar-titulo">Editar sugestão</h1>
      <p class="editar-descricao">Atualize o texto ou altere quem pode ver sua sugestão.</p>
    </header>

    <form action="" method="POST" class="editar-form">
      <div class="editar-campo">
        <label for="ideia">Sua sugestão</label>
        <textarea name="ideia" id="ideia" rows="6" required><?php echo htmlspecialchars($dados["ideia"]); ?></textarea>
      </div>

      <div class="editar-campo">
        <label for="selecao">Visibilidade</label>
        <select name="selecao" id="selecao" required>
          <option value="1" <?php echo ($dados["selecao"] == 1) ? "selected" : ""; ?>>Público</option>
          <option value="0" <?php echo ($dados["selecao"] == 0) ? "selected" : ""; ?>>Privado</option>
        </select>
      </div>

      <div class="editar-acoes">
        <a href="sugestoes.php" class="botao-cancelar">Cancelar</a>
        <button type="submit" class="botao-salvar">Salvar alterações</button>
      </div>
    </form>
  </section>
</main>

</body>
</html>
