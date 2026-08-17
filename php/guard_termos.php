<?php
// /php/guard_termos.php
if (!isset($_SESSION['usuario_id'])) { return; } // se não logado, não checa

// pega usuário + versão ativa
$st = $pdo->prepare("SELECT u.termos_versao_aceita, t.versao AS versao_ativa
                     FROM usuarios u
                     CROSS JOIN (SELECT versao FROM termos_uso WHERE ativo=1 ORDER BY id DESC LIMIT 1) t
                     WHERE u.id = :id
                     LIMIT 1");
$st->execute([':id' => (int)$_SESSION['usuario_id']]);
$row = $st->fetch();

$precisaAceitar = false;
if ($row) {
  $precisaAceitar = ($row['versao_ativa'] ?? null) && ($row['termos_versao_aceita'] ?? null) !== $row['versao_ativa'];
} else {
  $precisaAceitar = true;
}

// Bloqueia requisições AJAX a features antes da aceitação (opcional)
if ($precisaAceitar && isset($_GET['ajax'])) {
  http_response_code(428); // Precondition Required
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>false,'err'=>'Aceite os Termos de Uso para continuar.']);
  exit;
}

// Você pode também redirecionar para inicio.php, mas como teremos modal lá, basta isso.
