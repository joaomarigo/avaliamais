<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); echo json_encode([]); exit; }

$sql = "
  SELECT p.numero, a.letra
  FROM perguntas p
  JOIN alternativas a ON a.pergunta_id = p.id AND a.correta = 1
  WHERE p.formulario_id = :fid
  ORDER BY p.numero ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid'=>$id]);

$out = [];
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $out[(string)$r['numero']] = $r['letra'];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
