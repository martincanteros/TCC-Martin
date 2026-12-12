<?php

date_default_timezone_set('America/Sao_Paulo');

$conexao = mysqli_connect('localhost', 'root', '', 'bar_terceirao');

if (!$conexao) {
  die("conexão falhou: " . mysqli_connect_error());
}
