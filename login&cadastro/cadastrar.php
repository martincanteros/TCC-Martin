<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastrar - Bar do Terceirão</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/cadastrar.css?v=<?php echo time(); ?>">
</head>
<body>

<div class="page">

  <!-- Painel esquerdo (verde) -->
  <section class="panel-form">
    <form action="cadastro.php" method="POST" class="form">
      <h1 class="brand">CADASTRO</h1>

      <div class="welcome">
        <p>Bem-Vindo!</p>
        <p>Ao</p>
        <p>Bar do terceirão!</p>
      </div>

      <div class="fields">
        <div class="field">
          <label for="nome">Nome:</label>
          <input type="text" id="nome" name="nome" placeholder="Digite seu nome" required>
        </div>

        <div class="field">
          <label for="matricula">Matricula:</label>
          <input type="text" id="matricula" name="matricula" placeholder="Digite sua matrícula" required>
        </div>

        <div class="field field-senha">
          <label for="senha">Senha:</label>

          <div class="input-senha-wrapper">
            <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>

            <button type="button" class="btn-toggle-senha" onclick="toggleSenha('senha', this)" aria-label="Mostrar/ocultar senha" tabindex="-1">
              <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>

              <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Container de feedback -->
      <div id="feedback-message" class="alert-message" style="display: none;"></div>

      <button type="submit" class="btn-submit">Cadastro</button>

      <a href="login.php" class="link-login">Já tem uma conta? Faça login!</a>
    </form>
  </section>

  <!-- Painel direito (catálogo) -->
  <section class="panel-catalog" aria-hidden="true">
    <span class="catalog-top">CATÁLOGO</span>

    <div class="catalog-stack">
      <span class="t outline">TERCEIRÃO</span>
      <span class="t outline">TERCEIRÃO</span>
      <span class="t filled">TERCEIRÃO</span>
    </div>

    <span class="catalog-year">2026</span>
  </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.querySelector('.form');
  const feedback = document.getElementById('feedback-message');
  const submitBtn = form.querySelector('.btn-submit');

  form.addEventListener('submit', function (event) {
    event.preventDefault();

    const originalBtnText = submitBtn.textContent;
    submitBtn.textContent = 'Cadastrando...';
    submitBtn.disabled = true;

    feedback.style.display = 'none';
    feedback.className = 'alert-message';
    feedback.textContent = '';

    const formData = new FormData(form);
    const actionUrl = form.getAttribute('action') || 'cadastro.php';

    fetch(actionUrl, {
      method: 'POST',
      body: formData
    })
      .then(async response => {
        if (!response.ok) {
          throw new Error('Erro na rede ou servidor');
        }

        if (response.redirected) {
          window.location.href = response.url || 'login.php';
          return;
        }

        const data = await response.text();
        feedback.style.display = 'block';

        if (data.includes('sucesso') || data.includes('login.php')) {
          feedback.classList.add('success');
          feedback.textContent = 'Cadastro efetuado com sucesso! Redirecionando...';
          form.reset();

          setTimeout(() => {
            window.location.href = 'login.php';
          }, 1000);
        } else {
          feedback.classList.add('error');

          const trimmedData = data.trim();
          const isHtml = trimmedData.includes('<') && trimmedData.includes('>');

          if (trimmedData && trimmedData.length < 100 && !isHtml) {
            feedback.textContent = trimmedData;
          } else {
            feedback.textContent = 'Falha ao realizar o cadastro. Verifique os dados ou tente novamente.';
          }
        }
      })
      .catch(error => {
        console.error('Erro:', error);
        feedback.style.display = 'block';
        feedback.classList.add('error');
        feedback.textContent = 'Erro ao se conectar ao servidor.';
      })
      .finally(() => {
        submitBtn.textContent = originalBtnText;
        submitBtn.disabled = false;
      });
  });
});

function toggleSenha(inputId, btn) {
  const input = document.getElementById(inputId);
  const eyeOn = btn.querySelector('.icon-eye');
  const eyeOff = btn.querySelector('.icon-eye-off');

  if (input.type === 'password') {
    input.type = 'text';
    eyeOn.style.display = 'none';
    eyeOff.style.display = '';
  } else {
    input.type = 'password';
    eyeOn.style.display = '';
    eyeOff.style.display = 'none';
  }
}
</script>

</body>
</html>
