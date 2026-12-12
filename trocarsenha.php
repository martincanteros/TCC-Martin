<?php

include "conexao.php";

if ($_POST) {
  $matricula = $_POST["matricula"];
  $novaSenha = $_POST["novasenha"];
  $senhaAtual = $_POST["senhaatual"];
  $confirmaSenha = $_POST["confirmasenha"];

  // Busca usuário
  $sql = "SELECT * FROM cadastro WHERE matricula = '$matricula'";
  $res = mysqli_query($conexao, $sql);

  if (mysqli_num_rows($res) > 0) {
    $dados = mysqli_fetch_assoc($res);

    // Verifica senha atual
    if (password_verify($senhaAtual, $dados["senha"])) {

      // Verifica confirmação
      if ($novaSenha == $confirmaSenha) {
        $senha = password_hash($novaSenha, PASSWORD_DEFAULT);
        $sql = "UPDATE cadastro SET senha = '$senha' WHERE matricula = '$matricula'";

        mysqli_query($conexao, $sql);

        if (mysqli_affected_rows($conexao) > 0) {
          echo "Senha alterada com sucesso";
        } else {
          echo "Erro ao alterar a senha";
        }
      } else {
        echo "As senhas não coincidem.";
      }

    } else {
      echo "Senha atual incorreta.";
    }

  } else {
    echo "Matrícula não encontrada.";
  }
}
