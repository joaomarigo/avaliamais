<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo

// --- Sessão / Nome exibido (igual formularios.php) ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);

$nomeUsuario = $_SESSION['nome'] ?? null;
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
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario; // cache
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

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

// --- Busca de redações ---
$inst_id = $_SESSION['instituicao_id'] ?? 1;
$stmtReds = $pdo->prepare("SELECT id, titulo, tema, criado_em FROM redacoes WHERE instituicao_id = :inst_id ORDER BY criado_em DESC");
$stmtReds->execute([':inst_id' => $inst_id]);
$redacoes = $stmtReds->fetchAll(PDO::FETCH_ASSOC);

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
  <title>Redações - Avalia+</title>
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
      <h1><i class="fas fa-pen-nib"></i> Gerenciar Redações</h1>
      <button class="btn-primary" onclick="window.location.href='criar_redacao.php'">
        <i class="fa-solid fa-plus"></i> Nova Redação
      </button>
    </div>

    <div class="grid">
      <?php if (!empty($redacoes)): ?>
        <?php foreach ($redacoes as $r): ?>
          <div class="card">
            <a class="card-title" href="visualizar_redacao.php?id=<?= (int)$r['id'] ?>">
              <?= htmlspecialchars($r['titulo'] ?: 'Redação sem título') ?>
            </a>
            
            <?php if (!empty($r['tema'])): ?>
              <div class="card-theme">
                <i class="fas fa-tag"></i> Tema: <?= htmlspecialchars($r['tema']) ?>
              </div>
            <?php endif; ?>
            
            <div class="card-date">
              <i class="far fa-calendar-alt"></i> Criada em: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['criado_em']))) ?>
            </div>
            
            <div class="btn-row">
              <a class="btn-secondary open" href="visualizar_redacao.php?id=<?= (int)$r['id'] ?>">
                <i class="fas fa-folder-open"></i> Abrir
              </a>
              <?php if ($cargoSessao === 'coordenador'): ?>
                <button class="btn-secondary delete" type="button"
                        onclick="confirmarExclusao(<?= (int)$r['id'] ?>, '<?= htmlspecialchars($r['titulo'] ?: 'Redação sem título', ENT_QUOTES) ?>')">
                  <i class="fas fa-trash-alt"></i> Excluir
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-pen-fancy"></i>
          <h3>Nenhuma redação cadastrada</h3>
          <p>Você ainda não possui folhas de redação. Clique em <strong>"Nova Redação"</strong> para criar a sua primeira.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($sucesso): ?>
    <script>
      Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'success', title: 'Redação salva com sucesso!' });
    </script>
  <?php endif; ?>

  <?php if ($deletedOk): ?>
    <script>
      Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'success', title: 'Redação excluída com sucesso!' });
    </script>
  <?php endif; ?>

  <?php if ($deletedErr): ?>
    <script>
      Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, icon: 'error', title: 'Não foi possível excluir a redação.' });
    </script>
  <?php endif; ?>

  <div class="confirm-wrap" id="confirmWrap" aria-hidden="true">
    <div class="confirm-card" role="dialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmDesc">
      <div class="confirm-icon">
        <i class="fas fa-exclamation-triangle"></i>
      </div>
      <div class="confirm-title" id="confirmTitle">Confirmar Exclusão</div>
      <div class="confirm-text" id="confirmDesc">Tem certeza que deseja excluir esta redação? Esta ação não poderá ser desfeita.</div>
      <div class="confirm-actions">
        <button class="confirm-btn confirm-cancel" id="btnCancel">Cancelar</button>
        <button class="confirm-btn confirm-yes" id="btnYes">Excluir Definitivamente</button>
      </div>
    </div>
  </div>

  <form id="formExcluir" action="excluir_redacao.php" method="POST" style="display:none;">
    <input type="hidden" name="id" id="excluirId">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
  </form>

  <script>
    // Sidebar toggle
    const hamburger = document.getElementById('hamburger');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active');
    });

    // Menu perfil toggle
    const perfilBtn = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
    if (closePerfil) closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active');
    });

    // ====== Confirmação de exclusão (Modal Centralizado) ======
    let alvoExcluirId = null;
    let alvoExcluirTitulo = '';

    function confirmarExclusao(id, titulo) {
      alvoExcluirId = id;
      alvoExcluirTitulo = titulo || '';
      const wrap = document.getElementById('confirmWrap');
      const desc = document.getElementById('confirmDesc');
      if (desc) {
        const nome = (alvoExcluirTitulo || 'esta redação');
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

    // Delegação de eventos do Modal
    document.addEventListener('click', (e) => {
      if (e.target.closest('#btnCancel')) {
        e.preventDefault();
        fecharConfirmacao();
        return;
      }

      if (e.target.closest('#btnYes')) {
        e.preventDefault();
        if (!alvoExcluirId) return;

        // Feedback visual no botão
        const btn = document.getElementById('btnYes');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Excluindo...';
        btn.style.opacity = '0.8';
        btn.disabled = true;

        const campoId = document.getElementById('excluirId');
        if (campoId) campoId.value = alvoExcluirId;
        const form = document.getElementById('formExcluir');
        if (form) form.submit();
        return;
      }
    });

    // Fechar ao clicar fora do Modal
    document.addEventListener('click', (e) => {
      const wrap = document.getElementById('confirmWrap');
      if (e.target === wrap) {
        fecharConfirmacao();
      }
    });

    // Fechar com ESC
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') fecharConfirmacao();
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
    
    function copiarLink(path) {
        const url = window.location.origin + window.location.pathname.replace('redacoes.php', path);
        navigator.clipboard.writeText(url).then(() => {
            alert("Link copiado com sucesso! Envie para seus alunos.");
        }).catch(err => {
            console.error("Falha ao copiar:", err);
            alert("Não foi possível copiar o link automaticamente. Copie este link: " + url);
        });
    }
  </script>
<script src="../js/calendario-sidebar.js"></script>
</body>
</html>
