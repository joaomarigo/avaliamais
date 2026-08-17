<?php
session_start();
require_once __DIR__ . '/config.php'; // deve definir $pdo

// ==== DEBUG TEMPORÁRIO (remova em produção) ====
ini_set('display_errors', 1);
error_reporting(E_ALL);

// >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
// Ajuste o nome abaixo para o arquivo da SUA lista de provas.
// Ex.: se sua lista é este arquivo que você me mandou, coloque exatamente o nome dele.
// Ex.: "formularios.php" ou "provas.php" (o que existir de fato).
$LIST_PAGE = 'formularios.php';
// <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
        header("Location: {$LIST_PAGE}?deleted=0&reason=missing_id_or_invalid_method");
        exit;
    }

    if (!isset($_SESSION['usuario_id'])) {
        header("Location: {$LIST_PAGE}?deleted=0&reason=unauthorized");
        exit;
    }

    $tokenForm = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenForm)) {
        header("Location: {$LIST_PAGE}?deleted=0&reason=csrf_invalid");
        exit;
    }

    $id = (int)$_POST['id'];
    if ($id <= 0) {
        header("Location: {$LIST_PAGE}?deleted=0&reason=invalid_id");
        exit;
    }

    // Garanta que o PDO lance exceção
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verifica se é o criador
    if ($_SESSION['cargo'] !== 'coordenador') {
        $stmtOwner = $pdo->prepare("SELECT id FROM formularios WHERE id = :id AND criado_por = :uid LIMIT 1");
        $stmtOwner->execute([':id' => $id, ':uid' => $_SESSION['usuario_id']]);
        if (!$stmtOwner->fetch()) {
            header("Location: {$LIST_PAGE}?deleted=0&reason=unauthorized");
            exit;
        }
    }

    // Se houver relacionamentos (FK) que impedem o delete, isso pode lançar exceção.
    $stmt = $pdo->prepare("DELETE FROM formularios WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        header("Location: {$LIST_PAGE}?deleted=1");
    } else {
        // Ninguém apagado: id não existe
        header("Location: {$LIST_PAGE}?deleted=0&reason=not_found");
    }
    exit;
} catch (PDOException $e) {
    // Se cair aqui, provavelmente é constraint/FK ou outro erro SQL
    // Para debug, você pode logar a mensagem:
    // error_log('DELETE formularios erro: ' . $e->getMessage());
    header("Location: {$LIST_PAGE}?deleted=0&reason=sql_error");
    exit;
} catch (Exception $e) {
    header("Location: {$LIST_PAGE}?deleted=0&reason=exception");
    exit;
}
