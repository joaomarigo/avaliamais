<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

// Garante exceptions
try { $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); } catch (Throwable $e) {}

function fail(int $code, string $msg) {
  http_response_code($code);
  echo json_encode(['ok'=>false, 'message'=>$msg], JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($_SESSION['usuario_id'])) {
    fail(401, 'Usuário não autenticado.');
}

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      fail(405, 'Método inválido.');
  }

  $raw = file_get_contents('php://input');
  if ($raw === '' || $raw === false) fail(400, 'Corpo vazio.');
  $payload = json_decode($raw, true);
  if (!is_array($payload)) fail(400, 'JSON inválido.');

  if (!isset($payload['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $payload['csrf_token'])) {
      fail(403, 'CSRF token inválido.');
  }

  $formulario_id = (int)($payload['formulario_id'] ?? 0);
  $questoes = $payload['questoes'] ?? null;

  if ($formulario_id <= 0) fail(400, 'formulario_id inválido.');
  if (!is_array($questoes)) fail(400, 'questoes ausentes ou inválidas.');

  // Verifica se o formulário pertence ao usuário
  $stmtOwner = $pdo->prepare('SELECT id FROM formularios WHERE id = :fid AND criado_por = :uid LIMIT 1');
  $stmtOwner->execute([':fid' => $formulario_id, ':uid' => $_SESSION['usuario_id']]);
  if (!$stmtOwner->fetch()) {
      fail(403, 'Acesso negado. Você não é o dono desta prova.');
  }

  $pdo->beginTransaction();

  // Limpa as alternativas e perguntas do formulário
  $pdo->prepare('
    DELETE a FROM alternativas a
    INNER JOIN perguntas p ON p.id = a.pergunta_id
    WHERE p.formulario_id = :fid
  ')->execute([':fid'=>$formulario_id]);

  $pdo->prepare('DELETE FROM perguntas WHERE formulario_id = :fid')
      ->execute([':fid'=>$formulario_id]);

  // Insere novamente
  $insPerg = $pdo->prepare('
    INSERT INTO perguntas (formulario_id, numero, titulo, enunciado)
    VALUES (:fid, :numero, :titulo, :enunciado)
  ');
  $insAlt = $pdo->prepare('
    INSERT INTO alternativas (pergunta_id, letra, texto, correta)
    VALUES (:pid, :letra, :texto, :correta)
  ');

  $inseridasPerg = 0;
  $inseridasAlt  = 0;

  $numero = 0;
  foreach ($questoes as $q) {
    $numero++;
    $titulo    = trim((string)($q['titulo'] ?? ''));
    $enunciado = trim((string)($q['enunciado'] ?? ''));
    $alts      = $q['alternativas'] ?? [];
    $correta   = strtoupper(trim((string)($q['correta'] ?? ''))); // 'A'..'D' ou null

    $insPerg->execute([
      ':fid'=>$formulario_id,
      ':numero'=>$numero,
      ':titulo'=>$titulo,
      ':enunciado'=>$enunciado
    ]);
    $pid = (int)$pdo->lastInsertId();
    $inseridasPerg++;

    foreach (['A','B','C','D'] as $i => $L) {
      $texto = trim((string)($alts[$i] ?? ''));
      $insAlt->execute([
        ':pid'=>$pid, ':letra'=>$L, ':texto'=>$texto, ':correta'=>($correta===$L?1:0)
      ]);
      $inseridasAlt++;
    }
  }

  $pdo->commit();
  echo json_encode([
    'ok'=>true,
    'formulario_id'=>$formulario_id,
    'perguntas_inseridas'=>$inseridasPerg,
    'alternativas_inseridas'=>$inseridasAlt
  ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
  fail(500, $e->getMessage());
}
