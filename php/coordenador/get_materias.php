<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$stmt = $pdo->prepare('SELECT nome FROM materias ORDER BY nome');
$stmt->execute();
$materias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retorna um array apenas com os nomes das matérias
$nomes = array_map(fn($m) => $m['nome'], $materias);
echo json_encode($nomes);
?>
