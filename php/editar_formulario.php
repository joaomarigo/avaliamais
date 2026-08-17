<?php
// ---------- BOOTSTRAP PHP ----------
include_once __DIR__ . '/config.php';

// Captura o id do formulário (se vier por GET)
$id = $_GET['id'] ?? null;

// Valores padrão do cabeçalho
$formulario_titulo = '1º SEMESTRE DE 2025';
$curso_padrao      = '';
$turma_padrao      = '';
$materia_salva     = '';

// Se existe id, tenta buscar o título e matéria salvos no banco
if ($id) {
  $stmt = $pdo->prepare("SELECT titulo, materia FROM formularios WHERE id = :id");
  $stmt->execute([':id' => $id]);
  if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $formulario_titulo = $row['titulo'] ?: $formulario_titulo;
    $materia_salva     = $row['materia'] ?? '';
  }
}

// --- Sessão / Nome exibido ---
session_start();

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$nomeUsuario = $_SESSION['nome'] ?? null;
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);

if (!$nomeUsuario) {
  $usuarioEmail = $_SESSION['email'] ?? null;
  if ($usuarioId) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $usuarioEmail]);
  }
  if (!empty($stmt) && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

/* ===== Foto do usuário (com cache por dono) ===== */
$FOTO_DEFAULT = ASSETS_URL . '/perfil_padrao.png';
if (!isset($_SESSION['foto_owner_id']) || (int)$_SESSION['foto_owner_id'] !== $usuarioId) {
  $_SESSION['foto'] = null;
}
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
  <title><?= htmlspecialchars($formulario_titulo) ?> - Editor</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />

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
  --img-h: 260px;
  --img-radius: 12px;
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

/* Imagens do topo no modo Print */
.top-cantos { position: relative; height: 0; }
.top-cantos img { position: absolute; top: -20px; width: 120px; height: auto; }
.top-cantos .esq { left: -20px; }
.top-cantos .dir { right: -20px; }

/* Cabeçalho da Prova */
header.prova { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px dashed #e2e8f0; }
.titulo-edit { 
  border: 2px solid transparent; border-bottom: 2px solid var(--borda); border-radius: 8px 8px 0 0; 
  padding: 10px 15px; font-size: 26px; font-weight: 800; color: var(--azul); text-align: center; 
  width: 100%; max-width: 600px; margin: 0 auto 15px; background: transparent; transition: all 0.3s;
}
.titulo-edit:focus { border-bottom-color: var(--azul); background: #f8fafc; outline: none; }

.sub { display: flex; flex-wrap: wrap; gap: 15px; justify-content: center; font-weight: 600; }
.campo-inline, .campo, .campo-nome { 
  display: flex; align-items: center; gap: 8px; border: 1px solid var(--borda); 
  border-radius: 10px; padding: 10px 15px; background: #f8fafc; transition: border 0.3s;
}
.campo-inline:focus-within, .campo:focus-within, .campo-nome:focus-within { border-color: var(--azul); background: #fff;}
.campo-inline label, .campo label, .campo-nome label { font-weight: 700; color: #4a5568; font-size: 14px;}
.campo-inline input, .campo input, .campo-nome input { border: 0; outline: 0; background: transparent; font-weight: 600; width: 100%; color: #1a202c; font-size: 15px;}
.campo-inline input::placeholder, .campo input::placeholder, .campo-nome input::placeholder { color: #a0aec0; }

.linha-info { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin: 20px 0 10px; }
.linha-nome { margin-top: 10px; }

/* Blocos Instruções e Matérias */
.bloco { margin-top: 30px; border: 1px solid var(--borda); border-radius: 16px; padding: 20px; background: #fff;}
.bloco h3 { margin: 0 0 15px; font-size: 18px; color: var(--azul); font-weight: 800; display: flex; align-items: center; gap: 8px;}
.bloco ol, .bloco ul { margin: 0 0 10px 20px; padding-left: 10px; color: #4a5568; font-size: 15px;}
.bloco li { margin: 8px 0; line-height: 1.6; }

/* Dica visual para área editável */
#instrucoes[contenteditable="true"] { transition: background 0.3s; padding: 10px; border-radius: 12px;}
#instrucoes[contenteditable="true"]:hover, #instrucoes[contenteditable="true"]:focus { background: #f8fafc; outline: 1px dashed #cbd5e0; }

.tags { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
.tag { display: inline-flex; align-items: center; gap: 8px; background: #e8eefb; color: var(--azul); border: 1px solid #dce4ef; border-radius: 999px; padding: 6px 12px; font-weight: 600; font-size: 14px;}
.tag .tag-x { appearance: none; border: 0; background: #d0def2; color: var(--azul); width: 22px; height: 22px; border-radius: 50%; font-weight: bold; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; }
.tag .tag-x:hover { background: #e53e3e; color: white; }

/* Botões Globais */
.btn { 
  appearance: none; border: none; padding: 10px 18px; border-radius: 10px; 
  cursor: pointer; font-weight: bold; font-size: 14px; transition: all .2s ease; 
  display: inline-flex; align-items: center; gap: 8px; justify-content: center;
}
.btn:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0,0,0,.08); }
.btn-add { background: var(--azul); color: #fff; }
.btn-remove { background: #fef2f2; color: var(--vermelho); border: 1px solid #fecaca; }
.btn-remove:hover { background: var(--vermelho); color: #fff; }
.btn-save { background: var(--verde); color: #fff; }
.btn-ghost { background: #f4f6fa; color: #4a5568; border: 1px solid #e2e8f0; }
.btn-ghost:hover { background: #e2e8f0; }

/* Área de Questões */
.questoes { margin-top: 40px; }
.top-acoes { 
  display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; 
  margin-bottom: 25px; padding: 15px; background: #f8fafc; border-radius: 16px; border: 1px solid var(--borda);
}

#lista-questoes{ display: grid; grid-template-columns: 1fr; gap: 20px; }

/* Cartão da Questão */
.questao { 
  border: 1px solid var(--borda); border-radius: 16px; padding: 25px; 
  background: #fff; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.02);
  transition: box-shadow 0.3s;
}
.questao:hover { box-shadow: 0 8px 25px rgba(26,58,124,0.08); border-color: #cbd5e0;}

.questao-head { display: flex; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px;}
.badge-num { background: var(--realce); border: 1px solid #dce4ef; color: var(--azul); font-weight: 800; border-radius: 8px; padding: 8px 12px; font-size: 14px;}
.controles { display: flex; gap: 8px; }

.enunciado { 
  width: 100%; min-height: 60px; padding: 15px; font-size: 16px; line-height: 1.6;
  border: 1px solid var(--borda); border-radius: 12px; resize: none; overflow: hidden; 
  margin: 10px 0; background: #fafbfc; color: #2d3748; transition: 0.3s;
}
.enunciado:focus { border-color: var(--azul); background: #fff; outline: none;}

/* Alternativas */
.alternativas { margin-top: 15px; }
.alternativas .alt { display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 12px; margin: 10px 0; }
.alternativas .alt .letra { 
  font-weight: 800; background: #f1f5f9; border: 2px solid #e2e8f0; color: #64748b;
  width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
  cursor: pointer; user-select: none; transition: all .2s; font-size: 15px;
}
.alternativas .alt.sel .letra { background: var(--azul); color: #fff; border-color: var(--azul); box-shadow: 0 4px 10px rgba(26,58,124,0.3);}
.alternativas .alt .alt-texto { 
  flex: 1; border: 1px solid var(--borda); border-radius: 10px; padding: 12px 15px; 
  width: 100%; min-height: 44px; line-height: 1.5; resize: none; overflow: hidden; 
  font-family: inherit; font-size: 15px; background: #fff; transition: 0.3s; color: #4a5568;
}
.alternativas .alt .alt-texto:focus { border-color: var(--azul); box-shadow: 0 2px 8px rgba(26,58,124,0.05); outline: none;}
.alternativas .alt input[type="radio"] { display: none; }

/* Imagens */
.img-tools { display: flex; align-items: center; gap: 10px; margin: 15px 0; }
.img-box { width: 100%; display: flex; flex-direction: column; align-items: center; gap: 10px; margin: 10px 0 15px; padding: 15px; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e0;}
.img-box[hidden] { display: none !important; }
.q-img { max-width: 100%; height: var(--img-h); object-fit: contain; border-radius: var(--img-radius); }

/* Gabarito Final */
.gabarito { display: grid; grid-template-columns: 1fr; gap: 20px; break-before: page; page-break-before: always; margin-top: 50px; padding-top: 30px; border-top: 2px dashed #e2e8f0;}
.gabarito h3 { margin: 0; font-size: 22px; color: var(--azul); font-weight: 800; text-align: center;}
.gabarito-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; }
.gab-item { border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; display: flex; align-items: center; justify-content: space-between; background: #fff;}
.gab-num { font-weight: 800; color: #4a5568; font-size: 16px; width: 30px; text-align: center;}
.gab-bubbles { display: flex; gap: 8px; }
.bubble { width: 30px; height: 30px; border: 2px solid #cbd5e0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #a0aec0; font-size: 14px;}
.bubble.sel { border-color: var(--azul); background: var(--azul); color: #fff; }

footer { margin-top: 40px; text-align: center; color: #a0aec0; font-size: 13px; padding-bottom: 20px;}

/* =========================================
   MODAIS E TOASTS (Padrão Premium)
   ========================================= */
.modal-ia, .modal-materias, .exit-modal { 
  display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); backdrop-filter:blur(5px); 
  align-items:center; justify-content:center; z-index:3000; padding:16px; animation: fadeIn 0.3s;
}
.modal-ia.is-open, .exit-modal.is-open { display:flex; }
.modal-panel, .modal-content, .painel { 
  width:min(600px, 95vw); background:#fff; border-radius:20px; border:1px solid #e5e7eb; 
  box-shadow:0 25px 60px rgba(0,0,0,.2); overflow:hidden; animation: scaleUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.modal-header, .mh { padding:20px 25px; border-bottom:1px solid #eef2f7; background:#f8fafc; display:flex; align-items:center; justify-content: space-between;}
.modal-title, .mh h3 { margin:0; font-size:20px; font-weight:bold; color:var(--azul); }
.modal-body, .mb { padding:25px; color:#4a5568; line-height:1.6; }
.modal-footer, .mf, .footer { display:flex; gap:12px; justify-content:flex-end; padding:20px 25px; background:#fff; border-top:1px solid #eef2f7; }

/* Campos IA */
.modal-ia label { font-weight:bold; font-size:14px; color:#4a5568; display:block; margin-bottom:6px; }
.modal-ia textarea, .modal-ia select, .modal-ia input { 
  width:100%; padding:12px; border:1px solid #cbd5e0; border-radius:10px; font-size:15px; 
  background:#fff; outline:none; transition:0.3s; margin-bottom: 15px;
}
.modal-ia textarea:focus, .modal-ia select:focus, .modal-ia input:focus { border-color:var(--azul); box-shadow: 0 0 0 3px rgba(26,58,124,0.1);}
.ia-badge { background:var(--azul); color:#fff; font-size:11px; font-weight:bold; padding:4px 10px; border-radius:999px; }
.ia-prog { display:none; flex-direction:column; align-items:center; gap:15px; padding:40px 20px; text-align:center; }
.ia-prog.vis { display:flex; }
.ia-spinner { width:50px; height:50px; border:4px solid #e2e8f0; border-top-color:var(--azul); border-radius:50%; animation:spin 1s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }

/* Toast */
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

/* Matérias Chips */
.materia-btn { display:inline-block; background:#f1f5f9; color:#4a5568; padding:8px 16px; border-radius:20px; margin:6px; cursor:pointer; font-size:14px; border: 1px solid #e2e8f0; transition: 0.2s;}
.materia-btn:hover { border-color: var(--azul); }
.materia-btn.ativo { background:var(--azul); color:#fff; border-color: var(--azul); box-shadow: 0 4px 10px rgba(26,58,124,0.3);}

/* =========================
   ESTILOS DE IMPRESSÃO (A4)
   ========================= */
.capelo-print{ display:none; }
.print-only { display: none; }
.logo-print { height: 38px; width: auto; }

@media print {
  @page { margin: 15px 8mm 10mm 8mm; }
  html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; }

  .wrapper{ max-width: none !important; width: auto !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; border-radius: 0 !important; }
  
  header.prova { padding: 0 0 10px 0 !important; border-bottom: 2px solid #000 !important; margin-bottom: 15px !important;}
  header.prova img.logo-print { height: 70px !important; width: auto !important; }
  .top-cantos, .sidebar, .header, .menu-perfil { display: none !important; }
  .print-only { display: inline-block !important; }

  header.prova .header-line { display: flex; align-items: center; justify-content: space-between; }
  .titulo-edit { border: none !important; margin-bottom: 5px !important; font-size: 20px !important; color: #000 !important;} 
  .campo-inline, .campo, .campo-nome { border: 1px solid #000 !important; background: transparent !important; padding: 5px 10px !important;}
  .campo-inline input, .campo input, .campo-nome input { color: #000 !important;}

  .bloco { border: 1px solid #000 !important; padding: 10px !important; margin-top: 15px !important;}
  .bloco h3 { color: #000 !important; font-size: 14px !important; margin-bottom: 5px !important;}
  .bloco ol, .bloco ul { margin-bottom: 5px !important; font-size: 12px !important;}

  .questoes{ border: 0 !important; background: transparent !important; padding: 0 !important; margin: 15px 0 0 0 !important; page-break-before: auto !important;}
  
  /* Layout 2 Colunas Limpo no Print */
  #lista-questoes{ display: block !important; column-count: 2; column-gap: 8mm; column-fill: auto !important;}
  .questao{ padding: 8px !important; margin-bottom: 5px !important; break-inside: avoid-column !important; page-break-inside: avoid !important; border: none !important; box-shadow: none !important;}
  
  .questao-head { margin-bottom: 5px !important; border: none !important; padding: 0 !important;}
  .badge-num { border: 0 !important; background: transparent !important; color: #000 !important; font-size: 13px !important; padding: 0 !important;}
  .enunciado { border: none !important; background: transparent !important; padding: 0 !important; font-size: 12px !important; color: #000 !important; min-height: auto !important; margin: 5px 0 !important;}
  
  .alternativas .alt { margin: 4px 0 !important; gap: 5px !important;}
  .alternativas .alt .letra { border: 1px solid #000 !important; background: transparent !important; color: #000 !important; width: 20px !important; height: 20px !important; font-size: 11px !important;}
  .alternativas .alt .alt-texto { border: none !important; padding: 0 !important; font-size: 12px !important; min-height: auto !important; color: #000 !important;}
  .q-img { width: 100% !important; height: auto !important; max-height: 150px !important; border: none !important;}

  /* Gabarito compacto */
  .gabarito { border-top: 2px solid #000 !important; margin-top: 20px !important; padding-top: 15px !important;}
  .gabarito h3 { color: #000 !important;}
  .gabarito-grid { display: block !important; column-count: 4; column-gap: 5mm; }
  .gab-item { break-inside: avoid; border: none !important; padding: 2px !important; margin-bottom: 4px !important;}
  .bubble { width: 18px !important; height: 18px !important; border: 1px solid #000 !important; color: #000 !important; font-size: 10px !important;}

  /* Esconder UI */
  .top-acoes, .controles, .tag .tag-x, .img-tools, .img-remove, #btnSelecionarMaterias, .modal-materias, #appToast, .exit-modal, #modalIA { display: none !important; }
  .capelo-print{ display: block !important; position: fixed !important; left: 0; bottom: 0; transform: translate(10mm, -8mm); width: 14mm !important; height: auto !important; z-index: 99999; pointer-events: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}

/* Responsividade Mobile Editor */
@media (max-width: 768px) {
  .linha-info { grid-template-columns: 1fr; gap: 10px;}
  .questao-head { flex-direction: column; align-items: flex-start; }
  .controles { width: 100%; justify-content: flex-start; margin-top: 10px;}
  .top-acoes { flex-direction: column; }
  .btn { width: 100%; }
}
  </style>
</head>
<body data-form-id="<?= htmlspecialchars($id ?? '', ENT_QUOTES) ?>">

  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="../assets/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php"><i class="fas fa-home me-2"></i> Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../coordenador/painel.php"><i class="fas fa-user-tie me-2"></i> Painel Coordenador</a>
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
    <div class="top-cantos">
      <img class="esq" src="../assets/etec.png" alt="Logo esquerda">
      <img class="dir" src="../assets/avalia.png" alt="Logo direita">
    </div>

    <header class="prova">
      <div class="header-line">
        <img class="logo-print print-only" src="../assets/etec.png" alt="Etec">
        <input id="titulo" class="titulo-edit" type="text" value="<?= htmlspecialchars($formulario_titulo) ?>" placeholder="Título da Prova" autocomplete="off">
        <img class="logo-print print-only" src="../assets/avalia.png" alt="AVALIA+">
      </div>

      <div class="sub">
        <div class="campo-inline curso-bloco">
          <label>CURSO:</label>
          <input id="curso" type="text" value="<?= htmlspecialchars($curso_padrao) ?>" placeholder="Ex: Ensino Médio">
        </div>
      </div>

      <div class="linha-info">
        <div class="campo">
          <label for="turma">Turma:</label>
          <input id="turma" name="turma" type="text" placeholder="<?= htmlspecialchars($turma_padrao) ?>" disabled />
        </div>
        <div class="campo">
          <label for="data">Data:</label>
          <input id="data" name="data" type="text" placeholder="___/___/_____" disabled />
        </div>
        <div class="campo">
          <label for="sala">Sala:</label>
          <input id="sala" name="sala" type="text" placeholder="____________" disabled />
        </div>
      </div>

      <div class="linha-nome">
        <div class="campo-nome">
          <label for="aluno">Nome Completo do Aluno:</label>
          <input id="aluno" name="aluno" type="text" placeholder="Deixe em branco para o aluno preencher" disabled />
        </div>
      </div>
    </header>

    <div class="primeira-pagina">
       <section class="bloco" id="materias">
        <h3><i class="fas fa-tags"></i> Disciplinas Abordadas</h3>
        <div id="tags" class="tags"></div>
        <div style="margin-top:15px;">
          <button id="btnSelecionarMaterias" type="button" class="btn btn-ghost"><i class="fas fa-plus"></i> Adicionar disciplina</button>
        </div>
      </section>

      <section class="bloco" id="instrucoes" contenteditable="true" title="Clique para editar as instruções">
        <h3><i class="fas fa-info-circle"></i> Instruções Gerais (Editável)</h3>
        <ol>
          <li>Identificação: preencha seu nome completo na primeira folha de questões e no gabarito.</li>
          <li>Confira se a prova possui todas as páginas antes de iniciar.</li>
          <li>Leia cuidadosamente cada pergunta. Não será permitida revisão em caso de uso de corretivo ou rasuras no gabarito.</li>
          <li>Utilize <strong>caneta azul ou preta</strong> para marcar as respostas no gabarito.</li>
          <li>É proibido o uso de dispositivos eletrônicos durante a prova.</li>
          <li>Cada questão possui 4 alternativas, sendo apenas uma correta.</li>
          <li>Em caso de dúvida, levante a mão e aguarde o professor.</li>
        </ol>
      </section>
    </div>

    <section class="questoes" id="area-questoes">
      <div class="top-acoes">
        <button type="button" class="btn btn-add"  onclick="adicionarQuestao()"><i class="fas fa-plus"></i> Nova Questão</button>
        <button type="button" class="btn btn-add" style="background: linear-gradient(90deg, #6366f1, #3b82f6); border: none;" onclick="abrirModalIA()"><i class="fas fa-magic"></i> Gerar com IA</button> 
        <button type="button" class="btn btn-save" onclick="salvarAlteracoes()"><i class="fas fa-save"></i> Salvar</button>
        <button type="button" class="btn btn-ghost" onclick="imprimir()"><i class="fas fa-print"></i> Imprimir PDF</button>
        <button type="button" class="btn btn-ghost" onclick="window.location.href='gabarito.php?id=<?= urlencode($id ?? '') ?>'"><i class="fas fa-list-ol"></i> Gerar Gabarito</button>
        <button type="button" class="btn btn-ghost" onclick="voltarParaFormularios()"><i class="fas fa-arrow-left"></i> Voltar</button>
      </div>

      <div id="lista-questoes"></div>
    </section>

    <section class="gabarito" id="gabarito">
      <h3>GABARITO DO PROFESSOR</h3>
      <div class="gabarito-grid" id="gabaritoGrid"></div>
    </section>
  </div> <img class="capelo-print" src="../assets/capelo_azul.png" alt="Capelo">

  <div id="exitModal" class="exit-modal" role="dialog">
    <div class="modal-panel">
      <div class="modal-header"><h3 id="exitTitle" class="modal-title"><i class="fas fa-exclamation-triangle text-warning me-2"></i> Alterações Pendentes</h3></div>
      <div class="modal-body" id="exitDesc">Você possui edições que <strong>não foram salvas</strong>. Deseja salvar antes de sair?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" id="exitCancel">Cancelar</button>
        <button type="button" class="btn btn-remove" id="exitDiscard">Sair sem salvar</button>
        <button type="button" class="btn btn-save" id="exitSaveLeave"><i class="fas fa-save"></i> Salvar e sair</button>
      </div>
    </div>
  </div>

  <div class="modal-materias" id="matModal">
    <div class="modal-content">
      <div class="modal-header" style="padding:0; border:none; background:none;">
         <h3 style="margin:0; text-align:left;"><i class="fas fa-tags me-2"></i> Selecionar Matérias</h3>
      </div>
      <div id="matListaMaterias" style="margin-top: 20px; max-height: 200px; overflow-y: auto;"></div>
      
      <div style="background: #f8fafc; padding: 15px; border-radius: 12px; margin-top: 20px; border: 1px solid #e2e8f0;">
        <label style="font-weight:bold; font-size: 14px; margin-bottom: 8px; display:block; color:var(--azul);">Criar Nova Matéria</label>
        <div style="display:flex; gap:10px;">
          <input type="text" id="matNovoNome" placeholder="Nome da disciplina" style="flex:1; padding:10px; border-radius:8px; border:1px solid #cbd5e0; outline:none;">
          <button type="button" id="matAddBtn" class="btn btn-add"><i class="fas fa-plus"></i> Criar</button>
        </div>
        <div id="matAddMsg" style="margin-top:8px; font-size:13px; font-weight:bold;"></div>
      </div>

      <div class="footer" style="margin-top:20px; padding:0; border:none;">
        <button type="button" class="btn btn-ghost" id="matCancelar">Cancelar</button>
        <button type="button" class="btn btn-add" id="matAplicar"><i class="fas fa-check"></i> Aplicar Seleção</button>
      </div>
    </div>
  </div>

  <div id="modalIA" class="modal-ia" role="dialog">
    <div class="painel">
      <div class="mh">
        <h3><i class="fas fa-magic text-primary me-2"></i> Gerar Questões com IA</h3>
        <span class="ia-badge">GROQ LLaMA</span>
      </div>

      <div id="iaFormulario" class="mb">
        <div>
          <label for="iaTema">Tema ou Conteúdo da Questão</label>
          <textarea id="iaTema" rows="3" placeholder="Ex: Revolução Francesa, Fotossíntese, Equação de 2º grau..."></textarea>
        </div>
        <div class="row2">
          <div>
            <label for="iaQtd">Quantidade</label>
            <input type="number" id="iaQtd" value="3" min="1" max="10">
          </div>
          <div>
            <label for="iaDific">Dificuldade</label>
            <select id="iaDific">
              <option value="fácil">Fácil</option>
              <option value="médio" selected>Médio</option>
              <option value="difícil">Difícil</option>
            </select>
          </div>
        </div>
        <div>
          <label for="iaMateria">Matéria (Opcional)</label>
          <input type="text" id="iaMateria" placeholder="Ex: Biologia">
        </div>
      </div>

      <div id="iaProgresso" class="ia-prog">
        <div class="ia-spinner"></div>
        <p>Criando suas questões...</p>
        <small id="iaProgMsg">A IA está processando as informações.</small>
      </div>

      <div id="iaErro" class="ia-err"></div>

      <div class="mf">
        <button type="button" class="btn btn-ghost" id="iaBtnCancelar">Cancelar</button>
        <button type="button" class="btn btn-add" style="background: linear-gradient(90deg, #6366f1, #3b82f6); border:none;" id="iaBtnGerar">✨ Gerar Questões</button>
      </div>
    </div>
  </div>

  <div id="appToast" class="toast" aria-live="polite" aria-atomic="true">
    <div class="toast-icon"><i class="fas fa-check"></i></div>
    <div>
      <div class="toast-text" id="toastTitle">Salvo</div>
      <div class="toast-sub" id="toastSub"></div>
    </div>
  </div>


  <script>
    // Configurações e Globais
    const FORM_ID = document.body.dataset.formId || '0';
    const STORAGE_KEY = `prova_dados_${FORM_ID}`;
    const MATERIA_SALVA_DB = <?= json_encode($materia_salva, JSON_UNESCAPED_UNICODE) ?>;
    const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
    try { localStorage.removeItem('prova_dados'); } catch(e) {}
    window.SUPPRESS_TOAST = false;

    // Sidebar e Perfil (Comum a todas as páginas)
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

    // Impressão
    function imprimir(){
      try { window.SUPPRESS_TOAST = true; } catch(_) {}
      window.print();
      setTimeout(() => { try { window.SUPPRESS_TOAST = false; } catch(_) {} }, 2000);
    }
    window.addEventListener('beforeprint', () => { window.SUPPRESS_TOAST = true; });
    window.addEventListener('afterprint',  () => { window.SUPPRESS_TOAST = false; });

    // Toast Function
    function showToast(type = 'success', title = 'Salvo', sub = '', staySeconds = 2.2) {
      if (window.SUPPRESS_TOAST) return;
      const el = document.getElementById('appToast');
      if (!el) return;
      el.className = `toast show ${type}`;
      el.querySelector('.toast-icon').innerHTML = type === 'error' ? '<i class="fas fa-exclamation"></i>' : '<i class="fas fa-check"></i>';
      document.getElementById('toastTitle').textContent = title;
      document.getElementById('toastSub').textContent = sub;
      el.style.setProperty('--stay', `${staySeconds}s`);
      setTimeout(() => el.classList.remove('show'), (staySeconds * 1000) + 400);
    }

    // ==========================================
    // LÓGICA DO EDITOR (Questões, LocalStorage)
    // ==========================================
    const lista = document.getElementById('lista-questoes');
    const gabGrid = document.getElementById('gabaritoGrid');
    let lastSavedSnapshot = null;
    let allowSilentLeave = false;

    function coletarDadosDaTela() {
      return {
        titulo: document.getElementById('titulo').value,
        curso: document.getElementById('curso').value,
        turma: document.getElementById('turma').value,
        data: document.getElementById('data').value,
        sala: document.getElementById('sala').value,
        aluno: document.getElementById('aluno').value,
        instrucoes: document.getElementById('instrucoes').innerHTML,
        materias: Array.from(document.querySelectorAll('#tags .tag')).map(tag => tag.textContent.replace('×', '').trim() ),
        questoes: Array.from(document.querySelectorAll('.questao')).map(q => {
          const imgBox = q.querySelector('.img-box');
          const imgEl = q.querySelector('.q-img');
          const hasImg = imgBox && !imgBox.hasAttribute('hidden') && imgEl?.src;
          return {
            titulo: '', 
            enunciado: q.querySelector('.enunciado').value,
            alternativas: Array.from(q.querySelectorAll('.alt-texto')).map(alt => alt.value),
            imagem: hasImg ? (imgEl.dataset.url || imgEl.src) : null
          }
        })
      };
    }

    function salvarAlteracoesLocal() {
      const dados = coletarDadosDaTela();
      localStorage.setItem(STORAGE_KEY, JSON.stringify(dados));
      lastSavedSnapshot = JSON.stringify(dados);
    }

    function carregarDadosLocal() {
      const dados = localStorage.getItem(STORAGE_KEY);
      if (!dados) return;
      const obj = JSON.parse(dados);

      if (obj.titulo) document.getElementById('titulo').value = obj.titulo;
      if (obj.curso)  document.getElementById('curso').value  = obj.curso;
      if (obj.turma)  document.getElementById('turma').value  = obj.turma;
      if (obj.data)   document.getElementById('data').value   = obj.data;
      if (obj.sala)   document.getElementById('sala').value   = obj.sala;
      if (obj.aluno)  document.getElementById('aluno').value  = obj.aluno;
      if (obj.instrucoes) document.getElementById('instrucoes').innerHTML = obj.instrucoes;

      if (obj.materias && obj.materias.length > 0) {
        const tagsContainer = document.getElementById('tags');
        tagsContainer.innerHTML = '';
        obj.materias.forEach(materia => {
          if (materia.trim()) tagsContainer.appendChild(createTag(materia));
        });
      }

      if (obj.questoes && obj.questoes.length > 0) {
        lista.innerHTML = '';
        obj.questoes.forEach(questaoData => {
          const q = criarBlocoQuestao('', questaoData.enunciado || '', questaoData.alternativas || ['','','',''], questaoData.imagem || null);
          lista.appendChild(q);
        });
        renumerarQuestoes();
        construirGabarito();
        sincronizarGabarito();
      }
    }

    function createTag(label){
      const tag = document.createElement('span'); tag.className = 'tag'; tag.append(document.createTextNode(label));
      const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'tag-x'; btn.innerHTML = '<i class="fas fa-times"></i>';
      btn.addEventListener('click', () => tag.remove()); tag.appendChild(btn); return tag;
    }

    function autosizeTextarea(el, min=40){
      const apply = () => { el.style.height = 'auto'; el.style.height = Math.max(min, el.scrollHeight) + 'px'; };
      el.addEventListener('input', apply); setTimeout(apply, 0);
    }
    function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }
    function scrollAte(el){ el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }

    // BLÓCO DE QUESTÃO (Template Atualizado com Novo Design)
    function criarBlocoQuestao(titulo='', enunciado='', alternativas=['','','',''], imagemUrl=null){
      const el = document.createElement('div');
      el.className = 'questao';
      el.innerHTML = `
        <div class="questao-head">
          <span class="badge-num">Questão <span class="numero">1</span></span>
          <div class="controles">
            <button type="button" class="btn btn-ghost" title="Adicionar abaixo" onclick="adicionarQuestaoDepois(this)"><i class="fas fa-plus"></i></button>
            <button type="button" class="btn btn-remove" title="Excluir" onclick="removerQuestao(this)"><i class="fas fa-trash-alt"></i></button>
          </div>
        </div>
        
        <textarea class="enunciado" rows="2" placeholder="Digite o enunciado da questão aqui...">${escapeHtml(enunciado)}</textarea>
        
        <div class="img-tools">
          <button type="button" class="btn btn-ghost btn-clip" onclick="this.nextElementSibling.click()"><i class="fas fa-image"></i> Anexar Imagem</button>
          <input class="img-input" type="file" accept="image/*" hidden>
        </div>
        
        <div class="img-box" hidden>
          <img class="q-img" alt="Imagem">
          <button type="button" class="btn btn-remove img-remove" onclick="removerImagem(this)"><i class="fas fa-times"></i> Remover</button>
        </div>

        <div class="alternativas">
          ${['A','B','C','D'].map((L,i)=>`
            <div class="alt">
              <span class="letra" role="button" tabindex="0">${L}</span>
              <input type="radio" class="alt-radio" name="tmpName" value="${L}">
              <textarea class="alt-texto" rows="1" placeholder="Opção ${L}">${escapeHtml(alternativas[i]||'')}</textarea>
            </div>
          `).join('')}
        </div>
      `;

      const txt = el.querySelector('.enunciado'); if (txt) autosizeTextarea(txt, 60);
      el.querySelectorAll('.alt-texto').forEach(t => autosizeTextarea(t, 44));

      // Imagem Preview Logic
      const input = el.querySelector('.img-input'), box = el.querySelector('.img-box'), img = el.querySelector('.q-img');
      async function setPreview(fileOrUrl){
        box.hidden = false;
        if (typeof fileOrUrl === 'string') { img.src = fileOrUrl; img.dataset.url = fileOrUrl; return; }
        img.src = URL.createObjectURL(fileOrUrl); img.removeAttribute('data-url');
        try {
          const fd = new FormData(); fd.append('arquivo', fileOrUrl);
          const r = await fetch('upload_imagem.php', { method: 'POST', body: fd });
          const j = await r.json().catch(()=>({}));
          if (j && j.ok && j.url) img.dataset.url = j.url;
        } catch(e) {} finally { try { salvarAlteracoesLocal?.(); } catch(_) {} }
      }
      input.addEventListener('change', () => { const f = input.files?.[0]; if (f) setPreview(f); });
      if (imagemUrl) { box.hidden = false; img.src = imagemUrl; img.dataset.url = imagemUrl; }
      return el;
    }

    // Ações das Questões
    window.removerImagem = function(btn){ const box = btn.closest('.img-box'); if(box){ box.querySelector('.q-img').src=''; box.previousElementSibling.querySelector('.img-input').value=''; box.hidden=true; } salvarAlteracoesLocal(); }
    window.adicionarQuestao = function(){ const q=criarBlocoQuestao(); lista.appendChild(q); updateAfterDOM(q); }
    window.adicionarQuestaoDepois = function(btn){ const a=btn.closest('.questao'), q=criarBlocoQuestao(); a.nextSibling ? lista.insertBefore(q, a.nextSibling) : lista.appendChild(q); updateAfterDOM(q); }
    window.removerQuestao = function(btn){ btn.closest('.questao')?.remove(); updateAfterDOM(); }
    
    function updateAfterDOM(scrollEl = null){
      renumerarQuestoes(); construirGabarito(); sincronizarGabarito();
      if(scrollEl) scrollAte(scrollEl);
    }

    function renumerarQuestoes(){
      [...lista.querySelectorAll('.questao')].forEach((q,i)=>{
        q.querySelector('.numero').textContent = i+1;
        q.querySelectorAll('.alt-radio').forEach(r => r.name = 'q'+(i+1));
      });
    }

    // Gabarito
    function construirGabarito(){
      gabGrid.innerHTML=''; const total = lista.querySelectorAll('.questao').length;
      for(let i=1; i<=total; i++){
        const item = document.createElement('div'); item.className='gab-item'; item.setAttribute('data-q','q'+i);
        item.innerHTML = `<span class="gab-num">${i}</span><div class="gab-bubbles">${['A','B','C','D'].map(L=>`<div class="bubble" data-alt="${L}">${L}</div>`).join('')}</div>`;
        gabGrid.appendChild(item);
      }
    }

    function sincronizarGabarito(){
      [...gabGrid.querySelectorAll('.gab-item')].forEach(item=>{
        item.querySelectorAll('.bubble').forEach(b=>b.classList.remove('sel'));
        const marcado = lista.querySelector(`.alt-radio[name="${item.getAttribute('data-q')}"]:checked`);
        if(marcado) item.querySelector(`.bubble[data-alt="${marcado.value}"]`)?.classList.add('sel');
      });
      lista.querySelectorAll('.questao').forEach((q,i)=>{
        const marcado = q.querySelector(`.alt-radio[name="q${i+1}"]:checked`);
        q.querySelectorAll('.alt').forEach(a=>a.classList.remove('sel'));
        if(marcado) marcado.closest('.alt')?.classList.add('sel');
      });
    }

    // Clique nas letras para marcar
    document.addEventListener('click', e => {
      const letraEl = e.target.closest('.letra');
      if(!letraEl) return;
      const radio = letraEl.closest('.alt')?.querySelector('.alt-radio');
      if(radio){ radio.checked=true; radio.dispatchEvent(new Event('change',{ bubbles:true })); }
    });
    document.addEventListener('change', e => { if(e.target.classList.contains('alt-radio')){ sincronizarGabarito(); salvarGabaritoServidor().catch(()=>{}); } });

    // Largura auto do Input Curso
    const cursoInput=document.getElementById('curso');
    if(cursoInput){
      const ajustar = () => { const s=document.createElement('span'); s.style.cssText=`position:fixed;visibility:hidden;font:${getComputedStyle(cursoInput).font};`; s.textContent=cursoInput.value||''; document.body.appendChild(s); cursoInput.style.width=Math.max(120, s.offsetWidth+24)+'px'; s.remove(); };
      ajustar(); cursoInput.addEventListener('input', ajustar);
    }

    // ==========================================
    // INTEGRAÇÃO COM SERVIDOR (Salvar Dados)
    // ==========================================
    function coletarGabaritoDaTela(){
      const out={};
      [...document.querySelectorAll('.questao')].forEach((q,i)=>{ const m=q.querySelector(`.alt-radio[name="q${i+1}"]:checked`); out[i+1]=m?String(m.value).toUpperCase():null; });
      return out;
    }

    async function salvarQuestoesServidor(){
      const questoes = [];
      document.querySelectorAll('.questao').forEach((q,i)=>{
        const imgBox=q.querySelector('.img-box'), imgEl=q.querySelector('.q-img');
        questoes.push({
          numero: i+1, titulo: '', 
          enunciado: (q.querySelector('.enunciado')?.value||'').trim(),
          alternativas: Array.from(q.querySelectorAll('.alt-texto')).slice(0,4).map(el=>(el.value||'').trim()),
          correta: q.querySelector(`.alt-radio[name="q${i+1}"]:checked`)?.value.toUpperCase() || null,
          imagem: (imgBox && !imgBox.hasAttribute('hidden') && imgEl?.src) ? (imgEl.dataset.url || imgEl.src) : null
        });
      });
      const r = await fetch('salvar_questoes.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ formulario_id:Number(FORM_ID), questoes, csrf_token: CSRF_TOKEN }) });
      const d = await r.json().catch(()=>({})); if(!r.ok || d.ok===false) throw new Error(d.message);
    }

    async function salvarGabaritoServidor(){
      const r = await fetch('salvar_gabarito.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ formulario_id:Number(FORM_ID), gabarito: coletarGabaritoDaTela(), csrf_token: CSRF_TOKEN }) });
      const d = await r.json().catch(()=>({})); if(!r.ok || d.ok===false) throw new Error(d.message);
    }

    async function salvarCabecalhoServidor(){
      const materia = Array.from(document.querySelectorAll('#tags .tag')).map(t=>t.textContent.replace('×','').trim()).filter(Boolean)[0] || '';
      const r = await fetch('salvar_cabecalho.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ formulario_id:Number(FORM_ID), titulo:document.getElementById('titulo').value||'', materia, csrf_token: CSRF_TOKEN }) });
      const d = await r.json().catch(()=>({})); if(!r.ok || d.ok===false) throw new Error(d.message);
    }

    async function carregarGabaritoServidor(){
      try{
        const r=await fetch(`gabarito_json.php?id=${encodeURIComponent(FORM_ID)}`);
        if(!r.ok) return; const gab=await r.json();
        Object.keys(gab).forEach(k=>{ const rad=document.querySelector(`.alt-radio[name="q${k}"][value="${gab[k]}"]`); if(rad) rad.checked=true; });
        sincronizarGabarito();
      }catch(e){}
    }

    window.salvarAlteracoes = async function () {
      const btn = document.querySelector('.btn-save'); const original = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...'; btn.disabled = true;
      try {
        const currentSnapshot = JSON.stringify(coletarDadosDaTela());
        const tinhaMudanca = (lastSavedSnapshot === null) || (currentSnapshot !== lastSavedSnapshot);
        salvarAlteracoesLocal(); await salvarCabecalhoServidor(); await salvarQuestoesServidor(); await salvarGabaritoServidor();
        if (tinhaMudanca) showToast('success', 'Prova salva!', 'Alterações gravadas no sistema.');
      } catch (e) {
        showToast('error', 'Falha ao salvar', e.message || 'Verifique sua conexão.');
      } finally { btn.innerHTML = original; btn.disabled = false; }
    };

    // ==========================================
    // CONTROLES DE SAÍDA E INICIALIZAÇÃO
    // ==========================================
    const exitModal=document.getElementById('exitModal');
    window.voltarParaFormularios = function(){
      const cur=JSON.stringify(coletarDadosDaTela()); if(lastSavedSnapshot===null) lastSavedSnapshot=cur;
      if(cur!==lastSavedSnapshot){ exitModal.classList.add('is-open'); return; }
      allowSilentLeave=true; window.location.href='formularios.php';
    }
    document.getElementById('exitDiscard')?.addEventListener('click', ()=>{ allowSilentLeave=true; window.location.href='formularios.php'; });
    document.getElementById('exitSaveLeave')?.addEventListener('click', async ()=>{ await salvarAlteracoes(); allowSilentLeave=true; window.location.href='formularios.php'; });
    document.getElementById('exitCancel')?.addEventListener('click', ()=> exitModal.classList.remove('is-open'));

    window.addEventListener('beforeunload', e => {
      const cur=JSON.stringify(coletarDadosDaTela()); if(lastSavedSnapshot===null) lastSavedSnapshot=cur;
      if(!allowSilentLeave && cur!==lastSavedSnapshot){ e.preventDefault(); e.returnValue=''; }
    });

    window.addEventListener('DOMContentLoaded', () => {
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.get('from') === 'create') {
        localStorage.removeItem(STORAGE_KEY);
        urlParams.delete('from');
        const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
        window.history.replaceState({}, '', newUrl);
      }

      carregarDadosLocal();
      if (lista.children.length === 0) { adicionarQuestao(); adicionarQuestao(); }
      setTimeout(() => carregarGabaritoServidor(), 300);
      if (MATERIA_SALVA_DB && !document.querySelectorAll('#tags .tag').length) { document.getElementById('tags').appendChild(createTag(MATERIA_SALVA_DB.trim())); }
      
      const obs = new MutationObserver(()=>{ renumerarQuestoes(); construirGabarito(); sincronizarGabarito(); });
      obs.observe(lista, { childList:true });
      setInterval(()=>{ if(document.querySelector('.questao')) salvarAlteracoesLocal(); }, 30000);
    });

    // ==========================================
    // MODAL DE MATÉRIAS
    // ==========================================
    (function(){
      const modal = document.getElementById('matModal'), listaDiv = document.getElementById('matListaMaterias');
      let selecionadas = [];
      
      document.getElementById('btnSelecionarMaterias')?.addEventListener('click', () => {
        selecionadas = Array.from(document.querySelectorAll('#tags .tag')).map(t => t.textContent.replace('×','').trim());
        modal.style.display='flex'; carregarMat(); document.getElementById('matAddMsg').textContent='';
      });
      document.getElementById('matCancelar')?.addEventListener('click', () => modal.style.display='none');
      
      document.getElementById('matAplicar')?.addEventListener('click', () => {
        const box = document.getElementById('tags'); box.innerHTML='';
        selecionadas.forEach(m => box.appendChild(createTag(m)));
        modal.style.display='none'; salvarAlteracoesLocal();
      });

      async function carregarMat(){
        listaDiv.innerHTML='<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Buscando...</div>';
        try{
          const r=await fetch('coordenador/get_materias.php',{cache:'no-store'}); const arr=await r.json();
          const nomes=(arr||[]).map(x=>typeof x==='string'?x:x?.materia||x?.nome).filter(Boolean);
          listaDiv.innerHTML='';
          nomes.forEach(n=>{
            const d=document.createElement('div'); d.className='materia-btn'+(selecionadas.includes(n)?' ativo':''); d.textContent=n;
            d.onclick=()=>{ d.classList.toggle('ativo'); d.classList.contains('ativo') ? selecionadas.push(n) : selecionadas=selecionadas.filter(x=>x!==n); };
            listaDiv.appendChild(d);
          });
        }catch(e){ listaDiv.innerHTML='Erro ao carregar matérias.'; }
      }

      document.getElementById('matAddBtn')?.addEventListener('click', async ()=>{
        const inp=document.getElementById('matNovoNome'), msg=document.getElementById('matAddMsg'), btn=document.getElementById('matAddBtn');
        const nome=inp.value.trim(); if(!nome){ msg.innerHTML='<span class="text-danger">Informe um nome.</span>'; return; }
        btn.disabled=true;
        try{
          const fd=new FormData(); fd.append('materia', nome);
          const r=await fetch('coordenador/add_materia.php',{method:'POST',body:fd}); const j=await r.json();
          if(j?.ok){ msg.innerHTML='<span class="text-success">Adicionada!</span>'; if(!selecionadas.includes(nome)) selecionadas.push(nome); inp.value=''; carregarMat(); }
          else msg.innerHTML='<span class="text-danger">Erro ao adicionar.</span>';
        }catch(e){} finally { btn.disabled=false; }
      });
    })();

    // ==========================================
    // IA GROQ MODAL (Mantido Lógica Original)
    // ==========================================
    (function () {
      const modal = document.getElementById('modalIA'), form = document.getElementById('iaFormulario'), prog = document.getElementById('iaProgresso'), errBox = document.getElementById('iaErro');
      window.abrirModalIA = () => { errBox.classList.remove('vis'); prog.classList.remove('vis'); form.style.display=''; modal.classList.add('is-open'); document.getElementById('iaTema').focus(); };
      const fechar = () => modal.classList.remove('is-open');
      document.getElementById('iaBtnCancelar')?.addEventListener('click', fechar);

      document.getElementById('iaBtnGerar')?.addEventListener('click', async function() {
        const tema = document.getElementById('iaTema').value.trim(), mat = document.getElementById('iaMateria').value.trim();
        const qtd = Math.min(10, Math.max(1, parseInt(document.getElementById('iaQtd').value)||3)), dif = document.getElementById('iaDific').value;
        if(!tema){ errBox.textContent='Informe o tema!'; errBox.classList.add('vis'); return; }
        
        form.style.display='none'; errBox.classList.remove('vis'); prog.classList.add('vis'); this.disabled=true;
        const prompt = `Você é um professor. Crie ${qtd} questão(ões) de múltipla escolha. Tema: ${tema}. ${mat?`Matéria: ${mat}`:''} Dificuldade: ${dif}. 4 Alternativas (A,B,C,D). Retorne APENAS JSON válido no formato: [{"enunciado":"...","alternativas":["...","...","...","..."],"correta":"A"}]`;
        
        try {
          const r = await fetch('proxy_groq.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({prompt, temperature:0.7, max_tokens:4096}) });
          const j = await r.json(); if(!r.ok) throw new Error(j?.message || j?.error?.message || 'Erro HTTP');
          
          const match = (j.choices?.[0]?.message?.content||'').match(/\[[\s\S]*\]/);
          if(!match) throw new Error('Retorno inválido da IA.');
          const qs = JSON.parse(match[0]);
          
          qs.forEach(q => {
            const alts = (q.alternativas||[]).slice(0,4); while(alts.length<4) alts.push('');
            const bloco = criarBlocoQuestao('', q.enunciado||'', alts);
            bloco.dataset.gabaritoIa = String(q.correta||'').toUpperCase().trim();
            lista.appendChild(bloco);
          });
          
          renumerarQuestoes(); construirGabarito();
          lista.querySelectorAll('.questao').forEach(b=>{
            const letC = b.dataset.gabaritoIa;
            if(letC){ const r = b.querySelector(`.alt-radio[value="${letC}"]`); if(r) r.checked=true; delete b.dataset.gabaritoIa; }
          });
          sincronizarGabarito(); salvarAlteracoesLocal(); fechar();
          showToast('success', `${qs.length} questões criadas!`, 'Verifique e ajuste se necessário.');
        } catch(e) { errBox.textContent=e.message; errBox.classList.add('vis'); prog.classList.remove('vis'); form.style.display=''; } 
        finally { this.disabled=false; }
      });
    })();

  </script>

  <script>
    function updateFavicon() {
      const f = document.getElementById("favicon");
      f.href = window.matchMedia("(prefers-color-scheme: dark)").matches ? "../assets/logo_navegador_branco.png" : "../assets/logo_navegador.png";
    }
    updateFavicon(); window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
  </script>
<script src="../js/calendario-sidebar.js"></script>
</body>
</html>