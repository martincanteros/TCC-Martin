<?php
/**
 * Helper para operações de carrinho e estoque
 */

if (!function_exists('decodificarItemCarrinho')) {
  function decodificarItemCarrinho($codigo, $conexao = null) {
    $id_produto = null;
    $nome = '';
    $preco = 0.0;

    // Novo formato: "id_produto::nome::preco"
    if (strpos($codigo, '::') !== false) {
      $partes = explode('::', $codigo);
      $id_produto = !empty($partes[0]) ? intval($partes[0]) : null;
      $nome = isset($partes[1]) ? trim($partes[1]) : '';
      $preco = isset($partes[2]) ? floatval($partes[2]) : 0.0;
    } else {
      // Formato legado: "nome-preco"
      $pos = strrpos($codigo, '-');

      if ($pos !== false) {
        $nome = trim(substr($codigo, 0, $pos));
        $preco = floatval(substr($codigo, $pos + 1));
      } else {
        $nome = trim($codigo);
        $preco = 0.0;
      }
    }

    $estoque = null;
    $imagem = '';

    if ($conexao) {
      if (!empty($id_produto)) {
        $sql = "SELECT id_produto, nome, preco, imagem, quantidade FROM produto WHERE id_produto = $id_produto LIMIT 1";
        $res = mysqli_query($conexao, $sql);

        if ($res && $row = mysqli_fetch_assoc($res)) {
          $nome = !empty($nome) ? $nome : $row['nome'];

          if ($preco <= 0) {
            $preco = floatval($row['preco']);
          }

          $estoque = intval($row['quantidade']);
          $imagem = $row['imagem'];
        }
      } elseif (!empty($nome)) {
        $nome_esc = mysqli_real_escape_string($conexao, $nome);
        $sql = "SELECT id_produto, nome, preco, imagem, quantidade FROM produto WHERE nome = '$nome_esc' OR TRIM(nome) = '$nome_esc' LIMIT 1";
        $res = mysqli_query($conexao, $sql);

        if ($res && $row = mysqli_fetch_assoc($res)) {
          $id_produto = intval($row['id_produto']);

          if ($preco <= 0) {
            $preco = floatval($row['preco']);
          }

          $estoque = intval($row['quantidade']);
          $imagem = $row['imagem'];
        }
      }
    }

    return [
      'id_produto' => $id_produto,
      'nome' => $nome,
      'preco' => $preco,
      'estoque' => $estoque,
      'imagem' => $imagem
    ];
  }
}
