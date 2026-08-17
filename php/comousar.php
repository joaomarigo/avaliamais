<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo (PDO), ASSETS_URL, foto_public_url()

// --- Sessão / Nome exibido ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

// tenta pegar o nome da sessão
$nomeUsuario = $_SESSION['nome'] ?? null;

// se não houver, busca no BD por ID ou e-mail da sessão
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;

  if ($usuarioId) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $usuarioEmail]);
  }

  if (!empty($stmt) && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) {
      $_SESSION['nome'] = $nomeUsuario; // cache
    }
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

// -----------------------------------------------------------------------------
// FOTO DO USUÁRIO (cache por dono + fallback + normalização via foto_public_url)
// -----------------------------------------------------------------------------
$usuarioId    = (int)($_SESSION['usuario_id'] ?? 0);
$ASSETS_BASE  = defined('ASSETS_URL') ? ASSETS_URL : '../assets';
$FOTO_DEFAULT = $ASSETS_BASE . '/perfil_padrao.png';

// garante que o cache de foto pertence ao usuário logado
if (!isset($_SESSION['foto_owner_id']) || (int)$_SESSION['foto_owner_id'] !== $usuarioId) {
  $_SESSION['foto'] = null;
}

$fotoSessao = $_SESSION['foto'] ?? null;
if ($fotoSessao !== null && trim($fotoSessao) === '') $fotoSessao = null;

// busca no BD e cacheia se necessário
if (!$fotoSessao && $usuarioId) {
  try {
    $st = $pdo->prepare('SELECT foto FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id' => $usuarioId]);
    $fotoSessao = $st->fetchColumn() ?: null;
    $_SESSION['foto'] = $fotoSessao;
    $_SESSION['foto_owner_id'] = $usuarioId;
  } catch (PDOException $e) {
    $fotoSessao = null;
  }
}

// normaliza p/ URL pública (sempre com fallback)
if (function_exists('foto_public_url')) {
  $fotoUrlTopo = foto_public_url($fotoSessao) ?: $FOTO_DEFAULT;
} else {
  $fotoUrlTopo = $fotoSessao ?: $FOTO_DEFAULT;
}
$fotoUrlMenu = $fotoUrlTopo;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Como Usar - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root { --azul: #1a3a7c; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; color: #333; overflow-x: hidden; }

    /* Animações */
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    /* ====== Header ====== */
    .header { display:flex; justify-content:space-between; align-items:center; padding:20px 40px; width:100%; z-index:10; position:relative; background-color: transparent; }
    .header-left { display:flex; align-items:center; gap:20px; }
    .hamburger { font-size:28px; cursor:pointer; color:var(--azul); transition:transform 0.2s; }
    .hamburger:hover { transform: scale(1.1); }
    .capelo { width:50px; }
    
    .foto-perfil {
      width:50px; height:50px; border-radius:50%;
      object-fit:cover; object-position:center;
      display:block; flex-shrink:0; cursor:pointer;
      border: 2px solid var(--azul); padding: 2px; background: white;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .foto-perfil:hover { transform: scale(1.1); box-shadow: 0 4px 12px rgba(26, 58, 124, 0.3); }

    /* ====== Sidebar ====== */
    .sidebar { position:fixed; top:0; left:-280px; width:280px; height:100%; background-color:var(--azul); color:#fff; padding:30px 20px; display:flex; flex-direction:column; transition:left .3s ease; z-index:1000; box-shadow:4px 0 20px rgba(0,0,0,.3); }
    .sidebar.active { left:0; }
    .sidebar-header { display:flex; align-items:center; gap:15px; margin-bottom:50px; }
    .sidebar-header .close-btn { font-size:24px; cursor:pointer; transition:transform 0.2s; }
    .sidebar-header .close-btn:hover { transform: scale(1.2); }
    .sidebar-header img { height:35px; object-fit:contain; }
    .sidebar a { color:#fff; text-decoration:none; font-size:18px; margin:8px 0; padding:12px 15px; border-radius:10px; transition:all .2s; display:flex; align-items:center; gap:10px; }
    .sidebar a:hover { background-color:rgba(255,255,255,.15); transform: translateX(5px); }
    .sidebar .logout { margin-top:auto; color: #ff6b6b; background-color: rgba(255, 107, 107, 0.1); }
    .sidebar .logout:hover { background-color:#ff6b6b; color:#fff; transform: translateX(0); }

    /* ====== Menu lateral do perfil ====== */
    .menu-perfil { position:fixed; top:0; right:-400px; width:350px; height:100vh; background:#fff; box-shadow:-5px 0 25px rgba(0,0,0,.15); display:flex; flex-direction:column; align-items:center; padding:30px 20px; transition:right .3s ease; z-index:2000; }
    .menu-perfil.active { right:0; }
    .menu-perfil .close-btn { position:absolute; top:20px; left:20px; font-size:22px; color:#999; cursor:pointer; transition: 0.2s; }
    .menu-perfil .close-btn:hover { color:#333; transform: scale(1.1); }
    .menu-perfil .foto-grande { width:120px; height:120px; border-radius:50%; object-fit:cover; margin-bottom:15px; background:var(--azul); margin-top:20px; border: 3px solid #f2f4f8; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .menu-perfil .nome-usuario { font-size:22px; color:var(--azul); margin-bottom:4px; font-weight: bold; }
    .menu-perfil .cargo { font-size:14px; color:#7a8ba0; margin-bottom:20px; text-transform: uppercase; letter-spacing: 1px; }
    .menu-perfil .btn-editar { border:2px solid var(--azul); border-radius:25px; padding:8px 25px; background-color:transparent; color:var(--azul); cursor:pointer; font-weight: bold; margin-bottom:30px; transition:all .3s; }
    .menu-perfil .btn-editar:hover { background:var(--azul); color:#fff; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(26,58,124,0.2); }
    
    .menu-perfil .calendario { width:100%; margin:10px 0; background: #f8f9fb; padding: 15px; border-radius: 15px; }
    .menu-perfil .calendario h3 { color:var(--azul); margin-bottom:15px; text-align:center; font-size:16px; }
    .menu-perfil .calendario table { width:100%; border-collapse:collapse; color:#555; }
    .menu-perfil .calendario th { padding:8px 5px; font-size:12px; color:#999; font-weight:normal; }
    .menu-perfil .calendario td { padding:8px 5px; font-size:14px; text-align:center; transition: 0.2s; }
    .menu-perfil .calendario td:hover:not(:empty) { background: #eef0f5; border-radius: 5px; cursor: default; }
    .menu-perfil .calendario td.hoje { background-color:var(--azul); color:#fff; border-radius:8px; font-weight:bold; box-shadow: 0 2px 6px rgba(26,58,124,0.4); }

    /* ====== Conteúdo Principal ====== */
    .content {
      max-width: 1100px; margin: 20px auto 60px auto; padding: 0 20px;
      display: flex; flex-direction: column; gap: 30px;
      animation: fadeInUp 0.8s ease forwards;
    }

    /* Card Herói (Cabeçalho da Página) */
    .card-hero {
      background-color: #fff; border-radius: 20px; padding: 40px; text-align: center;
      box-shadow: 0px 10px 30px rgba(0,0,0,0.05); border: 1px solid #eef0f5;
      position: relative; overflow: hidden;
    }
    .card-hero::before {
      content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px;
      background: linear-gradient(90deg, #1a3a7c, #4a77d4);
    }
    .card-hero h1 { font-size: 32px; color: var(--azul); margin-bottom: 15px; font-weight: bold; }
    .card-hero p  { font-size: 18px; color: #6b7280; max-width: 600px; margin: 0 auto; line-height: 1.6; }

    /* Grid de Passos */
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 24px;
    }
    
    .step {
      background: #fff; border-radius: 16px; padding: 30px 25px;
      box-shadow: 0 4px 15px rgba(0,0,0,.04); border: 1px solid #eef0f5;
      display: flex; flex-direction: column; align-items: flex-start;
      transition: all 0.3s ease;
    }
    .step:hover { 
      transform: translateY(-8px); 
      box-shadow: 0 12px 25px rgba(26,58,124,.1); 
      border-color: #cbd5e0; 
    }
    
    .step-icon {
      width: 55px; height: 55px; background: #f4f6fa; color: var(--azul);
      border-radius: 14px; display: flex; align-items: center; justify-content: center;
      font-size: 24px; margin-bottom: 15px; transition: 0.3s;
    }
    .step:hover .step-icon { background: var(--azul); color: #fff; }

    .step h3 { color: var(--azul); font-size: 19px; margin-bottom: 10px; font-weight: bold; }
    .step p  { color: #4a5568; font-size: 15px; line-height: 1.6; }

    /* Responsividade */
    @media (max-width: 768px) {
      .header { padding: 15px 20px; }
      .card-hero { padding: 30px 20px; }
      .card-hero h1 { font-size: 26px; }
      .menu-perfil { width: 100%; right: -100%; }
    }
  </style>
</head>
<body>

  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="<?= htmlspecialchars($ASSETS_BASE, ENT_QUOTES, 'UTF-8') ?>/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php"><i class="fas fa-home me-2"></i> Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../php/coordenador/painel.php"><i class="fas fa-user-tie me-2"></i> Painel Coordenador</a>
    <?php endif; ?>
    <a href="comousar.php" style="background-color:rgba(255,255,255,.15);"><i class="fas fa-question-circle me-2"></i> Como Usar</a>
    <a href="termosdeuso.php"><i class="fas fa-file-contract me-2"></i> Termos de Uso</a>
    <a href="logout.php" class="logout" id="logoutBtn"><i class="fas fa-sign-out-alt me-2"></i> Sair da Conta</a>
  </div>

  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= htmlspecialchars($ASSETS_BASE, ENT_QUOTES, 'UTF-8') ?>/capelo_azul.png" alt="Ícone formatura">
    </div>
    <img class="foto-perfil" id="perfilBtn"
         src="<?= htmlspecialchars($fotoUrlTopo, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil" width="45" height="45"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
  </div>

  <div class="menu-perfil" id="menuPerfil">
    <i class="fas fa-times close-btn" id="closePerfil"></i>
    <img class="foto-grande"
         src="<?= htmlspecialchars($fotoUrlMenu, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
    <p class="nome-usuario"><?= htmlspecialchars($primeiroNome) ?></p>
    <p class="cargo"><?= htmlspecialchars($cargoLabel) ?></p>

    <button class="btn-editar" onclick="window.location.href='editar_perfil.php'">Editar Perfil</button>

    <div class="calendario" id="calendario"></div>
  </div>

  <div class="content" id="mainContent">
    
    <div class="card-hero">
      <h1><i class="fas fa-book-reader me-2"></i> Como usar o Avalia+</h1>
      <p>Um guia rápido e direto para você começar a criar, organizar e imprimir suas avaliações com máxima praticidade.</p>
    </div>

    <div class="grid">
      <div class="step" style="animation: fadeInUp 0.4s ease 0.1s both;">
        <div class="step-icon"><i class="fas fa-file-signature"></i></div>
        <h3>1) Criar uma prova</h3>
        <p>Acesse o menu <strong>Provas</strong> e clique em <em>Nova prova</em> para começar. Você pode adicionar questões, duplicar itens parecidos, alterar a ordem arrastando e remover o que não precisar mais.</p>
      </div>

      <div class="step" style="animation: fadeInUp 0.4s ease 0.2s both;">
        <div class="step-icon"><i class="fas fa-heading"></i></div>
        <h3>2) Editar o cabeçalho</h3>
        <p>Defina o título da avaliação, o curso, a turma e a data de aplicação. Este cabeçalho será formatado e impresso automaticamente no topo do documento final do aluno.</p>
      </div>

      <div class="step" style="animation: fadeInUp 0.4s ease 0.3s both;">
        <div class="step-icon"><i class="fas fa-tasks"></i></div>
        <h3>3) Alternativas e gabarito</h3>
        <p>Ao inserir questões objetivas (múltipla escolha), adicione e marque a alternativa correta. O sistema permite gerar e baixar a folha de gabarito separadamente para facilitar a correção.</p>
      </div>

      <div class="step" style="animation: fadeInUp 0.4s ease 0.4s both;">
        <div class="step-icon"><i class="fas fa-print"></i></div>
        <h3>4) Impressão Otimizada</h3>
        <p>Use o botão <strong>Imprimir</strong> para visualizar o PDF. Não se preocupe com a formatação: as linhas, espaços para resposta, margens e quebras de página já estão otimizadas para folha A4.</p>
      </div>

      <div class="step" style="animation: fadeInUp 0.4s ease 0.5s both;">
        <div class="step-icon"><i class="fas fa-users-cog"></i></div>
        <h3>5) Gestão de Professores</h3>
        <p>Se o seu perfil for de <em>Coordenador</em>, acesse o <strong>Painel Coordenador</strong>. Lá você pode cadastrar novas contas de professores, associar disciplinas e gerenciar quem tem acesso ao sistema.</p>
      </div>

      <div class="step" style="animation: fadeInUp 0.4s ease 0.6s both;">
        <div class="step-icon"><i class="fas fa-lightbulb"></i></div>
        <h3>6) Dicas de Produtividade</h3>
        <p>Utilize os modelos de provas anteriores para acelerar a criação. Salve suas alterações com frequência e mantenha o título das provas com o nome da disciplina para facilitar a busca futura.</p>
      </div>
    </div>

  </div>

  <script>
    // Sidebar toggle
    const hamburger = document.getElementById('hamburger');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
        sidebar.classList.remove('active');
      }
    });

    // Menu perfil toggle
    const perfilBtn = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      menuPerfil.classList.toggle('active');
    });
    if (closePerfil) closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) {
        menuPerfil.classList.remove('active');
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
<script src="../js/calendario-sidebar.js"></script>
</body>
</html>