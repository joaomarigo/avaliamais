<?php
session_start();
include_once __DIR__ . '/config.php';

if (!isset($_SESSION['usuario_id'])) {
    die("Acesso negado.");
}

$formularioId = $_GET['id'] ?? null;
if (!$formularioId) {
    die("ID do formulário não informado.");
}

// Verifica dono
$stmtOwner = $pdo->prepare('SELECT id FROM formularios WHERE id = :fid AND criado_por = :uid LIMIT 1');
$stmtOwner->execute([':fid' => $formularioId, ':uid' => $_SESSION['usuario_id']]);
if (!$stmtOwner->fetch()) {
    die("Acesso negado. Você não é o dono desta prova.");
}


$questoesObjetivas = $_POST['questao'] ?? [];
foreach ($questoesObjetivas as $index => $enunciado) {
    if (!is_string($enunciado)) continue;
    $enunciado = trim($enunciado);
    if ($enunciado === '') continue;

    $opcoes = $_POST["opcoes_$index"] ?? [];
    $correta = $_POST["correta_$index"] ?? null;

    $opcoesEstruturadas = [];
    foreach ($opcoes as $i => $opcao) {
        if (!is_string($opcao)) continue;
        $opcao = trim($opcao);
        if ($opcao !== '') {
            $opcoesEstruturadas[] = [
                'texto' => $opcao,
                'correta' => ($correta !== null && (int)$correta === $i)
            ];
        }
    }

    if (count($opcoesEstruturadas) > 0) {
        $stmt = $pdo->prepare("INSERT INTO perguntas (formulario_id, enunciado, opcoes, tipo) VALUES (?, ?, ?, 'objetiva')");
        $stmt->execute([$formularioId, $enunciado, json_encode($opcoesEstruturadas, JSON_UNESCAPED_UNICODE)]);
    }
}

$questoesDissertativas = $_POST['questao_dissertativa'] ?? [];
$respostasDissertativas = $_POST['resposta_dissertativa'] ?? [];

foreach ($questoesDissertativas as $i => $enunciado) {
    if (!is_string($enunciado)) continue;
    $enunciado = trim($enunciado);
    if ($enunciado === '') continue;

    $stmt = $pdo->prepare("INSERT INTO perguntas (formulario_id, enunciado, tipo) VALUES (?, ?, 'dissertativa')");
    $stmt->execute([$formularioId, $enunciado]);
}

header("Location: formularios.php?sucesso=1");
exit;
