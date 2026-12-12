<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Troca de senha</title>
</head>
<body>

<form action="trocarsenha.php" method="POST">
  <h1>Quer trocar sua senha?</h1>
  <h2>Informe os dados:</h2>

  <h3>Sua matrícula:</h3>
  <input type="text" name="matricula" placeholder="Digite sua matricula" required>

  <h3>Senha Atual:</h3>
  <input type="password" name="senhaatual" placeholder="Digite sua senha atual" required>

  <h3>Nova Senha:</h3>
  <input type="password" name="novasenha" placeholder="Digite sua nova senha" required>

  <h3>Confirme a Nova Senha:</h3>
  <input type="password" name="confirmasenha" placeholder="Confirme a nova senha" required>

  <br><br>

  <input type="submit" value="Enviar">

  <p><a href="login&cadastro/login.php">Voltar</a></p>
</form>

</body>
</html>
