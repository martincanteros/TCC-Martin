<?php

require_once dirname(__DIR__) . '/sessao.php';
include '../conexao.php';

$sessao_nome = !empty($_SESSION['nome']) ? $_SESSION['nome'] : 'Usuário';

$carrinho = [];
if (isset($_SESSION["carrinho"]) && !empty($_SESSION["carrinho"])) {
  $carrinho = $_SESSION["carrinho"];
}

// Se o carrinho estiver vazio, volta para a página do carrinho
if (empty($carrinho)) {
  header("Location: carrinho.php");
  exit;
}

require_once __DIR__ . '/carrinho_helper.php';

// Organiza os itens e calcula o total
$itens = [];
$total = 0;

foreach ($carrinho as $codigo) {
  $info = decodificarItemCarrinho($codigo, $conexao);
  $id_prod = $info['id_produto'];
  $nome = $info['nome'];
  $preco = $info['preco'];

  $encontrado = false;

  foreach ($itens as $idx => $item) {
    if (($id_prod && $item['id_produto'] == $id_prod) || ($item['nome'] === $nome)) {
      $itens[$idx]['quantidade']++;
      $itens[$idx]['subtotal'] = $itens[$idx]['quantidade'] * $itens[$idx]['preco'];
      $encontrado = true;
      break;
    }
  }

  if (!$encontrado) {
    $itens[] = [
      'codigo' => $codigo,
      'id_produto' => $id_prod,
      'nome' => $nome,
      'preco' => $preco,
      'quantidade' => 1,
      'subtotal' => $preco
    ];
  }

  $total += $preco;
}

$total_itens = count($carrinho);

// Integração Pix Banco Inter (Padrão EMVCo BR Code)
require_once __DIR__ . '/pix_config.php';
require_once __DIR__ . '/gerador_pix.php';

$txid_pix = 'PED' . substr(time(), -6);
$pix_copia_cola = GeradorPix::gerarPayload(PIX_CHAVE, PIX_TITULAR, PIX_CIDADE, $total, $txid_pix);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pagamento - Bar do Terceirão</title>

  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/pagamento.css">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    <div class="top-container">
      <a href="../perfil/perfil.php" class="logo">
        <div class="logo-icon">
          <img src="<?php echo obterFotoPerfil('../'); ?>" alt="Foto de <?php echo htmlspecialchars($sessao_nome); ?>">
        </div>

        <div class="logo-text">
          <span class="titulo"><?php echo htmlspecialchars($sessao_nome); ?></span>
        </div>
      </a>

      <nav class="nav-links">
        <a href="../index.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
          </svg>
          <span>Inicio</span>
        </a>

        <a href="../cardapio/cardapio.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>
            <path d="M7 2v20"/>
            <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
          </svg>
          <span>Cardapio</span>
        </a>

        <a href="../sugestoes/sugestoes.php" class="nav-link">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
          </svg>
          <span>Sugestoes</span>
        </a>

        <a href="carrinho.php" class="nav-link cart-link active">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span>Carrinho</span>
        </a>

        <?php if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] == 1): ?>
          <a href="../admin/admin.php" class="nav-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="9" rx="1"/>
              <rect x="14" y="3" width="7" height="5" rx="1"/>
              <rect x="14" y="12" width="7" height="9" rx="1"/>
              <rect x="3" y="16" width="7" height="5" rx="1"/>
            </svg>
            <span>Dashboard</span>
          </a>
        <?php endif; ?>
      </nav>

      <div class="topbar-actions">
        <a href="../logout.php" class="btn-logout" title="Sair da conta">
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
          </svg>
        </a>
      </div>
    </div>
  </div>
</header>

<main class="pagamento-pagina">

  <!-- Indicador de Etapas -->
  <div class="pagamento-etapas">
    <a href="carrinho.php" class="etapa concluida">
      <span class="etapa-numero">✓</span>
      <span>Carrinho</span>
    </a>

    <div class="etapa ativa">
      <span class="etapa-numero">2</span>
      <span>Identificação & Pagamento</span>
    </div>

    <div class="etapa">
      <span class="etapa-numero">3</span>
      <span>Confirmação</span>
    </div>
  </div>

  <div class="pagamento-layout">

    <!-- Coluna da Esquerda: Métodos e Dados -->
    <div class="pagamento-opcoes">

      <!-- Identificação do Aluno -->
      <div class="secao-card">
        <h2 class="secao-titulo">
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
          Identificação do Aluno
        </h2>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
          <div>
            <label class="campo-label">Nome do Aluno</label>
            <input type="text" class="campo-input" value="<?php echo htmlspecialchars($sessao_nome); ?>" readonly style="background: var(--background);">
          </div>

          <div>
            <label class="campo-label">Observações (opcional)</label>
            <input type="text" id="observacoes" class="campo-input" placeholder="Ex: Sem tomatinho. ">
          </div>
        </div>
      </div>

      <!-- Seleção de Forma de Pagamento -->
      <div class="secao-card">
        <h2 class="secao-titulo">
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect width="20" height="14" x="2" y="5" rx="2"/>
            <line x1="2" x2="22" y1="10" y2="10"/>
          </svg>
          Escolha a Forma de Pagamento
        </h2>

        <div class="metodos-grid">
          <label class="metodo-opcao selecionado" onclick="selecionarMetodo('pix')">
            <input type="radio" name="metodo" value="pix" checked>

            <div class="metodo-icone">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 4h6v6H4z"/>
                <path d="M14 4h6v6h-6z"/>
                <path d="M4 14h6v6H4z"/>
                <circle cx="17" cy="17" r="3"/>
              </svg>
            </div>

            <span class="metodo-nome">PIX</span>
            <span class="metodo-badge">Aprovação imediata</span>
          </label>

          <label class="metodo-opcao" onclick="selecionarMetodo('balcao')">
            <input type="radio" name="metodo" value="balcao">

            <div class="metodo-icone">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" x2="12" y1="2" y2="22"/>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
              </svg>
            </div>

            <span class="metodo-nome">Pagar no Balcão</span>
            <span style="font-size: 0.75rem; color: var(--text-muted);">Na retirada</span>
          </label>
        </div>

        <!-- Detalhes do Pagamento -->
        <div class="detalhes-pagamento">

          <!-- Painel PIX -->
          <div id="painel-pix" class="painel-metodo ativo">
            <div class="pix-box">
              <?php if (PIX_CHAVE === 'sua-chave-inter-aqui'): ?>
                <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 12px 16px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; text-align: left;">
                  <strong>Configuração do Pix pendente:</strong> Coloque a sua chave do Banco Inter no arquivo <code>carrinho/pix_config.php</code> para receber diretamente na sua conta.
                </div>
              <?php endif; ?>

              <div style="margin-bottom: 14px; text-align: center;">
                <span style="display: inline-block; padding: 4px 12px; background: rgba(26, 95, 60, 0.1); color: var(--primary-dark); border-radius: 9999px; font-size: 0.85rem; font-weight: 700;">
                  Valor a Pagar: R$ <?php echo number_format($total, 2, ',', '.'); ?>
                </span>

                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px;">
                  Recebedor: <strong><?php echo htmlspecialchars(PIX_TITULAR); ?></strong>
                </p>
              </div>

              <div class="pix-qrcode">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode($pix_copia_cola); ?>" alt="QR Code PIX">
              </div>

              <p style="font-size: 0.9rem; color: var(--text-muted); margin: 0;">
                Escaneie o QR Code acima pelo app do seu banco ou use a chave Copia e Cola:
              </p>

              <div class="pix-copia-cola">
                <input type="text" id="pixKeyInput" class="pix-input" value="<?php echo htmlspecialchars($pix_copia_cola); ?>" readonly>

                <button type="button" class="btn-copiar" onclick="copiarPix()">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="14" height="14" x="8" y="8" rx="2" ry="2"/>
                    <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>
                  </svg>
                  <span id="txtCopiar">Copiar</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Painel Balcão -->
          <div id="painel-balcao" class="painel-metodo">
            <div class="balcao-box">
              <p style="margin-bottom: 8px;"><strong>Pagamento na Entrega/Retirada:</strong></p>
              <p style="margin: 0;">Você pode pagar diretamente no balcão da cantina em dinheiro ou cartão ao retirar seu pedido durante o intervalo.</p>
            </div>
          </div>

        </div>
      </div>

    </div>

    <!-- Coluna da Direita: Resumo do Pedido -->
    <aside class="resumo-card">
      <h3 class="resumo-card-titulo">Resumo do Pedido</h3>

      <div class="resumo-itens-lista">
        <?php foreach ($itens as $item): ?>
          <div class="resumo-item-linha">
            <div>
              <span class="resumo-item-nome"><?php echo htmlspecialchars($item['nome']); ?></span>
              <span class="resumo-item-qtd">(x<?php echo $item['quantidade']; ?>)</span>
            </div>

            <span class="resumo-item-preco">R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <hr class="resumo-divider">

      <div class="resumo-item-linha">
        <span style="color: var(--text-muted);">Itens</span>
        <span style="font-weight: 600;"><?php echo $total_itens; ?> unidade(s)</span>
      </div>

      <div class="resumo-total-linha">
        <span>Total a Pagar</span>
        <span>R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
      </div>

      <button type="button" id="btnFinalizar" class="btn-confirmar-pagamento" onclick="processarPagamentoAPI()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
        Confirmar Pagamento
      </button>

      <a href="carrinho.php" class="btn-voltar-carrinho">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m12 19-7-7 7-7"/>
          <path d="M19 12H5"/>
        </svg>
        Voltar ao Carrinho
      </a>
    </aside>

  </div>

</main>

<!-- Modal de Sucesso com Comprovante -->
<div class="modal-sucesso-overlay" id="modalSucesso">
  <div class="modal-sucesso-conteudo">
    <div class="sucesso-icone-animado">
      <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="20 6 9 17 4 12"/>
      </svg>
    </div>

    <h2 class="sucesso-titulo">Pedido Confirmado!</h2>
    <p class="sucesso-desc">Seu pedido foi registrado no sistema e já está sendo preparado.</p>

    <div class="comprovante-box" id="comprovanteBox">
      <div class="comprovante-linha">
        <span style="color: var(--text-muted);">Número do Pedido:</span>
        <strong id="compNumero">#000</strong>
      </div>

      <div class="comprovante-linha">
        <span style="color: var(--text-muted);">Status:</span>
        <strong style="color: var(--primary);" id="compStatus">Pago</strong>
      </div>

      <div class="comprovante-linha">
        <span style="color: var(--text-muted);">Forma de Pagamento:</span>
        <strong id="compMetodo">PIX</strong>
      </div>

      <div class="comprovante-linha">
        <span style="color: var(--text-muted);">Total:</span>
        <strong id="compTotal">R$ 0,00</strong>
      </div>
    </div>

    <a href="../cardapio/cardapio.php" class="btn-sucesso-fechar">Voltar ao Cardápio</a>
  </div>
</div>

<script>
let metodoSelecionado = 'pix';

function selecionarMetodo(metodo) {
  metodoSelecionado = metodo;

  document.querySelectorAll('.metodo-opcao').forEach(el => {
    el.classList.remove('selecionado');
    const radio = el.querySelector('input[type="radio"]');

    if (radio.value === metodo) {
      el.classList.add('selecionado');
      radio.checked = true;
    }
  });

  document.querySelectorAll('.painel-metodo').forEach(p => p.classList.remove('ativo'));

  const painel = document.getElementById('painel-' + metodo);
  if (painel) painel.classList.add('ativo');
}

function copiarPix() {
  const input = document.getElementById('pixKeyInput');
  input.select();
  input.setSelectionRange(0, 99999);

  navigator.clipboard.writeText(input.value).then(() => {
    const txt = document.getElementById('txtCopiar');
    txt.textContent = 'Copiado!';

    setTimeout(() => {
      txt.textContent = 'Copiar';
    }, 2500);
  });
}

function processarPagamentoAPI() {
  const btn = document.getElementById('btnFinalizar');
  const obs = document.getElementById('observacoes') ? document.getElementById('observacoes').value : '';

  btn.disabled = true;
  btn.innerHTML = 'Processando pedido...';

  const payload = {
    metodo_pagamento: metodoSelecionado,
    observacoes: obs
  };

  fetch('api_pagamento.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify(payload)
  })
    .then(response => response.json())
    .then(data => {
      if (data.sucesso) {
        document.getElementById('compNumero').textContent = '#' + data.dados.id_encomenda;
        document.getElementById('compStatus').textContent = data.dados.status;
        document.getElementById('compMetodo').textContent = data.dados.metodo.toUpperCase();
        document.getElementById('compTotal').textContent = data.dados.total_formatado;

        document.getElementById('modalSucesso').classList.add('aberto');
      } else {
        alert('Erro ao processar: ' + data.mensagem);
        btn.disabled = false;
        btn.innerHTML = 'Confirmar Pagamento';
      }
    })
    .catch(err => {
      console.error(err);
      alert('Erro ao conectar com a API de pagamentos.');
      btn.disabled = false;
      btn.innerHTML = 'Confirmar Pagamento';
    });
}
</script>

</body>
</html>
