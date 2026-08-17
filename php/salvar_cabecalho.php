<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      throw new RuntimeException('Método inválido.');
  }

  $raw = file_get_contents('php://input');
  if ($raw === false || $raw === '') { throw new RuntimeException('Input vazio.'); }

  $in = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

  if (!isset($_SESSION['usuario_id'])) {
      throw new RuntimeException('Usuário não autenticado.');
  }

  if (!isset($in['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $in['csrf_token'])) {
      throw new RuntimeException('CSRF token inválido.');
  }

  $id      = (int)($in['formulario_id'] ?? 0);
  $titulo  = trim((string)($in['titulo'] ?? ''));
  $materia = isset($in['materia']) ? trim((string)$in['materia']) : null;

  if ($id <= 0) throw new RuntimeException('formulario_id inválido.');

  // Corrige retroativamente se a prova ficou sem dono
  $pdo->prepare("UPDATE formularios SET criado_por = :uid WHERE id = :id AND criado_por IS NULL")
      ->execute([':uid' => $_SESSION['usuario_id'], ':id' => $id]);

  // Verifica se o formulário pertence ao usuário
  if (($_SESSION['cargo'] ?? '') !== 'coordenador') {
      $stmtOwner = $pdo->prepare('SELECT id FROM formularios WHERE id = :fid AND criado_por = :uid LIMIT 1');
      $stmtOwner->execute([':fid' => $id, ':uid' => $_SESSION['usuario_id']]);
      if (!$stmtOwner->fetch()) {
          throw new RuntimeException('Acesso negado. Você não é o dono desta prova.');
      }
  }

  // Atualiza título e matéria
  $stmt = $pdo->prepare("UPDATE formularios SET titulo = :titulo, materia = :materia WHERE id = :id");
  $stmt->execute([
    ':titulo'  => $titulo !== '' ? $titulo : null,
    ':materia' => ($materia !== null && $materia !== '') ? $materia : null,
    ':id'      => $id
  ]);

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
