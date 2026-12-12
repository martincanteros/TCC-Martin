<?php

require_once 'sessao.php';
include 'conexao.php';
?>

<h1>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome']); ?>!</h1>
<p>Sua matrícula: <strong><?php echo htmlspecialchars($_SESSION['matricula']); ?></strong></p>

<a href="logout.php">Sair da conta</a>
