<?php
require_once __DIR__ . '/../config.php'; // Conexão com o banco de dados

// Verificar se a requisição é POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materia = $_POST['materia'] ?? '';

    if ($materia) {
        // Inserir a nova matéria no banco de dados
        $stmt = $pdo->prepare("INSERT INTO materias (nome) VALUES (:nome)");
        $stmt->execute([':nome' => $materia]);

        // Retornar uma resposta de sucesso
        echo json_encode(['ok' => true, 'msg' => 'Matéria adicionada com sucesso!']);
    } else {
        // Caso a matéria não seja fornecida
        echo json_encode(['ok' => false, 'msg' => 'Nome da matéria não pode ser vazio.']);
    }
}
?>
