<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_SESSION['usuario_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }

    $search    = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
    $sortField = isset($_GET['sortField']) ? (string)$_GET['sortField'] : 'nome';
    $sortOrder = strtoupper((string)($_GET['sortOrder'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

    $sortable = ['nome', 'email', 'escola', 'criado_em'];
    if (!in_array($sortField, $sortable, true)) $sortField = 'nome';

    $inst_id = $_SESSION['instituicao_id'] ?? 1;
    $sql = "SELECT id, nome, email, escola, materias, criado_em
              FROM usuarios
             WHERE cargo = 'professor' AND instituicao_id = :inst_id";
    $params = [':inst_id' => $inst_id];

    if ($search !== '') {
        $sql .= " AND (nome LIKE :q1 OR email LIKE :q2 OR escola LIKE :q3 OR materias LIKE :q4)";
        $like = "%{$search}%";
        $params = [
            ':q1' => $like,
            ':q2' => $like,
            ':q3' => $like,
            ':q4' => $like,
        ];
    }

    $sql .= " ORDER BY {$sortField} {$sortOrder} LIMIT 500";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $out = array_map(function(array $r) {
        return [
            'id'        => isset($r['id']) ? (int)$r['id'] : null,
            'nome'      => $r['nome']      ?? '',
            'email'     => $r['email']     ?? '',
            'escola'    => $r['escola']    ?? '',
            'materias'  => $r['materias']  ?? '',
            'criado_em' => $r['criado_em'] ?? null,
        ];
    }, $rows ?: []);

    echo json_encode($out, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error'  => 'Erro ao buscar dados dos professores.',
        'detail' => $e->getMessage(),
    ]);
}
?>