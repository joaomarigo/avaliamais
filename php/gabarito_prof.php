<?php
/**
 * arquivo_unico.php
 * Junta as telas de "Provas" (lista com exclusão confirmada) e "Gabarito (professor)" em um único arquivo,
 * mantendo todas as funções. Use:
 * - Lista (agora exibida como "Gabarito"):           arquivo_unico.php
 * - Gabarito do Professor (UI):                      arquivo_unico.php?view=gabarito&id=123
 * - Gabarito (AJAX salvar):                          POST para arquivo_unico.php?view=gabarito&id=123&ajax=1 (JSON)
 */

declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php'; // $pdo

// --------------------------------------------------------------------------------------
// Recupera nome/cargo para header/saudação (usado na tela de lista)
// --------------------------------------------------------------------------------------
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$nomeUsuario = $_SESSION['nome'] ?? null;

// se não houver nome em sessão, tenta buscar no BD por ID ou e-mail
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

// --------------------------------------------------------------------------------------
// Roteador simples por querystring: ?view=gabarito para exibir/salvar GABARITO (PROFESSOR)
// Caso contrário, exibe a LISTA (tela principal, renomeada visualmente para "Gabarito")
// --------------------------------------------------------------------------------------
$view = $_GET['view'] ?? 'provas';

if ($view === 'gabarito') {
  // ====================================================================================
  // ========================  BLOCO GABARITO (PROFESSOR)  ==============================
  // ====================================================================================

  // Controle de acesso
  $cargo = strtolower($_SESSION['cargo'] ?? '');
  if (!in_array($cargo, ['professor','coordenador'], true)) {
    if (isset($_GET['ajax'])) {
      http_response_code(403);
      header('Content-Type: application/json');
      echo json_encode(['ok'=>false,'err'=>'Acesso restrito']);
      exit;
    }
    http_response_code(403); die('Acesso restrito');
  }

  $form_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if (!$form_id) {
    if (isset($_GET['ajax'])) {
      http_response_code(400);
      header('Content-Type: application/json');
      echo json_encode(['ok'=>false,'err'=>'Faltou id']);
      exit;
    }
    http_response_code(400); die('Faltou id');
  }

  // ---------- AJAX: salvar alteração (pergunta_id + letra) ----------
  if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $payload = json_decode(file_get_contents('php://input'), true);
    $pid   = (int)($payload['pergunta_id'] ?? 0);
    $letra = strtoupper(trim((string)($payload['letra'] ?? '')));
    if (!$pid || !in_array($letra, ['A','B','C','D'])) {
      http_response_code(400);
      echo json_encode(['ok'=>false,'err'=>'Parâmetros inválidos']);
      exit;
    }

    // Garante que a pergunta pertence ao formulário
    $chk = $pdo->prepare("SELECT 1 FROM perguntas WHERE id=:pid AND formulario_id=:fid LIMIT 1");
    $chk->execute([':pid'=>$pid, ':fid'=>$form_id]);
    if (!$chk->fetch()) {
      http_response_code(404);
      echo json_encode(['ok'=>false,'err'=>'Pergunta não pertence ao formulário']);
      exit;
    }

    try {
      $pdo->beginTransaction();
      $pdo->prepare("UPDATE alternativas SET correta=0 WHERE pergunta_id=:pid")
          ->execute([':pid'=>$pid]);
      $pdo->prepare("UPDATE alternativas SET correta=1 WHERE pergunta_id=:pid AND letra=:letra")
          ->execute([':pid'=>$pid, ':letra'=>$letra]);
      $pdo->commit();
      echo json_encode(['ok'=>true]);
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      http_response_code(500);
      echo json_encode(['ok'=>false,'err'=>'Falha ao salvar']);
    }
    exit;
  }

  // ---------- Carrega gabarito para a UI ----------
  $rows = [];
  $q = $pdo->prepare("
    SELECT p.id AS pid,
           MAX(CASE WHEN a.correta=1 THEN a.letra END) AS correta
    FROM perguntas p
    LEFT JOIN alternativas a ON a.pergunta_id = p.id
    WHERE p.formulario_id = :f
    GROUP BY p.id
    ORDER BY p.id ASC
  ");
  $q->execute([':f'=>$form_id]);
  while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
    $rows[] = [
      'pid'    => (int)$r['pid'],
      'correta'=> $r['correta'] ? strtoupper($r['correta']) : null
    ];
  }
}
// ======================================================================================
// ============================  BLOCO LISTA (renomeada)  ===============================
// ======================================================================================

// Busca de formulários para listar
$stmtForms = $pdo->query("SELECT id, titulo, criado_em FROM formularios ORDER BY criado_em DESC");
$formularios = $stmtForms->fetchAll(PDO::FETCH_ASSOC);

// flags de feedback
$sucesso    = (isset($_GET['sucesso']) && $_GET['sucesso'] == '1');
$deletedOk  = (isset($_GET['deleted']) && $_GET['deleted'] === '1');
$deletedErr = (isset($_GET['deleted']) && $_GET['deleted'] === '0');


$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);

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
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gabaritos - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root { --azul: #1a3a7c; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; color: #333; overflow-x: hidden; }

    /* Animações */
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes scaleUp { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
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
    .sidebar a:hover, .sidebar a.active { background-color:rgba(255,255,255,.15); transform: translateX(5px); }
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
      max-width: 1100px; margin: 10px auto 60px auto; padding: 0 20px;
      display: flex; flex-direction: column; gap: 30px;
      animation: fadeInUp 0.8s ease forwards;
    }

    /* Barra de Ações */
    .actions {
      display: flex; justify-content: space-between; align-items: center; 
      background: #fff; padding: 20px 30px; border-radius: 16px; 
      box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #eef0f5;
    }
    .actions h1 { font-size: 26px; color: var(--azul); font-weight: bold; margin: 0; display: flex; align-items: center; gap: 10px;}

    /* Cards Grid */
    .grid {
      display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;
    }

    .card {
      background: #fff; border-radius: 16px; padding: 24px;
      box-shadow: 0px 4px 15px rgba(0,0,0,0.04); border: 1px solid #eef0f5;
      display: flex; flex-direction: column; gap: 12px; transition: all 0.3s ease;
      overflow: hidden;
    }
    .card:hover { transform: translateY(-5px); box-shadow: 0px 10px 25px rgba(26,58,124,0.1); border-color: #cbd5e0;}
    
    .card-title {
      font-size: 19px; color: var(--azul); font-weight: bold; line-height: 1.3;
      text-decoration: none; word-wrap: break-word; overflow-wrap: break-word; 
      white-space: normal; transition: color 0.2s;
    }
    .card-title:hover { color: #4a77d4; }
    
    .card-date { color: #718096; font-size: 14px; display: flex; align-items: center; gap: 6px; margin-top: auto;}

    .btn-row { display: flex; gap: 10px; margin-top: 10px; }
    .btn-secondary {
      flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      height: 38px; padding: 0 14px; font-size: 14px; font-weight: bold;
      border-radius: 10px; border: 1px solid transparent;
      background: #f4f6fa; color: #4a5568; cursor: pointer; text-decoration: none;
      transition: all .2s;
    }
    
    /* Botão Específico de Gabarito */
    .btn-secondary.gabarito { background: #e0f2fe; color: #0284c7; border: 1px solid transparent; }
    .btn-secondary.gabarito:hover { background: #0284c7; color: #fff; box-shadow: 0 4px 10px rgba(2, 132, 199, 0.2); }
    
    .btn-secondary.delete { background: #fef2f2; color: #dc2626; }
    .btn-secondary.delete:hover { background: #dc2626; color: #fff; }

    /* Empty State */
    .empty-state {
      grid-column: 1 / -1; background: #fff; border-radius: 16px; padding: 60px 20px;
      text-align: center; border: 2px dashed #cbd5e0; display: flex; flex-direction: column;
      align-items: center; gap: 15px; color: #718096;
    }
    .empty-state i { font-size: 48px; color: #a0aec0; }
    .empty-state h3 { color: var(--azul); font-size: 20px; font-weight: bold; margin: 0;}

    /* Toasts / Notificações */
    .notify {
      position: fixed; top: 30px; right: 30px; color: white;
      padding: 15px 25px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.15);
      z-index: 2500; font-size: 15px; font-weight: bold; display: flex; align-items: center; gap: 10px;
      animation: fadeIn 0.4s ease forwards; transition: opacity 0.3s;
    }

    /* ===== Modal de confirmação (Centralizado) ===== */
    .confirm-wrap {
      position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
      z-index: 3000; display: none; align-items: center; justify-content: center;
    }
    .confirm-wrap.show { display: flex; animation: fadeIn 0.2s; }
    
    .confirm-card {
      width: 100%; max-width: 400px; background: #ffffff; 
      border-radius: 20px; padding: 30px; box-shadow: 0 15px 40px rgba(0,0,0,0.2);
      animation: scaleUp .3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
      text-align: center;
    }
    .confirm-icon {
      width: 60px; height: 60px; background: #fef2f2; color: #dc2626; border-radius: 50%;
      display: flex; align-items: center; justify-content: center; font-size: 28px;
      margin: 0 auto 20px auto;
    }
    .confirm-title { font-weight: bold; color: var(--azul); font-size: 22px; margin-bottom: 10px; }
    .confirm-text { color: #4a5568; font-size: 15px; line-height: 1.5; margin-bottom: 25px; }
    
    .confirm-actions { display: flex; gap: 15px; justify-content: center; }
    .confirm-btn { flex: 1; height: 44px; border-radius: 12px; border: none; cursor: pointer; font-size: 15px; font-weight: bold; transition: 0.2s;}
    .confirm-cancel { background: #f4f6fa; color: #4a5568; border: 1px solid #cbd5e0;}
    .confirm-cancel:hover { background: #e2e8f0; }
    .confirm-yes { background: #dc2626; color: #fff; box-shadow: 0 4px 12px rgba(220,38,38,0.2); }
    .confirm-yes:hover { background: #b91c1c; transform: translateY(-2px); }

    /* Ocultar barra de rolagem mas manter funcionamento */
    html, body { scrollbar-width: none; -ms-overflow-style: none; }
    html::-webkit-scrollbar, body::-webkit-scrollbar { width: 0; height: 0; display: none; }

    /* Responsividade */
    @media (max-width: 768px) {
      .header { padding: 15px 20px; }
      .actions { justify-content: center; text-align: center; }
      .menu-perfil { width: 100%; right: -100%; }
      .confirm-card { width: 90%; padding: 25px; }
    }
  </style>
</head>
<body>

  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="../assets/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php"><i class="fas fa-home me-2"></i> Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../php/coordenador/painel.php"><i class="fas fa-user-tie me-2"></i> Painel Coordenador</a>
    <?php endif; ?>
    <a href="comousar.php"><i class="fas fa-question-circle me-2"></i> Como Usar</a>
    <a href="termosdeuso.php"><i class="fas fa-file-contract me-2"></i> Termos de Uso</a>
    <a href="logout.php" class="logout" id="logoutBtn"><i class="fas fa-sign-out-alt me-2"></i> Sair da Conta</a>
  </div>

  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= ASSETS_URL ?>/capelo_azul.png" alt="Ícone formatura">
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
    <div class="actions">
      <h1><i class="fas fa-check-double"></i> Listagem de Gabaritos</h1>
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
              <a class="btn-secondary gabarito" href="gabarito.php?view=gabarito&id=<?= (int)$form['id'] ?>">
                <i class="fas fa-list-ol"></i> Ver Gabarito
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
          <i class="fas fa-clipboard-list"></i>
          <h3>Nenhuma prova encontrada</h3>
          <p>Criações de novas provas estão desabilitadas nesta tela.<br>Acesse o menu <strong>Provas</strong> para criar a sua primeira.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($sucesso): ?>
    <div class="notify" id="notify" style="background:#16a34a;"><i class="fas fa-check-circle me-2"></i> Prova salva com sucesso!</div>
    <script>setTimeout(() => { const n = document.getElementById('notify'); if (n) n.style.opacity = '0'; setTimeout(()=> n.style.display = 'none', 300); }, 3000);</script>
  <?php endif; ?>

  <?php if ($deletedOk): ?>
    <div class="notify" id="notify" style="background:#16a34a;"><i class="fas fa-check-circle me-2"></i> Prova excluída com sucesso!</div>
    <script>setTimeout(() => { const n = document.getElementById('notify'); if (n) n.style.opacity = '0'; setTimeout(()=> n.style.display = 'none', 300); }, 3000);</script>
  <?php endif; ?>

  <?php if ($deletedErr): ?>
    <div class="notify" id="notify" style="background:#dc2626;"><i class="fas fa-exclamation-circle me-2"></i> Não foi possível excluir a prova<?php if(isset($_GET['reason'])) echo ' ('.htmlspecialchars($_GET['reason']).')'; ?>.</div>
    <script>setTimeout(() => { const n = document.getElementById('notify'); if (n) n.style.opacity = '0'; setTimeout(()=> n.style.display = 'none', 300); }, 3500);</script>
  <?php endif; ?>

  <form id="formExcluir" action="excluir_formulario.php" method="POST" style="display:none;">
    <input type="hidden" name="id" id="excluirId">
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
    hamburger?.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar?.addEventListener('click', () => sidebar.classList.remove('active'));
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

        // Feedback visual no botão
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