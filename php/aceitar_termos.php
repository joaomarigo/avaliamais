<?php
// /php/aceitar_termos.php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php'; // $pdo

header('Content-Type: application/json; charset=utf-8');

try {
  $usuarioId = (int)($_SESSION['usuario_id'] ?? $_SESSION['id'] ?? $_SESSION['user_id'] ?? 0);
  if ($usuarioId <= 0) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'err'=>'Não autenticado']);
    exit;
  }

  // 1) tenta pegar versao do corpo (json ou form)
  $versao = null;
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // JSON
    $raw = file_get_contents('php://input');
    if ($raw) {
      $js = json_decode($raw, true);
      if (json_last_error() === JSON_ERROR_NONE && isset($js['versao'])) {
        $versao = trim((string)$js['versao']);
      }
    }
    // form
    if (!$versao && isset($_POST['versao'])) {
      $versao = trim((string)$_POST['versao']);
    }
  }

  // 2) fallback: tenta BD (se existir)
  if (!$versao) {
    try {
      $st = $pdo->query("SELECT versao FROM termos_uso WHERE ativo=1 ORDER BY id DESC LIMIT 1");
      $versao = $st ? ($st->fetchColumn() ?: null) : null;
    } catch (Throwable $e) {
      $versao = null; // tabela pode não existir, ok
    }
  }

  // 3) fallback final para compatibilidade com termos no próprio arquivo
  if (!$versao) { $versao = 'v1.0'; }

  // Se já está aceito, retorna OK
  $chk = $pdo->prepare("SELECT (termos_versao_aceita = :v) AS aceitou FROM usuarios WHERE id = :id LIMIT 1");
  $chk->execute([':v'=>$versao, ':id'=>$usuarioId]);
  $jaAceito = (bool)$chk->fetchColumn();
  if ($jaAceito) {
    echo json_encode(['ok'=>true, 'versao'=>$versao, 'msg'=>'Já estava aceito']);
    exit;
  }

  // Registra aceite
  $stmt = $pdo->prepare("
    UPDATE usuarios
       SET termos_versao_aceita = :v,
           termos_aceitos_em    = NOW()
     WHERE id = :id
     LIMIT 1
  ");
  $stmt->execute([':v'=>$versao, ':id'=>$usuarioId]);

  // Mesmo que rowCount seja 0 (por algum edge), faça uma verificação final
  $chk->execute([':v'=>$versao, ':id'=>$usuarioId]);
  $okAgora = (bool)$chk->fetchColumn();

  if ($okAgora) {
    echo json_encode(['ok'=>true, 'versao'=>$versao]);
  } else {
    http_response_code(500);
    echo json_encode(['ok'=>false,'err'=>'Falha ao registrar aceite']);
  }
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'err'=>'Erro interno ao aceitar os termos']);
}
