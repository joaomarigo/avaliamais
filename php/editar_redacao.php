<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo

/* --------- CAMINHOS DAS LOGOS (ajuste conforme seu projeto) --------- */
$logoEtec   = '../assets/etec.png';
$logoAvalia = '../assets/avalia.png';

/* ---------------- Sessão / nome ---------------- */
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$nomeUsuario = $_SESSION['nome'] ?? null;
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;
  $stmt = null;
  if ($usuarioId) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $usuarioEmail]);
  }
  if ($stmt && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}
$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

/* ---------------- ID obrigatório ---------------- */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ---------------- POST (salvar título/tema/descrição/apoios) ---------------- */
$salvou = false; $erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : $id;

  $titulo    = trim($_POST['titulo'] ?? '');
  $tema      = trim($_POST['tema'] ?? '');
  $descricao = trim($_POST['descricao'] ?? '');
  $curso     = trim($_POST['curso'] ?? '');
  $apoios    = $_POST['apoios'] ?? '';
  
  if ($titulo === '') {
    $erro = 'O título é obrigatório.';
  } else {
    try {
      // Valida se apoios é um JSON válido
      $apoiosArray = json_decode($apoios, true);
      if (json_last_error() !== JSON_ERROR_NONE) {
        $apoiosArray = [];
      }
      
      // Salva todos os campos incluindo apoios
      $stmtUp = $pdo->prepare("UPDATE redacoes
                               SET titulo=:titulo, tema=:tema, descricao=:descricao, 
                                   curso=:curso, apoios=:apoios, atualizado_em=NOW()
                               WHERE id=:id");
      $stmtUp->execute([
        ':titulo'    => $titulo,
        ':tema'      => $tema ?: null,
        ':descricao' => $descricao ?: null,
        ':curso'     => $curso ?: null,
        ':apoios'    => json_encode($apoiosArray, JSON_UNESCAPED_UNICODE),
        ':id'        => $id
      ]);
      $salvou = true;
    } catch (PDOException $e) {
      $erro = 'Erro ao salvar alterações.';
    }
  }
}

/* ---------------- Se não houver id válido -> redireciona ---------------- */
if ($id <= 0) { header('Location: redacoes.php'); exit; }

/* ---------------- Buscar dados atuais ---------------- */
$stmtR = $pdo->prepare("SELECT id, COALESCE(titulo,'') titulo, COALESCE(tema,'') tema,
                               COALESCE(descricao,'') descricao, COALESCE(curso,'') curso, 
                               COALESCE(apoios,'') apoios, criado_em, atualizado_em, criado_por
                        FROM redacoes WHERE id=:id LIMIT 1");
$stmtR->execute([':id'=>$id]);
$red = $stmtR->fetch(PDO::FETCH_ASSOC);
if (!$red) { header('Location: redacoes.php'); exit; }

// Bloqueia se não for dono nem coordenador
if ($cargoSessao !== 'coordenador' && $red['criado_por'] !== null && (int)$red['criado_por'] !== (int)$_SESSION['usuario_id']) {
    header('Location: redacoes.php?reason=unauthorized');
    exit;
}

// Corrige retroativamente redações órfãs caso o professor as abra
if ($cargoSessao !== 'coordenador' && $red['criado_por'] === null) {
    $pdo->prepare("UPDATE redacoes SET criado_por = :uid WHERE id = :id")->execute([':uid' => $_SESSION['usuario_id'], ':id' => $id]);
    $red['criado_por'] = $_SESSION['usuario_id'];
}

/* ---------------- Decodificar apoios salvos ---------------- */
$apoiosSalvos = [];
if (!empty($red['apoios'])) {
  $apoiosDecoded = json_decode($red['apoios'], true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($apoiosDecoded)) {
    $apoiosSalvos = $apoiosDecoded;
  }
}

/* ---------------- Valores de prova ---------------- */
$formulario_titulo = $red['titulo'] ?: 'Redação';
$curso_padrao      = $red['curso'] ?: 'Técnico em SECRETARIADO';

/* ---------------- Foto Sessão (Fallback) ---------------- */
$usuarioId    = (int)($_SESSION['usuario_id'] ?? 0);
$FOTO_DEFAULT = ASSETS_URL . '/perfil_padrao.png';
if (!isset($_SESSION['foto_owner_id']) || (int)$_SESSION['foto_owner_id'] !== $usuarioId) { $_SESSION['foto'] = null; }
$fotoSessao = $_SESSION['foto'] ?? null;
if ($fotoSessao !== null && trim($fotoSessao) === '') $fotoSessao = null;
if (!$fotoSessao && $usuarioId) {
  try {
    $st = $pdo->prepare('SELECT foto FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id' => $usuarioId]);
    $fotoSessao = $st->fetchColumn() ?: null;
    $_SESSION['foto'] = $fotoSessao;
    $_SESSION['foto_owner_id'] = $usuarioId;
  } catch (PDOException $e) { $fotoSessao = null; }
}
$fotoUrlTopo = foto_public_url($fotoSessao) ?: $FOTO_DEFAULT;
$fotoUrlMenu = $fotoUrlTopo;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($formulario_titulo) ?> - Editar Redação</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Questrial&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  
<style>
/* =======================
   VARIÁVEIS E RESET BASE
   ======================= */
:root {
  --azul: #1a3a7c;
  --azul-claro: #f4f6fa;
  --cinza-bg: #f2f4f8;
  --tinta: #333;
  --borda: #e2e8f0;
  --realce: #e8eefb;
  --vermelho: #dc2626;
  --verde: #16a34a;
  --page-content-height: 271mm;
}
* { box-sizing: border-box; max-width: 100%; }
html, body { margin: 0; padding: 0; font-family: 'Inter', sans-serif; color: var(--tinta); background: var(--cinza-bg); overflow-x: hidden;}

/* Animações Globais */
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
@keyframes scaleUp { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

/* ====== Header Topo (Dashboard) ====== */
.header { display:flex; justify-content:space-between; align-items:center; padding:15px 40px; width:100%; z-index:10; position:relative; background-color: transparent; }
.header-left { display:flex; align-items:center; gap:20px; }
.hamburger { font-size:28px; cursor:pointer; color:var(--azul); transition:transform 0.2s; }
.hamburger:hover { transform: scale(1.1); }
.capelo { width:50px; }
.foto-perfil { width:45px; height:45px; border-radius:50%; object-fit:cover; border: 2px solid var(--azul); padding: 2px; background: white; cursor:pointer; transition: transform 0.3s ease; }
.foto-perfil:hover { transform: scale(1.1); box-shadow: 0 4px 12px rgba(26, 58, 124, 0.3); }

/* ====== Sidebar ====== */
.sidebar { position:fixed; top:0; left:-280px; width:280px; height:100%; background-color:var(--azul); color:#fff; padding:30px 20px; display:flex; flex-direction:column; transition:left .3s ease; z-index:1000; box-shadow:4px 0 20px rgba(0,0,0,.3); }
.sidebar.active { left:0; }
.sidebar-header { display:flex; align-items:center; gap:15px; margin-bottom:50px; }
.sidebar-header .close-btn { font-size:24px; cursor:pointer; transition:transform 0.2s; }
.sidebar-header .close-btn:hover { transform: scale(1.2); }
.sidebar-header img { height:35px; object-fit:contain; }
.sidebar a { color:#fff; text-decoration:none; font-size:18px; margin:8px 0; padding:12px 15px; border-radius:10px; transition:all .2s; display:flex; align-items:center; gap:10px; font-family: 'Questrial', sans-serif;}
.sidebar a:hover, .sidebar a.active { background-color:rgba(255,255,255,.15); transform: translateX(5px); }
.sidebar .logout { margin-top:auto; color: #ff6b6b; background-color: rgba(255, 107, 107, 0.1); }
.sidebar .logout:hover { background-color:#ff6b6b; color:#fff; transform: translateX(0); }

/* ====== Menu lateral do perfil ====== */
.menu-perfil { position:fixed; top:0; right:-400px; width:350px; height:100vh; background:#fff; box-shadow:-5px 0 25px rgba(0,0,0,.15); display:flex; flex-direction:column; align-items:center; padding:30px 20px; transition:right .3s ease; z-index:2000; }
.menu-perfil.active { right:0; }
.menu-perfil .close-btn { position:absolute; top:20px; left:20px; font-size:22px; color:#999; cursor:pointer; transition: 0.2s; }
.menu-perfil .close-btn:hover { color:#333; transform: scale(1.1); }
.menu-perfil .foto-grande { width:120px; height:120px; border-radius:50%; object-fit:cover; margin-bottom:15px; background:var(--azul); margin-top:20px; border: 3px solid #f2f4f8;}
.menu-perfil .nome-usuario { font-size:22px; color:var(--azul); margin-bottom:4px; font-weight: bold; font-family: 'Questrial', sans-serif;}
.menu-perfil .cargo { font-size:14px; color:#7a8ba0; margin-bottom:20px; text-transform: uppercase; letter-spacing: 1px; }
.menu-perfil .btn-editar { border:2px solid var(--azul); border-radius:25px; padding:8px 25px; background-color:transparent; color:var(--azul); cursor:pointer; font-weight: bold; margin-bottom:30px; transition:all .3s; }
.menu-perfil .btn-editar:hover { background:var(--azul); color:#fff; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(26,58,124,0.2); }
.menu-perfil .calendario { width:100%; margin:10px 0; background: #f8f9fb; padding: 15px; border-radius: 15px; }
.menu-perfil .calendario h3 { color:var(--azul); margin-bottom:15px; text-align:center; font-size:16px; font-family: 'Questrial', sans-serif;}
.menu-perfil .calendario table { width:100%; border-collapse:collapse; color:#555; }
.menu-perfil .calendario th { padding:8px 5px; font-size:12px; color:#999; font-weight:normal; }
.menu-perfil .calendario td { padding:8px 5px; font-size:14px; text-align:center; transition: 0.2s; }
.menu-perfil .calendario td.hoje { background-color:var(--azul); color:#fff; border-radius:8px; font-weight:bold; box-shadow: 0 2px 6px rgba(26,58,124,0.4); }

/* =======================
   ÁREA DO EDITOR (WRAPPER)
   ======================= */
.wrapper { 
  max-width: 950px; margin: 10px auto 50px auto; padding: 40px; 
  background: #fff; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,.04); 
  animation: fadeInUp 0.6s ease forwards;
}

header.prova { display:flex; align-items:center; justify-content: center; gap:20px; margin-bottom:20px; padding-bottom:15px; border-bottom:2px dashed var(--borda); }
.logo { height:55px; width:auto; object-fit:contain; flex:0 0 auto;}
.titulo-centro { flex:1; text-align:center; font-weight:800; font-size:26px; color:var(--azul); padding:10px 20px; border:2px solid var(--borda); border-radius:12px; background: #f8fafc;}

.sub { display:flex; justify-content:center; margin-bottom: 15px;}
.campo { display:flex; gap:8px; align-items:center; border:1px solid var(--borda); border-radius:10px; padding:10px 15px; background:#f8fafc; transition: border 0.3s;}
.campo:focus-within { border-color: var(--azul); background: #fff;}
.campo label { white-space:nowrap; font-weight:700; color:#4a5568; font-size: 14px;}
.campo input { border:0; outline:0; width:100%; font-size:15px; padding:6px 0; background:transparent; font-weight: 600; color: #1a202c;}
.campo.curso { width:100%; max-width:520px; margin:0 auto; justify-content: center;}
.curso_input { text-align: center; }

.linha-info { display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px; margin:15px 0; }
.linha-nome { margin-top:10px; }
.campo-nome { display:flex; gap:8px; align-items:center; border:1px solid var(--borda); border-radius:10px; padding:12px 15px; background:#f8fafc; }
.campo-nome label { font-weight:700; color:#4a5568; font-size: 14px;}

/* Área de Edição (Proposta) */
.bloco { margin-top:25px; border:1px solid var(--borda); border-radius:16px; padding:25px; background: #fff;}
.bloco h3 { margin:0 0 15px; font-size:18px; color:var(--azul); font-weight:800; display: flex; align-items: center; gap: 8px;}

.linha-editar { display:flex; flex-direction: column; gap:15px; margin:10px 0; }
.label { font-size:14px; color:#4a5568; font-weight: bold; margin-bottom: -5px;}
.input_text { 
  width:100%; padding:12px 15px; border:1px solid var(--borda); border-radius:10px; 
  font-size:15px; background:#f8fafc; outline:none; transition: all 0.3s ease; color: #1a202c;
}
.input_text:focus { border-color: var(--azul); background: #fff; box-shadow: 0 4px 6px -1px rgba(26,58,124,0.1); }
textarea.input_text { min-height: 120px; resize: vertical; line-height: 1.5; }

/* Textos de Apoio */
.apoios { margin-top:30px; border:2px dashed #cbd5e0; border-radius:16px; padding:25px; background: #f8fafc;}
.apoios .head { display:flex; justify-content:center; margin-bottom: 20px; }
.apoio { border:1px solid #e2e8f0; border-radius:16px; padding:20px; margin:15px 0; background:#fff; box-shadow: 0 4px 10px rgba(0,0,0,0.02);}
.apoio .row { display:flex; gap:12px; align-items:center; margin-bottom:12px; flex-wrap:wrap; }
.apoio input[type="text"] { flex:1; border:1px solid var(--borda); border-radius:8px; padding:10px 12px; font-weight: bold; outline: none; transition: 0.3s;}
.apoio input[type="text"]:focus { border-color: var(--azul); }
.apoio textarea { width:100%; border:1px solid var(--borda); border-radius:10px; padding:12px; min-height:120px; resize:vertical; outline: none; transition: 0.3s; line-height: 1.5;}
.apoio textarea:focus { border-color: var(--azul); }

/* Imagens de Apoio */
.imgs { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:15px; margin-top:15px; }
.imgbox { position:relative; border:1px solid #e2e8f0; border-radius:12px; padding:10px; background:#f1f5f9; text-align: center;}
.imgbox img { width:100%; height:180px; object-fit:contain; display:block; background:#fff; border-radius:8px; border: 1px solid #e2e8f0;}
.caption { width:100%; margin-top:10px; border:1px solid #cbd5e0; border-radius:8px; padding:8px 10px; font-size:13px; outline: none;}
.caption:focus { border-color: var(--azul); }
.img-actions { display:flex; justify-content:center; margin-top:10px; }
.uphide { display:none; }

/* Botões Globais */
.btn { 
  appearance:none; border:none; padding:10px 18px; border-radius:10px; 
  cursor:pointer; font-weight:bold; font-size:14px; transition:all .2s ease; 
  display:inline-flex; align-items:center; justify-content:center; gap:8px;
}
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 15px rgba(0,0,0,.08); }
.btn-add { background:var(--azul); color:#fff; }
.btn-remove { background:#fef2f2; color:var(--vermelho); border:1px solid #fecaca; }
.btn-remove:hover { background:var(--vermelho); color:#fff; }
.btn-save { background:var(--verde); color:#fff; }
.btn-ghost { background:#f4f6fa; color:#4a5568; border:1px solid #e2e8f0; }
.btn-ghost:hover { background:#e2e8f0; }
.btn-sm { padding:6px 12px; font-size:13px; border-radius:8px; }

/* Barra de Ações Fixa (Editor) */
.actions { 
  display:flex; gap:15px; flex-wrap:wrap; justify-content:center; margin-top:25px; 
  padding: 20px; background: #f8fafc; border-radius: 16px; border: 1px solid var(--borda);
}

/* Representação das Folhas Físicas */
.page { 
  break-before: page; display:flex; flex-direction:column; min-height: auto; 
  margin-top: 40px; padding-top: 30px; border-top: 2px dashed #cbd5e0;
}
.folha-top { display:grid; grid-template-columns:2fr 1fr; gap:15px; margin:15px 0; }
.folha-top .fx { border:1px solid #cbd5e0; border-radius:8px; padding:12px 15px; font-size:14px; background: #fff;}

.linhas-wrap { position: relative; display:block; padding: 15px; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 10px rgba(0,0,0,0.02);}
.linhas { list-style:none; margin:0; padding:0; border:1px solid #cbd5e0; border-radius:10px; overflow:hidden; }
.linhas li { height:26px; border-bottom:1px solid #e2e8f0; padding:0 10px; }
.linhas li:last-child { border-bottom:0; }

.campo-preencher { display:flex; align-items:center; gap:8px; }
.linha-flex { flex:1; height:1.2em; border-bottom:1px solid #cbd5e0; }
.linha-data { display:flex; align-items:flex-end; gap:6px; flex:1; }
.linha-data .traco { height:1.2em; border-bottom:1px solid #cbd5e0; flex:0 0 14mm; }
.linha-data .dd, .linha-data .mm { flex-basis:12mm; }
.linha-data .aaaa { flex-basis:22mm; }
.linha-data .sep { opacity:.5; transform:translateY(-1px); }

/* Toasts e Modais Premium */
.toast { 
  position: fixed; top: 30px; right: 30px; max-width: 360px; 
  display: flex; align-items: center; gap: 15px; 
  padding: 15px 20px; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,.1); 
  background: #fff; z-index: 4000; transform: translateX(120%); opacity: 0; 
}
.toast.show { animation: toast-in .4s ease forwards, toast-out .4s ease forwards calc(var(--stay, 2.5s)); }
@keyframes toast-in { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0%); opacity: 1; } }
@keyframes toast-out { from { transform: translateX(0%); opacity: 1; } to { transform: translateX(120%); opacity: 0; } }
.toast.success { border-left: 5px solid var(--verde); }
.toast.error   { border-left: 5px solid var(--vermelho); }
.toast-icon { width: 30px; height: 30px; border-radius: 50%; color: #fff; font-weight: bold; display: flex; align-items: center; justify-content: center; background: var(--verde); }
.toast.error .toast-icon { background: var(--vermelho); }
.toast-text { font-weight: bold; font-size: 15px;}
.toast-sub  { font-size: 13px; color: #718096; margin-top: 3px; }

.modal-backdrop { position:fixed; inset:0; background:rgba(0,0,0,0.5); backdrop-filter: blur(4px); display:none; align-items:center; justify-content:center; z-index:4000; animation: fadeIn 0.3s;}
.modal-backdrop.show { display:flex; }
.modal { width:100%; max-width:450px; background:#fff; border-radius:20px; padding:30px; box-shadow:0 15px 40px rgba(0,0,0,0.2); animation: scaleUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); text-align: center;}
.modal h4 { margin:0 0 15px; font-size:22px; color:var(--azul); font-weight: bold;}
.modal p { margin:0 0 25px; color:#4a5568; line-height: 1.5; font-size: 15px;}
.modal-actions { display:flex; gap:15px; justify-content:center; }
.btn-cancel { flex: 1; background:#f4f6fa; color:#4a5568; border:1px solid #cbd5e0; padding:12px; border-radius:12px; cursor: pointer; font-weight: bold; transition: 0.2s;}
.btn-cancel:hover { background: #e2e8f0; }
.btn-confirm { flex: 1; background:var(--vermelho); color:#fff; border:none; padding:12px; border-radius:12px; cursor: pointer; font-weight: bold; box-shadow: 0 4px 12px rgba(220,38,38,0.2); transition: 0.2s;}
.btn-confirm:hover { background:#b91c1c; transform: translateY(-2px);}

/* =========================
   ESTILOS DE IMPRESSÃO (A4)
   ========================= */
@media print {
  @page{ size:A4; margin:12mm 12mm 14mm 12mm; }
  html, body { margin:0 !important; padding:0 !important; background:#fff !important; }
  .wrapper { box-shadow:none !important; margin:0 !important; padding:0 !important; border-radius:0 !important; max-width: none !important;}

  .btn, .actions, .head, .img-actions, input[type=file], .sidebar, .header, .menu-perfil,
  .notify, [role="alert"], .toast, .modal-backdrop { display:none !important }

  /* Ajustes Header Print */
  header.prova { border-bottom: 2px solid #000 !important; padding-bottom: 10px !important; margin-bottom: 10px !important; gap: 10px !important;}
  .logo { height: 60px !important; }
  .titulo-centro { border: none !important; padding: 0 !important; background: transparent !important; color: #000 !important; font-size: 20px !important;}
  
  .campo, .campo-nome { border: 1px solid #000 !important; background: transparent !important; padding: 5px 10px !important;}
  .campo label, .campo-nome label { color: #000 !important;}
  .curso_input { color: #000 !important; font-size: 14px !important;}
  .linha-info { gap: 10px !important; margin: 10px 0 !important;}

  .apoio input[type="text"], .apoio textarea, .campo input, .campo-nome input, .input_text { border:0 !important; background: transparent !important; color: #000 !important; padding: 0 !important;}
  
  .bloco, .apoios { border: 1px solid #000 !important; padding: 15px !important; background: transparent !important; margin-top: 15px !important; break-inside: avoid;}
  .bloco h3, .apoios h4 { color: #000 !important; font-size: 16px !important; margin-bottom: 10px !important;}
  .apoio { border: none !important; padding: 0 !important; box-shadow: none !important; margin: 10px 0 !important;}
  .imgbox { border: none !important; background: transparent !important; padding: 0 !important;}
  .caption { border: none !important; color: #000 !important; padding: 0 !important;}

  .page { 
    min-height: var(--page-content-height) !important;
    max-height: var(--page-content-height) !important;
    margin-top:0 !important; padding-top: 0 !important; border-top: none !important;
    overflow:hidden !important;
  }
  .folha-redacao { break-before: page; page-break-after: always; }
  .folha-rascunho { break-before: page; }

  .folha-top .fx { border: 1px solid #000 !important; background: transparent !important; padding: 8px !important;}
  .linhas-wrap { padding: 0 !important; border: none !important; box-shadow: none !important; display: flex; flex: 1; position: relative;}
  .linhas { display:grid !important; grid-template-rows: repeat(30, 1fr) !important; width:100% !important; border: 1px solid #000 !important; border-radius: 8px !important;}
  .linhas li { height:auto !important; min-height:0 !important; border-bottom:1px solid #000 !important; }
  .linhas li:last-child { border-bottom:0 !important; }

  .folha-rascunho .linhas::before {
    content:'RASCUNHO'; position:absolute; inset:8mm; display:flex; align-items:center; justify-content:center;
    font-weight:900; text-transform:uppercase; letter-spacing:.08em; transform: rotate(-53deg) scale(.95);
    font-size:45mm; color:#000; opacity:0.10; pointer-events:none; line-height:1; white-space:nowrap;
  }

  .capelo-print{ display: block !important; position: fixed !important; left: 0; bottom: 0; transform: translate(10mm, -8mm); width: 14mm !important; height: auto !important; z-index: 99999; pointer-events: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}

@media (max-width: 768px) {
  .linha-info { grid-template-columns: 1fr; }
  .linha-editar { gap: 10px; }
  .apoio .row { flex-direction: column; align-items: stretch; }
  .imgs { grid-template-columns: 1fr; }
  .actions { flex-direction: column; }
  .btn { width: 100%; }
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
         alt="Perfil"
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

  <div class="wrapper">

    <header class="prova">
      <img src="<?= htmlspecialchars($logoEtec) ?>" class="logo" alt="Etec">
      <div class="titulo-centro"><?= htmlspecialchars($formulario_titulo) ?></div>
      <img src="<?= htmlspecialchars($logoAvalia) ?>" class="logo" alt="Avalia+">
    </header>

    <div class="sub" style="width:100%">
      <div class="campo curso" style="width:100%;max-width:520px;margin:0 auto;">
        <label for="curso" style="white-space:nowrap">CURSO:</label>
        <input id="curso" class="curso_input" type="text" placeholder="Digite o nome do curso" value="<?= htmlspecialchars($curso_padrao) ?>" />
      </div>
    </div>

    <div class="linha-info">
      <div class="campo campo-preencher">
        <label>Turma:</label>
        <span class="linha-flex"></span>
      </div>
      <div class="campo campo-preencher">
        <label>Data:</label>
        <span class="linha-data">
          <span class="traco dd"></span><span class="sep">/</span>
          <span class="traco mm"></span><span class="sep">/</span>
          <span class="traco aaaa"></span>
        </span>
      </div>
      <div class="campo campo-preencher">
        <label>Sala:</label>
        <span class="linha-flex"></span>
      </div>
    </div>

    <div class="linha-nome">
      <div class="campo-nome"><label>Nome Completo do (a) Aluno (a):</label><span class="linha-flex" style="border-bottom:none;"></span></div>
    </div>

    <?php if ($erro): ?>
      <div class="flash err" style="padding:15px; background:#fef2f2; color:#dc2626; border:1px solid #fecaca; border-radius:10px; margin-top:20px; font-weight:bold;">
        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($erro) ?>
      </div>
    <?php endif; ?>

    <form id="form-redacao" method="POST" action="?id=<?= (int)$id ?>" enctype="multipart/form-data" autocomplete="off">
      <input type="hidden" name="id" value="<?= (int)$id ?>">

      <div class="bloco">
        <h3><i class="fas fa-edit"></i> Dados da Proposta</h3>
        <div class="linha-editar">
          <div>
            <label class="label" for="titulo">Título Principal</label>
            <input class="input_text" id="titulo" name="titulo" maxlength="255" required value="<?= htmlspecialchars($red['titulo']) ?>">
          </div>
          <div>
            <label class="label" for="tema">Tema (Aparece em destaque na folha)</label>
            <input class="input_text" id="tema" name="tema" maxlength="255" value="<?= htmlspecialchars($red['tema']) ?>" placeholder="Ex: Os impactos da Inteligência Artificial">
          </div>
          <div>
            <label class="label" for="descricao">Enunciado / Orientação ao Aluno</label>
            <textarea class="input_text" id="descricao" name="descricao" placeholder="A partir da leitura dos textos motivadores e com base nos conhecimentos construídos ao longo de sua formação, redija um texto dissertativo-argumentativo..."><?= htmlspecialchars($red['descricao']) ?></textarea>
          </div>
        </div>
      </div>
      
      <input type="hidden" name="curso" id="curso_hidden">
      <input type="hidden" name="apoios" id="apoios_hidden">
      
      <div class="actions">
        <button type="button" class="btn btn-save" id="btn-salvar"><i class="fas fa-save"></i> Salvar Alterações</button>
        <button type="button" class="btn btn-ghost" id="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</button>
        <button type="button" class="btn btn-ghost" id="btn-imprimir" onclick="handlePrint()"><i class="fas fa-print"></i> Imprimir PDF</button>
      </div>
    </form>

    <section class="bloco">
      <h3><i class="fas fa-info-circle"></i> Instruções Gerais para a Redação</h3>
      <ol>
        <li>Faça o rascunho no espaço apropriado (quando fornecido).</li>
        <li>Preencha seu nome completo na parte superior desta folha.</li>
        <li>Use <strong>caneta azul ou preta</strong> na folha oficial (até 30 linhas). Não serão aceitas redações a lápis.</li>
        <li>Linhas copiadas de textos motivadores não serão contadas.</li>
        <li>Zeram nota, por exemplo: até 7 linhas (insuficiente), fuga ao tema, identificação no corpo do texto, ou texto desconectado do tema.</li>
        <li>É proibido o uso de dispositivos eletrônicos durante a prova.</li>
        <li>Ao terminar, entregue todas as folhas (oficial e rascunho, se houver).</li>
      </ol>
    </section>

    <section class="bloco" style="background: #fafbfc; border: 2px dashed #cbd5e0;">
      <h3><i class="fas fa-bullseye"></i> Proposta de Redação (Visualização Impressa)</h3>
      <p><strong>Tema:</strong> <span id="tema_print" style="font-weight:bold; color:var(--azul);"><?= htmlspecialchars($red['tema'] ?: '—') ?></span></p>
      <p id="descricao_print" style="white-space:pre-wrap; line-height: 1.6;"><?= htmlspecialchars($red['descricao'] ?: '—') ?></p>
    </section>

    <section class="apoios" id="area-apoios">
      <h4 style="text-align:center;margin:0 0 20px 0;color:var(--azul);font-size:20px;font-weight:bold;"><i class="fas fa-book-open"></i> Textos Motivadores (Apoio)</h4>
      <div class="head">
        <button type="button" class="btn btn-add" onclick="adicionarApoio()"><i class="fas fa-plus"></i> Adicionar Texto/Imagem</button>
      </div>
      <div id="lista-apoios"></div>
    </section>

    <section class="page folha-redacao">
      <header class="prova">
        <img src="<?= htmlspecialchars($logoEtec) ?>" class="logo" alt="Etec">
        <div class="titulo-centro">FOLHA DE REDAÇÃO DEFINITIVA</div>
        <img src="<?= htmlspecialchars($logoAvalia) ?>" class="logo" alt="Avalia+">
      </header>

      <div class="folha-top">
        <div class="fx"><strong>Nome do(a) aluno(a):</strong></div>
        <div class="fx"><strong>Turma:</strong></div>
      </div>

      <div class="linhas-wrap">
        <ol class="linhas">
          <?php for($i=1;$i<=30;$i++): ?><li></li><?php endfor; ?>
        </ol>
      </div>
    </section>

    <section class="page folha-rascunho">
      <header class="prova">
        <img src="<?= htmlspecialchars($logoEtec) ?>" class="logo" alt="Etec">
        <div class="titulo-centro">FOLHA DE RASCUNHO</div>
        <img src="<?= htmlspecialchars($logoAvalia) ?>" class="logo" alt="Avalia+">
      </header>

      <div class="folha-top">
        <div class="fx"><strong>Nome do(a) aluno(a):</strong></div>
        <div class="fx"><strong>Turma:</strong></div>
      </div>

      <div class="linhas-wrap">
        <ol class="linhas">
          <?php for($i=1;$i<=30;$i++): ?><li></li><?php endfor; ?>
        </ol>
      </div>
    </section>

  <div id="appToast" class="toast" aria-live="polite" aria-atomic="true">
    <div class="toast-icon"><i class="fas fa-check"></i></div>
    <div>
      <div class="toast-text" id="toastTitle">Salvo</div>
      <div class="toast-sub" id="toastSub"></div>
    </div>
  </div>

  <div id="confirmBackModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" role="document">
      <h4><i class="fas fa-exclamation-triangle text-warning me-2"></i> Alterações Pendentes</h4>
      <p>Você possui edições que <strong>não foram salvas</strong>. Deseja realmente voltar e perder as alterações?</p>
      <div class="modal-actions">
        <button class="btn-cancel" id="modal-cancel">Permanecer</button>
        <button class="btn-confirm" id="modal-confirm">Sair sem salvar</button>
      </div>
    </div>
  </div>

  <script>
    // Configurações e Sidebar
    const apoiosSalvos = <?= json_encode($apoiosSalvos, JSON_UNESCAPED_UNICODE) ?>;
    
    const hamburger = document.getElementById('hamburger');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    
    const perfilBtn = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
    closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));

    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active');
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active');
    });

    // Toast
    function showToast(type = 'success', title = 'Salvo', sub = '', staySeconds = 2.5) {
      const el = document.getElementById('appToast');
      if (!el) return;
      el.className = `toast show ${type}`;
      el.querySelector('.toast-icon').innerHTML = type === 'error' ? '<i class="fas fa-exclamation"></i>' : '<i class="fas fa-check"></i>';
      document.getElementById('toastTitle').textContent = title;
      document.getElementById('toastSub').textContent = sub;
      el.style.setProperty('--stay', `${staySeconds}s`);
      setTimeout(() => el.classList.remove('show'), (staySeconds * 1000) + 400);
    }

    // Controle de Alterações não salvas
    let formAlterado = false;
    const form = document.getElementById('form-redacao');
    const watchedSelector = 'input, textarea, select';

    function markAlterado(){ formAlterado = true; }
    document.querySelectorAll(watchedSelector).forEach(el=> el.addEventListener('input', markAlterado));
    document.querySelectorAll(watchedSelector).forEach(el=> el.addEventListener('change', markAlterado));
    function markAlteradoOnApoioChanges(){ formAlterado = true; }

    // Salvar
    document.getElementById('btn-salvar').addEventListener('click', function(e) {
      e.preventDefault();
      if (!form.reportValidity()) return;
      
      const btn = this;
      const originalText = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
      btn.disabled = true;

      document.getElementById('curso_hidden').value = document.getElementById('curso').value;

      var apoios = [];
      document.querySelectorAll('#lista-apoios .apoio').forEach(function(card) {
        var titulo = card.querySelector('input[type="text"]').value;
        var texto = card.querySelector('textarea').value;
        var imagens = [];
        card.querySelectorAll('.imgbox').forEach(function(imgbox) {
          var src = imgbox.querySelector('img').src;
          var legenda = imgbox.querySelector('.caption').value;
          imagens.push({src: src, legenda: legenda});
        });
        apoios.push({titulo: titulo, texto: texto, imagens: imagens});
      });
      document.getElementById('apoios_hidden').value = JSON.stringify(apoios);

      formAlterado = false;
      form.submit();
    });

    // Voltar com Modal
    const btnVoltar = document.getElementById('btn-voltar');
    const modalConfirmBack = document.getElementById('confirmBackModal');
    
    function showConfirmBack(){ modalConfirmBack.classList.add('show'); document.getElementById('modal-cancel').focus(); }
    function hideConfirmBack(){ modalConfirmBack.classList.remove('show'); }

    btnVoltar.addEventListener('click', function(e){
      e.preventDefault();
      if (formAlterado) showConfirmBack();
      else window.location.href = 'redacoes.php';
    });

    document.getElementById('modal-cancel').addEventListener('click', hideConfirmBack);
    document.getElementById('modal-confirm').addEventListener('click', function(){ window.location.href = 'redacoes.php'; });
    window.addEventListener('keydown', function(e){ if (e.key === 'Escape' && modalConfirmBack.classList.contains('show')) hideConfirmBack(); });

    // Preview em tempo real da Proposta
    const inputTema = document.getElementById('tema');
    const inputDesc = document.getElementById('descricao');
    const temaPrint = document.getElementById('tema_print');
    const descPrint = document.getElementById('descricao_print');
    if (inputTema) inputTema.addEventListener('input', () => { temaPrint.textContent = inputTema.value || '—'; markAlterado(); });
    if (inputDesc) inputDesc.addEventListener('input', () => { descPrint.textContent = inputDesc.value || '—'; markAlterado(); });

    // Textos de Apoio Dinâmicos
    const listaApoios = document.getElementById('lista-apoios');
    function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }

    function readAndResizeImage(file, maxW=1000, maxH=1400){
      return new Promise((resolve, reject)=>{
        const img = new Image(), fr = new FileReader();
        fr.onload = e => { img.src = e.target.result; };
        fr.onerror = reject;
        img.onload = () => {
          let w = img.width, h = img.height, ratio = Math.min(maxW/w, maxH/h, 1);
          w = Math.round(w*ratio); h = Math.round(h*ratio);
          const cv = document.createElement('canvas'); cv.width=w; cv.height=h;
          cv.getContext('2d').drawImage(img,0,0,w,h);
          resolve(cv.toDataURL('image/jpeg', .9));
        };
        fr.readAsDataURL(file);
      });
    }

    function makeImageBox(src, legenda=''){
      const box = document.createElement('div'); box.className = 'imgbox';
      box.innerHTML = `
        <img src="${src}" alt="Imagem de apoio">
        <input type="text" class="caption" placeholder="Legenda da imagem (opcional)" value="${escapeHtml(legenda)}">
        <div class="img-actions">
          <button type="button" class="btn btn-remove btn-sm" onclick="removerImagem(this)"><i class="fas fa-trash-alt"></i> Remover Imagem</button>
        </div>`;
      box.querySelector('.caption')?.addEventListener('input', markAlteradoOnApoioChanges);
      return box;
    }

    window.removerImagem = function(btn){ const box = btn.closest('.imgbox'); if (box) { box.remove(); markAlteradoOnApoioChanges(); } }

    function blocoApoio(titulo='', texto='', imagens=[]){
      const wrap = document.createElement('div'); wrap.className = 'apoio';
      const uid = 'up_' + Math.random().toString(36).slice(2);
      wrap.innerHTML = `
        <div class="row">
          <label style="font-weight:bold; color:var(--azul);">Fonte / Título:</label>
          <input type="text" placeholder="Ex: Texto I - IBGE, 2023" value="${escapeHtml(titulo)}">
          <button type="button" class="btn btn-remove" onclick="removerApoio(this)" title="Remover este texto de apoio"><i class="fas fa-trash"></i></button>
        </div>
        <textarea placeholder="Cole aqui o conteúdo do texto motivador...">${escapeHtml(texto)}</textarea>
        <div class="row" style="margin-top: 15px;">
          <input id="${uid}" class="uphide" type="file" accept="image/*" multiple>
          <button type="button" class="btn btn-ghost" onclick="document.getElementById('${uid}').click()"><i class="fas fa-image"></i> Adicionar Imagem/Gráfico</button>
          <span style="font-size:12px; color:#718096; margin-left:10px;">Ou arraste a imagem para dentro deste quadro.</span>
        </div>
        <div class="imgs"></div>`;
      
      const inputFile = wrap.querySelector('#'+uid);
      const grid = wrap.querySelector('.imgs');
      
      if (imagens && imagens.length > 0) { imagens.forEach(img => grid.appendChild(makeImageBox(img.src, img.legenda || ''))); }
      
      inputFile.addEventListener('change', async (e)=>{
        for (const f of Array.from(e.target.files||[])){ 
          if (!/^image\//.test(f.type)) continue;
          grid.appendChild(makeImageBox(await readAndResizeImage(f, 1000, 1400))); markAlteradoOnApoioChanges(); 
        }
        inputFile.value = '';
      });

      wrap.addEventListener('dragover', ev=>{ev.preventDefault(); wrap.style.borderColor='var(--azul)'; wrap.style.backgroundColor='#f8fafc';});
      wrap.addEventListener('dragleave', ()=>{wrap.style.borderColor='#e2e8f0'; wrap.style.backgroundColor='#fff';});
      wrap.addEventListener('drop', async ev=>{
        ev.preventDefault(); wrap.style.borderColor='#e2e8f0'; wrap.style.backgroundColor='#fff';
        for (const f of Array.from(ev.dataTransfer.files||[])){ 
          if (!/^image\//.test(f.type)) continue;
          grid.appendChild(makeImageBox(await readAndResizeImage(f, 1000, 1400))); markAlteradoOnApoioChanges(); 
        }
      });

      wrap.querySelector('input[type="text"]').addEventListener('input', markAlteradoOnApoioChanges);
      wrap.querySelector('textarea').addEventListener('input', markAlteradoOnApoioChanges);
      return wrap;
    }

    window.adicionarApoio = function(){ 
      const el = blocoApoio(); listaApoios.appendChild(el); 
      el.scrollIntoView({behavior:'smooth', block:'center'}); markAlteradoOnApoioChanges(); 
    }
    window.removerApoio = function(btn){ const bloco = btn.closest('.apoio'); if (bloco) { bloco.remove(); markAlteradoOnApoioChanges(); } }

    window.addEventListener('DOMContentLoaded', function(){
      if (apoiosSalvos && apoiosSalvos.length > 0) {
        apoiosSalvos.forEach(apoio => listaApoios.appendChild(blocoApoio(apoio.titulo || '', apoio.texto || '', apoio.imagens || [])));
      }
      <?php if ($salvou): ?> showToast('success','Salvo','Edições gravadas com sucesso',2.5); <?php endif; ?>
      <?php if ($erro): ?> showToast('error','Erro','<?= addslashes($erro) ?>',4.0); <?php endif; ?>
    });

    // Impressão Perfeita (Transforma inputs em divs para não imprimir bordas de input)
    let _printsBackup = null;
    function prepareApoiosForPrint(){
      _printsBackup = [];
      document.querySelectorAll('.apoio').forEach(card=>{
        const titleInput = card.querySelector('input[type="text"]');
        const txtArea    = card.querySelector('textarea');
        _printsBackup.push({card, title:titleInput?titleInput.value:'', text:txtArea?txtArea.value:''});
        
        if (titleInput){
          const d=document.createElement('div'); d.className='print-title'; 
          d.style.cssText='font-weight:bold; margin-bottom:10px; color:#000; font-size:14px;'; 
          d.textContent=titleInput.value||'—'; titleInput.replaceWith(d);
        }
        if (txtArea){
          const p=document.createElement('div'); p.className='print-text'; 
          p.style.cssText='color:#000; font-size:12px; line-height:1.5; white-space:pre-wrap; text-align:justify;';
          p.textContent=txtArea.value||'—'; txtArea.replaceWith(p);
        }
      });
      document.querySelectorAll('.imgbox .caption').forEach(inp=>{
        const d=document.createElement('div'); d.className='print-caption'; 
        d.style.cssText='font-size:11px; text-align:center; margin-top:5px;';
        d.textContent=inp.value||''; inp.replaceWith(d);
      });
    }

    function restoreApoiosAfterPrint(){
      if (!_printsBackup) return;
      _printsBackup.forEach(({card,title,text})=>{
        const titleDiv = card.querySelector('.print-title');
        if (titleDiv){
          const i=document.createElement('input'); i.type='text'; i.value=title; 
          i.style.cssText='flex:1; border:1px solid var(--borda); border-radius:8px; padding:10px 12px; font-weight:bold;'; 
          titleDiv.replaceWith(i); i.addEventListener('input', markAlteradoOnApoioChanges);
        }
        const textDiv = card.querySelector('.print-text');
        if (textDiv){
          const ta=document.createElement('textarea'); ta.value=text; 
          ta.style.cssText='width:100%; border:1px solid var(--borda); border-radius:10px; padding:12px; min-height:120px; resize:vertical; line-height:1.5;'; 
          textDiv.replaceWith(ta); ta.addEventListener('input', markAlteradoOnApoioChanges);
        }
      });
      document.querySelectorAll('.imgbox .print-caption').forEach(div=>{
        const i=document.createElement('input'); i.type='text'; i.className='caption'; 
        i.placeholder='Legenda da imagem (opcional)'; i.value=div.textContent||''; 
        div.replaceWith(i); i.addEventListener('input', markAlteradoOnApoioChanges);
      });
      _printsBackup = null;
    }

    window.handlePrint = function(){
      prepareApoiosForPrint();
      const end = ()=>{ restoreApoiosAfterPrint(); };
      if ('onafterprint' in window){
        const once = ()=>{ window.removeEventListener('afterprint', once); end(); };
        window.addEventListener('afterprint', once);
      } else { setTimeout(end, 1000); }
      window.print();
    }

    if ('onbeforeprint' in window){
      window.onbeforeprint = ()=>{ prepareApoiosForPrint(); };
      window.onafterprint  = restoreApoiosAfterPrint;
    } else {
      window.addEventListener('keydown', (e)=>{ if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p'){ e.preventDefault(); handlePrint(); } });
    }

    // Favicon Dark Mode
    function updateFavicon() {
      const favicon = document.getElementById("favicon");
      favicon.href = window.matchMedia("(prefers-color-scheme: dark)").matches ? "../assets/logo_navegador_branco.png" : "../assets/logo_navegador.png";
    }
    updateFavicon(); window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
  </script>
<script src="../js/calendario-sidebar.js"></script>
</body>
</html>