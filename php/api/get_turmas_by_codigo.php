<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$codigo = trim($_GET['codigo'] ?? '');

if (empty($codigo)) {
    echo json_encode(['success' => false, 'error' => 'Código não fornecido']);
    exit;
}

try {
    // Busca a instituição pelo código
    $stmtInst = $pdo->prepare("SELECT id FROM instituicoes WHERE codigo_acesso = :codigo AND ativo = 1 LIMIT 1");
    $stmtInst->execute([':codigo' => $codigo]);
    $instId = $stmtInst->fetchColumn();

    if (!$instId) {
        echo json_encode(['success' => false, 'error' => 'Código inválido']);
        exit;
    }

    // Busca as turmas dessa instituição
    $stmtTurmas = $pdo->prepare("SELECT id, nome FROM turmas WHERE instituicao_id = :inst_id ORDER BY nome");
    $stmtTurmas->execute([':inst_id' => $instId]);
    $turmas = $stmtTurmas->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'turmas' => $turmas]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Erro no servidor']);
}
