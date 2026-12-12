<?php

include '../conexao.php';

if ($_POST) {
  $nome = trim($_POST["nome"] ?? '');
  $matricula = trim($_POST["matricula"] ?? '');
  $senha = $_POST["senha"] ?? '';
  $turma = isset($_POST["turma"]) ? $_POST["turma"] : '';

  $mat_escaped = mysqli_real_escape_string($conexao, $matricula);
  $check_sql = "SELECT id_cadastro FROM cadastro WHERE matricula = '$mat_escaped' LIMIT 1";
  $check_res = mysqli_query($conexao, $check_sql);

  if ($check_res && mysqli_num_rows($check_res) > 0) {
    echo "Esta matrícula já está cadastrada.";
    exit();
  }

  // Senha criptografada
  $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

  // Envio ao banco
  $nome_escaped = mysqli_real_escape_string($conexao, $nome);
  $turma_escaped = mysqli_real_escape_string($conexao, $turma);

  $sql = "INSERT INTO cadastro (nome, matricula, senha, tipo_usuario, turma)
          VALUES ('$nome_escaped', '$mat_escaped', '$senhaHash', 0, '$turma_escaped')";

  mysqli_query($conexao, $sql);

  if (mysqli_affected_rows($conexao) > 0) {
    header("Location: login.php");
    exit();
  } else {
    echo "cadastro deu errado T-T";
  }
}
