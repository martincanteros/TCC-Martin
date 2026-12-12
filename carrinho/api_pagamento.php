<?php

session_start();

include '../conexao.php';
require_once __DIR__ . '/carrinho_helper.php';

header('Content-Type: application/json; charset=utf-8');

$resposta = [
  'sucesso' => false,
  'mensagem' => ''
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  $resposta['mensagem'] = 'Método não permitido. Utilize POST.';
  echo json_encode($resposta);
  exit;
}

if (!isset($_SESSION["carrinho"]) || empty($_SESSION["carrinho"])) {
  $resposta['mensagem'] = 'Seu carrinho está vazio.';
  echo json_encode($resposta);
  exit;
}

// Lê os dados recebidos (JSON ou POST tradicional)
$dados_recebidos = [];
$input_json = file_get_contents('php://input');

if (!empty($input_json)) {
  $dados_json = json_decode($input_json, true);

  if (is_array($dados_json)) {
    $dados_recebidos = $dados_json;
  }
}

foreach ($_POST as $chave => $valor) {
  $dados_recebidos[$chave] = $valor;
}

$metodo = isset($dados_recebidos['metodo_pagamento']) ? $dados_recebidos['metodo_pagamento'] : 'pix';

// Agrupa os itens do carrinho e calcula o total
$itens_agrupados = [];
$total_pedido = 0;

foreach ($_SESSION["carrinho"] as $codigo) {
  $info = decodificarItemCarrinho($codigo, $conexao);
  $id_prod = $info['id_produto'];
  $nome = $info['nome'];
  $preco = $info['preco'];

  $encontrado = false;

  foreach ($itens_agrupados as $idx => $item) {
    if (($id_prod && $item['id_produto'] == $id_prod) || ($item['nome'] === $nome)) {
      $itens_agrupados[$idx]['quantidade']++;
      $itens_agrupados[$idx]['subtotal'] = $itens_agrupados[$idx]['quantidade'] * $itens_agrupados[$idx]['preco'];
      $encontrado = true;
      break;
    }
  }

  if (!$encontrado) {
    $itens_agrupados[] = [
      'codigo' => $codigo,
      'id_produto' => $id_prod,
      'nome' => $nome,
      'preco' => $preco,
      'quantidade' => 1,
      'subtotal' => $preco
    ];
  }

  $total_pedido += $preco;
}

// 1. Validação prévia de estoque antes de registrar o pedido
foreach ($itens_agrupados as $item) {
  $id_prod = !empty($item['id_produto']) ? intval($item['id_produto']) : null;
  $nome_prod = mysqli_real_escape_string($conexao, $item['nome']);
  $qtd_pedida = intval($item['quantidade']);

  if ($id_prod) {
    $sql_check = "SELECT id_produto, nome, quantidade FROM produto WHERE id_produto = $id_prod LIMIT 1";
  } else {
    $sql_check = "SELECT id_produto, nome, quantidade FROM produto WHERE nome = '$nome_prod' OR TRIM(nome) = TRIM('$nome_prod') LIMIT 1";
  }

  $res_check = mysqli_query($conexao, $sql_check);

  if ($res_check && $row_check = mysqli_fetch_assoc($res_check)) {
    $estoque_atual = intval($row_check['quantidade']);

    if ($estoque_atual <= 0) {
      $resposta['mensagem'] = "Desculpe, o produto '" . $row_check['nome'] . "' está esgotado no momento!";
      echo json_encode($resposta);
      exit;
    }

    if ($qtd_pedida > $estoque_atual) {
      $resposta['mensagem'] = "Desculpe, restam apenas " . $estoque_atual . " unidade(s) de '" . $row_check['nome'] . "' no estoque.";
      echo json_encode($resposta);
      exit;
    }
  }
}

// Identifica o ID do cadastro caso o usuário esteja logado
$id_cadastro = "NULL";

if (isset($_SESSION['matricula']) && !empty($_SESSION['matricula'])) {
  $matricula = mysqli_real_escape_string($conexao, $_SESSION['matricula']);
  $sql_user = "SELECT id_cadastro FROM cadastro WHERE matricula = '$matricula' LIMIT 1";
  $res_user = mysqli_query($conexao, $sql_user);

  if ($res_user && $row_user = mysqli_fetch_assoc($res_user)) {
    $id_cadastro = intval($row_user['id_cadastro']);
  }
}

// Define o status inicial do pedido
$status_pedido = 'Aguardando Pagamento';

if ($metodo === 'pix') {
  $status_pedido = 'Pago via PIX';
} elseif ($metodo === 'cartao') {
  $status_pedido = 'Pago no Cartão';
} elseif ($metodo === 'balcao' || $metodo === 'dinheiro') {
  $status_pedido = 'Pagar na Retirada';
}

$data_hoje = date('Y-m-d');
$hora_agora = date('H:i:s');

// 2. Insere o registro na tabela encomenda
$sql_encomenda = "INSERT INTO encomenda (id_cadastro, data, hora, status, preco_total)
                  VALUES ($id_cadastro, '$data_hoje', '$hora_agora', '$status_pedido', $total_pedido)";

if (!mysqli_query($conexao, $sql_encomenda)) {
  $resposta['mensagem'] = 'Erro ao registrar encomenda: ' . mysqli_error($conexao);
  echo json_encode($resposta);
  exit;
}

$id_encomenda = mysqli_insert_id($conexao);

// 3. Insere os itens em produto_encomenda e decrementa o estoque
foreach ($itens_agrupados as $item) {
  $id_prod = !empty($item['id_produto']) ? intval($item['id_produto']) : null;
  $nome_prod = mysqli_real_escape_string($conexao, $item['nome']);
  $qtd_prod = intval($item['quantidade']);
  $subtotal_prod = floatval($item['subtotal']);

  if ($id_prod) {
    $sql_busca_prod = "SELECT id_produto, quantidade FROM produto WHERE id_produto = $id_prod LIMIT 1";
  } else {
    $sql_busca_prod = "SELECT id_produto, quantidade FROM produto WHERE nome = '$nome_prod' OR TRIM(nome) = TRIM('$nome_prod') LIMIT 1";
  }

  $res_busca_prod = mysqli_query($conexao, $sql_busca_prod);

  if ($res_busca_prod && $row_busca = mysqli_fetch_assoc($res_busca_prod)) {
    $id_prod = intval($row_busca['id_produto']);
    $estoque_atual = intval($row_busca['quantidade']);
    $novo_estoque = max(0, $estoque_atual - $qtd_prod);

    mysqli_query($conexao, "UPDATE produto SET quantidade = $novo_estoque WHERE id_produto = $id_prod");
  }

  $id_prod_sql = $id_prod ? $id_prod : "NULL";
  $sql_item = "INSERT INTO produto_encomenda (id_encomenda, id_produto, quantidade, preco_total)
               VALUES ($id_encomenda, $id_prod_sql, $qtd_prod, $subtotal_prod)";
  mysqli_query($conexao, $sql_item);
}

// 4. Limpa o carrinho da sessão
$_SESSION["carrinho"] = [];

// 5. Retorna resposta de sucesso
$resposta['sucesso'] = true;
$resposta['mensagem'] = 'Pedido realizado e pagamento processado com sucesso!';
$resposta['dados'] = [
  'id_encomenda' => $id_encomenda,
  'total' => $total_pedido,
  'total_formatado' => 'R$ ' . number_format($total_pedido, 2, ',', '.'),
  'metodo' => $metodo,
  'status' => $status_pedido,
  'data' => date('d/m/Y', strtotime($data_hoje)),
  'hora' => $hora_agora,
  'itens_quantidade' => count($itens_agrupados)
];

echo json_encode($resposta);
exit;
