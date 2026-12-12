<?php

define('REQUER_ADMIN', true);
require_once dirname(__DIR__) . '/sessao.php';
include('../conexao.php');

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';

// Mensagens de feedback
$mensagem_sucesso = '';
$mensagem_erro = '';

// Dados para edição
$editando = false;
$id_editando = 0;
$nome_edit = '';
$preco_edit = '';
$qtd_edit = '';
$imagem_edit = '';

// 1. Processar exclusão
if (isset($_GET['deletar'])) {
  $id_deletar = intval($_GET['deletar']);

  if ($id_deletar > 0) {
    $sql_del = "DELETE FROM produto WHERE id_produto = $id_deletar";

    if (mysqli_query($conexao, $sql_del)) {
      $mensagem_sucesso = "Produto excluído com sucesso!";
    } else {
      $mensagem_erro = "Erro ao excluir produto: " . mysqli_error($conexao);
    }
  }
}

// 2. Carregar dados para edição
if (isset($_GET['editar'])) {
  $id_editando = intval($_GET['editar']);

  if ($id_editando > 0) {
    $sql_edit = "SELECT * FROM produto WHERE id_produto = $id_editando";
    $res_edit = mysqli_query($conexao, $sql_edit);

    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
      $prod_edit = mysqli_fetch_assoc($res_edit);
      $editando = true;
      $nome_edit = $prod_edit['nome'];
      $preco_edit = $prod_edit['preco'];
      $qtd_edit = $prod_edit['quantidade'];
      $imagem_edit = $prod_edit['imagem'];
    }
  }
}

// 3. Processar cadastro ou atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = mysqli_real_escape_string($conexao, $_POST["nomeproduto"]);
  $preco = floatval(str_replace(',', '.', $_POST["precoproduto"]));
  $quantidade = intval($_POST["quantidadeproduto"]);
  $id_produto_post = isset($_POST["id_produto"]) ? intval($_POST["id_produto"]) : 0;
  $nome_imagem_banco = isset($_POST["imagem_atual"]) ? $_POST["imagem_atual"] : '';

  if (isset($_FILES['imagemproduto']) && $_FILES['imagemproduto']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['imagemproduto']['tmp_name'];
    $fileName = $_FILES['imagemproduto']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (in_array($fileExtension, $extensoes_permitidas)) {
      $novo_nome_imagem = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '', $fileName);
      $diretorio_destino = '../img/';

      if (!is_dir($diretorio_destino)) {
        mkdir($diretorio_destino, 0755, true);
      }

      $caminho_completo = $diretorio_destino . $novo_nome_imagem;

      if (move_uploaded_file($fileTmpPath, $caminho_completo)) {
        $nome_imagem_banco = $novo_nome_imagem;
      }
    } else {
      $mensagem_erro = "Formato de imagem inválido. Use JPG, PNG, GIF ou WEBP.";
    }
  }

  if (empty($mensagem_erro)) {
    if ($id_produto_post > 0) {
      $sql = "UPDATE produto
              SET nome = '$nome', preco = '$preco', quantidade = '$quantidade', imagem = '$nome_imagem_banco'
              WHERE id_produto = $id_produto_post";

      if (mysqli_query($conexao, $sql)) {
        $mensagem_sucesso = "Produto atualizado com sucesso!";
        $editando = false;
      } else {
        $mensagem_erro = "Erro ao atualizar produto: " . mysqli_error($conexao);
      }
    } else {
      $sql = "INSERT INTO produto (nome, preco, quantidade, imagem)
              VALUES ('$nome', '$preco', '$quantidade', '$nome_imagem_banco')";

      if (mysqli_query($conexao, $sql)) {
        $mensagem_sucesso = "Novo produto cadastrado com sucesso!";
      } else {
        $mensagem_erro = "Erro ao cadastrar produto: " . mysqli_error($conexao);
      }
    }
  }
}

// Busca todos os produtos para listar
$sql_produtos = "SELECT * FROM produto ORDER BY id_produto DESC";
$resultado_produtos = mysqli_query($conexao, $sql_produtos);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gerenciar Produtos - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">

  <style>
.crud-container {
  max-width: 1100px;
  margin: 110px auto 60px;
  padding: 0 24px;
  font-family: 'Inter', sans-serif;
}

.crud-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 30px;
}

.crud-titulo {
  font-family: 'Poppins', sans-serif;
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--primary-dark);
}

.btn-voltar {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: rgba(26, 95, 60, 0.08);
  color: var(--primary);
  border: 1px solid rgba(26, 95, 60, 0.2);
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
}

.btn-voltar:hover {
  background: var(--primary);
  color: #fff;
}

/* Feedback Alerts */
.alert {
  padding: 14px 20px;
  border-radius: 10px;
  margin-bottom: 24px;
  font-size: 0.92rem;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 10px;
}

.alert-sucesso {
  background: #e6f4ea;
  border: 1px solid #b7e1cd;
  color: #137333;
}

.alert-erro {
  background: #fce8e6;
  border: 1px solid #f5c2c7;
  color: #c5221f;
}

/* Form Card */
.crud-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
  box-shadow: var(--shadow-sm);
  margin-bottom: 40px;
}

.crud-card-titulo {
  font-family: 'Poppins', sans-serif;
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--text);
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--border);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
  align-items: end;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-group label {
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--text);
}

.form-group input[type="text"],
.form-group input[type="number"],
.form-group input[type="file"] {
  width: 100%;
  padding: 12px 16px;
  border: 1.5px solid var(--border);
  border-radius: 10px;
  font-size: 0.92rem;
  font-family: inherit;
  color: var(--text);
  background: var(--surface);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.form-group input:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(26, 95, 60, 0.12);
}

.file-preview {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 4px;
}

.file-preview img {
  width: 48px;
  height: 48px;
  border-radius: 8px;
  object-fit: cover;
  border: 1px solid var(--border);
}

.btn-salvar {
  grid-column: 1 / -1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px 28px;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: #fff;
  border: none;
  border-radius: 10px;
  font-size: 0.95rem;
  font-weight: 700;
  cursor: pointer;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  transition: all 0.2s ease;
  box-shadow: 0 4px 12px rgba(26, 95, 60, 0.25);
  margin-top: 8px;
}

.btn-salvar:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(26, 95, 60, 0.35);
}

.btn-cancelar {
  padding: 14px 20px;
  background: #f1f3f5;
  color: #495057;
  border: 1px solid var(--border);
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9rem;
  text-align: center;
}

/* Tabela de Produtos */
.tabela-container {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
  box-shadow: var(--shadow-sm);
}

.tabela-produtos {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.92rem;
}

.tabela-produtos th {
  background: rgba(26, 95, 60, 0.05);
  padding: 16px 20px;
  font-weight: 700;
  color: var(--primary-dark);
  border-bottom: 1px solid var(--border);
  text-transform: uppercase;
  font-size: 0.8rem;
  letter-spacing: 0.5px;
}

.tabela-produtos td {
  padding: 16px 20px;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
}

.tabela-produtos tr:last-child td {
  border-bottom: none;
}

.tabela-produtos tr:hover {
  background: rgba(26, 95, 60, 0.02);
}

.img-thumb {
  width: 54px;
  height: 54px;
  border-radius: 10px;
  object-fit: cover;
  border: 1px solid var(--border);
  background: var(--background);
}

.acoes-celula {
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-acao {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border-radius: 8px;
  text-decoration: none;
  transition: all 0.2s ease;
  border: 1px solid transparent;
}

.btn-editar {
  background: rgba(74, 144, 217, 0.1);
  color: #2b6cb0;
  border-color: rgba(74, 144, 217, 0.2);
}

.btn-editar:hover {
  background: #2b6cb0;
  color: #fff;
}

.btn-excluir {
  background: rgba(224, 49, 49, 0.1);
  color: #c5221f;
  border-color: rgba(224, 49, 49, 0.2);
}

.btn-excluir:hover {
  background: #c5221f;
  color: #fff;
}

@media (max-width: 768px) {
  .crud-container {
    margin-top: 90px;
  }

  .crud-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .tabela-container {
    overflow-x: auto;
  }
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

      <nav class="nav-links">
        <a href="../index.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Inicio</span>
        </a>

        <a href="cardapio.php" class="nav-link active">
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

        <a href="../carrinho/carrinho.php" class="nav-link cart-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span>Carrinho</span>
        </a>

        <a href="../admin/admin.php" class="nav-link">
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

<main class="crud-container">

  <div class="crud-header">
    <h1 class="crud-titulo">Gerenciar Produtos do Cardápio</h1>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a href="cardapio.php" class="btn-voltar">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m12 19-7-7 7-7"/>
          <path d="M19 12H5"/>
        </svg>
        Ver Cardápio
      </a>

      <a href="../admin/admin.php" class="btn-voltar" style="background:#166534; color:#fff; border-color:#166534;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="9" rx="1"/>
          <rect x="14" y="3" width="7" height="5" rx="1"/>
          <rect x="14" y="12" width="7" height="9" rx="1"/>
          <rect x="3" y="16" width="7" height="5" rx="1"/>
        </svg>
        Painel Admin
      </a>
    </div>
  </div>

  <?php if (!empty($mensagem_sucesso)): ?>
    <div class="alert alert-sucesso">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
        <polyline points="22 4 12 14.01 9 11.01"/>
      </svg>
      <span><?php echo htmlspecialchars($mensagem_sucesso); ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($mensagem_erro)): ?>
    <div class="alert alert-erro">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      <span><?php echo htmlspecialchars($mensagem_erro); ?></span>
    </div>
  <?php endif; ?>

  <!-- Formulário de Cadastro / Edição -->
  <div class="crud-card">
    <h2 class="crud-card-titulo">
      <?php echo $editando ? 'Editar Produto' : 'Cadastrar Novo Produto'; ?>
    </h2>

    <form method="POST" action="criar_pedido.php" enctype="multipart/form-data">
      <?php if ($editando): ?>
        <input type="hidden" name="id_produto" value="<?php echo $id_editando; ?>">
        <input type="hidden" name="imagem_atual" value="<?php echo htmlspecialchars($imagem_edit); ?>">
      <?php endif; ?>

      <div class="form-grid">
        <div class="form-group">
          <label for="nomeproduto">Nome do Produto</label>
          <input type="text" id="nomeproduto" name="nomeproduto" placeholder="Ex: Pastel de Forno, Coxinha..." value="<?php echo htmlspecialchars($nome_edit); ?>" required>
        </div>

        <div class="form-group">
          <label for="precoproduto">Preço (R$)</label>
          <input type="text" id="precoproduto" name="precoproduto" placeholder="Ex: 5,50" value="<?php echo htmlspecialchars($preco_edit); ?>" required>
        </div>

        <div class="form-group">
          <label for="quantidadeproduto">Quantidade em Estoque</label>
          <input type="number" id="quantidadeproduto" name="quantidadeproduto" placeholder="Ex: 20" value="<?php echo htmlspecialchars($qtd_edit); ?>" required min="0">
        </div>

        <div class="form-group">
          <label for="imagemproduto">Foto do Produto</label>
          <input type="file" id="imagemproduto" name="imagemproduto" accept="image/*">

          <?php if ($editando && !empty($imagem_edit)): ?>
            <div class="file-preview">
              <img src="../img/<?php echo htmlspecialchars($imagem_edit); ?>" alt="Imagem atual">
              <span style="font-size: 0.8rem; color: var(--text-muted);">Foto atual mantida caso não selecione outra</span>
            </div>
          <?php endif; ?>
        </div>

        <div style="display: flex; gap: 10px; grid-column: 1 / -1;">
          <button type="submit" class="btn-salvar">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
              <polyline points="17 21 17 13 7 13 7 21"/>
              <polyline points="7 3 7 8 15 8"/>
            </svg>
            <?php echo $editando ? 'Salvar Alterações' : 'Cadastrar Produto'; ?>
          </button>

          <?php if ($editando): ?>
            <a href="criar_pedido.php" class="btn-cancelar">Cancelar Edição</a>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>

  <!-- Tabela de Produtos Cadastrados -->
  <div class="tabela-container">
    <table class="tabela-produtos">
      <thead>
        <tr>
          <th>Foto</th>
          <th>Nome do Produto</th>
          <th>Preço</th>
          <th>Estoque</th>
          <th>Ações</th>
        </tr>
      </thead>

      <tbody>
        <?php if ($resultado_produtos && mysqli_num_rows($resultado_produtos) > 0): ?>
          <?php while ($prod = mysqli_fetch_assoc($resultado_produtos)): ?>
            <tr>
              <td>
                <?php if (!empty($prod['imagem']) && file_exists('../img/' . $prod['imagem'])): ?>
                  <img src="../img/<?php echo htmlspecialchars($prod['imagem']); ?>" alt="<?php echo htmlspecialchars($prod['nome']); ?>" class="img-thumb">
                <?php else: ?>
                  <img src="../img/fotode-perfil.jpg" alt="Padrão" class="img-thumb">
                <?php endif; ?>
              </td>

              <td><strong><?php echo htmlspecialchars($prod['nome']); ?></strong></td>
              <td>R$ <?php echo number_format((float)$prod['preco'], 2, ',', '.'); ?></td>
              <td><?php echo intval($prod['quantidade']); ?> unid.</td>

              <td>
                <div class="acoes-celula">
                  <a href="criar_pedido.php?editar=<?php echo $prod['id_produto']; ?>" class="btn-acao btn-editar" title="Editar produto">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 20h9"/>
                      <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                    </svg>
                  </a>

                  <a href="criar_pedido.php?deletar=<?php echo $prod['id_produto']; ?>" class="btn-acao btn-excluir" title="Excluir produto" onclick="return confirm('Tem certeza que deseja excluir o produto <?php echo htmlspecialchars($prod['nome']); ?>?');">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M3 6h18"/>
                      <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                  </a>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
              Nenhum produto cadastrado ainda. Use o formulário acima para adicionar!
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</main>

</body>
</html>
