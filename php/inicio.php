<?php
session_start();
require_once __DIR__ . '/config.php';   // $pdo, ASSETS_URL, foto_public_url()
require_once __DIR__ . '/guard_termos.php';

/* ===== Sessão / usuário ===== */
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

$nomeUsuario = $_SESSION['nome'] ?? null;
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);
$usuarioEmail= $_SESSION['email'] ?? null;

if (!$nomeUsuario) {
  if ($usuarioId) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE email=:email LIMIT 1');
    $st->execute([':email' => $usuarioEmail]);
  }
  if (!empty($st) && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

/* ===== Foto do usuário (com cache por dono) ===== */
$FOTO_DEFAULT = ASSETS_URL . '/perfil_padrao.png';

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
$fotoUrlTopo = foto_public_url($fotoSessao);
$fotoUrlMenu = $fotoUrlTopo;

/* ===== Termos de uso ===== */
$termos = [
  'versao'   => 'v1.0',
  'conteudo' => '
    <h3>1. Definições</h3>
    <p>Este Termo regula o uso do Avalia+ por usuários autorizados (professores e coordenadores).</p>
    <br>
    <h3>2. Funcionalidades</h3>
    <ul style="margin-left: 20px;">
      <li>Criação/edição de questões e avaliações;</li>
      <li>Organização por disciplina/turma/período;</li>
      <li>Criação/edição de redações;</li>
      <li>Impressão de provas e redações.</li>
    </ul>
    <br>
    <h3>3. Condições de uso</h3>
    <p>É vedada a inserção de conteúdo ofensivo/ilegal e a divulgação não autorizada de materiais.</p>
    <br>
    <h3>4. Privacidade</h3>
    <p>Tratamento de dados conforme a LGPD; não há compartilhamento com terceiros sem base legal.</p>
    <br>
    <h3>5. Responsabilidade</h3>
    <p>O Avalia+ não responde por indisponibilidades externas ou mau uso da plataforma.</p>
    <br>
    <h3>6. Contato</h3>
    <p>E-mail de suporte: avaliaMais.etec@gmail.com</p>
  '
];

$__usuarioIdTermo = $usuarioId;
$__aceitouTermo = false;
if ($__usuarioIdTermo) {
  $st = $pdo->prepare("SELECT (termos_versao_aceita = :v) AS aceitou FROM usuarios WHERE id=:id");
  $st->execute([':v'=>$termos['versao'], ':id'=>$__usuarioIdTermo]);
  $__aceitouTermo = (bool)$st->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Início - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  
  <link rel="stylesheet" href="../css/inicio.css">
</head>
<body class="<?php echo (!$__aceitouTermo && $termos) ? 'no-interaction' : '' ?>">

  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <?php include __DIR__ . '/includes/header_padrao.php'; ?>
  <?php include __DIR__ . '/includes/menu_perfil.php'; ?>

  <div class="content" id="mainContent">

    <div class="retangulo">
      <div class="text">
        <h1>Avalia+ praticidade e eficiência na avaliação escolar.</h1>
        <p>A plataforma definitiva para criar e organizar as avaliações da sua escola.</p>
      </div>
      <div class="image">
        <img src="<?= ASSETS_URL ?>/livros.png" alt="Ícones de livros e caderno">
      </div>
    </div>
    
    <div class="buttons">
      <button class="btn provas"    onclick="window.location.href='formularios.php'">Provas</button>
      <button class="btn redacoes"  onclick="window.location.href='redacoes.php'">Redações</button>
      <button class="btn gabaritos" onclick="window.location.href='gabarito_prof.php'">Gabaritos</button>
      <button class="btn" style="background: #eab308; color: #fff; font-family: 'Questrial', sans-serif; font-weight: bold;" onclick="window.location.href='resultados.php'">Resultados</button>
    </div>
  </div>

  <?php if ($termos && !$__aceitouTermo): ?>
    <div class="termos-backdrop" id="termosBackdrop" style="display:block;"></div>
    <div class="termos-modal" id="termosModal" style="display:block;">
      <div class="termos-card">
        <div class="termos-head">
          <h4>Termos de Uso da Plataforma Avalia+</h4>
          <p>Versão <span style="font-weight:bold; color:#1a3a7c;"><?= htmlspecialchars($termos['versao']) ?></span> - Leia atentamente antes de prosseguir.</p>
        </div>
        <div class="termos-body">
          <?= $termos['conteudo'] ?>
        </div>
        <div class="termos-actions">
          <button class="btn-termo btn-sair" id="btnSair">Sair da Conta</button>
          <button class="btn-termo btn-aceitar" id="btnAceitar">Li e Aceito os Termos</button>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script>
    // Sidebar
    const hamburger  = document.getElementById('hamburger');
    const closeSidebar= document.getElementById('closeSidebar');
    const sidebar    = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active');
    });

    // Menu de perfil
    const perfilBtn  = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil= document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
    closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active');
    });

    // Termos de Uso (Ajax)
    (function(){
      const modal = document.getElementById('termosModal');
      const backdrop = document.getElementById('termosBackdrop');
      const btnSair = document.getElementById('btnSair');
      const btnAceitar = document.getElementById('btnAceitar');
      if (!modal || !backdrop) return;

      btnSair.addEventListener('click', () => { window.location.href = 'logout.php'; });

      btnAceitar.addEventListener('click', async () => {
        try {
          // Desabilita o botão para evitar cliques duplos
          btnAceitar.disabled = true;
          btnAceitar.innerHTML = 'Aguarde...';

          const r = await fetch('aceitar_termos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ versao: '<?= addslashes($termos['versao']) ?>' })
          });
          const js = await r.json();
          if (js.ok) {
            document.body.classList.remove('no-interaction');
            backdrop.style.display = 'none';
            modal.style.display = 'none';
            // Recarrega a página para remover os bloqueios de PHP, se houver
            location.reload(); 
          } else {
            alert(js.err || 'Falha ao aceitar os termos.');
            btnAceitar.disabled = false;
            btnAceitar.innerHTML = 'Li e Aceito os Termos';
          }
        } catch (e) {
          alert('Erro de rede ao aceitar os termos.');
          btnAceitar.disabled = false;
          btnAceitar.innerHTML = 'Li e Aceito os Termos';
        }
      });
    })();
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
