<?php
session_start();
require_once __DIR__ . '/../config.php';

// Verifica se é aluno
$cargoSessao = strtolower($_SESSION['cargo'] ?? '');
if ($cargoSessao !== 'aluno') {
    header('Location: ../login.php');
    exit;
}

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
$nomeUsuario = $_SESSION['nome'] ?? 'Aluno';
$primeiroNome = explode(' ', trim($nomeUsuario))[0];
$instituicaoId = (int)($_SESSION['instituicao_id'] ?? 1);

// Turma do aluno já vem da sessão (salva no login)
$turmaAlunoId = $_SESSION['turma_id'] ?? null;

// Busca formulários da instituição (filtra por turma somente se o aluno tiver turma)
if ($turmaAlunoId) {
    $stmtForms = $pdo->prepare("
        SELECT id, titulo, criado_em 
        FROM formularios 
        WHERE instituicao_id = :inst_id 
          AND (turma_id IS NULL OR turma_id = :turma_id)
        ORDER BY criado_em DESC
    ");
    $stmtForms->execute([':inst_id' => $instituicaoId, ':turma_id' => $turmaAlunoId]);
} else {
    // Aluno sem turma vê todas as provas da escola
    $stmtForms = $pdo->prepare("
        SELECT id, titulo, criado_em 
        FROM formularios 
        WHERE instituicao_id = :inst_id
        ORDER BY criado_em DESC
    ");
    $stmtForms->execute([':inst_id' => $instituicaoId]);
}
$formularios = $stmtForms->fetchAll(PDO::FETCH_ASSOC);

// Busca redações da instituição (filtra por turma somente se o aluno tiver turma)
if ($turmaAlunoId) {
    $stmtReds = $pdo->prepare("
        SELECT id, titulo, tema, criado_em 
        FROM redacoes 
        WHERE instituicao_id = :inst_id 
          AND (turma_id IS NULL OR turma_id = :turma_id)
        ORDER BY criado_em DESC
    ");
    $stmtReds->execute([':inst_id' => $instituicaoId, ':turma_id' => $turmaAlunoId]);
} else {
    // Aluno sem turma vê todas as redações da escola
    $stmtReds = $pdo->prepare("
        SELECT id, titulo, tema, criado_em 
        FROM redacoes 
        WHERE instituicao_id = :inst_id
        ORDER BY criado_em DESC
    ");
    $stmtReds->execute([':inst_id' => $instituicaoId]);
}
$redacoes = $stmtReds->fetchAll(PDO::FETCH_ASSOC);

// Busca notas de provas já feitas (para não deixar fazer de novo)
$stmtProvasFeitas = $pdo->prepare("SELECT pergunta_id FROM respostas_aluno WHERE usuario_id = :uid");
$stmtProvasFeitas->execute([':uid' => $usuarioId]);
$respostasFeitas = $stmtProvasFeitas->fetchAll(PDO::FETCH_COLUMN);

// O aluno responde por pergunta. Precisamos saber se ele já respondeu uma prova inteira. 
// Vamos simplificar: se ele já respondeu qualquer pergunta de um formulário, consideramos feito.
$formulariosFeitos = [];
if (!empty($respostasFeitas)) {
    $inClause = implode(',', array_fill(0, count($respostasFeitas), '?'));
    $stmtCheckForm = $pdo->prepare("SELECT DISTINCT formulario_id FROM perguntas WHERE id IN ($inClause)");
    $stmtCheckForm->execute($respostasFeitas);
    $formulariosFeitos = $stmtCheckForm->fetchAll(PDO::FETCH_COLUMN);
}

// Busca redações feitas
$stmtRedsFeitas = $pdo->prepare("SELECT redacao_id, nota FROM redacoes_aluno WHERE usuario_id = :uid");
$stmtRedsFeitas->execute([':uid' => $usuarioId]);
$redacoesFeitasData = $stmtRedsFeitas->fetchAll(PDO::FETCH_ASSOC);
$redacoesFeitasMap = [];
foreach ($redacoesFeitasData as $rf) {
    $redacoesFeitasMap[$rf['redacao_id']] = $rf['nota'];
}

// Logout URL
$logoutUrl = '../logout.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal do Aluno - Avalia+</title>
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <style>
    :root { --azul: #1a3a7c; }
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Questrial', sans-serif; }
    body { background-color: #f2f4f8; color: #333; }

    /* ====== Header ====== */
    .header { display:flex; justify-content:space-between; align-items:center; padding:20px 40px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
    .header-left { display:flex; align-items:center; gap:20px; }
    .logo { height: 40px; }
    .header-right { display: flex; align-items: center; gap: 15px; }
    .saudacao { font-size: 16px; color: var(--azul); font-weight: bold; }
    .btn-sair { background: #fef2f2; color: #dc2626; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-weight: bold; text-decoration: none; display: flex; align-items: center; gap: 5px; }
    .btn-sair:hover { background: #dc2626; color: #fff; }

    /* ====== Content ====== */
    .content { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
    h2.section-title { font-size: 24px; color: var(--azul); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 2px solid #eef0f5; padding-bottom: 10px;}
    
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; margin-bottom: 40px;}

    .card { background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0px 4px 15px rgba(0,0,0,0.04); border: 1px solid #eef0f5; display: flex; flex-direction: column; gap: 12px; transition: all 0.3s ease; }
    .card:hover { transform: translateY(-5px); box-shadow: 0px 10px 25px rgba(26,58,124,0.1); border-color: #cbd5e0;}
    .card-title { font-size: 19px; color: var(--azul); font-weight: bold; line-height: 1.3; }
    
    .btn-responder { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 38px; padding: 0 14px; font-size: 14px; font-weight: bold; border-radius: 10px; background: var(--azul); color: #fff; text-decoration: none; transition: 0.2s; margin-top: auto;}
    .btn-responder:hover { background: #122859; transform: translateY(-2px); }

    .btn-feito { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 38px; padding: 0 14px; font-size: 14px; font-weight: bold; border-radius: 10px; background: #eef0f5; color: #718096; text-decoration: none; margin-top: auto; cursor: not-allowed;}
    .nota-badge { background: #e6ffe6; color: #008000; padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: bold; display: inline-block; margin-top: 5px;}

    .empty-state { grid-column: 1 / -1; background: #fff; border-radius: 16px; padding: 40px 20px; text-align: center; border: 2px dashed #cbd5e0; color: #718096; }
  </style>
</head>
<body>

  <div class="header">
    <div class="header-left">
      <img src="../../assets/logologin.png" alt="Avalia+" class="logo">
      <span style="font-weight: bold; color: #1a3a7c;">Portal do Aluno</span>
    </div>
    <div class="header-right">
      <div class="saudacao">Olá, <?= htmlspecialchars($primeiroNome) ?></div>
      <a href="<?= $logoutUrl ?>" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>
  </div>

  <div class="content">
    <h2 class="section-title"><i class="fas fa-file-alt"></i> Provas Disponíveis</h2>
    <div class="grid">
      <?php if (empty($formularios)): ?>
        <div class="empty-state">Nenhuma prova atribuída no momento.</div>
      <?php else: ?>
        <?php foreach ($formularios as $f): 
          $feito = in_array($f['id'], $formulariosFeitos);
        ?>
          <div class="card">
            <div class="card-title"><?= htmlspecialchars($f['titulo'] ?: 'Prova sem título') ?></div>
            <?php if ($feito): ?>
              <div class="btn-feito"><i class="fas fa-check-circle"></i> Prova Concluída</div>
            <?php else: ?>
              <a href="responder_prova.php?id=<?= (int)$f['id'] ?>" class="btn-responder"><i class="fas fa-pen"></i> Iniciar Prova</a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <h2 class="section-title"><i class="fas fa-pen-nib"></i> Redações Disponíveis</h2>
    <div class="grid">
      <?php if (empty($redacoes)): ?>
        <div class="empty-state">Nenhuma redação atribuída no momento.</div>
      <?php else: ?>
        <?php foreach ($redacoes as $r): 
          $feita = isset($redacoesFeitasMap[$r['id']]);
          $nota = $feita ? $redacoesFeitasMap[$r['id']] : null;
        ?>
          <div class="card">
            <div class="card-title"><?= htmlspecialchars($r['titulo'] ?: 'Redação sem título') ?></div>
            <div style="font-size: 14px; color: #666;"><i class="fas fa-tag"></i> Tema: <?= htmlspecialchars($r['tema'] ?? '') ?></div>
            <?php if ($feita): ?>
              <?php if ($nota !== null): ?>
                <div class="nota-badge">Nota: <?= number_format($nota, 1, ',', '.') ?></div>
                <a href="resultado_redacao.php?id=<?= (int)$r['id'] ?>" class="btn-responder" style="background: #28a745;"><i class="fas fa-eye"></i> Ver Resultado</a>
              <?php else: ?>
                <a href="corrigir_redacao_ia.php?id=<?= (int)$r['id'] ?>" class="btn-responder" style="background: #6f42c1;"><i class="fas fa-magic"></i> Corrigir com IA</a>
              <?php endif; ?>
            <?php else: ?>
              <a href="escrever_redacao.php?id=<?= (int)$r['id'] ?>" class="btn-responder"><i class="fas fa-keyboard"></i> Escrever Redação</a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <script>
    const Toast = Swal.mixin({
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true,
      didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer)
        toast.addEventListener('mouseleave', Swal.resumeTimer)
      }
    });

    <?php if (isset($_GET['erro'])): ?>
      <?php 
        $msg = "Ocorreu um erro.";
        if ($_GET['erro'] === 'ja_enviou') $msg = "Você já enviou esta redação!";
        if ($_GET['erro'] === 'ja_respondeu') $msg = "Você já respondeu esta prova!";
      ?>
      Toast.fire({ icon: 'warning', title: '<?= $msg ?>' });
      // Limpa a URL
      window.history.replaceState({}, document.title, window.location.pathname);
    <?php endif; ?>

    <?php if (isset($_GET['sucesso'])): ?>
      <?php 
        $msg = "Ação realizada com sucesso!";
        if ($_GET['sucesso'] === 'redacao') $msg = "Redação enviada com sucesso!";
        if ($_GET['sucesso'] === 'prova') $msg = "Respostas enviadas com sucesso!";
      ?>
      Toast.fire({ icon: 'success', title: '<?= $msg ?>' });
      // Limpa a URL
      window.history.replaceState({}, document.title, window.location.pathname);
    <?php endif; ?>
  </script>
</body>
</html>
