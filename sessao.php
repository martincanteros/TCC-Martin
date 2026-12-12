<?php
/**
 * sessao.php
 * Arquivo central de controle de sessão.
 * Inclua este arquivo no início de cada página protegida.
 *
 * Uso padrão (usuário comum):
 *   require_once 'sessao.php';
 *
 * Uso para página de admin:
 *   define('REQUER_ADMIN', true);
 *   require_once 'sessao.php';
 */

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Se não há sessão ativa, redireciona para o login
if (!isset($_SESSION['matricula']) || empty($_SESSION['matricula'])) {
  $root = str_replace('\\', '/', realpath(__DIR__));
  $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
  $projectPath = '/' . ltrim(str_replace($docRoot, '', $root), '/');

  header('Location: ' . $projectPath . '/login&cadastro/login.php');
  exit;
}

// Se a página requer admin e o usuário não é admin, redireciona
if (defined('REQUER_ADMIN') && REQUER_ADMIN === true) {
  if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 1) {
    $root = str_replace('\\', '/', realpath(__DIR__));
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $projectPath = '/' . ltrim(str_replace($docRoot, '', $root), '/');

    header('Location: ' . $projectPath . '/index.php');
    exit;
  }
}

// Garante que foto_perfil esteja na sessão (útil para quem já estava logado)
if (!isset($_SESSION['foto_perfil']) && !empty($_SESSION['matricula'])) {
  require_once __DIR__ . '/conexao.php';

  $mat_sess = mysqli_real_escape_string($conexao, $_SESSION['matricula']);
  $res_sess = mysqli_query($conexao, "SELECT foto_perfil FROM cadastro WHERE matricula = '$mat_sess' LIMIT 1");

  if ($res_sess && $row_sess = mysqli_fetch_assoc($res_sess)) {
    $_SESSION['foto_perfil'] = $row_sess['foto_perfil'];
  } else {
    $_SESSION['foto_perfil'] = '';
  }
}

// Função para retornar o caminho correto da foto de perfil em qualquer página
if (!function_exists('obterFotoPerfil')) {
  function obterFotoPerfil($caminho_relativo = '') {
    $foto = !empty($_SESSION['foto_perfil']) ? $_SESSION['foto_perfil'] : '';
    $caminho_fisico = __DIR__ . '/perfil/uploads/' . $foto;

    if (!empty($foto) && file_exists($caminho_fisico)) {
      return $caminho_relativo . 'perfil/uploads/' . $foto;
    }

    return $caminho_relativo . 'img/fotode-perfil.jpg';
  }
}

// Variáveis de sessão disponíveis globalmente após este include:
// $_SESSION['matricula']    — matrícula do usuário logado
// $_SESSION['nome']         — nome do usuário logado
// $_SESSION['id_cadastro']  — ID do cadastro no banco
// $_SESSION['tipo_usuario'] — 0 = aluno, 1 = admin
// $_SESSION['foto_perfil']  — nome do arquivo da foto do perfil
