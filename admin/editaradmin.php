<?php

define('REQUER_ADMIN', true);
require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Administrador';
$msg_erro = '';

$id_cadastro = isset($_GET['id'])
  ? intval($_GET['id'])
  : (isset($_POST['id']) ? intval($_POST['id']) : 0);

if ($id_cadastro <= 0) {
  header("Location: admin.php?erro=" . urlencode("ID de usuário inválido."));
  exit;
}

// Busca os dados atuais do usuário
$sql_user = "SELECT * FROM cadastro WHERE id_cadastro = $id_cadastro LIMIT 1";
$res_user = mysqli_query($conexao, $sql_user);

if (!$res_user || mysqli_num_rows($res_user) == 0) {
  header("Location: admin.php?erro=" . urlencode("Usuário não encontrado."));
  exit;
}

$usuario = mysqli_fetch_assoc($res_user);

// Processa a edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome = trim($_POST['nome'] ?? '');
  $matricula = trim($_POST['matricula'] ?? '');
  $turma = trim($_POST['turma'] ?? '');
  $tipo_usuario = (isset($_POST['tipo_usuario']) && $_POST['tipo_usuario'] === '1') ? 1 : 0;
  $desbloquear = isset($_POST['desbloquear']);
  $nova_senha = $_POST['nova_senha'] ?? '';

  if (empty($nome) || empty($matricula)) {
    $msg_erro = "Nome e Matrícula são obrigatórios.";
  } else {
    $mat_escaped = mysqli_real_escape_string($conexao, $matricula);
    $sql_check = "SELECT id_cadastro FROM cadastro WHERE matricula = '$mat_escaped' AND id_cadastro != $id_cadastro LIMIT 1";
    $res_check = mysqli_query($conexao, $sql_check);

    if ($res_check && mysqli_num_rows($res_check) > 0) {
      $msg_erro = "A matrícula '$matricula' já está sendo utilizada por outro cadastro.";
    } else {
      $nome_escaped = mysqli_real_escape_string($conexao, $nome);
      $turma_escaped = mysqli_real_escape_string($conexao, $turma);

      $updates = [
        "nome = '$nome_escaped'",
        "matricula = '$mat_escaped'",
        "turma = '$turma_escaped'",
        "tipo_usuario = $tipo_usuario"
      ];

      if ($desbloquear) {
        $updates[] = "tentativas_falhas = 0";
      }

      if (!empty($nova_senha)) {
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $updates[] = "senha = '$senha_hash'";
      }

      $sql_update = "UPDATE cadastro SET " . implode(", ", $updates) . " WHERE id_cadastro = $id_cadastro";

      if (mysqli_query($conexao, $sql_update)) {
        if (isset($_SESSION['id_cadastro']) && $_SESSION['id_cadastro'] == $id_cadastro) {
          $_SESSION['nome'] = $nome;
          $_SESSION['matricula'] = $matricula;
          $_SESSION['tipo_usuario'] = $tipo_usuario;
        }

        header("Location: admin.php?sucesso=editado");
        exit;
      } else {
        $msg_erro = "Erro ao atualizar dados: " . mysqli_error($conexao);
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Usuário #<?php echo $id_cadastro; ?> - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/admin.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
body {
  padding-top: 85px;
  background-color: #f8fafc;
  font-family: 'Outfit', sans-serif;
}

.form-container-box {
  max-width: 600px;
  margin: 40px auto;
  background: #fff;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
  padding: 32px;
}

.form-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid #f1f5f9;
}

.form-header h1 {
  font-size: 1.5rem;
  font-weight: 700;
  color: #0f172a;
}

.btn-voltar {
  color: #64748b;
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.btn-voltar:hover {
  color: #0f172a;
}

.campo-grupo {
  margin-bottom: 20px;
}

.campo-label {
  display: block;
  font-size: 0.85rem;
  font-weight: 600;
  color: #334155;
  margin-bottom: 6px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.campo-input,
.campo-select {
  width: 100%;
  padding: 12px 16px;
  border-radius: 10px;
  border: 1px solid #cbd5e1;
  font-size: 0.95rem;
  color: #1e293b;
  font-family: inherit;
  outline: none;
  transition: border-color 0.15s, box-shadow 0.15s;
}

.campo-input:focus,
.campo-select:focus {
  border-color: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
}

.checkbox-container {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  padding: 14px 16px;
  border-radius: 10px;
  margin-bottom: 20px;
  cursor: pointer;
}

.checkbox-container input[type="checkbox"] {
  width: 18px;
  height: 18px;
  accent-color: #16a34a;
  cursor: pointer;
}

.checkbox-label {
  font-size: 0.95rem;
  font-weight: 600;
  color: #1e293b;
  cursor: pointer;
}

.btn-salvar {
  width: 100%;
  padding: 13px;
  background: #16a34a;
  color: #fff;
  border: none;
  border-radius: 10px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 10px;
}

.btn-salvar:hover {
  background: #15803d;
}

.alert-box {
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 20px;
  font-size: 0.9rem;
  font-weight: 500;
}

.alert-erro {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}
  </style>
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

<main class="main" style="max-width: 1152px; margin: 0 auto; padding: 24px;">
  <div class="form-container-box">
    <div class="form-header">
      <div>
        <h1>Editar Cadastro</h1>
        <span style="font-size:0.85rem; color:#64748b;">ID: #<?php echo $usuario['id_cadastro']; ?></span>
      </div>

      <a href="admin.php" class="btn-voltar">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"/>
          <polyline points="12 19 5 12 12 5"/>
        </svg>
        Voltar ao Painel
      </a>
    </div>

    <?php if (!empty($msg_erro)): ?>
      <div class="alert-box alert-erro">
        ⚠ <?php echo htmlspecialchars($msg_erro); ?>
      </div>
    <?php endif; ?>

    <form action="" method="POST">
      <input type="hidden" name="id" value="<?php echo $usuario['id_cadastro']; ?>">

      <div class="campo-grupo">
        <label class="campo-label" for="nome">Nome Completo *</label>
        <input type="text" id="nome" name="nome" class="campo-input" required value="<?php echo htmlspecialchars($usuario['nome']); ?>">
      </div>

      <div class="campo-grupo">
        <label class="campo-label" for="matricula">Matrícula Escolar *</label>
        <input type="text" id="matricula" name="matricula" class="campo-input" required value="<?php echo htmlspecialchars($usuario['matricula']); ?>">
      </div>

      <div class="campo-grupo">
        <label class="campo-label" for="turma">Turma / Série</label>
        <input type="text" id="turma" name="turma" class="campo-input" value="<?php echo htmlspecialchars($usuario['turma'] ?? ''); ?>">
      </div>

      <div class="campo-grupo">
        <label class="campo-label" for="tipo_usuario">Nível de Acesso (Tipo de Usuário) *</label>
        <select id="tipo_usuario" name="tipo_usuario" class="campo-select" required>
          <option value="0" <?php echo ($usuario['tipo_usuario'] == 0) ? 'selected' : ''; ?>>0 - Usuário Padrão (Aluno)</option>
          <option value="1" <?php echo ($usuario['tipo_usuario'] == 1) ? 'selected' : ''; ?>>1 - Administrador (Acesso ao Painel)</option>
        </select>
      </div>

      <label class="checkbox-container">
        <input type="checkbox" name="desbloquear" value="1" <?php echo ($usuario['tentativas_falhas'] > 0) ? 'checked' : ''; ?>>
        <span class="checkbox-label">
          Desbloquear conta e zerar erros de login
          (Atualmente: <?php echo (int)$usuario['tentativas_falhas']; ?> tentativas falhas)
        </span>
      </label>

      <div class="campo-grupo">
        <label class="campo-label" for="nova_senha">Alterar Senha (Opcional)</label>
        <input type="password" id="nova_senha" name="nova_senha" class="campo-input" placeholder="Deixe em branco para manter a senha atual">
      </div>

      <button type="submit" class="btn-salvar">
        ✓ Salvar Alterações
      </button>
    </form>
  </div>
</main>

</body>
</html>
