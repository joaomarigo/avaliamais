<?php
// php/coordenador/painel.php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config.php'; // espera $pdo, ASSETS_URL, foto_public_url()

// -----------------------------------------------------------------------------
// Autorização
// -----------------------------------------------------------------------------
if (strtolower($_SESSION['cargo'] ?? '') !== 'coordenador') {
  http_response_code(403);
  exit('Acesso restrito a coordenadores.');
}

// -----------------------------------------------------------------------------
// CSRF
// -----------------------------------------------------------------------------
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];

// -----------------------------------------------------------------------------
// Nome/cargo (cacheando nome como no padrão do projeto)
// -----------------------------------------------------------------------------
$nomeUsuario = $_SESSION['nome'] ?? null;
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;
  if ($usuarioId) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id'=>$usuarioId]);
  } elseif ($usuarioEmail) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE email=:e LIMIT 1');
    $st->execute([':e'=>$usuarioEmail]);
  }
  if (!empty($st) && ($r=$st->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $r['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoSessao  = strtolower($_SESSION['cargo'] ?? 'coordenador');
$cargoLabel   = ucfirst($cargoSessao);

// -----------------------------------------------------------------------------
// FOTO DO USUÁRIO (cache por dono + fallback + normalização via foto_public_url)
// -----------------------------------------------------------------------------
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);
$ASSETS_BASE = defined('ASSETS_URL') ? ASSETS_URL : '../../assets';
$FOTO_DEFAULT = $ASSETS_BASE . '/perfil_padrao.png';

// garante que cache de foto pertence ao usuário atual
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

// normaliza para URL pública (sempre com fallback)
if (function_exists('foto_public_url')) {
  $fotoUrlTopo = foto_public_url($fotoSessao) ?: $FOTO_DEFAULT;
} else {
  $fotoUrlTopo = $fotoSessao ?: $FOTO_DEFAULT;
}
$fotoUrlMenu = $fotoUrlTopo;

// -----------------------------------------------------------------------------
// POST: adicionar matéria (retorna JSON e encerra)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  $materia = trim((string)($_POST['materia'] ?? ''));

  if ($materia !== '') {
    $stmt = $pdo->prepare("INSERT INTO materias (nome) VALUES (:nome)");
    $stmt->execute([':nome' => $materia]);
    echo json_encode(['ok' => true, 'msg' => 'Matéria adicionada com sucesso!']);
  } else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Nome da matéria não pode ser vazio.']);
  }
  exit;
}
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <title>Painel do Coordenador - Avalia+</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link id="favicon" rel="icon" type="image/png" href="../../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root{--azul:#1a3a7c;}
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; overflow-x: hidden; color: #333; }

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
    
    /* Estilo do calendário é injetado por js/calendario-sidebar.js */

    /* ====== Layout do Conteúdo Principal ====== */
    .tabela-container { 
      margin: 20px auto 40px auto; max-width: 1100px; width: 90%; 
      background: #ffffff; border-radius: 20px; padding: 30px; 
      box-shadow: 0px 10px 30px rgba(0,0,0,0.05); border: 1px solid #eef0f5;
      animation: fadeInUp 0.8s ease forwards;
    }
    
    /* Abas (Tabs) */
    .tabs-custom { display:flex; gap:30px; border-bottom:2px solid #eef0f5; margin-bottom:25px; position: relative; }
    .tab-link { background:none; border:none; font-size:18px; padding:10px 5px; cursor:pointer; color:#7a8ba0; position:relative; transition: color 0.3s; }
    .tab-link:hover { color: var(--azul); }
    .tab-link.active { color:var(--azul); font-weight:bold; }
    .tab-link::after { content:''; position:absolute; bottom:-2px; left:0; width:0; height:3px; background:var(--azul); transition:width 0.3s ease; border-radius: 3px 3px 0 0; }
    .tab-link.active::after { width:100%; }
    .tab-content { display:none; animation: fadeIn 0.4s ease; }
    .tab-content.active { display:block; }

    /* Busca e Botões */
    .tabela-actions { display:flex; justify-content:space-between; align-items:center; width:100%; margin-bottom:20px; flex-wrap: wrap; gap: 15px; }
    .busca-wrap { display:flex; align-items:center; background:#f4f6fa; border: 1px solid #e2e8f0; border-radius:12px; padding:10px 15px; width:100%; max-width: 350px; transition: all 0.3s ease; }
    .busca-wrap:focus-within { border-color: var(--azul); background: #fff; box-shadow: 0 0 0 3px rgba(26,58,124,0.1); }
    .busca-wrap i { color:var(--azul); margin-right:10px; font-size: 16px;}
    .busca-wrap input { border:none; outline:none; flex:1; background:transparent; font-size:15px; color:var(--azul); }
    .busca-wrap input::placeholder { color: #a0aec0; }

    .btn-adicionar-prof { 
      background:var(--azul); color:#fff; border:none; border-radius:12px; 
      padding:10px 20px; font-size:15px; font-weight: bold; cursor:pointer; 
      display:flex; align-items:center; gap:8px; transition:all .3s; 
      box-shadow: 0 4px 10px rgba(26,58,124,0.2);
    }
    .btn-adicionar-prof:hover { background:#122859; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(26,58,124,0.3); }

    /* Tabelas */
    .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px;}
    .tabela-dados { width:100%; border-collapse:collapse; min-width: 600px; }
    .tabela-dados th { text-align:left; padding:15px; color:#7a8ba0; font-weight:bold; border-bottom: 2px solid #eef0f5; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px;}
    .tabela-dados td { padding:15px; color:#4a5568; border-bottom:1px solid #eef0f5; vertical-align: middle; }
    .tabela-dados tr { transition: background 0.2s; }
    .tabela-dados tr:hover { background:#f8fafc; }
    .tabela-dados .btn-outline-danger { border-radius: 8px; padding: 6px 12px; font-size: 13px; font-weight: bold; }

    /* ====== Modais ====== */
    .modal-addprof, .modal-materias { 
      display:none; position:fixed; inset:0; 
      background:rgba(0,0,0,.5); backdrop-filter: blur(5px); 
      align-items:center; justify-content:center; z-index:2500; 
      animation: fadeIn 0.3s;
    }
    .modal-addprof .box, .modal-materias .modal-content { 
      background:#fff; border-radius:20px; width:900px; max-width:92vw; max-height:85vh; 
      overflow-y:auto; padding:35px; box-shadow:0 15px 40px rgba(0,0,0,.2); 
      position: relative; animation: scaleUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .modal-materias .modal-content { width: 650px; }

    .modal-addprof h2, .modal-materias h3 { color:var(--azul); font-size:24px; font-weight: bold; margin-bottom:25px; }
    .btn-fechar { position:absolute; top:20px; right:25px; font-size:28px; color:#a0aec0; background:transparent; border:none; transition: 0.2s; cursor: pointer;}
    .btn-fechar:hover { color: #e53e3e; transform: scale(1.1); }

    /* Formulários nos Modais */
    .grid-add { display:grid; grid-template-columns: repeat(2, 1fr); gap:20px; }
    .input_line { 
      width:100%; border:none; outline:none; background:#f4f6fa; 
      border-bottom: 2px solid #e2e8f0; border-radius: 8px 8px 0 0;
      padding:12px 15px; font-size:15px; color:var(--azul); transition: all 0.3s;
    }
    .input_line:focus { background: #fff; border-bottom-color: var(--azul); box-shadow: 0 4px 6px -1px rgba(26,58,124,0.1); }
    .input_line::placeholder { color:#a0aec0; }
    
    /* Chips de Matérias */
    .materias-wrap { grid-column:1/-1; }
    .materias-line { width:100%; border:2px dashed #cbd5e0; border-radius: 12px; padding:15px; font-size:15px; color:#718096; transition: border 0.3s; cursor: pointer; background: #fafbfc;}
    .materias-line:hover { border-color: var(--azul); }
    .mchips { display:flex; flex-wrap:wrap; gap:10px; min-height:55px; align-items:center; }
    
    .chip { background:#eef2f7; color:var(--azul); padding:6px 14px; border-radius:20px; display:flex; align-items:center; font-size:14px; font-weight: 500; border: 1px solid #dce4ef;}
    .chip span { margin-left:8px; cursor:pointer; font-weight:bold; color: #a0aec0; transition: 0.2s;}
    .chip span:hover { color: #e53e3e; }
    
    .materia-btn { display:inline-block; background:#f4f6fa; color:#4a5568; padding:8px 16px; border-radius:20px; margin:6px; cursor:pointer; font-size:14px; user-select:none; border: 1px solid #e2e8f0; transition: all 0.2s;}
    .materia-btn:hover { border-color: var(--azul); }
    .materia-btn.ativo { background:var(--azul); color: #fff; border-color: var(--azul); box-shadow: 0 4px 10px rgba(26,58,124,0.3);}

    .btn-cadastrar { 
      grid-column:1/-1; justify-self:start; margin-top:10px; height:48px; width:200px; 
      font-size:16px; font-weight: bold; background:transparent; color:var(--azul); 
      border:2px solid var(--azul); border-radius:25px; cursor:pointer; transition:all .3s; 
    }
    .btn-cadastrar:hover { background:var(--azul); color:#fff; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(26,58,124,0.2); }

    /* Alertas */
    .alert-inline { grid-column:1/-1; padding:12px 15px; border-radius:10px; font-size:14px; display:none; font-weight: 500; }
    .alert-ok { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
    .alert-err { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }

    /* Modal Matérias Buttons */
    .modal-materias .footer { display:flex; justify-content:flex-end; gap:12px; margin-top:25px; }
    .btn-outline { background:#f8fafc; border:1px solid #cbd5e0; color:#4a5568; padding:10px 20px; border-radius:12px; cursor:pointer; font-weight:bold; transition: 0.2s;}
    .btn-outline:hover { background: #e2e8f0; }
    .btn-primary-blue { background:var(--azul); border:1px solid var(--azul); color:#fff; padding:10px 20px; border-radius:12px; cursor:pointer; font-weight:bold; transition: 0.2s;}
    .btn-primary-blue:hover { background:#122859; transform: translateY(-1px); }

    /* Responsividade Geral */
    @media (max-width: 860px) {
      .header { padding: 15px 20px; }
      .tabela-container { width: 95%; padding: 20px; margin: 10px auto; }
      .grid-add { grid-template-columns: 1fr; }
      .tabela-actions { flex-direction: column; align-items: flex-start; }
      .busca-wrap { max-width: 100%; }
      .btn-adicionar-prof { width: 100%; justify-content: center; }
      .modal-addprof .box { padding: 25px 20px; }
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
    <a href="../inicio.php"><i class="fas fa-home"></i> Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../coordenador/painel.php"><i class="fas fa-user-tie"></i> Painel Coordenador</a>
    <?php endif; ?>
    <a href="../comousar.php"><i class="fas fa-question-circle"></i> Como Usar</a>
    <a href="../termosdeuso.php"><i class="fas fa-file-contract"></i> Termos de Uso</a>
    <a href="../logout.php" class="logout" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Sair da Conta</a>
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
    <button class="btn-editar" onclick="window.location.href='../editar_perfil.php'">Editar Perfil</button>
    <div class="calendario" id="calendario"></div>
  </div>

  <div class="tabela-container">
    <div class="tabs-header">
      <div class="tabs-custom">
        <button class="tab-link active" data-tab="prof">Professor</button>
        <button class="tab-link" data-tab="mat">Matéria</button>
      </div>
    </div>

    <div class="tabela-actions">
      <div class="busca-wrap">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInputTab" placeholder="Pesquise por professor ou matéria...">
      </div>
      <div class="acoes-wrap">
        <button class="btn-adicionar-prof" id="btnAbrirAddProf" type="button"><i class="fas fa-user-plus"></i> Adicionar Professor</button>
      </div>
    </div>

    <div id="tab-prof" class="tab-content active">
      <div class="table-responsive">
        <table class="tabela-dados">
          <thead>
            <tr>
              <th>Nome</th>
              <th>Email</th>
              <th>Escola</th>
              <th class="text-end">Ações</th>
            </tr>
          </thead>
          <tbody id="tbodyGestaoProf">
            <tr><td colspan="4" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Carregando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div id="tab-mat" class="tab-content">
      <div class="table-responsive">
        <table class="tabela-dados">
          <thead>
            <tr>
              <th>Matéria</th>
              <th class="text-center">Qtd de provas</th>
              <th class="text-end">Ações</th>
            </tr>
          </thead>
          <tbody id="tbodyMat">
            <tr><td colspan="3" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Carregando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="modal-addprof" id="modalAddProf">
    <div class="box position-relative">
      <button class="btn-fechar" id="btnFecharAddProf" aria-label="Fechar">&times;</button>
      <h2><i class="fas fa-user-plus me-2"></i> Cadastrar Professor</h2>

      <form id="formAddProf" class="grid-add mt-4">
        <input type="hidden" name="csrf" value="<?=$csrf?>">
        <input type="hidden" name="materias" id="ap_materiasHidden" value="">

        <div><input class="input_line" type="text" name="nome" placeholder="Nome Completo" required></div>
        <div><input class="input_line" type="email" name="email" placeholder="Email (ex: prof@escola.com)" required></div>
        <div><input class="input_line" type="text" name="escola" placeholder="Escola ou Instituição" required></div>
        <div><input class="input_line" type="password" name="senha" placeholder="Senha (mínimo 6 caracteres)" minlength="6" required></div>

        <div class="materias-wrap">
          <div class="materias-line mchips clickable" id="ap_materiasSelecionadas">
            <span class="text-muted"><i class="fas fa-plus-circle me-1"></i> Clique aqui para selecionar as matérias</span>
          </div>
        </div>

        <div class="alert-inline alert-err" id="ap_alertErr"><i class="fas fa-exclamation-circle me-2"></i> <span></span></div>
        <div class="alert-inline alert-ok"  id="ap_alertOk"><i class="fas fa-check-circle me-2"></i> <span></span></div>

        <button class="btn-cadastrar" type="submit">Cadastrar</button>
      </form>
    </div>
  </div>

  <div class="modal-materias" id="ap_modalMaterias">
    <div class="modal-content">
      <button class="btn-fechar" id="matCancelarX" style="top:15px; right:20px;">&times;</button>
      <h3>Selecionar Matérias</h3>
      
      <div id="matListaMaterias" class="mt-3 mb-3" style="max-height: 200px; overflow-y: auto;"></div>
      <hr style="margin:20px 0; border:none; border-top:1px solid #eef0f5;">

      <div class="add-nova p-3 bg-light rounded-3 border">
        <label for="matNovoNome" style="display:block; font-weight:bold; color:var(--azul); margin-bottom:10px;">
          <i class="fas fa-tag me-1"></i> Criar Nova Matéria
        </label>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <input type="text" id="matNovoNome" placeholder="Ex.: Redação Criativa"
                 style="flex:1; min-width:220px; border:1px solid #cbd5e0; border-radius:8px; padding:10px 15px; outline:none;">
          <button type="button" id="matAddBtn" class="btn-primary-blue"><i class="fas fa-plus me-1"></i> Criar</button>
        </div>
        <small style="color:#718096; display:block; margin-top:8px;">
          Ao criar, a matéria será salva e automaticamente selecionada acima.
        </small>
        <div id="matAddMsg" style="margin-top:10px; font-weight:600; font-size:14px;"></div>
      </div>

      <div class="footer">
        <button type="button" class="btn-outline" id="matCancelar">Cancelar</button>
        <button type="button" class="btn-primary-blue" id="matAplicar"><i class="fas fa-check me-1"></i> Aplicar Seleção</button>
      </div>
    </div>
  </div>

  <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
        <div class="modal-header bg-danger text-white" style="border-radius: 16px 16px 0 0; padding: 15px 20px;">
          <h5 class="modal-title fw-bold" id="confirmTitle"><i class="fas fa-exclamation-triangle me-2"></i> Confirmar Exclusão</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>

        <div class="modal-body p-4">
          <p id="confirmMessage" class="mb-3 fs-5 text-center text-dark">Tem certeza que deseja excluir?</p>
          <div class="form-check mt-3" id="confirmRememberWrap" style="display:none;">
            <input class="form-check-input" type="checkbox" id="confirmDontAsk">
            <label class="form-check-label text-muted" for="confirmDontAsk">Não perguntar novamente hoje</label>
          </div>
        </div>

        <div class="modal-footer border-0 pb-4 pt-0 justify-content-center gap-2">
          <button type="button" class="btn btn-light border px-4 py-2 rounded-pill fw-bold" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" id="confirmOkBtn" class="btn btn-danger px-4 py-2 rounded-pill fw-bold"><i class="fas fa-trash me-2"></i> Excluir Definitivamente</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  // URLs relativas simples
  const URL_GET_PROF      = 'get_professores.php';
  const URL_ADD_PROF      = 'add_professor.php';
  const URL_DEL_PROF      = 'del_professor.php';
  const URL_GET_MATS      = 'get_contagem_materias.php';
  const URL_GET_MATERIAS  = 'get_materias.php';
  const URL_ADD_MATERIA   = 'add_materia.php';
  const URL_DEL_MATERIA   = 'del_materia.php';

  // Ordenação
  let currentSortFieldProf = 'nome';
  let currentSortOrderProf = 'ASC';
  let currentSortFieldMat = 'nome';
  let currentSortOrderMat = 'ASC';

  // Matérias selecionadas (global)
  let materiasSelecionadas = [];

  document.addEventListener('DOMContentLoaded', () => {
    const csrf = "<?= $csrf ?>";

    // fetch helper
    async function q(url, opt){
      try {
        const options = Object.assign({}, opt || {}, { credentials: 'same-origin', headers: Object.assign({'X-Requested-With':'XMLHttpRequest'}, (opt && opt.headers) ? opt.headers : {}) });
        const r = await fetch(url, options);
        if (!r.ok) {
          console.error(`HTTP error ${r.status} when accessing ${url}`);
          return null;
        }
        const text = await r.text();
        try {
          return JSON.parse(text);
        } catch (err) {
          console.error('Failed to parse JSON', err);
          return null;
        }
      } catch (err) {
        console.error('Network error', err);
        return null;
      }
    }
    
    async function loadGestaoProf(){
      const searchTerm = document.getElementById('searchInputTab').value.trim();
      let url = URL_GET_PROF + '?';
      const params = new URLSearchParams();
      if (searchTerm) params.append('search', searchTerm);
      params.append('sortField', currentSortFieldProf);
      params.append('sortOrder', currentSortOrderProf);
      url += params.toString();

      const data = await q(url);
      const tb = document.getElementById('tbodyGestaoProf');
      if(!Array.isArray(data) || !data.length){
        tb.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i> Nenhum professor encontrado.</td></tr>';
        return;
      }
      tb.innerHTML = data.map(p=>`
        <tr>
          <td class="fw-semibold text-dark">${p.nome ?? ''}</td>
          <td>${p.email ?? ''}</td>
          <td>${p.escola ?? ''}</td>
          <td class="text-end">
            <button class="btn btn-outline-danger btn-sm" onclick="delProf(${p.id})"><i class="fas fa-trash-alt me-1"></i> Excluir</button>
          </td>
        </tr>`).join('');
    }

    async function loadMat() {
      const searchTerm = document.getElementById('searchInputTab').value.trim();
      let url = URL_GET_MATS + '?';
      const params = new URLSearchParams();
      if (searchTerm) params.append('search', searchTerm);
      params.append('sortField', currentSortFieldMat);
      params.append('sortOrder', currentSortOrderMat);
      url += params.toString();

      const data = await q(url);
      const tb = document.getElementById('tbodyMat');
      if (!Array.isArray(data) || !data.length) {
        tb.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i> Nenhuma matéria cadastrada.</td></tr>';
        return;
      }
      tb.innerHTML = data.map(m => `
        <tr>
          <td class="fw-semibold text-dark"><span class="badge bg-light text-dark border p-2 fs-6">${m.materia}</span></td>
          <td class="text-center fw-bold fs-5" style="color: var(--azul);">${m.qtd}</td>
          <td class="text-end">
            ${m.id ? `<button class="btn btn-outline-danger btn-sm" onclick="delMat(${m.id})">
            <i class="fas fa-trash-alt me-1"></i> Excluir</button>` : ''}
          </td>
        </tr>
      `).join('');
    }

    // Pesquisa Dinâmica
    const searchInput = document.getElementById('searchInputTab');
    searchInput.addEventListener('input', () => {
      const activeTab = document.querySelector('.tab-link.active').dataset.tab;
      if (activeTab === 'prof') loadGestaoProf(); else loadMat();
    });

    // ====== Seleção de matérias ======
    const ap_mSel   = document.getElementById('ap_materiasSelecionadas');
    const ap_hidden = document.getElementById('ap_materiasHidden');
    const ap_modal  = document.getElementById('ap_modalMaterias');
    const listaDiv  = document.getElementById('matListaMaterias');

    function renderChips(){
      ap_mSel.innerHTML = '';
      materiasSelecionadas.forEach(m => {
        const chip = document.createElement('div');
        chip.className = 'chip';
        chip.innerHTML = `${m} <span><i class="fas fa-times-circle"></i></span>`;
        chip.querySelector('span').addEventListener('click', (ev) => {
          ev.stopPropagation();
          materiasSelecionadas = materiasSelecionadas.filter(x => x !== m);
          listaDiv.querySelectorAll('.materia-btn').forEach(btn => {
            if(btn.textContent.trim() === m) btn.classList.remove('ativo');
          });
          renderChips();
        });
        ap_mSel.appendChild(chip);
      });
      if(materiasSelecionadas.length === 0) {
        ap_mSel.innerHTML = '<span class="text-muted"><i class="fas fa-plus-circle me-1"></i> Clique aqui para selecionar as matérias</span>';
      }
      ap_hidden.value = materiasSelecionadas.join(', ');
    }

    function chipMateria(nome){
      const d = document.createElement('div');
      d.className = 'materia-btn shadow-sm';
      d.textContent = nome;
      if(materiasSelecionadas.includes(nome)) d.classList.add('ativo');

      d.addEventListener('click', () => {
        d.classList.toggle('ativo');
        const materia = d.textContent.trim();
        if(d.classList.contains('ativo')){
          if(!materiasSelecionadas.includes(materia)) materiasSelecionadas.push(materia);
        } else {
          materiasSelecionadas = materiasSelecionadas.filter(x => x !== materia);
        }
        renderChips();
      });
      return d;
    }

    async function carregarMaterias(){
      listaDiv.innerHTML = '<div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm me-2"></div> Carregando...</div>';
      try{
        const r = await fetch(URL_GET_MATERIAS, { cache: 'no-store' });
        if(!r.ok) throw new Error('HTTP ' + r.status);
        const arr = await r.json();
        const nomes = (arr || []).map(x => x.materia || x.nome || x.nome_materia || x).filter(Boolean);
        listaDiv.innerHTML = '';
        if(!nomes.length){ listaDiv.innerHTML = '<div class="text-muted text-center py-3">Nenhuma matéria encontrada. Cadastre uma nova abaixo.</div>'; return; }
        nomes.forEach(nome => listaDiv.appendChild(chipMateria(nome)));
      } catch(e){
        console.error(e);
        listaDiv.innerHTML = '<div class="text-danger text-center py-3"><i class="fas fa-exclamation-triangle"></i> Erro ao carregar matérias.</div>';
      }
    }

    // Controles do Modal de Matérias
    ap_mSel.addEventListener('click', () => { ap_modal.style.display = 'flex'; carregarMaterias(); });
    ap_modal.addEventListener('click', (e) => { if(e.target === ap_modal) ap_modal.style.display = 'none'; });
    document.getElementById('matCancelar')?.addEventListener('click', () => { ap_modal.style.display = 'none'; });
    document.getElementById('matCancelarX')?.addEventListener('click', () => { ap_modal.style.display = 'none'; });
    document.getElementById('matAplicar')?.addEventListener('click', () => { renderChips(); ap_modal.style.display = 'none'; });

    // Adicionar nova matéria (Ajax)
    document.getElementById('matAddBtn')?.addEventListener('click', async () => {
      const addMsg = document.getElementById('matAddMsg');
      const inpNovo = document.getElementById('matNovoNome');
      addMsg.textContent = ''; addMsg.className = '';
      const nome = (inpNovo.value || '').trim();
      
      if(!nome){ 
        addMsg.innerHTML = '<i class="fas fa-times-circle"></i> Informe um nome válido.'; 
        addMsg.style.color = '#e53e3e'; 
        return; 
      }

      const btnAdd = document.getElementById('matAddBtn'); 
      btnAdd.disabled = true;
      btnAdd.innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
      
      try{
        const fd = new FormData(); fd.append('materia', nome);
        const r = await fetch(URL_ADD_MATERIA, { method: 'POST', body: fd });
        const j = await r.json().catch(() => ({}));
        if(j?.ok){
          addMsg.innerHTML = '<i class="fas fa-check-circle"></i> Matéria criada com sucesso!'; 
          addMsg.style.color = '#38a169';
          if(!materiasSelecionadas.includes(nome)) materiasSelecionadas.push(nome);
          inpNovo.value = '';
          await carregarMaterias();
          renderChips();
          // Atualiza também a tabela por trás se a aba "Matérias" estiver ativa
          if(document.querySelector('.tab-link.active').dataset.tab === 'mat') loadMat();
        } else {
          addMsg.innerHTML = '<i class="fas fa-times-circle"></i> ' + (j?.msg || 'Erro ao adicionar.'); 
          addMsg.style.color = '#e53e3e';
        }
      } catch(err){
        addMsg.innerHTML = '<i class="fas fa-wifi"></i> Erro de conexão.'; 
        addMsg.style.color = '#e53e3e';
      } finally { 
        btnAdd.disabled = false; 
        btnAdd.innerHTML = '<i class="fas fa-plus me-1"></i> Criar'; 
      }
    });

    // ====== Cadastro de Professor ======
    const ap_form = document.getElementById('formAddProf');
    const ap_alertErr = document.getElementById('ap_alertErr');
    const ap_alertOk = document.getElementById('ap_alertOk');
    const errSpan = ap_alertErr.querySelector('span');
    const okSpan = ap_alertOk.querySelector('span');

    ap_form.addEventListener('submit', async (e) => {
      e.preventDefault();
      ap_alertErr.style.display = 'none'; ap_alertOk.style.display = 'none';

      const fd = new FormData(ap_form);
      const nome  = (fd.get('nome') || '').trim();
      const email = (fd.get('email') || '').trim();
      const escola = (fd.get('escola') || '').trim();
      const senha = (fd.get('senha') || '');
      const materias = (document.getElementById('ap_materiasHidden').value || '').trim();

      let erros = [];
      if(!nome) erros.push('Informe o nome.');
      if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) erros.push('E-mail inválido.');
      if(!escola) erros.push('Informe a escola.');
      if(!senha || senha.length < 6) erros.push('A senha deve ter no mínimo 6 caracteres.');
      if(!materias) erros.push('Selecione ao menos uma matéria nas opções abaixo.');

      if(erros.length){
        errSpan.textContent = erros.join(' ');
        ap_alertErr.style.display = 'block';
        return;
      }

      const btnSubmit = ap_form.querySelector('.btn-cadastrar');
      const originalText = btnSubmit.innerHTML;
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<div class="spinner-border spinner-border-sm me-2"></div> Salvando...';

      fd.set('cargo', 'Professor');
      fd.set('materias', materias);

      const r = await fetch(URL_ADD_PROF, { method: 'POST', body: fd });
      let j; try{ j = await r.json(); } catch { j = { ok:false, msg:'Resposta inválida do servidor.' }; }

      btnSubmit.disabled = false;
      btnSubmit.innerHTML = originalText;

      if(j.ok){
        okSpan.textContent = 'Professor cadastrado com sucesso!';
        ap_alertOk.style.display = 'block';
        ap_form.reset();
        materiasSelecionadas = [];
        renderChips();
        setTimeout(() => { 
          modalAddProf.style.display = 'none'; 
          ap_alertOk.style.display = 'none';
        }, 1200);
        
        // Atualiza tabela se aba prof ativa
        if(document.querySelector('.tab-link.active').dataset.tab === 'prof') loadGestaoProf();
      } else {
        errSpan.textContent = j.msg || 'Erro ao salvar informações.';
        ap_alertErr.style.display = 'block';
      }
    });

    // Controle Modal Add Prof
    const modalAddProf = document.getElementById('modalAddProf');
    const btnAbrir = document.getElementById('btnAbrirAddProf');
    const btnFechar = document.getElementById('btnFecharAddProf');

    btnAbrir?.addEventListener('click', (e) => { e.preventDefault(); modalAddProf.style.display = 'flex'; });
    btnFechar?.addEventListener('click', (e) => { e.preventDefault(); modalAddProf.style.display = 'none'; });
    modalAddProf?.addEventListener('click', (e) => { if(e.target === modalAddProf) modalAddProf.style.display = 'none'; });

    // Controle Abas (Tabs)
    document.querySelectorAll(".tab-link").forEach(btn => {
      btn.addEventListener("click", () => {
        document.querySelectorAll(".tab-link").forEach(b => b.classList.remove("active"));
        document.querySelectorAll(".tab-content").forEach(c => c.classList.remove("active"));

        btn.classList.add("active");
        const tabId = "tab-" + btn.dataset.tab;
        document.getElementById(tabId).classList.add("active");

        // Reseta barra de pesquisa
        document.getElementById('searchInputTab').value = '';

        if (tabId === "tab-prof") {
          document.getElementById('btnAbrirAddProf').style.display = 'flex';
          loadGestaoProf();
        } else {
          document.getElementById('btnAbrirAddProf').style.display = 'none';
          loadMat();
        }
      });
    });

    // Iniciar Carregamento
    loadGestaoProf();
    loadMat();
  });

  // Utilitários / exclusão com Modal Customizado
  async function jsonOrText(res) {
    const text = await res.text();
    try { return JSON.parse(text); } catch { return { ok:false, msg:'Resposta não-JSON do servidor', raw:text, status:res.status }; }
  }

  window.delProf = async function(id){
    if(!(await confirmDialog({
      title: 'Excluir Professor',
      message: 'Você tem certeza que deseja excluir este professor do sistema? Esta ação é irreversível.',
      okText: 'Excluir Definitivamente',
      danger: true,
    }))) return;

    const fd = new FormData();
    fd.append('id', id);
    fd.append('csrf', "<?= $csrf ?>");

    try {
      const res = await fetch(URL_DEL_PROF, { method:'POST', body: fd });
      const j = await jsonOrText(res);
      if (j.ok) {
        document.querySelector('#searchInputTab').dispatchEvent(new Event('input')); // Recarrega lista
        return;
      }
      if (j.raw) { console.error('Resposta de erro:', j.raw); }
      alert(j.msg || 'Não foi possível excluir.');
    } catch (err) { alert('Falha na requisição: ' + err.message); }
  };

  window.delMat = async function(id) {
    if(!(await confirmDialog({
      title: 'Excluir Matéria',
      message: 'Tem certeza que deseja excluir esta matéria? Isso pode afetar professores vinculados.',
      okText: 'Excluir Matéria',
      danger: true
    }))) return;

    const fd = new FormData();
    fd.append("id", id);
    fd.append("csrf", "<?= $csrf ?>");
    try {
      const res = await fetch(URL_DEL_MATERIA, { method: "POST", body: fd });
      const j = await res.json();
      if (j.ok) {
        document.querySelector('#searchInputTab').dispatchEvent(new Event('input')); // Recarrega lista
        return;
      }
      alert(j.msg || "Não foi possível excluir a matéria.");
    } catch (err) { alert("Falha na requisição: " + err.message); }
  };

  // ====== Menus / Sidebar / Calendário ======
  const hamburger = document.getElementById('hamburger');
  const closeSidebar = document.getElementById('closeSidebar');
  const sidebar = document.getElementById('sidebar');
  hamburger.addEventListener('click', () => sidebar.classList.add('active'));
  closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
  document.addEventListener('click', (e) => { if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active'); });

  const perfilBtn = document.getElementById('perfilBtn');
  const menuPerfil = document.getElementById('menuPerfil');
  const closePerfil = document.getElementById('closePerfil');
  perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
  closePerfil.addEventListener('click', () => { menuPerfil.classList.remove('active'); });
  document.addEventListener('click', (e) => { if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active'); });

  /**
   * Modal de Confirmação baseado em Promise (Integrado com Bootstrap 5)
   */
  function confirmDialog({
    title = 'Confirmação',
    message = 'Deseja continuar?',
    okText = 'OK',
    danger = false,
    rememberKey = null,
    backdrop = true,
    keyboard = true
  } = {}) {
    return new Promise((resolve) => {
      const el = document.getElementById('confirmModal');
      const modal = new bootstrap.Modal(el, { backdrop, keyboard });

      const titleEl      = document.getElementById('confirmTitle');
      const msgEl        = document.getElementById('confirmMessage');
      const okBtn        = document.getElementById('confirmOkBtn');
      const rememberWrap = document.getElementById('confirmRememberWrap');
      const dontAsk      = document.getElementById('confirmDontAsk');

      rememberWrap.style.display = rememberKey ? 'block' : 'none';
      dontAsk.checked = false;

      if (rememberKey && localStorage.getItem(rememberKey) === '1') {
        resolve(true); return;
      }

      // Configura textos e ícones dinâmicos
      titleEl.innerHTML = (danger ? '<i class="fas fa-exclamation-triangle me-2"></i> ' : '<i class="fas fa-question-circle me-2"></i> ') + title;
      msgEl.textContent = message;

      okBtn.className = 'btn px-4 py-2 rounded-pill fw-bold ' + (danger ? 'btn-danger' : 'btn-primary');
      okBtn.innerHTML = (danger ? '<i class="fas fa-trash me-2"></i> ' : '') + (okText || 'Confirmar');

      const header = el.querySelector('.modal-header');
      if (danger) {
        header.classList.remove('bg-primary');
        header.classList.add('bg-danger');
      } else {
        header.classList.remove('bg-danger');
        header.classList.add('bg-primary');
      }

      const onHide = () => { cleanup(); resolve(false); };
      const onOk   = () => { cleanup(); resolve(true); modal.hide(); };

      function cleanup() {
        el.removeEventListener('hidden.bs.modal', onHide);
        okBtn.removeEventListener('click', onOk);
      }

      el.addEventListener('hidden.bs.modal', onHide, { once: true });
      okBtn.addEventListener('click', onOk, { once: true });

      modal.show();
      setTimeout(() => okBtn.focus(), 150);
    });
  }
  </script>

  <script>
    function updateFavicon() {
      const favicon = document.getElementById("favicon");
      if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
        favicon.href = "../../assets/logo_navegador_branco.png"; 
      } else {
        favicon.href = "../../assets/logo_navegador.png"; 
      }
    }
    updateFavicon();
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
  </script>
<script src="../../js/calendario-sidebar.js"></script>
</body>
</html>