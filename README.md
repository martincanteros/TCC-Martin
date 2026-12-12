# TCC-Martin

# Bar do Terceirão

Sistema web desenvolvido em PHP para uma cantina escolar. O projeto permite
cadastro e login de usuários, visualização do cardápio, carrinho de compras,
pagamentos, sugestões, votação e administração.

## Pré-requisitos

- PHP 8.x com a extensão `mysqli`
- MySQL ou MariaDB
- Servidor web local, como Apache no XAMPP, Laragon, WAMP ou LAMPP
- Navegador web

## Instalação e configuração

### 1. Coloque o projeto no servidor local

Copie a pasta do projeto para a pasta pública do servidor web:

- WAMP: `www/TCC-Martin`

Caso já esteja em uma pasta configurada pelo servidor, não é necessário mover
o projeto.

### 2. Crie o banco de dados

1. Inicie o Apache e o MySQL.
2. Acesse o phpMyAdmin, normalmente em:

   <http://localhost/phpmyadmin>

3. Clique em **Novo** e crie um banco chamado `bar_terceirao`.
4. Selecione o banco criado e abra a aba **Importar**.
5. Escolha o arquivo `bar_terceirao.sql` deste projeto.
6. Clique em **Importar**.

O arquivo também contém dados de exemplo para usuários, produtos e sugestões.

### 3. Configure a conexão

A conexão atual está definida em `conexao.php`:

```php
$conexao = mysqli_connect('localhost', 'root', '', 'bar_terceirao');
```

Mantém o código assim se o usuário do MySQL for `root`, não tiver senha e o
banco estiver em `localhost`. Caso sua instalação use outros dados, altere-os
no mesmo arquivo:

```php
$conexao = mysqli_connect(
  'localhost',
  'usuario_do_mysql',
  'senha_do_mysql',
  'bar_terceirao'
);
```

## Executando o projeto

Com o servidor Apache e o MySQL em execução, abra no navegador:

- Projeto: `http://localhost/TCC-Martin`
- phpMyAdmin: `http://localhost/phpmyadmin`

Se tiver colocado o projeto em outra pasta, substitua
`TCC-Martin` pelo nome da pasta correspondente.

A página inicial do sistema pode exigir login. Para criar uma conta, acesse
`http://localhost/TCC-Martin/login&cadastro/cadastro.php`.
