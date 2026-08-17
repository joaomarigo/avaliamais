<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo

// --- Sessão / Nome exibido (opcional, mantém seu padrão) ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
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
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

// --- POST: cria formulário ---
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $titulo = trim($_POST['titulo'] ?? '');
  $turmaId = empty($_POST['turma_id']) ? null : (int)$_POST['turma_id'];

  if ($titulo === '') {
    $erro = 'O título não pode estar vazio.';
  } else {
    try {
      $stmtIns = $pdo->prepare("INSERT INTO formularios (titulo, criado_por, instituicao_id, turma_id) VALUES (:titulo, :uid, :inst_id, :turma_id)");
      $stmtIns->execute([
          ':titulo' => $titulo, 
          ':uid' => $_SESSION['usuario_id'], 
          ':inst_id' => $_SESSION['instituicao_id'] ?? 1,
          ':turma_id' => $turmaId
      ]);
      $novoId = (int)$pdo->lastInsertId();

      // redireciona já para editar esse formulário
      header("Location: editar_formulario.php?id={$novoId}&from=create");
      exit;
    } catch (PDOException $e) {
      $erro = 'Erro ao salvar prova.';
    }
  }
}

// Busca as turmas para o select
$stmtTurmas = $pdo->prepare("SELECT id, nome FROM turmas WHERE instituicao_id = :inst_id ORDER BY nome");
$stmtTurmas->execute([':inst_id' => $_SESSION['instituicao_id'] ?? 1]);
$turmas = $stmtTurmas->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Criar Prova - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  
  <style>
    :root { --azul: #1a3a7c; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { 
      font-family: 'Questrial', sans-serif; 
      background-color: #f2f4f8; 
      min-height: 100vh; 
      display: flex; 
      align-items: center; 
      justify-content: center;
      position: relative;
    }

    /* Animações */
    @keyframes scaleUp {
      from { opacity: 0; transform: scale(0.95) translateY(10px); }
      to { opacity: 1; transform: scale(1) translateY(0); }
    }
    @keyframes fadeInLeft {
      from { opacity: 0; transform: translateX(-20px); }
      to { opacity: 1; transform: translateX(0); }
    }

    /* Botão Voltar Topo */
    .voltar-link { 
      position: absolute; top: 30px; left: 40px; color: var(--azul); 
      text-decoration: none; font-size: 18px; display: flex; align-items: center; 
      gap: 8px; z-index: 10; font-weight: bold; transition: all 0.2s ease;
      animation: fadeInLeft 0.5s ease;
    }
    .voltar-link:hover { color: #0a2152; transform: translateX(-5px); }

    /* Card Principal */
    .wrap { width: 100%; max-width: 550px; padding: 20px; }
    .card { 
      background: #fff; border-radius: 20px; padding: 40px;
      box-shadow: 0 15px 35px rgba(0,0,0,0.06); position: relative;
      overflow: hidden; animation: scaleUp 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .card::before {
      content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px;
      background: linear-gradient(90deg, #1a3a7c, #4a77d4);
    }

    /* Header do Card */
    .card-icon {
      width: 60px; height: 60px; background: #e8eefb; color: var(--azul);
      border-radius: 16px; display: flex; align-items: center; justify-content: center;
      font-size: 26px; margin-bottom: 20px;
    }
    h1 { color: var(--azul); font-size: 28px; margin: 0 0 8px; font-weight: bold;}
    p.subtitle { color: #6b7280; font-size: 15px; margin-bottom: 25px; }

    /* Alerta de Erro */
    .flash { 
      padding: 12px 16px; border-radius: 10px; font-size: 14px; 
      background: #fef2f2; color: #9b1c1c; border: 1px solid #fecaca; 
      margin-bottom: 20px; display: flex; align-items: center; gap: 10px;
      font-weight: bold;
    }

    /* Formulário e Inputs */
    label { display: block; color: #4a5568; font-size: 14px; margin-bottom: 8px; font-weight: bold;}
    input[type=text], select { 
      width: 100%; padding: 15px; border: none; border-bottom: 2px solid #e2e8f0; 
      background: #f8fafc; font-size: 18px; color: var(--azul); 
      border-radius: 8px 8px 0 0; outline: none; transition: all 0.3s ease;
      margin-bottom: 20px;
    }
    input[type=text]:focus, select:focus {
      border-bottom-color: var(--azul); background: #fff;
      box-shadow: 0 5px 15px rgba(26,58,124,0.05);
    }
    input[type=text]::placeholder { color: #a0aec0; }

    /* Botões de Ação */
    .actions { display: flex; gap: 15px; margin-top: 35px; }
    .btn { 
      flex: 1; height: 50px; border-radius: 12px; font-size: 16px; 
      font-weight: bold; cursor: pointer; transition: all 0.3s ease; 
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-voltar { background: #f1f5f9; color: #4a5568; border: 1px solid #cbd5e0; }
    .btn-voltar:hover { background: #e2e8f0; color: #1f2937; }
    
    .btn-salvar { background: var(--azul); color: #fff; border: none; box-shadow: 0 4px 15px rgba(26,58,124,0.2); }
    .btn-salvar:hover { background: #122859; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(26,58,124,0.3); }
    .btn-salvar:disabled { opacity: 0.7; cursor: not-allowed; transform: none; box-shadow: none; }

    /* Responsividade */
    @media (max-width: 768px) {
      .voltar-link { top: 20px; left: 20px; font-size: 16px; }
      .wrap { padding-top: 80px; } /* Dá espaço pro botão voltar não sobrepor o card */
      .card { padding: 30px 25px; }
      .actions { flex-direction: column-reverse; gap: 10px; }
      .btn { width: 100%; }
    }
  </style>
</head>
<body>

  <a href="formularios.php" class="voltar-link"><i class="fas fa-arrow-left"></i> Voltar</a>

  <div class="wrap">
    <div class="card">
      <div class="card-icon">
        <i class="fas fa-file-signature"></i>
      </div>
      <h1>Criar Nova Prova</h1>
      <p class="subtitle">Dê um título à sua avaliação para começar a adicionar as questões.</p>

      <?php if ($erro): ?>
        <div class="flash"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($erro) ?></div>
      <?php endif; ?>

      <form method="POST" action="" id="formCriarProva">
        <label for="titulo">Título da Prova</label>
        <input id="titulo" type="text" name="titulo" placeholder="Ex.: Avaliação Bimestral de Matemática" autofocus required autocomplete="off">

        <label for="turma_id">Turma Alvo (Opcional)</label>
        <select id="turma_id" name="turma_id">
            <option value="">Para todas as turmas (Escola Inteira)</option>
            <?php foreach ($turmas as $t): ?>
                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="actions">
          <button type="button" class="btn btn-voltar" onclick="location.href='formularios.php'">Cancelar</button>
          <button type="submit" class="btn btn-salvar" id="btnSalvar">
            Criar Prova <i class="fas fa-arrow-right"></i>
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Previne duplo clique e adiciona feedback visual no botão de salvar
    document.getElementById('formCriarProva').addEventListener('submit', function() {
      const btn = document.getElementById('btnSalvar');
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Criando...';
      btn.disabled = true;
    });

    // Atualizador de Favicon Dark Mode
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