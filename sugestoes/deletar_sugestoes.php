<?php

session_start();

include '../conexao.php';

$is_ajax = isset($_GET['ajax'])
  || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

// Valida se o ID foi passado e se há usuário logado
if (!isset($_GET['id']) || !isset($_SESSION["matricula"])) {
  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Acesso inválido']);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

$id_sugestao = intval($_GET['id']);
$usuario = mysqli_real_escape_string($conexao, $_SESSION["matricula"]);

// Verifica se a sugestão existe
$sql_verificar = "SELECT usuario FROM sugestao WHERE id_sugestao = '$id_sugestao'";
$resultado_verificar = mysqli_query($conexao, $sql_verificar);

if (mysqli_num_rows($resultado_verificar) == 0) {
  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Sugestão não encontrada']);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

$dados = mysqli_fetch_assoc($resultado_verificar);
$is_admin = isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] == 1;

if ($dados["usuario"] != $usuario && !$is_admin) {
  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Sem permissão para excluir']);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

// Deleta as avaliações associadas à sugestão
$sql_delete_avaliacoes = "DELETE FROM avaliacao WHERE id_sugestao = '$id_sugestao'";
mysqli_query($conexao, $sql_delete_avaliacoes);

// Deleta a sugestão
$sql_delete_sugestao = "DELETE FROM sugestao WHERE id_sugestao = '$id_sugestao'";
$res_del = mysqli_query($conexao, $sql_delete_sugestao);

if ($is_ajax) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['success' => (bool)$res_del, 'id' => $id_sugestao]);
  exit();
}

header("Location: sugestoes.php");
exit();
