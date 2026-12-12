<?php

session_start();

// Remove o produto do carrinho
if ($_POST && isset($_POST["codigo"]) && isset($_SESSION["carrinho"])) {
  $codigo = $_POST["codigo"];

  foreach ($_SESSION["carrinho"] as $chave => $valor) {
    if ($valor === $codigo) {
      unset($_SESSION["carrinho"][$chave]);
      break;
    }
  }
}

header("Location: carrinho.php");
