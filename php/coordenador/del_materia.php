<?php
session_start();
require_once __DIR__ . '/../config.php';
if (strtolower($_SESSION['cargo'] ?? '') !== 'coordenador') {
  http_response_code(403);
  echo json_encode(['ok' => false, 'msg' => 'Acesso restrito']);
  exit;
}
$id = $_POST['id'] ?? '';
if ($id) {
  $stmt = $pdo->prepare("DELETE FROM materias WHERE id=?");
  if ($stmt->execute([$id])) {
    echo json_encode(["ok" => true]);
  } else {
    echo json_encode(["ok" => false, "msg" => "Erro ao excluir."]);
  }
} else {
  echo json_encode(["ok" => false, "msg" => "Id inválido."]);
}
