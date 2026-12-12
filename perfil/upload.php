<?php

require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';

$upload_dir = __DIR__ . '/uploads/';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
  || (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1');

function responderErro($msg, $isAjax) {
  if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => false, 'erro' => $msg]);
    exit;
  }

  header('Location: perfil.php?foto_erro=' . urlencode($msg));
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fileToUpload']) && $_FILES['fileToUpload']['error'] === UPLOAD_ERR_OK) {
  $arquivo = $_FILES['fileToUpload'];
  $nome_temp = $arquivo['tmp_name'];
  $tamanho = $arquivo['size'];
  $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
  $permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

  // Validação 1: É uma imagem real?
  $check = getimagesize($nome_temp);
  if ($check === false) {
    responderErro('O arquivo enviado não é uma imagem válida.', $isAjax);
  }

  // Validação 2: Extensão permitida?
  if (!in_array($extensao, $permitidas)) {
    responderErro('Formato não permitido. Use: JPG, PNG, GIF ou WEBP.', $isAjax);
  }

  // Validação 3: Tamanho máximo 5MB
  if ($tamanho > 5 * 1024 * 1024) {
    responderErro('A imagem é muito grande. Tamanho máximo: 5MB.', $isAjax);
  }

  // Gera nome único para o arquivo
  $matricula = mysqli_real_escape_string($conexao, $_SESSION['matricula']);
  $nome_arquivo = 'foto_' . $matricula . '_' . time() . '.' . $extensao;
  $caminho_destino = $upload_dir . $nome_arquivo;

  // Busca a foto antiga do usuário para deletar depois
  $resultado = mysqli_query($conexao, "SELECT foto_perfil FROM cadastro WHERE matricula = '$matricula'");
  $usuario = mysqli_fetch_assoc($resultado);
  $foto_antiga = $usuario['foto_perfil'];

  if (move_uploaded_file($nome_temp, $caminho_destino)) {
    $nome_arquivo_seguro = mysqli_real_escape_string($conexao, $nome_arquivo);
    $sql = "UPDATE cadastro SET foto_perfil = '$nome_arquivo_seguro' WHERE matricula = '$matricula'";

    if (mysqli_query($conexao, $sql)) {
      $_SESSION['foto_perfil'] = $nome_arquivo;

      if (!empty($foto_antiga) && file_exists($upload_dir . $foto_antiga)) {
        unlink($upload_dir . $foto_antiga);
      }

      if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => true, 'foto' => $nome_arquivo]);
        exit;
      }

      header('Location: perfil.php?foto_ok=1');
      exit;
    } else {
      unlink($caminho_destino);
      responderErro('Erro ao salvar no banco de dados.', $isAjax);
    }
  } else {
    responderErro('Erro ao mover o arquivo. Tente novamente.', $isAjax);
  }
} else {
  responderErro('Nenhum arquivo foi selecionado.', $isAjax);
}
