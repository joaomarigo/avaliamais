<?php
session_start();
require_once __DIR__ . '/../config.php';

// Verifica se é aluno
if (strtolower($_SESSION['cargo'] ?? '') !== 'aluno') {
    header('Location: ../login.php');
    exit;
}

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
$redacaoId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['redacao_id']) ? (int)$_POST['redacao_id'] : 0);

if ($redacaoId <= 0) {
    die("Redação inválida.");
}

// Verifica se já enviou
$stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM redacoes_aluno WHERE usuario_id = :uid AND redacao_id = :rid");
$stmtCheck->execute([':uid' => $usuarioId, ':rid' => $redacaoId]);
if ($stmtCheck->fetchColumn() > 0) {
    header("Location: painel.php?erro=ja_enviou");
    exit;
}

// Lógica de Processamento (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $texto = trim($_POST['texto'] ?? '');
    
    if (strlen($texto) < 50) {
        $erro = "Sua redação está muito curta. Escreva pelo menos um parágrafo.";
    } else {
        try {
            $stmtIns = $pdo->prepare("
                INSERT INTO redacoes_aluno (redacao_id, usuario_id, texto) 
                VALUES (:rid, :uid, :txt)
            ");
            $stmtIns->execute([
                ':rid' => $redacaoId,
                ':uid' => $usuarioId,
                ':txt' => $texto
            ]);
            header("Location: painel.php?sucesso=redacao");
            exit;
        } catch (Exception $e) {
            $erro = "Erro ao salvar a redação. Tente novamente.";
        }
    }
}

// Busca tema da redação
$stmt = $pdo->prepare("SELECT titulo, tema FROM redacoes WHERE id = :id");
$stmt->execute([':id' => $redacaoId]);
$redacao = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$redacao) {
    die("Redação não encontrada.");
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Escrever Redação - Avalia+</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <style>
    :root { --azul: #1a3a7c; --cinza: #f2f4f8; }
    body { font-family: 'Questrial', sans-serif; background: var(--cinza); margin: 0; padding: 20px; color: #333; }
    .container { max-width: 900px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    h1 { color: var(--azul); margin-top: 0; font-size: 26px; }
    .tema-box { background: #f8fafc; border-left: 4px solid var(--azul); padding: 15px 20px; margin-bottom: 30px; font-size: 16px; line-height: 1.5; color: #4a5568;}
    
    textarea { width: 100%; height: 500px; padding: 20px; font-family: 'Arial', sans-serif; font-size: 16px; line-height: 1.6; border: 1px solid #cbd5e0; border-radius: 8px; resize: vertical; margin-bottom: 20px; box-sizing: border-box;}
    textarea:focus { outline: none; border-color: var(--azul); box-shadow: 0 0 0 3px rgba(26,58,124,0.1); }
    
    .btn-enviar { width: 100%; height: 50px; background: var(--azul); color: #fff; font-size: 18px; font-weight: bold; border: none; border-radius: 8px; cursor: pointer; transition: 0.2s; }
    .btn-enviar:hover { background: #122859; }
    
    .erro { background: #ffe6e6; color: #cc0000; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
  </style>
</head>
<body>

<div class="container">
    <h1><?= htmlspecialchars($redacao['titulo']) ?></h1>
    
    <div class="tema-box">
        <strong>Tema Proposto:</strong><br>
        <?= nl2br(htmlspecialchars($redacao['tema'] ?? '')) ?>
    </div>
    
    <?php if (isset($erro)): ?>
        <div class="erro"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="redacao_id" value="<?= $redacaoId ?>">
        <textarea name="texto" placeholder="Escreva sua redação aqui..." required><?= isset($_POST['texto']) ? htmlspecialchars($_POST['texto']) : '' ?></textarea>
        <button type="submit" class="btn-enviar">Enviar Redação</button>
    </form>
</div>

</body>
</html>
