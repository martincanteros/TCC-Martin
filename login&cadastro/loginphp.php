<?php

session_start();

include '../conexao.php';

if ($_POST) {
  $maxTentativas = 5;

  $matricula = mysqli_real_escape_string($conexao, trim($_POST["matricula"] ?? ''));
  $senha = $_POST["senha"] ?? '';

  $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1');

  // Procura usuário pela matrícula
  $sql = "SELECT * FROM cadastro WHERE matricula = '$matricula' LIMIT 1";
  $res = mysqli_query($conexao, $sql);

  if ($res && mysqli_num_rows($res) > 0) {
    $dados = mysqli_fetch_assoc($res);

    // Verifica se está bloqueado por excesso de tentativas
    if ($dados['tentativas_falhas'] >= $maxTentativas) {
      $msg = "Usuário bloqueado por excesso de tentativas falhas.";

      if ($isAjax) {
        echo $msg;
      } else {
        $_SESSION['erro_login'] = $msg;
        header("Location: login.php");
      }

      exit;
    }

    // Verifica senha
    if (password_verify($senha, $dados['senha'])) {
      tentativasFalhas($conexao, TRUE, $dados['matricula'], 0);

      $_SESSION['matricula'] = $dados['matricula'];
      $_SESSION['nome'] = $dados['nome'];
      $_SESSION['id_cadastro'] = $dados['id_cadastro'];
      $_SESSION['tipo_usuario'] = $dados['tipo_usuario'];
      $_SESSION['foto_perfil'] = !empty($dados['foto_perfil']) ? $dados['foto_perfil'] : '';

      $redirectUrl = ((string)$dados['tipo_usuario'] === '1') ? "../admin/admin.php" : "../index.php";

      header("Location: " . $redirectUrl);
      exit;
    } else {
      tentativasFalhas($conexao, FALSE, $dados['matricula'], $dados['tentativas_falhas']);
      $msg = "Senha incorreta.";

      if ($isAjax) {
        echo $msg;
      } else {
        $_SESSION['erro_login'] = $msg;
        header("Location: login.php");
      }

      exit;
    }
  } else {
    $msg = "Matrícula não encontrada.";

    if ($isAjax) {
      echo $msg;
    } else {
      $_SESSION['erro_login'] = $msg;
      header("Location: login.php");
    }

    exit;
  }
}

function tentativasFalhas($conexao, $status, $usuario, $vlrAtual) {
  $usuario = mysqli_real_escape_string($conexao, $usuario);

  if ($status) {
    $sql = "UPDATE cadastro SET tentativas_falhas = 0 WHERE matricula = '$usuario'";
  } else {
    $vlrAtual++;
    $sql = "UPDATE cadastro SET tentativas_falhas = $vlrAtual, ultimo_erro = NOW() WHERE matricula = '$usuario'";
  }

  mysqli_query($conexao, $sql);
}
