<?php
session_start();
require_once __DIR__ . '/../config.php';

// Verifica se é aluno
if (strtolower($_SESSION['cargo'] ?? '') !== 'aluno') {
    header('Location: ../login.php');
    exit;
}

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
$formId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['formulario_id']) ? (int)$_POST['formulario_id'] : 0);

if ($formId <= 0) {
    die("Formulário inválido.");
}

// Verifica se já respondeu
$stmtCheck = $pdo->prepare("
    SELECT COUNT(*) FROM respostas_aluno ra
    JOIN perguntas p ON ra.pergunta_id = p.id
    WHERE ra.usuario_id = :uid AND p.formulario_id = :fid
");
$stmtCheck->execute([':uid' => $usuarioId, ':fid' => $formId]);
if ($stmtCheck->fetchColumn() > 0) {
    header("Location: painel.php?erro=ja_respondeu");
    exit;
}

// Lógica de Processamento (se for POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $respostas = $_POST['respostas'] ?? [];
    
    if (empty($respostas)) {
        $erro = "Você precisa responder as questões antes de enviar.";
    } else {
        $pdo->beginTransaction();
        try {
            foreach ($respostas as $perguntaId => $alternativaId) {
                // Checa se a alternativa é a correta
                $stmtAlt = $pdo->prepare("SELECT correta FROM alternativas WHERE id = ?");
                $stmtAlt->execute([$alternativaId]);
                $correta = $stmtAlt->fetchColumn() ? 1 : 0;

                // Insere resposta
                $stmtIns = $pdo->prepare("
                    INSERT INTO respostas_aluno (usuario_id, aluno_nome, aluno_curso, pergunta_id, alternativa_id, correta) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                // Usando dados da sessão
                $nomeAluno = $_SESSION['nome'];
                $stmtIns->execute([$usuarioId, $nomeAluno, 'Aluno', $perguntaId, $alternativaId, $correta]);
            }
            $pdo->commit();
            header("Location: painel.php?sucesso=prova");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = "Erro ao salvar as respostas. Tente novamente.";
        }
    }
}

// Busca título da prova
$stmt = $pdo->prepare("SELECT titulo FROM formularios WHERE id = :id");
$stmt->execute([':id' => $formId]);
$formTitulo = $stmt->fetchColumn() ?: 'Prova';

// Busca as perguntas e alternativas via JOIN (estrutura real do banco)
$stmt = $pdo->prepare("
    SELECT p.id AS pergunta_id, p.numero, p.enunciado AS pergunta_texto,
           a.id AS alternativa_id, a.letra, a.texto AS alternativa_texto
    FROM perguntas p
    LEFT JOIN alternativas a ON a.pergunta_id = p.id
    WHERE p.formulario_id = :fid
    ORDER BY p.numero ASC, FIELD(a.letra,'A','B','C','D','E')
");
$stmt->execute([':fid' => $formId]);

$qs = [];
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $n = (int)$r['numero'];
    if (!$n) continue;
    if (!isset($qs[$n])) {
        $qs[$n] = [
            'id'   => $r['pergunta_id'],
            'texto'=> $r['pergunta_texto'],
            'alts' => []
        ];
    }
    if (!empty($r['alternativa_id'])) {
        $qs[$n]['alts'][] = [
            'id'    => $r['alternativa_id'],
            'letra' => $r['letra'],
            'texto' => $r['alternativa_texto']
        ];
    }
}
ksort($qs);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Responder Prova - Avalia+</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <style>
    :root { --azul: #1a3a7c; --cinza: #f2f4f8; }
    body { font-family: 'Questrial', sans-serif; background: var(--cinza); margin: 0; padding: 20px; color: #333; }
    .container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    h1 { color: var(--azul); border-bottom: 2px solid #eef0f5; padding-bottom: 10px; margin-top: 0; }
    
    .pergunta { margin-top: 30px; padding: 20px; background: #fafafa; border-radius: 8px; border: 1px solid #eef0f5; }
    .pergunta-titulo { font-weight: bold; font-size: 18px; margin-bottom: 15px; color: var(--azul); }
    
    .alternativa { display: block; margin-bottom: 10px; cursor: pointer; padding: 10px; border-radius: 6px; transition: background 0.2s; }
    .alternativa:hover { background: #f0f4ff; }
    .alternativa input[type="radio"] { margin-right: 10px; }
    
    .btn-enviar { margin-top: 30px; width: 100%; height: 50px; background: var(--azul); color: #fff; font-size: 18px; font-weight: bold; border: none; border-radius: 8px; cursor: pointer; transition: 0.2s; }
    .btn-enviar:hover { background: #122859; }
    
    .erro { background: #ffe6e6; color: #cc0000; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
  </style>
</head>
<body>

<div class="container">
    <h1><?= htmlspecialchars($formTitulo) ?></h1>
    
    <?php if (isset($erro)): ?>
        <div class="erro"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="formulario_id" value="<?= $formId ?>">

        <?php foreach ($qs as $num => $q): ?>
            <div class="pergunta">
                <div class="pergunta-titulo"><?= $num ?>. <?= nl2br(htmlspecialchars($q['texto'])) ?></div>
                
                <?php foreach ($q['alts'] as $alt): ?>
                    <label class="alternativa">
                        <input type="radio" name="respostas[<?= $q['id'] ?>]" value="<?= $alt['id'] ?>" required>
                        <strong><?= $alt['letra'] ?>)</strong> <?= htmlspecialchars($alt['texto']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="btn-enviar">Enviar Respostas</button>
    </form>
</div>

</body>
</html>
