<?php
session_start();
require_once __DIR__ . '/../config.php';

// Verifica se é aluno
if (strtolower($_SESSION['cargo'] ?? '') !== 'aluno') {
    header('Location: ../login.php');
    exit;
}

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
$redacaoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($redacaoId <= 0) {
    die("Redação inválida.");
}

// Busca a redação enviada e corrigida
$stmt = $pdo->prepare("
    SELECT ra.nota, ra.feedback_ia, ra.texto, ra.data_envio, r.titulo, r.tema 
    FROM redacoes_aluno ra
    JOIN redacoes r ON r.id = ra.redacao_id
    WHERE ra.usuario_id = :uid AND ra.redacao_id = :rid
    LIMIT 1
");
$stmt->execute([':uid' => $usuarioId, ':rid' => $redacaoId]);
$redacaoAluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$redacaoAluno) {
    die("Redação não encontrada. <a href='painel.php'>Voltar ao painel</a>");
}

if ($redacaoAluno['nota'] === null) {
    die("A sua redação ainda não foi corrigida. <a href='painel.php'>Voltar ao painel</a>");
}

$nota = (int)$redacaoAluno['nota'];
$corNota = '#28a745'; // verde
if ($nota < 600) $corNota = '#ffc107'; // amarelo
if ($nota < 400) $corNota = '#dc3545'; // vermelho

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Resultado da Redação - Avalia+</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root { --azul: #1a3a7c; --cinza: #f2f4f8; }
    body { font-family: 'Questrial', sans-serif; background: var(--cinza); margin: 0; padding: 20px; color: #333; }
    .container { max-width: 900px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    
    .header-resultado { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; border-bottom: 2px solid #eef0f5; padding-bottom: 20px;}
    .titulo-redacao { font-size: 24px; color: var(--azul); margin: 0 0 5px 0;}
    .data-envio { font-size: 14px; color: #666;}
    
    .nota-box { text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; min-width: 150px;}
    .nota-box .label { font-size: 14px; color: #718096; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;}
    .nota-box .valor { font-size: 42px; font-weight: bold; color: <?= $corNota ?>; margin-top: 5px;}
    
    .feedback-box { background: #fefeff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 30px; margin-bottom: 30px; line-height: 1.6; font-family: Arial, sans-serif;}
    .feedback-box h3 { color: var(--azul); margin-top: 0; display: flex; align-items: center; gap: 8px;}
    
    .meu-texto { background: #f8fafc; border-radius: 8px; padding: 20px; color: #4a5568; line-height: 1.6; font-family: Arial, sans-serif; white-space: pre-wrap;}
    .meu-texto-title { font-weight: bold; color: var(--azul); margin-bottom: 10px; font-size: 18px;}
    
    .btn-voltar { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 45px; padding: 0 20px; background: #eef0f5; color: #4a5568; text-decoration: none; font-weight: bold; border-radius: 8px; transition: 0.2s; margin-top: 30px;}
    .btn-voltar:hover { background: #cbd5e0; color: #1a202c;}
    
    /* Formatação básica que a IA pode retornar */
    .feedback-box p { margin-bottom: 15px;}
    .feedback-box ul { margin-bottom: 15px; padding-left: 20px;}
    .feedback-box li { margin-bottom: 5px;}
  </style>
</head>
<body>

<div class="container">
    <div class="header-resultado">
        <div>
            <h1 class="titulo-redacao"><?= htmlspecialchars($redacaoAluno['titulo']) ?></h1>
            <div class="data-envio">Enviado em: <?= date('d/m/Y H:i', strtotime($redacaoAluno['data_envio'])) ?></div>
        </div>
        <div class="nota-box">
            <div class="label">Nota Final</div>
            <div class="valor"><?= $nota ?></div>
        </div>
    </div>
    
    <div class="feedback-box">
        <h3><i class="fas fa-robot" style="color: #6f42c1;"></i> Feedback da IA</h3>
        <?= $redacaoAluno['feedback_ia'] ?>
    </div>
    
    <div>
        <div class="meu-texto-title">O Texto que você escreveu:</div>
        <div class="meu-texto"><?= htmlspecialchars($redacaoAluno['texto']) ?></div>
    </div>
    
    <a href="painel.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar ao Painel</a>
</div>

</body>
</html>
