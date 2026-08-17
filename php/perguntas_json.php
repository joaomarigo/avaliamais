<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { echo json_encode(['ok'=>true,'questoes'=>[]]); exit; }

$sql = "
  SELECT p.id AS pergunta_id, p.numero, p.titulo, p.enunciado,
         a.letra, a.texto AS alternativa_texto, a.correta
  FROM perguntas p
  LEFT JOIN alternativas a ON a.pergunta_id = p.id
  WHERE p.formulario_id = :fid
  ORDER BY p.numero ASC, FIELD(a.letra,'A','B','C','D')
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid'=>$id]);

$byNum = [];
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $n = (int)$r['numero'];
  if (!isset($byNum[$n])) {
    $byNum[$n] = [
      'pergunta_id' => (int)$r['pergunta_id'],
      'numero'      => $n,
      'titulo'      => (string)$r['titulo'],
      'enunciado'   => (string)$r['enunciado'],
      'alternativas'=> ['A'=>'','B'=>'','C'=>'','D'=>''],
      'correta'     => null,
    ];
  }
  if ($r['letra']) {
    $byNum[$n]['alternativas'][$r['letra']] = (string)$r['alternativa_texto'];
    if ((int)$r['correta'] === 1) $byNum[$n]['correta'] = $r['letra'];
  }
}
ksort($byNum);
echo json_encode(['ok'=>true,'questoes'=>array_values($byNum)], JSON_UNESCAPED_UNICODE);
