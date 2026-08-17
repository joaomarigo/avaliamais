<?php
session_start();
require_once __DIR__ . '/../config.php';

$cargoSessao = strtolower($_SESSION['cargo'] ?? '');
if ($cargoSessao === 'aluno') {
    header('Location: ../login.php'); exit;
}

$instId = (int)($_SESSION['instituicao_id'] ?? 1);

// ── Cards gerais ──────────────────────────────────────────
$totalAlunos = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE cargo='aluno' AND instituicao_id=:i");
$totalAlunos->execute([':i'=>$instId]);
$totalAlunos = (int)$totalAlunos->fetchColumn();

$totalTurmas = $pdo->prepare("SELECT COUNT(*) FROM turmas WHERE instituicao_id=:i");
$totalTurmas->execute([':i'=>$instId]);
$totalTurmas = (int)$totalTurmas->fetchColumn();

$totalProvas = $pdo->prepare("SELECT COUNT(*) FROM formularios WHERE instituicao_id=:i");
$totalProvas->execute([':i'=>$instId]);
$totalProvas = (int)$totalProvas->fetchColumn();

$totalRedacoes = $pdo->prepare("SELECT COUNT(*) FROM redacoes WHERE instituicao_id=:i");
$totalRedacoes->execute([':i'=>$instId]);
$totalRedacoes = (int)$totalRedacoes->fetchColumn();

// Média geral de acerto nas provas
$mediaGeral = $pdo->prepare("
    SELECT ROUND(AVG(ra.correta)*100, 1)
    FROM respostas_aluno ra
    JOIN usuarios u ON u.id = ra.usuario_id
    WHERE u.instituicao_id = :i
");
$mediaGeral->execute([':i'=>$instId]);
$mediaGeral = $mediaGeral->fetchColumn() ?: 0;

// ── Desempenho por Turma ──────────────────────────────────
$turmasStmt = $pdo->prepare("
    SELECT 
        t.id,
        t.nome AS turma_nome,
        COUNT(DISTINCT u.id) AS total_alunos,
        COUNT(DISTINCT ra.usuario_id) AS alunos_com_prova,
        ROUND(AVG(ra.correta)*100, 1) AS media_acerto,
        COUNT(DISTINCT red_a.usuario_id) AS alunos_com_redacao,
        ROUND(AVG(red_a.nota), 1) AS media_redacao
    FROM turmas t
    LEFT JOIN usuarios u ON u.turma_id = t.id
    LEFT JOIN respostas_aluno ra ON ra.usuario_id = u.id
    LEFT JOIN redacoes_aluno red_a ON red_a.usuario_id = u.id
    WHERE t.instituicao_id = :i
    GROUP BY t.id, t.nome
    ORDER BY t.nome
");
$turmasStmt->execute([':i'=>$instId]);
$turmasData = $turmasStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Ranking de Alunos (top 10) ────────────────────────────
$rankingStmt = $pdo->prepare("
    SELECT 
        u.nome,
        t.nome AS turma,
        COUNT(ra.id) AS respostas,
        ROUND(AVG(ra.correta)*100, 1) AS media_acerto,
        COUNT(DISTINCT red_a.id) AS redacoes_enviadas
    FROM usuarios u
    LEFT JOIN turmas t ON t.id = u.turma_id
    LEFT JOIN respostas_aluno ra ON ra.usuario_id = u.id
    LEFT JOIN redacoes_aluno red_a ON red_a.usuario_id = u.id
    WHERE u.cargo = 'aluno' AND u.instituicao_id = :i
    GROUP BY u.id, u.nome, t.nome
    HAVING respostas > 0
    ORDER BY media_acerto DESC, respostas DESC
    LIMIT 10
");
$rankingStmt->execute([':i'=>$instId]);
$ranking = $rankingStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Provas com desempenho ─────────────────────────────────
$provasStmt = $pdo->prepare("
    SELECT 
        f.id,
        f.titulo,
        t.nome AS turma,
        COUNT(DISTINCT ra.usuario_id) AS participantes,
        ROUND(AVG(ra.correta)*100, 1) AS media_acerto
    FROM formularios f
    LEFT JOIN turmas t ON t.id = f.turma_id
    LEFT JOIN perguntas p ON p.formulario_id = f.id
    LEFT JOIN respostas_aluno ra ON ra.pergunta_id = p.id
    WHERE f.instituicao_id = :i
    GROUP BY f.id, f.titulo, t.nome
    ORDER BY f.criado_em DESC
    LIMIT 10
");
$provasStmt->execute([':i'=>$instId]);
$provasData = $provasStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Relatórios - Avalia+</title>
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Questrial',sans-serif; }
    body { background:#f2f4f8; min-height:100vh; padding:40px 20px; color:#333; }

    .container { max-width:1100px; margin:0 auto; }

    .btn-voltar { display:inline-flex; align-items:center; gap:8px; color:#4a5568; text-decoration:none; font-weight:bold; margin-bottom:30px; transition:color .2s; }
    .btn-voltar:hover { color:#1a3a7c; }

    h1 { color:#1a3a7c; font-size:28px; margin-bottom:30px; display:flex; align-items:center; gap:12px; }

    /* ── Cards Gerais ── */
    .cards-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:20px; margin-bottom:35px; }
    .card { background:#fff; border-radius:16px; padding:24px 20px; box-shadow:0 4px 15px rgba(0,0,0,.06); text-align:center; transition:transform .2s; }
    .card:hover { transform:translateY(-4px); }
    .card .icon { font-size:32px; margin-bottom:10px; }
    .card .num  { font-size:36px; font-weight:bold; color:#1a3a7c; }
    .card .label{ font-size:13px; color:#718096; margin-top:4px; }
    .card.verde .num  { color:#16a34a; }
    .card.laranja .num{ color:#ea580c; }
    .card.roxo .num   { color:#7c3aed; }

    /* ── Seções ── */
    .section { background:#fff; border-radius:20px; padding:28px; box-shadow:0 4px 15px rgba(0,0,0,.06); margin-bottom:28px; }
    .section h2 { font-size:18px; color:#1a3a7c; margin-bottom:20px; display:flex; align-items:center; gap:10px; border-bottom:2px solid #eef0f5; padding-bottom:12px; }

    /* ── Tabelas ── */
    table { width:100%; border-collapse:collapse; }
    th { text-align:left; font-size:13px; color:#718096; padding:10px 14px; border-bottom:2px solid #eef0f5; }
    td { padding:12px 14px; font-size:14px; border-bottom:1px solid #f2f4f8; vertical-align:middle; }
    tr:last-child td { border-bottom:none; }
    tr:hover td { background:#fafbff; }

    /* ── Barra de progresso ── */
    .barra-wrap { width:100%; background:#eef0f5; border-radius:30px; height:10px; min-width:80px; }
    .barra-fill  { height:10px; border-radius:30px; background:linear-gradient(90deg,#3b82f6,#1a3a7c); transition:width .6s ease; }
    .barra-fill.verde  { background:linear-gradient(90deg,#22c55e,#16a34a); }
    .barra-fill.laranja{ background:linear-gradient(90deg,#fb923c,#ea580c); }

    .badge-turma { background:#e8eefb; color:#1a3a7c; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    .badge-turma.vazio { background:#f1f5f9; color:#94a3b8; }

    .medal { font-size:20px; }

    /* ── Empty state ── */
    .empty { text-align:center; padding:40px; color:#94a3b8; }
    .empty i { font-size:40px; margin-bottom:12px; display:block; }

    @media(max-width:600px){
      .cards-grid { grid-template-columns:repeat(2,1fr); }
      table { font-size:12px; }
      th,td { padding:8px; }
    }
  </style>
</head>
<body>

<div class="container">
  <a href="../inicio.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar ao Painel</a>
  <h1><i class="fas fa-chart-bar"></i> Relatórios & Desempenho</h1>

  <!-- ── Cards Gerais ── -->
  <div class="cards-grid">
    <div class="card">
      <div class="icon">🎓</div>
      <div class="num"><?= $totalAlunos ?></div>
      <div class="label">Alunos cadastrados</div>
    </div>
    <div class="card">
      <div class="icon">🏫</div>
      <div class="num"><?= $totalTurmas ?></div>
      <div class="label">Turmas ativas</div>
    </div>
    <div class="card verde">
      <div class="icon">📝</div>
      <div class="num"><?= $totalProvas ?></div>
      <div class="label">Provas criadas</div>
    </div>
    <div class="card laranja">
      <div class="icon">✍️</div>
      <div class="num"><?= $totalRedacoes ?></div>
      <div class="label">Redações publicadas</div>
    </div>
    <div class="card roxo">
      <div class="icon">🎯</div>
      <div class="num"><?= $mediaGeral ?>%</div>
      <div class="label">Média geral de acertos</div>
    </div>
  </div>

  <!-- ── Desempenho por Turma ── -->
  <div class="section">
    <h2><i class="fas fa-users"></i> Desempenho por Turma</h2>
    <?php if (empty($turmasData)): ?>
      <div class="empty"><i class="fas fa-users-slash"></i> Nenhuma turma cadastrada ainda.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Turma</th>
          <th>Alunos</th>
          <th>Fizeram provas</th>
          <th>Média em provas</th>
          <th>Média em redações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($turmasData as $t): ?>
        <tr>
          <td><strong><?= htmlspecialchars($t['turma_nome']) ?></strong></td>
          <td><?= $t['total_alunos'] ?></td>
          <td><?= $t['alunos_com_prova'] ?> / <?= $t['total_alunos'] ?></td>
          <td>
            <?php $m = (float)$t['media_acerto']; ?>
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="barra-wrap"><div class="barra-fill <?= $m>=70?'verde':($m>=40?'':'laranja') ?>" style="width:<?= min($m,100) ?>%"></div></div>
              <span style="font-weight:bold;min-width:36px"><?= $m ?: '-' ?><?= $m ? '%' : '' ?></span>
            </div>
          </td>
          <td><?= $t['media_redacao'] ? number_format($t['media_redacao'],1) . ' / 10' : '-' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- ── Ranking de Alunos ── -->
  <div class="section">
    <h2><i class="fas fa-trophy"></i> Ranking de Alunos</h2>
    <?php if (empty($ranking)): ?>
      <div class="empty"><i class="fas fa-medal"></i> Nenhum aluno respondeu provas ainda.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Aluno</th>
          <th>Turma</th>
          <th>Média de acertos</th>
          <th>Redações enviadas</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ranking as $i => $a): ?>
        <tr>
          <td>
            <?php if ($i===0): ?><span class="medal">🥇</span>
            <?php elseif ($i===1): ?><span class="medal">🥈</span>
            <?php elseif ($i===2): ?><span class="medal">🥉</span>
            <?php else: ?><strong><?= $i+1 ?></strong>
            <?php endif; ?>
          </td>
          <td><strong><?= htmlspecialchars($a['nome']) ?></strong></td>
          <td>
            <?php if ($a['turma']): ?>
              <span class="badge-turma"><?= htmlspecialchars($a['turma']) ?></span>
            <?php else: ?>
              <span class="badge-turma vazio">Sem turma</span>
            <?php endif; ?>
          </td>
          <td>
            <?php $ma = (float)$a['media_acerto']; ?>
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="barra-wrap"><div class="barra-fill <?= $ma>=70?'verde':($ma>=40?'':'laranja') ?>" style="width:<?= min($ma,100) ?>%"></div></div>
              <span style="font-weight:bold;min-width:36px"><?= $ma ?>%</span>
            </div>
          </td>
          <td style="text-align:center"><?= $a['redacoes_enviadas'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- ── Desempenho por Prova ── -->
  <div class="section">
    <h2><i class="fas fa-file-alt"></i> Provas — Participação e Desempenho</h2>
    <?php if (empty($provasData)): ?>
      <div class="empty"><i class="fas fa-file-excel"></i> Nenhuma prova criada ainda.</div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Prova</th>
          <th>Turma</th>
          <th>Participantes</th>
          <th>Média de acertos</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($provasData as $p): ?>
        <tr>
          <td><strong><?= htmlspecialchars($p['titulo']) ?></strong></td>
          <td>
            <?php if ($p['turma']): ?>
              <span class="badge-turma"><?= htmlspecialchars($p['turma']) ?></span>
            <?php else: ?>
              <span class="badge-turma vazio">Todas as turmas</span>
            <?php endif; ?>
          </td>
          <td><?= $p['participantes'] ?> aluno<?= $p['participantes']!=1?'s':'' ?></td>
          <td>
            <?php $mp = (float)$p['media_acerto']; ?>
            <?php if ($mp > 0): ?>
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="barra-wrap"><div class="barra-fill <?= $mp>=70?'verde':($mp>=40?'':'laranja') ?>" style="width:<?= min($mp,100) ?>%"></div></div>
              <span style="font-weight:bold;min-width:36px"><?= $mp ?>%</span>
            </div>
            <?php else: ?>
              <span style="color:#94a3b8">Sem respostas ainda</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
