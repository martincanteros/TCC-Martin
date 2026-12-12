<?php

session_start();

include '../conexao.php';

$is_ajax = isset($_GET['ajax'])
  || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if (!isset($_GET['id']) || !isset($_GET['tipo'])) {
  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Parâmetros inválidos']);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

if (!isset($_SESSION["matricula"])) {
  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Usuário não autenticado']);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

$id_sugestao = intval($_GET['id']);
$tipo = mysqli_real_escape_string($conexao, $_GET['tipo']);
$usuario = mysqli_real_escape_string($conexao, $_SESSION["matricula"]);

$tipos_validos = ['like', 'dislike', 'curtir'];

if (!in_array($tipo, $tipos_validos, true)) {
  if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Tipo de voto inválido']);
    exit();
  }

  header("Location: sugestoes.php");
  exit();
}

// Verifica se o usuário já escolheu esta reação
$sql_verificar = "SELECT tipo FROM avaliacao
                  WHERE id_sugestao = '$id_sugestao' AND usuario = '$usuario' AND tipo = '$tipo'
                  LIMIT 1";
$resultado_verificar = mysqli_query($conexao, $sql_verificar);

$votou_agora = false;

// Remove qualquer reação anterior do usuário nesta sugestão
$sql_delete_anteriores = "DELETE FROM avaliacao WHERE id_sugestao = '$id_sugestao' AND usuario = '$usuario'";
mysqli_query($conexao, $sql_delete_anteriores);

if (mysqli_num_rows($resultado_verificar) === 0) {
  $sql_insert = "INSERT INTO avaliacao (id_sugestao, usuario, tipo) VALUES ('$id_sugestao', '$usuario', '$tipo')";
  mysqli_query($conexao, $sql_insert);
  $votou_agora = true;
}

if ($is_ajax) {
  $res_like = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM avaliacao WHERE id_sugestao = '$id_sugestao' AND tipo = 'like'"));
  $res_dislike = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM avaliacao WHERE id_sugestao = '$id_sugestao' AND tipo = 'dislike'"));
  $res_curtir = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total FROM avaliacao WHERE id_sugestao = '$id_sugestao' AND tipo = 'curtir'"));

  $user_votes = [
    'like' => false,
    'dislike' => false,
    'curtir' => false
  ];

  $res_uv = mysqli_query($conexao, "SELECT tipo FROM avaliacao WHERE id_sugestao = '$id_sugestao' AND usuario = '$usuario'");
  while ($row = mysqli_fetch_assoc($res_uv)) {
    $user_votes[$row['tipo']] = true;
  }

  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'success' => true,
    'id' => $id_sugestao,
    'tipo' => $tipo,
    'votou' => $votou_agora,
    'total_like' => intval($res_like['total'] ?? 0),
    'total_dislike' => intval($res_dislike['total'] ?? 0),
    'total_curtir' => intval($res_curtir['total'] ?? 0),
    'user_votes' => $user_votes
  ]);
  exit();
}

header("Location: sugestoes.php#sugestao-" . $id_sugestao);
exit();
