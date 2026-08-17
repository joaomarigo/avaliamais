<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo

// --- Sessão / Nome exibido ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

// tenta pegar o nome da sessão
$nomeUsuario = $_SESSION['nome'] ?? null;
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);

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

// --- Busca de formulários ---
$inst_id = $_SESSION['instituicao_id'] ?? 1;
$stmtForms = $pdo->prepare("SELECT id, titulo, criado_em FROM formularios WHERE instituicao_id = :inst_id ORDER BY criado_em DESC");
$stmtForms->execute([':inst_id' => $inst_id]);
$formularios = $stmtForms->fetchAll(PDO::FETCH_ASSOC);

// flags de feedback
$sucesso    = (isset($_GET['sucesso']) && $_GET['sucesso'] == '1');
$deletedOk  = (isset($_GET['deleted']) && $_GET['deleted'] === '1');
$deletedErr = (isset($_GET['deleted']) && $_GET['deleted'] === '0');

// CSRF token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Provas - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <link rel="stylesheet" href="../css/dashboard-lists.css">
</head>
<body>

  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <?php include __DIR__ . '/includes/header_padrao.php'; ?>
  <?php include __DIR__ . '/includes/menu_perfil.php'; ?>


  <div class="content" id="mainContent">
    
    <div class="actions">
      <h1><i class="fas fa-file-alt"></i> Gerenciar Provas</h1>
      <button class="btn-primary" onclick="window.location.href='criar_formulario.php'">
        <i class="fas fa-plus"></i> Nova Prova
      </button>
    </div>

    <div class="grid">
      <?php if (!empty($formularios)): ?>
        <?php foreach ($formularios as $form): ?>
          <div class="card">
            <a class="card-title" href="visualizar_formulario.php?id=<?= (int)$form['id'] ?>">
              <?= htmlspecialchars($form['titulo'] ?: 'Formulário sem título') ?>
            </a>
            <div class="card-date">
              <i class="far fa-calendar-alt"></i> Criado em: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($form['criado_em']))) ?>
            </div>
            
            <div class="btn-row">
              <a class="btn-secondary open" href="visualizar_formulario.php?id=<?= (int)$form['id'] ?>">
                <i class="fas fa-folder-open"></i> Abrir
              </a>
              <?php if ($cargoSessao === 'coordenador'): ?>
                <button class="btn-secondary delete" type="button"
                  onclick="confirmarExclusao(<?= (int)$form['id'] ?>, '<?= htmlspecialchars($form['titulo'] ?: 'Formulário sem título', ENT_QUOTES) ?>')">
                  <i class="fas fa-trash-alt"></i> Excluir
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-folder-open"></i>
          <h3>Nenhuma prova encontrada</h3>
          <p>Você ainda não possui avaliações. Clique em <strong>"Nova Prova"</strong> para criar a sua primeira.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($sucesso): ?>
    <script>
      Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'success', title: 'Prova salva com sucesso!' });
    </script>
  <?php endif; ?>

  <?php if ($deletedOk): ?>
    <script>
      Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'success', title: 'Prova excluída com sucesso!' });
    </script>
  <?php endif; ?>

  <?php if ($deletedErr): ?>
    <script>
      Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, icon: 'error', title: 'Não foi possível excluir a prova<?php if(isset($_GET['reason'])) echo ' ('.htmlspecialchars($_GET['reason']).')'; ?>.' });
    </script>
  <?php endif; ?>

  <form id="formExcluir" action="excluir_formulario.php" method="POST" style="display:none;">
    <input type="hidden" name="id" id="excluirId">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
  </form>

  <div class="confirm-wrap" id="confirmWrap" aria-hidden="true">
    <div class="confirm-card" role="dialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmDesc">
      <div class="confirm-icon">
        <i class="fas fa-exclamation-triangle"></i>
      </div>
      <div class="confirm-title" id="confirmTitle">Confirmar Exclusão</div>
      <div class="confirm-text" id="confirmDesc">Tem certeza que deseja excluir esta prova? Esta ação não poderá ser desfeita.</div>
      <div class="confirm-actions">
        <button class="confirm-btn confirm-cancel" id="btnCancel">Cancelar</button>
        <button class="confirm-btn confirm-yes" id="btnYes">Excluir Definitivamente</button>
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

    // ===== Lógica do Modal de Exclusão =====
    let alvoExcluirId = null;
    let alvoExcluirTitulo = '';

    function confirmarExclusao(id, titulo) {
      alvoExcluirId = id;
      alvoExcluirTitulo = titulo || '';
      const wrap = document.getElementById('confirmWrap');
      const desc = document.getElementById('confirmDesc');
      if (desc) {
        const nome = (alvoExcluirTitulo || 'esta prova');
        desc.innerHTML = `Tem certeza que deseja excluir <strong>"${nome}"</strong>?<br>Esta ação não poderá ser desfeita.`;
      }
      wrap.classList.add('show');
      setTimeout(() => document.getElementById('btnYes')?.focus(), 10);
    }

    function fecharConfirmacao() {
      const wrap = document.getElementById('confirmWrap');
      wrap.classList.remove('show');
      alvoExcluirId = null;
      alvoExcluirTitulo = '';
    }

    // Controle dos botões do Modal
    document.addEventListener('click', (e) => {
      if (e.target.closest('#btnCancel')) {
        e.preventDefault();
        fecharConfirmacao();
        return;
      }
      if (e.target.closest('#btnYes')) {
        e.preventDefault();
        if (!alvoExcluirId) return;
        
        // Efeito de carregamento no botão
        const btn = document.getElementById('btnYes');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Excluindo...';
        btn.style.opacity = '0.8';
        btn.disabled = true;

        document.getElementById('excluirId').value = alvoExcluirId;
        document.getElementById('formExcluir').submit();
        return;
      }
    });

    // Fecha modal clicando no overlay escuro
    document.addEventListener('click', (e) => {
      const wrap = document.getElementById('confirmWrap');
      if (e.target === wrap) {
        fecharConfirmacao();
      }
    });

    // Fecha modal com ESC
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') fecharConfirmacao();
    });

    // Menu Perfil Lateral
    const perfilBtn = document.querySelector('.foto-perfil');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      menuPerfil.classList.toggle('active');
    });
    closePerfil.addEventListener('click', () => {
      menuPerfil.classList.remove('active');
    });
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
