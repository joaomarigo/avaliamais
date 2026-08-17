<?php
require 'config.php';

$aluno_nome = trim($_POST['aluno_nome'] ?? '');
$aluno_curso = trim($_POST['aluno_curso'] ?? '');
$respostas = $_POST['respostas'] ?? [];

if (empty($aluno_nome) || empty($respostas)) {
    die("<h3>Erro: Nome do aluno e respostas são obrigatórios.</h3>");
}

$acertos = 0;

$pdo->beginTransaction();

try {
    foreach ($respostas as $id_pergunta => $id_alternativa) {
        $stmt = $pdo->prepare("SELECT correta FROM alternativas WHERE id = ?");
        $stmt->execute([$id_alternativa]);
        $correta = $stmt->fetchColumn();

        if ($correta) $acertos++;

        $stmtInsert = $pdo->prepare("
            INSERT INTO respostas_aluno 
            (aluno_nome, aluno_curso, pergunta_id, alternativa_id, correta) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmtInsert->execute([
            $aluno_nome,
            $aluno_curso,
            $id_pergunta,
            $id_alternativa,
            $correta ? 1 : 0
        ]);
    }
    $pdo->commit();
    echo "<h3>" . htmlspecialchars($aluno_nome) . ", você enviou suas respostas com sucesso!</h3>";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<h3>Erro ao salvar as respostas. Tente novamente mais tarde.</h3>";
}
