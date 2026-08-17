<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/config.php'; // define $pdo, UPLOAD_PERFIS_DIR, UPLOAD_PERFIS_URL

// 0) Exige login
if (empty($_SESSION['usuario_id'])) {
  header('Location: /login.php');
  exit;
}

$userId = (int) $_SESSION['usuario_id'];
$msg    = '';
$erro   = '';

// 1) Lê dados do usuário
$stmt = $pdo->prepare('SELECT id, nome, email, escola, cargo, materias, senha_hash, foto
                         FROM usuarios
                        WHERE id = :id
                        LIMIT 1');
$stmt->execute([':id' => $userId]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$usuario) {
  $erro = 'Usuário não encontrado.';
}

// Helpers p/ exibição (antes de POST para carregar a tela)
$nomeVal   = htmlspecialchars($usuario['nome']   ?? '', ENT_QUOTES, 'UTF-8');
$emailVal  = htmlspecialchars($usuario['email']  ?? '', ENT_QUOTES, 'UTF-8');
$escolaVal = htmlspecialchars($usuario['escola'] ?? '', ENT_QUOTES, 'UTF-8');
$cargoVal  = htmlspecialchars($_SESSION['cargo'] ?? ($usuario['cargo'] ?? ''), ENT_QUOTES, 'UTF-8');
$primeiro  = htmlspecialchars(explode(' ', $usuario['nome'] ?? 'Usuário')[0], ENT_QUOTES, 'UTF-8');

$fotoRel = $usuario['foto'] ?? null;                 // ex.: "/uploads/perfis/123-abc.jpg" ou null
$fotoUrl = foto_public_url($fotoRel);                // normaliza para URL pública

// 2) Se POST, processa upload e atualiza
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($erro)) {
  if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
      $erro = 'Sessão expirada ou requisição inválida. Recarregue a página e tente novamente.';
  } else {
    $nome   = trim($_POST['nome']   ?? '');
    $escola = trim($_POST['escola'] ?? '');
    $email  = trim($_POST['email']  ?? '');

  $senhaAtual    = $_POST['senha_atual']    ?? '';
  $novaSenha     = $_POST['nova_senha']     ?? '';
  $confirmaSenha = $_POST['confirma_senha'] ?? '';
  
  // NOVO: Verificar se usuário quer remover a foto
  $removerFoto = isset($_POST['remover_foto']) && $_POST['remover_foto'] === '1';

  if ($nome === '' || $email === '') {
    $erro = 'Nome e e-mail são obrigatórios.';
  }

  // 2.1 Upload da foto (ANTES do UPDATE)
  $novoCaminhoRel = null;
  if (!$erro && !$removerFoto && isset($_FILES['foto']) && is_array($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['foto'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
      $erro = 'Falha no upload da foto (código ' . (int)$file['error'] . ').';
    } else {
      // Tamanho máx. 2 MB
      $max = 2 * 1024 * 1024;
      if ($file['size'] > $max) {
        $erro = 'A foto deve ter no máximo 2 MB.';
      }

      // Validar MIME real
      if (!$erro) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']) ?: '';
        $permitidos = [
          'image/jpeg' => 'jpg',
          'image/png'  => 'png',
          'image/webp' => 'webp'
        ];
        if (!isset($permitidos[$mime])) {
          $erro = 'Formato inválido. Use JPG, PNG ou WebP.';
        } else {
          $ext = $permitidos[$mime];
        }
      }

      // Gerar nome seguro e mover
      if (!$erro) {
        if (!is_dir(UPLOAD_PERFIS_DIR)) {
          @mkdir(UPLOAD_PERFIS_DIR, 0775, true);
        }

        $uniq    = bin2hex(random_bytes(4));
        $nomeArq = $userId . '-' . time() . '-' . $uniq . '.' . $ext;

        $destinoFisico = UPLOAD_PERFIS_DIR . DIRECTORY_SEPARATOR . $nomeArq;
        $destinoUrlDB  = rtrim(UPLOAD_PERFIS_URL, '/').'/'.$nomeArq;

        if (!move_uploaded_file($file['tmp_name'], $destinoFisico)) {
          $erro = 'Não foi possível salvar a foto.';
        } else {
          $novoCaminhoRel = $destinoUrlDB;
        }
      }
    }
  }

  // 2.2 Valida senha (se o usuário tentou trocar)
  $atualizarSenha = false;
  $novoHash = null;
  if (!$erro && ($senhaAtual !== '' || $novaSenha !== '' || $confirmaSenha !== '')) {
    if ($senhaAtual === '' || $novaSenha === '' || $confirmaSenha === '') {
      $erro = 'Para alterar a senha, preencha os três campos.';
    } elseif (!password_verify($senhaAtual, $usuario['senha_hash'])) {
      $erro = 'Senha atual incorreta.';
    } elseif ($novaSenha !== $confirmaSenha) {
      $erro = 'A confirmação não confere.';
    } elseif (strlen($novaSenha) < 6) {
      $erro = 'A nova senha deve ter pelo menos 6 caracteres.';
    } else {
      $atualizarSenha = true;
      $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
    }
  }

  // 2.3 Monta SQL e parâmetros
  if (!$erro) {
    $paramsBase = [
      ':nome'   => $nome,
      ':email'  => $email,
      ':escola' => $escola,
      ':id'     => $userId,
    ];

    $atualizarFoto = $novoCaminhoRel || $removerFoto;
    
    if ($atualizarSenha) {
      $sql = 'UPDATE usuarios
                 SET nome=:nome, email=:email, escola=:escola, senha_hash=:senha_hash'
           . ($atualizarFoto ? ', foto=:foto' : '')
           . ' WHERE id=:id';
      $params = $paramsBase + [ ':senha_hash' => $novoHash ];
    } else {
      $sql = 'UPDATE usuarios
                 SET nome=:nome, email=:email, escola=:escola'
           . ($atualizarFoto ? ', foto=:foto' : '')
           . ' WHERE id=:id';
      $params = $paramsBase;
    }

    if ($atualizarFoto) {
      $params[':foto'] = $removerFoto ? null : $novoCaminhoRel;
    }

    try {
      $upd = $pdo->prepare($sql);
      $ok  = $upd->execute($params);
    } catch (PDOException $e) {
      $ok  = false;
      $erro = 'Erro no banco ao atualizar.';
    }

    if ($ok) {
      // Se subiu nova foto ou removeu, apaga a antiga (se existir e for da pasta)
      if (($novoCaminhoRel || $removerFoto) && !empty($usuario['foto'])) {
        $antRel = $usuario['foto'];
        $baseUrl = rtrim(UPLOAD_PERFIS_URL, '/');
        if (strpos($antRel, $baseUrl) === 0) {
          $antFis = rtrim(UPLOAD_PERFIS_DIR, '/\\') . DIRECTORY_SEPARATOR . basename($antRel);
          @unlink($antFis);
        }
      }
      
      if ($novoCaminhoRel) {
        $fotoRel = $novoCaminhoRel;
      } elseif ($removerFoto) {
        $fotoRel = null;
      }

      // Atualiza sessão e redireciona
      $_SESSION['nome']  = $nome;
      $_SESSION['email'] = $email;
      $_SESSION['foto'] = $fotoRel;

      header('Location: inicio.php');
      exit;
    } else {
      if (!$erro) $erro = 'Falha ao atualizar o perfil.';
    }
  }

  // Atualiza variáveis para re-render se houve erro
  $nomeVal  = htmlspecialchars($nome,  ENT_QUOTES, 'UTF-8');
  $emailVal = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
  $escolaVal= htmlspecialchars($escola,ENT_QUOTES, 'UTF-8');
  if ($novoCaminhoRel) {
    $fotoRel = $novoCaminhoRel;
    $fotoUrl = $novoCaminhoRel;
  } elseif ($removerFoto) {
    $fotoRel = null;
    $fotoUrl = foto_public_url(null);
  }
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Perfil - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Questrial', sans-serif; }
    html, body { height: 100%; width: 100%; overflow-x: hidden; background-color: #f8f9fb; }
    
    .container { display: flex; height: 100vh; }
    
    /* Animações Base */
    @keyframes fadeInLeft {
      from { opacity: 0; transform: translateX(-30px); }
      to { opacity: 1; transform: translateX(0); }
    }
    @keyframes fadeInRight {
      from { opacity: 0; transform: translateX(30px); }
      to { opacity: 1; transform: translateX(0); }
    }
    @keyframes scaleUp {
      from { opacity: 0; transform: translate(-50%, -45%) scale(0.95); }
      to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
    }

    /* ESQUERDA - Formulário */
    .left {
      flex: 1.2; display: flex; flex-direction: column; justify-content: center; align-items: center;
      padding: 40px; background: #fff; position: relative;
      animation: fadeInLeft 0.6s ease forwards;
    }
    
    .voltar-link { 
      position: absolute; top: 40px; left: 40px; color: #12337b; text-decoration: none; 
      font-size: 18px; display: flex; align-items: center; gap: 8px; z-index: 10;
      transition: all 0.2s ease; font-weight: bold;
    }
    .voltar-link:hover { color: #0a2152; transform: translateX(-5px); }
    
    .flash { position: absolute; top: 20px; right: 40px; padding: 12px 20px; border-radius: 8px; font-size: 14px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); z-index: 20;}
    .flash.ok { background: #ecfff1; color: #127a3a; border: 1px solid #b8f0cc; }
    .flash.err{ background: #fff2f2; color: #9b1c1c; border: 1px solid #f3c0c0; }
    
    /* Área da foto de perfil */
    .profile-pic-container { position: relative; margin-bottom: 30px; cursor: pointer; }
    .profile-pic { 
      width: 140px; height: 140px; border-radius: 50%; 
      display: flex; align-items: center; justify-content: center;
      box-shadow: 0 8px 20px rgba(18, 51, 123, 0.2); overflow: hidden; background: #12337b;
      border: 4px solid #fff; transition: transform 0.3s;
    }
    .profile-pic-container:hover .profile-pic { transform: scale(1.05); }
    .profile-pic img { width: 100%; height: 100%; object-fit: cover; }
    .profile-pic-overlay {
      position: absolute; top: 0; left: 0; width: 100%; height: 100%; border-radius: 50%;
      background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center;
      color: white; opacity: 0; transition: opacity 0.3s; font-size: 24px;
    }
    .profile-pic-container:hover .profile-pic-overlay { opacity: 1; }
    
    /* Menu de opções da foto */
    .photo-menu {
      position: absolute; top: 110%; left: 50%; transform: translateX(-50%);
      background: white; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);
      width: 210px; z-index: 100; display: none; overflow: hidden;
      border: 1px solid #eef0f5;
    }
    .photo-menu.show { display: block; animation: scaleUp 0.2s ease-out; transform: translateX(-50%) translateY(0); }
    .photo-menu::before {
      content: ''; position: absolute; top: -8px; left: 50%; transform: translateX(-50%);
      border-left: 8px solid transparent; border-right: 8px solid transparent; border-bottom: 8px solid white;
    }
    .photo-menu-item { padding: 14px 16px; display: flex; align-items: center; gap: 12px; cursor: pointer; transition: background 0.2s; font-size: 15px;}
    .photo-menu-item:hover { background: #f8f9fb; }
    .photo-menu-item i { width: 20px; text-align: center; color: #12337b; }
    .photo-menu-item.danger i, .photo-menu-item.danger span { color: #dc2626; }
    
    /* Formulário */
    form { width: 100%; max-width: 400px; }
    .input-container { margin-bottom: 25px; position: relative;}
    .label { font-size: 14px; color: #6b7280; margin-bottom: 8px; display: block; font-weight: bold;}
    
    .input_perfil { 
      width: 100%; padding: 12px 10px; border: none; border-bottom: 2px solid #ccd5e0; 
      background: transparent; outline: none; font-size: 18px; color: #12337b; 
      transition: all 0.3s ease; border-radius: 6px 6px 0 0;
    }
    .input_perfil:focus {
      border-bottom-color: #12337b; background-color: #f8faff; transform: translateY(-2px);
    }
    
    .botoes { display: flex; gap: 15px; margin-top: 20px; }
    .btn { 
      flex: 1; height: 48px; font-size: 16px; font-weight: bold; background: transparent; 
      color: #12337b; border: 2px solid #12337b; border-radius: 25px; cursor: pointer; 
      transition: all 0.3s;
    }
    .btn:hover { background: #12337b; color: #fff; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(18,51,123,0.2); }
    
    /* DIREITA - Banner */
    .right { 
      flex: 0.8; background-image: url('../assets/fundo_login.png'); background-repeat: no-repeat; 
      background-position: center; background-size: cover; display: flex; flex-direction: column; 
      justify-content: center; align-items: flex-start; color: #fff; padding: 60px; position: relative;
      animation: fadeInRight 0.6s ease forwards; box-shadow: -10px 0 30px rgba(0,0,0,0.1);
    }
    .right .capelo { position: absolute; top: 40px; right: 40px; width: 100px; opacity: 0.9;}
    .right h1 { font-size: 70px; line-height: 1.1; font-weight: normal; margin-bottom: 10px; text-shadow: 2px 2px 10px rgba(0,0,0,0.3);}
    .right h1:last-child { font-weight: bold; }

    /* Modals Globais */
    .overlay { 
      position: fixed; inset: 0; background: rgba(0,0,0,0.4); backdrop-filter: blur(5px); 
      display: none; z-index: 120; opacity: 0; transition: opacity 0.3s;
    }
    .overlay.show{ display: block; opacity: 1; }
    
    /* Modal de Senha */
    .modal-senha { 
      position: fixed; top: 50%; left: 50%; transform: translate(-50%, -45%) scale(0.95); width: 100%; max-width: 420px; 
      background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 15px 40px rgba(0,0,0,0.2); 
      display: none; flex-direction: column; z-index: 130; opacity: 0; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .modal-senha.show { display: flex; opacity: 1; transform: translate(-50%, -50%) scale(1); }
    .modal-senha h2 { text-align: center; margin-bottom: 30px; color: #12337b; font-size: 24px; font-weight: bold;}
    .modal-senha .senha-container { margin-bottom: 20px; position: relative; }
    .modal-senha .toggle-olho { position: absolute; right: 10px; bottom: 12px; color: #6b7280; cursor: pointer; font-size: 18px; transition: 0.2s;}
    .modal-senha .toggle-olho:hover { color: #12337b; }
    .modal-senha .close-btn { position: absolute; top: 15px; right: 20px; font-size: 28px; color: #999; cursor: pointer; transition: 0.2s;}
    .modal-senha .close-btn:hover { color: #dc2626; transform: scale(1.1);}
    .modal-senha .salvar-btn { margin-top: 20px; }
    
    /* Modal Confirmação (Remover Foto) */
    .custom-confirm-modal {
      position: fixed; top: 50%; left: 50%; transform: translate(-50%, -45%) scale(0.95); width: 100%; max-width: 360px;
      background: #fff; color: #333; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.2);
      z-index: 130; padding: 40px 30px; display: none; flex-direction: column; align-items: center;
      opacity: 0; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .custom-confirm-modal.show { display: flex; opacity: 1; transform: translate(-50%, -50%) scale(1); }
    .custom-confirm-modal h2 { color: #12337b; font-size: 22px; text-align: center; margin-bottom: 15px; font-weight: bold;}
    .custom-confirm-modal p { color: #666; font-size: 16px; text-align: center; margin-bottom: 30px; line-height: 1.5;}
    .botoes-confirm { display: flex; gap: 15px; justify-content: center; width: 100%;}
    .custom-confirm-modal .btn { flex: 1; }
    
    .confirm-btn { background: #dc2626; color: #fff; border-color: #dc2626; }
    .confirm-btn:hover { background: #b91c1c; border-color: #b91c1c; color: #fff;}
    .cancel-btn { background: #f3f4f6; color: #4b5563; border-color: #d1d5db; }
    .cancel-btn:hover { background: #e5e7eb; color: #374151; box-shadow: none; transform: none;}

    /* RESPONSIVIDADE (MOBILE) */
    @media (max-width: 768px) {
      .container { flex-direction: column-reverse; height: auto; min-height: 100vh; }
      
      .left { padding: 40px 20px; justify-content: flex-start; }
      .voltar-link { position: relative; top: 0; left: 0; margin-bottom: 30px; align-self: flex-start; }
      .flash { position: relative; top: 0; right: 0; width: 100%; margin-bottom: 20px; text-align: center;}
      
      .right { flex: none; height: 30vh; min-height: 250px; padding: 30px; align-items: center; text-align: center; }
      .right .capelo { display: none; } /* Oculta capelo no mobile para poupar espaço */
      .right h1 { font-size: 45px; padding: 0;}
    }
  </style>
</head>
<body>

<div class="container">

  <div class="left">
    <a href="inicio.php" class="voltar-link"><i class="fas fa-arrow-left"></i> Voltar ao Painel</a>

    <?php if ($msg): ?>
      <script>
        Swal.fire({
          toast: true, position: 'top-end', showConfirmButton: false, timer: 3000,
          icon: 'success', title: '<?= htmlspecialchars($msg) ?>'
        });
      </script>
    <?php endif; ?>
    <?php if ($erro): ?>
      <script>
        Swal.fire({
          toast: true, position: 'top-end', showConfirmButton: false, timer: 4000,
          icon: 'error', title: '<?= htmlspecialchars($erro) ?>'
        });
      </script>
    <?php endif; ?>

    <div class="profile-pic-container" id="profilePicContainer">
      <div class="profile-pic">
        <img src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Perfil" id="profileImage">
        <div class="profile-pic-overlay">
          <i class="fas fa-camera"></i>
        </div>
      </div>
      
      <div class="photo-menu" id="photoMenu">
        <div class="photo-menu-item" id="chooseFromGallery">
          <i class="fas fa-images"></i>
          <span>Escolher da galeria</span>
        </div>
        <div class="photo-menu-item danger" id="removePhoto">
          <i class="fas fa-trash-alt"></i>
          <span>Remover foto</span>
        </div>
      </div>
    </div>

    <form id="formPerfil" method="post" action="" enctype="multipart/form-data">
      <div class="input-container">
        <span class="label">Nome Completo</span>
        <input class="input_perfil" type="text" name="nome" value="<?= $nomeVal ?>" required placeholder="Seu nome">
      </div>

      <div class="input-container">
        <span class="label">Escola / Instituição</span>
        <input class="input_perfil" type="text" name="escola" value="<?= $escolaVal ?>" placeholder="Nome da escola">
      </div>

      <div class="input-container">
        <span class="label">E-mail</span>
        <input class="input_perfil" type="email" name="email" value="<?= $emailVal ?>" required placeholder="seuemail@exemplo.com">
      </div>

      <input type="file" name="foto" id="foto" accept="image/*" style="display: none;">
      <input type="hidden" name="remover_foto" id="removerFoto" value="0">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

      <div class="botoes">
        <button type="button" class="btn" id="abrirModalSenha"><i class="fas fa-key me-2"></i> Alterar Senha</button>
        <button type="submit" class="btn"><i class="fas fa-save me-2"></i> Salvar</button>
      </div>

      <div class="overlay" id="overlayRemover"></div>
      <div class="custom-confirm-modal" id="modalConfirmRemover">
        <h2>Remover Foto</h2>
        <p>Tem certeza que deseja remover sua foto de perfil atual?</p>
        <div class="botoes-confirm">
          <button class="btn cancel-btn" id="btnCancelaRemover" type="button">Cancelar</button>
          <button type="button" class="btn confirm-btn" id="btnConfirmaRemover">Remover</button>
        </div>
      </div>

    </form>
  </div>

  <div class="right">
    <img class="capelo" src="../assets/capelo_branco.png" alt="Capelo">
    <h1>Bem-Vindo(a)</h1>
    <h1><?= $primeiro ?></h1>
  </div>

</div>

<div class="overlay" id="overlay"></div>
<div class="modal-senha" id="modalSenha">
  <span class="close-btn" id="closeModal">&times;</span>
  <h2>Alterar Senha</h2>

  <div class="senha-container">
    <span class="label">Senha atual</span>
    <input type="password" class="input_perfil" placeholder="Digite sua senha atual" id="senhaAtual" name="senha_atual" form="formPerfil">
    <i class="fa-solid fa-eye-slash toggle-olho" data-target="senhaAtual"></i>
  </div>

  <div class="senha-container">
    <span class="label">Nova senha</span>
    <input type="password" class="input_perfil" placeholder="Mínimo de 6 caracteres" id="novaSenha" name="nova_senha" form="formPerfil">
    <i class="fa-solid fa-eye-slash toggle-olho" data-target="novaSenha"></i>
  </div>

  <div class="senha-container">
    <span class="label">Confirmar nova senha</span>
    <input type="password" class="input_perfil" placeholder="Repita a nova senha" id="confirmaSenha" name="confirma_senha" form="formPerfil">
    <i class="fa-solid fa-eye-slash toggle-olho" data-target="confirmaSenha"></i>
  </div>

  <button type="submit" class="btn salvar-btn" form="formPerfil">Atualizar Senha</button>
</div>

<script>
  // Elementos do menu da foto
  const profilePicContainer = document.getElementById('profilePicContainer');
  const photoMenu = document.getElementById('photoMenu');
  const chooseFromGallery = document.getElementById('chooseFromGallery');
  const removePhoto = document.getElementById('removePhoto');
  const fileInput = document.getElementById('foto');
  const profileImage = document.getElementById('profileImage');
  const removerFotoInput = document.getElementById('removerFoto');
  
  // URL da imagem padrão (fallback)
  const defaultImageUrl = '../assets/perfil_padrao.png';

  // Abrir/fechar menu ao clicar na foto
  profilePicContainer.addEventListener('click', (e) => {
    e.stopPropagation();
    // Se clicar no overlay da foto, ajusta a posição para o scale
    if(photoMenu.classList.contains('show')) {
      photoMenu.classList.remove('show');
    } else {
      photoMenu.classList.add('show');
    }
  });

  // Fechar menu da foto ao clicar fora
  document.addEventListener('click', () => {
    photoMenu.classList.remove('show');
  });

  // Escolher da galeria
  chooseFromGallery.addEventListener('click', () => {
    fileInput.click();
    photoMenu.classList.remove('show');
  });

  // Modals de Remoção de Foto
  const modalConfirmRemover = document.getElementById('modalConfirmRemover');
  const overlayRemover = document.getElementById('overlayRemover');
  const btnConfirmaRemover = document.getElementById('btnConfirmaRemover');
  const btnCancelaRemover = document.getElementById('btnCancelaRemover');

  removePhoto.addEventListener('click', () => {
    photoMenu.classList.remove('show');
    overlayRemover.classList.add('show');
    modalConfirmRemover.classList.add('show');
  });

  btnConfirmaRemover.addEventListener('click', () => {
    removerFotoInput.value = '1';      // Sinaliza remoção para o backend no próximo submit
    fileInput.value = '';              // Limpa input do arquivo
    profileImage.src = defaultImageUrl; // Mostra imagem padrão
    overlayRemover.classList.remove('show');   
    modalConfirmRemover.classList.remove('show'); 
    // Aguarda o submit do form geral
  });

  btnCancelaRemover.addEventListener('click', () => {
    overlayRemover.classList.remove('show');
    modalConfirmRemover.classList.remove('show');
  });
  
  overlayRemover.addEventListener('click', () => {
    overlayRemover.classList.remove('show');
    modalConfirmRemover.classList.remove('show');
  });

  // Preview da foto selecionada via input file
  fileInput.addEventListener('change', () => {
    const file = fileInput.files[0];
    if (file) {
      removerFotoInput.value = '0'; // Reseta o flag de remoção
      const reader = new FileReader();
      reader.onload = (e) => {
        profileImage.src = e.target.result;
      };
      reader.readAsDataURL(file);
    }
  });

  // Modal de Senha
  const overlay    = document.getElementById('overlay');
  const modalSenha = document.getElementById('modalSenha');
  const abrirModal = document.getElementById('abrirModalSenha');
  const fecharX    = document.getElementById('closeModal');

  abrirModal.addEventListener('click', () => { 
    overlay.classList.add('show'); 
    modalSenha.classList.add('show'); 
  });
  
  fecharX.addEventListener('click', () => { 
    overlay.classList.remove('show'); 
    modalSenha.classList.remove('show'); 
  });
  
  overlay.addEventListener('click', () => { 
    overlay.classList.remove('show'); 
    modalSenha.classList.remove('show'); 
  });

  // Toggle visualização de senhas (Corrigido bug do fa-eye-eye-slash)
  document.querySelectorAll('.toggle-olho').forEach(icon => {
    icon.addEventListener('click', () => {
      const id = icon.getAttribute('data-target');
      const input = document.getElementById(id);
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
      } else {
        input.type = 'password';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
      }
    });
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