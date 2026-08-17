<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Avalia+</title>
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
      height: 100vh;
      background-color: #ffffff;
      overflow: hidden; /* Evita rolagem desnecessária */
    }

    .container {
      display: flex;
      height: 100vh;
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
      max-width: 320px;
      animation: fadeInRight 0.8s ease forwards; /* Efeito de entrada */
    }

    .titulo-login {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 40px;
    }

    .titulo-login img {
      height: 65px;
      margin-bottom: 10px;
      transition: transform 0.3s ease;
    }
    
    .titulo-login:hover img {
      transform: scale(1.1) rotate(5deg);
    }

    .titulo-login h2 {
      font-size: 42px;
      color: #12337b;
      margin: 0;
      font-weight: bold;
    }

    /* Alerta de Erro */
    .alerta-erro {
      background-color: #ffe6e6;
      color: #cc0000;
      width: 100%;
      text-align: center;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
      border: 1px solid #ffcccc;
    }

    /* Inputs */
    .input-group {
      width: 100%;
      margin-bottom: 25px;
      position: relative;
    }

    .input_login {
      width: 100%;
      padding: 10px 35px 10px 5px;
      border: none;
      border-bottom: 2px solid #12337b;
      background: transparent;
      outline: none;
      font-size: 18px;
      color: #12337b;
      transition: all 0.3s ease;
    }

    .input_login::placeholder {
      color: #12337b;
      opacity: 0.6;
    }

    /* Efeito de destaque ao clicar no input */
    .input_login:focus {
      border-bottom-color: #081a44;
      background-color: #f8faff;
      transform: translateY(-2px);
    }

    /* Ícone da Senha */
    .toggle-olho {
      position: absolute;
      right: 5px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      font-size: 18px;
      color: #12337b;
      transition: color 0.3s;
    }
    
    .toggle-olho:hover {
      color: #081a44;
    }

    /* Botão de Entrar */
    .login-btn {
      margin-top: 15px;
      height: 45px;
      width: 140px;
      font-size: 18px;
      font-weight: bold;
      background-color: transparent;
      color: #12337b;
      border: 2px solid #12337b;
      border-radius: 30px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .login-btn:hover {
      background-color: #12337b;
      color: white;
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(18, 51, 123, 0.3);
    }

    /* RESPONSIVIDADE PARA CELULARES */
    @media (max-width: 768px) {
      body {
        overflow-y: auto; /* Permite rolar no celular se a tela for muito pequena */
      }
      .container {
        flex-direction: column;
        height: auto;
        min-height: 100vh;
      }
      .left {
        flex: none;
        height: 35vh; /* Vira um banner no topo */
        padding: 20px;
        box-shadow: 0px 5px 15px rgba(0,0,0,0.1);
      }
      .left .logo {
        width: 70%;
        max-width: 250px;
      }
      .right {
        flex: 1;
        padding: 40px 20px;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="left">
      <img src="../assets/logo_branco.png" alt="Logo" class="logo">
    </div>

    <div class="right">
      <form class="login-box" action="processa_login.php" method="post">
        
        <div class="titulo-login">
          <img src="../assets/capelo_azul.png" alt="Capelo">
          <h2>Login</h2>
        </div>

        <?php if (!empty($_SESSION['erro_login'])): ?>
          <div class="alerta-erro">
            <i class="fa-solid fa-circle-exclamation"></i> 
            <?php echo $_SESSION['erro_login']; unset($_SESSION['erro_login']); ?>
          </div>
        <?php endif; ?>

        <div class="input-group">
          <input class="input_login" type="email" name="email" placeholder="E-mail" required>
        </div>

        <div class="input-group">
          <input id="senha" class="input_login" type="password" name="senha" placeholder="Senha" required>
          <i id="toggleSenha" class="fa-solid fa-eye-slash toggle-olho" title="Mostrar/Ocultar Senha"></i>
        </div>

        <button type="submit" class="login-btn">Entrar</button>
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
  </script>

  <script>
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
  </script>

</body>
</html>