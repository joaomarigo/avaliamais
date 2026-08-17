<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$search = $_GET['search'] ?? '';
$sortField = $_GET['sortField'] ?? 'nome';
$sortOrder = strtoupper($_GET['sortOrder'] ?? 'ASC');

// Campos válidos para ordenação
$allowedFields = ['nome', 'qtd'];
if (!in_array($sortField, $allowedFields)) $sortField = 'nome';
if ($sortOrder !== 'DESC') $sortOrder = 'ASC';

// Mapeia o campo de ordenação para a coluna SQL real
$orderColumn = $sortField === 'qtd' ? 'qtd' : 'm.nome';

// Conta dinamicamente quantas provas existem para cada matéria
// usando o campo formularios.materia (que armazena o nome da matéria)
$sql = "SELECT m.id, m.nome AS materia,
               COUNT(f.id) AS qtd
        FROM materias m
        LEFT JOIN formularios f ON f.materia = m.nome
        " . ($search ? "WHERE LOWER(m.nome) LIKE LOWER(?)" : "") . "
        GROUP BY m.id, m.nome
        ORDER BY $orderColumn $sortOrder";

$stmt = $pdo->prepare($sql);
if ($search) {
    $stmt->execute(["%$search%"]);
} else {
    $stmt->execute();
}

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Garante que qtd é inteiro
foreach ($result as &$row) {
    $row['qtd'] = (int) $row['qtd'];
}

echo json_encode($result);
