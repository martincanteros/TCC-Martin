<?php

define('REQUER_ADMIN', true);
require_once dirname(__DIR__) . '/sessao.php';
require_once dirname(__DIR__) . '/conexao.php';

$id_cadastro = isset($_GET['id_cadastro'])
  ? intval($_GET['id_cadastro'])
  : (isset($_POST['id_cadastro']) ? intval($_POST['id_cadastro']) : 0);

if ($id_cadastro <= 0) {
  header("Location: admin.php?erro=" . urlencode("ID de cadastro inválido."));
  exit;
}

// Impede que o próprio admin logado se autoexclua
if (isset($_SESSION['id_cadastro']) && $_SESSION['id_cadastro'] == $id_cadastro) {
  header("Location: admin.php?erro=" . urlencode("Operação cancelada: você não pode excluir a sua própria conta enquanto estiver logado nela."));
  exit;
}

// Busca matrícula do usuário para limpar dados associados
$res_user = mysqli_query($conexao, "SELECT matricula, nome FROM cadastro WHERE id_cadastro = $id_cadastro LIMIT 1");

if ($res_user && $dados_user = mysqli_fetch_assoc($res_user)) {
  $mat_escaped = mysqli_real_escape_string($conexao, $dados_user['matricula']);

  // 1. Remove votos feitos pelo usuário
  mysqli_query($conexao, "DELETE FROM avaliacao WHERE usuario = '$mat_escaped'");

  // 2. Busca e remove sugestões criadas pelo usuário (e seus votos)
  $res_sugs = mysqli_query($conexao, "SELECT id_sugestao FROM sugestao WHERE usuario = '$mat_escaped'");

  if ($res_sugs) {
    while ($sug = mysqli_fetch_assoc($res_sugs)) {
      $sug_id = (int)$sug['id_sugestao'];
      mysqli_query($conexao, "DELETE FROM avaliacao WHERE id_sugestao = $sug_id");
    }
  }

  mysqli_query($conexao, "DELETE FROM sugestao WHERE usuario = '$mat_escaped'");

  // 3. Remove o registro de cadastro
  $sql_del = "DELETE FROM cadastro WHERE id_cadastro = $id_cadastro";

  if (mysqli_query($conexao, $sql_del)) {
    header("Location: admin.php?sucesso=deletado");
    exit;
  } else {
    header("Location: admin.php?erro=" . urlencode("Erro ao excluir usuário: " . mysqli_error($conexao)));
    exit;
  }
} else {
  header("Location: admin.php?erro=" . urlencode("Usuário não encontrado no banco de dados."));
  exit;
}
