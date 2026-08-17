<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

session_start();

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      http_response_code(405); echo json_encode(['ok'=>false,'message'=>'Método inválido']); exit;
  }

  $raw = file_get_contents('php://input');
  $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

  if (!isset($_SESSION['usuario_id'])) {
      http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Usuário não autenticado']); exit;
  }

  if (!isset($payload['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $payload['csrf_token'])) {
      http_response_code(403); echo json_encode(['ok'=>false,'message'=>'CSRF token inválido']); exit;
  }

  $formulario_id = (int)($payload['formulario_id'] ?? 0);
  $gabarito      = $payload['gabarito'] ?? []; // {"1":"B","2":"D",...}
  if ($formulario_id <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'message'=>'formulario_id inválido']); exit; }

  // Verifica dono
  if (($_SESSION['cargo'] ?? '') !== 'coordenador') {
      $stmtOwner = $pdo->prepare('SELECT id FROM formularios WHERE id = :fid AND criado_por = :uid LIMIT 1');
      $stmtOwner->execute([':fid' => $formulario_id, ':uid' => $_SESSION['usuario_id']]);
      if (!$stmtOwner->fetch()) {
          http_response_code(403); echo json_encode(['ok'=>false,'message'=>'Acesso negado. Você não é o dono desta prova.']); exit;
      }
  }

  $pdo->beginTransaction();

  // map numero->pergunta_id
  $stmt = $pdo->prepare('SELECT id, numero FROM perguntas WHERE formulario_id = :fid');
  $stmt->execute([':fid'=>$formulario_id]);
  $map = [];
  while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) $map[(int)$r['numero']] = (int)$r['id'];

  // zera
  $pdo->prepare('
    UPDATE alternativas a
    INNER JOIN perguntas p ON p.id = a.pergunta_id
    SET a.correta = 0
    WHERE p.formulario_id = :fid
  ')->execute([':fid'=>$formulario_id]);

  // marca corretas
  $upd = $pdo->prepare('UPDATE alternativas SET correta = 1 WHERE pergunta_id = :pid AND letra = :letra');
  foreach ($gabarito as $nStr => $L) {
    $pid = $map[(int)$nStr] ?? 0;
    $letra = strtoupper(trim((string)$L));
    if ($pid && in_array($letra,['A','B','C','D'],true)) $upd->execute([':pid'=>$pid, ':letra'=>$letra]);
  }

  $pdo->commit();
  echo json_encode(['ok'=>true]);

} catch (Throwable $e) {
  if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
