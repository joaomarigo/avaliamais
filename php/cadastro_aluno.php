<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro de Aluno - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link rel="stylesheet" href="css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    * {
      font-family: 'Questrial', sans-serif;
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    
    body {
      min-height: 100vh;
      background-color: #ffffff;
      overflow-x: hidden;
    }

    .container {
      display: flex;
      min-height: 100vh;
      width: 100vw;
    }

    /* Animações CSS Puras */
    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes fadeInRight {
      from { opacity: 0; transform: translateX(40px); }
      to { opacity: 1; transform: translateX(0); }
    }

    /* Lado Esquerdo - Imagem */
    .left {
      flex: 1.2;
      background-image: url('../assets/fundo_login.png');
      background-repeat: no-repeat;
      background-position: center;
      background-size: cover;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 40px;
      box-shadow: 10px 0px 30px rgba(0, 0, 0, 0.15);
      z-index: 2;
    }

    .left .logo {
      width: 60%;
      max-width: 400px;
      animation: fadeInUp 1s ease forwards;
    }

    /* Lado Direito - Formulário */
    .right {
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 40px;
      background-color: #ffffff;
    }

    .right form {
      display: flex;
      flex-direction: column;
      align-items: center;
      width: 100%;
      max-width: 350px;
      animation: fadeInRight 0.8s ease forwards;
    }

    .titulo-login {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 30px;
    }

    .titulo-login img {
      height: 55px;
      margin-bottom: 10px;
      transition: transform 0.3s ease;
    }
    
    .titulo-login:hover img {
      transform: scale(1.1) rotate(5deg);
    }

    .titulo-login h2 {
      font-size: 32px;
      color: #12337b;
      margin: 0;
      font-weight: bold;
    }
    .titulo-login p {
      color: #666;
      font-size: 14px;
      margin-top: 5px;
    }

    /* Alerta de Erro / Sucesso */
    .alerta {
      width: 100%;
      text-align: center;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
    }
    .alerta-erro { background-color: #ffe6e6; color: #cc0000; border: 1px solid #ffcccc; }
    .alerta-sucesso { background-color: #e6ffe6; color: #008000; border: 1px solid #ccffcc; }

    /* Inputs */
    .input-group {
      width: 100%;
      margin-bottom: 20px;
      position: relative;
    }

    .input_login {
      width: 100%;
      padding: 10px 35px 10px 5px;
      border: none;
      border-bottom: 2px solid #12337b;
      background: transparent;
      outline: none;
      font-size: 16px;
      color: #12337b;
      transition: all 0.3s ease;
    }

    .input_login::placeholder {
      color: #12337b;
      opacity: 0.6;
    }

    .input_login:focus {
      border-bottom-color: #081a44;
      background-color: #f8faff;
      transform: translateY(-2px);
    }

    .toggle-olho {
      position: absolute;
      right: 5px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      font-size: 16px;
      color: #12337b;
      transition: color 0.3s;
    }
    
    .toggle-olho:hover { color: #081a44; }

    /* Botão de Entrar */
    .login-btn {
      margin-top: 15px;
      height: 45px;
      width: 100%;
      font-size: 18px;
      font-weight: bold;
      background-color: #12337b;
      color: white;
      border: none;
      border-radius: 30px;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 10px rgba(18, 51, 123, 0.2);
    }

    .login-btn:hover {
      background-color: #081a44;
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(18, 51, 123, 0.3);
    }

    .link-voltar {
      margin-top: 20px;
      font-size: 14px;
      color: #12337b;
      text-decoration: none;
      font-weight: bold;
    }
    .link-voltar:hover { text-decoration: underline; }

    @media (max-width: 768px) {
      .container { flex-direction: column; }
      .left { height: 25vh; flex: none; padding: 15px; }
      .left .logo { max-width: 200px; }
      .right { padding: 30px 20px; }
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="left">
      <img src="../assets/logo_branco.png" alt="Logo" class="logo">
    </div>

    <div class="right">
      <form class="login-box" action="processa_cadastro_aluno.php" method="post">
        
        <div class="titulo-login">
          <img src="../assets/capelo_azul.png" alt="Capelo">
          <h2>Sou Aluno</h2>
          <p>Crie sua conta para acessar as avaliações.</p>
        </div>

        <?php if (!empty($_SESSION['erro_cadastro'])): ?>
          <div class="alerta alerta-erro">
            <i class="fa-solid fa-circle-exclamation"></i> 
            <?php echo htmlspecialchars($_SESSION['erro_cadastro']); unset($_SESSION['erro_cadastro']); ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['sucesso_cadastro'])): ?>
          <div class="alerta alerta-sucesso">
            <i class="fa-solid fa-check-circle"></i> 
            <?php echo htmlspecialchars($_SESSION['sucesso_cadastro']); unset($_SESSION['sucesso_cadastro']); ?>
          </div>
        <?php endif; ?>

        <div class="input-group">
          <input class="input_login" type="text" name="nome" placeholder="Nome Completo" required>
        </div>

        <div class="input-group">
          <input class="input_login" type="email" name="email" placeholder="E-mail" required>
        </div>

        <div class="input-group">
          <input id="senha" class="input_login" type="password" name="senha" placeholder="Crie uma Senha" required>
          <i id="toggleSenha" class="fa-solid fa-eye-slash toggle-olho" title="Mostrar/Ocultar Senha"></i>
        </div>

        <div class="input-group">
          <input id="codigo_acesso" class="input_login" type="text" name="codigo_acesso" placeholder="Código da Escola (ex: ESCOLA-123)" required>
        </div>

        <div class="input-group" id="div_turma" style="display: none;">
          <select id="turma_id" class="input_login" name="turma_id" style="cursor: pointer;">
            <!-- Preenchido via JS -->
          </select>
        </div>

        <button type="submit" class="login-btn">Cadastrar</button>
        
        <a href="login.php" class="link-voltar">Já tem conta? Fazer Login</a>
      </form>
    </div>

  </div>

  <script>
    const senhaInput = document.getElementById('senha');
    const toggleSenha = document.getElementById('toggleSenha');

    toggleSenha.addEventListener('click', () => {
      if (senhaInput.type === 'password') {
        senhaInput.type = 'text';
        toggleSenha.classList.replace('fa-eye-slash', 'fa-eye');
      } else {
        senhaInput.type = 'password';
        toggleSenha.classList.replace('fa-eye', 'fa-eye-slash');
      }
    });

    function updateFavicon() {
      const favicon = document.getElementById("favicon");
      if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
        favicon.href = "../assets/logo_navegador_branco.png";
      } else {
        favicon.href = "../assets/logo_navegador.png";
      }
    }
    updateFavicon();
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);

    // Lógica para buscar as turmas automaticamente
    let debounceTimer;
    const codigoInput = document.getElementById('codigo_acesso');
    const divTurma = document.getElementById('div_turma');
    const selectTurma = document.getElementById('turma_id');

    codigoInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(async () => {
            const codigo = codigoInput.value.trim();
            if (codigo.length >= 3) {
                try {
                    const res = await fetch(`api/get_turmas_by_codigo.php?codigo=${encodeURIComponent(codigo)}`);
                    const data = await res.json();
                    
                    if (data.success && data.turmas.length > 0) {
                        selectTurma.innerHTML = '<option value="" disabled selected>Selecione sua Turma</option>';
                        data.turmas.forEach(t => {
                            selectTurma.innerHTML += `<option value="${t.id}">${t.nome}</option>`;
                        });
                        divTurma.style.display = 'block';
                        selectTurma.required = true;
                    } else {
                        divTurma.style.display = 'none';
                        selectTurma.required = false;
                    }
                } catch (e) {
                    console.error("Erro ao buscar turmas", e);
                }
            } else {
                divTurma.style.display = 'none';
                selectTurma.required = false;
            }
        }, 600);
    });
  </script>
</body>
</html>
