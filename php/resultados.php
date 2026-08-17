<?php
session_start();
require_once __DIR__ . '/config.php';

// Proteção de acesso
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$usuarioId   = (int)$_SESSION['usuario_id'];

// Filtro de tab (provas ou redacoes)
$tabAtiva = $_GET['tab'] ?? 'provas';
if (!in_array($tabAtiva, ['provas', 'redacoes'])) $tabAtiva = 'provas';

// ----- BUSCA DE PROVAS (COM RESPOSTAS) -----
$sqlProvas = "
    SELECT 
        f.id as form_id, 
        f.titulo, 
        COALESCE(f.materia, 'Sem Matéria') as materia, 
        ra.aluno_curso as turma,
        COUNT(DISTINCT ra.aluno_nome) as total_entregas,
        MAX(ra.data_resposta) as ultima_entrega
    FROM respostas_aluno ra
    JOIN perguntas p ON ra.pergunta_id = p.id
    JOIN formularios f ON p.formulario_id = f.id
";
$paramsProvas = [];
if ($cargoSessao !== 'coordenador') {
    $sqlProvas .= " WHERE f.criado_por = :uid ";
    $paramsProvas[':uid'] = $usuarioId;
}
$sqlProvas .= " GROUP BY f.id, f.titulo, f.materia, ra.aluno_curso ORDER BY ultima_entrega DESC";

$stmtP = $pdo->prepare($sqlProvas);
$stmtP->execute($paramsProvas);
$agrupamentoProvas = $stmtP->fetchAll(PDO::FETCH_ASSOC);


// ----- BUSCA DE REDAÇÕES (COM RESPOSTAS) -----
$sqlRedacoes = "
    SELECT 
        r.id as redacao_id, 
        r.titulo, 
        COALESCE(t.nome, 'Sem Turma') as turma,
        COUNT(ra.id) as total_entregas,
        MAX(ra.data_envio) as ultima_entrega
    FROM redacoes_aluno ra
    JOIN redacoes r ON ra.redacao_id = r.id
    JOIN usuarios u ON ra.usuario_id = u.id
    LEFT JOIN turmas t ON u.turma_id = t.id
";
$paramsRedacoes = [];
if ($cargoSessao !== 'coordenador') {
    $sqlRedacoes .= " WHERE r.criado_por = :uid ";
    $paramsRedacoes[':uid'] = $usuarioId;
}
$sqlRedacoes .= " GROUP BY r.id, r.titulo, t.nome ORDER BY ultima_entrega DESC";

$stmtRed = $pdo->prepare($sqlRedacoes);
$stmtRed->execute($paramsRedacoes);
$agrupamentoRedacoes = $stmtRed->fetchAll(PDO::FETCH_ASSOC);


// ---- SELECIONOU UMA TURMA ESPECÍFICA (PROVAS) ----
$ver_form_id = isset($_GET['ver_form']) ? (int)$_GET['ver_form'] : 0;
$ver_turma   = $_GET['ver_turma'] ?? '';
$alunos_turma = [];
$detalhes_prova = null;

if ($ver_form_id > 0 && $ver_turma !== '') {
    $stmtD = $pdo->prepare("SELECT titulo, materia FROM formularios WHERE id = :id");
    $stmtD->execute([':id' => $ver_form_id]);
    $detalhes_prova = $stmtD->fetch(PDO::FETCH_ASSOC);

    $sqlAlunos = "
        SELECT 
            ra.aluno_nome,
            SUM(ra.correta) as acertos,
            COUNT(ra.id) as total_respondidas,
            MAX(ra.data_resposta) as data_envio
        FROM respostas_aluno ra
        JOIN perguntas p ON ra.pergunta_id = p.id
        WHERE p.formulario_id = :fid AND ra.aluno_curso = :turma
        GROUP BY ra.aluno_nome
        ORDER BY aluno_nome ASC
    ";
    $stmtA = $pdo->prepare($sqlAlunos);
    $stmtA->execute([':fid' => $ver_form_id, ':turma' => $ver_turma]);
    $alunos_turma = $stmtA->fetchAll(PDO::FETCH_ASSOC);
}

// ---- SELECIONOU UMA TURMA ESPECÍFICA (REDAÇÕES) ----
$ver_red_id = isset($_GET['ver_redacao']) ? (int)$_GET['ver_redacao'] : 0;
$alunos_redacao = [];
$detalhes_redacao = null;

if ($ver_red_id > 0 && $ver_turma !== '') {
    $stmtD = $pdo->prepare("SELECT titulo FROM redacoes WHERE id = :id");
    $stmtD->execute([':id' => $ver_red_id]);
    $detalhes_redacao = $stmtD->fetch(PDO::FETCH_ASSOC);

    $stmtA = $pdo->prepare("
        SELECT ra.id, u.nome as aluno_nome, ra.data_envio, ra.texto, ra.nota, ra.feedback_ia 
        FROM redacoes_aluno ra
        JOIN usuarios u ON ra.usuario_id = u.id
        LEFT JOIN turmas t ON u.turma_id = t.id
        WHERE ra.redacao_id = :rid AND COALESCE(t.nome, 'Sem Turma') = :turma 
        ORDER BY u.nome ASC
    ");
    $stmtA->execute([':rid' => $ver_red_id, ':turma' => $ver_turma]);
    $alunos_redacao = $stmtA->fetchAll(PDO::FETCH_ASSOC);
}


// ----- FOTO E HEADER -----
$nomeUsuario = $_SESSION['nome'] ?? 'Coordenador';
$primeiroNome = explode(' ', trim($nomeUsuario))[0];
$cargoLabel = ucfirst($cargoSessao);
$FOTO_DEFAULT = ASSETS_URL . '/perfil_padrao.png';
$fotoUrlTopo = foto_public_url($_SESSION['foto'] ?? null) ?: $FOTO_DEFAULT;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resultados - Avalia+</title>
  <link rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../css/dashboard-lists.css">
  <style>
    .tabs { display: flex; gap: 15px; margin-bottom: 20px; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px; }
    .tab { 
        padding: 10px 20px; border-radius: 10px; cursor: pointer; font-weight: bold; 
        background: #f4f6fa; color: #4a5568; text-decoration: none; transition: 0.3s;
    }
    .tab.active { background: var(--azul); color: #fff; box-shadow: 0 4px 10px rgba(26,58,124,0.2); }
    .tab:hover:not(.active) { background: #e2e8f0; }

    .table-container { background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #eef0f5; overflow-x: auto; animation: fadeInUp 0.5s;}
    .table-container table { width: 100%; border-collapse: collapse; min-width: 600px; }
    .table-container th, .table-container td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    .table-container th { color: #718096; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; }
    .table-container td { color: #2d3748; font-size: 15px; font-weight: bold; }
    .table-container tbody tr { transition: background 0.2s; }
    .table-container tbody tr:hover { background: #f8fafc; }
    
    .badge { padding: 6px 12px; border-radius: 8px; font-size: 13px; font-weight: bold; }
    .badge-materia { background: #e8eefb; color: var(--azul); }
    .badge-nota { background: #dcfce7; color: #166534; font-size: 15px;}
    .btn-view { background: #fff; color: var(--azul); border: 2px solid var(--azul); padding: 6px 15px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; cursor: pointer;}
    .btn-view:hover { background: var(--azul); color: #fff; }
    
    .back-btn { margin-bottom: 20px; display: inline-flex; }
  </style>
</head>
<body>

  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= ASSETS_URL ?>/capelo_azul.png" alt="Ícone">
    </div>
    <img class="foto-perfil" id="perfilBtn" src="<?= htmlspecialchars($fotoUrlTopo) ?>" alt="Perfil">
  </div>

  <?php include __DIR__ . '/includes/menu_perfil.php'; ?>

  <div class="content">
    <div class="actions">
      <h1><i class="fas fa-chart-bar"></i> Resultados dos Alunos</h1>
    </div>

    <?php if ($ver_form_id > 0): ?>
        <!-- VISÃO DE ALUNOS DA TURMA (PROVAS) -->
        <a href="resultados.php?tab=provas" class="btn-view back-btn"><i class="fas fa-arrow-left"></i> Voltar para Turmas</a>
        
        <div class="table-container">
            <h3 style="margin: 0 0 5px 0; color: var(--azul);"><?= htmlspecialchars($detalhes_prova['titulo'] ?? 'Prova') ?></h3>
            <p style="color: #718096; margin: 0 0 20px 0; font-weight: bold;">
                <span class="badge badge-materia"><?= htmlspecialchars($detalhes_prova['materia'] ?? '') ?></span> 
                Turma: <?= htmlspecialchars($ver_turma) ?>
            </p>

            <table>
                <thead>
                    <tr>
                        <th>Nome do Aluno</th>
                        <th>Data de Envio</th>
                        <th>Acertos</th>
                        <th>Nota (Aproveitamento)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alunos_turma)): ?>
                        <tr><td colspan="4" style="text-align:center; padding: 30px; color: #a0aec0;">Nenhum aluno encontrado para esta turma.</td></tr>
                    <?php else: ?>
                        <?php foreach($alunos_turma as $aluno): 
                            $pct = $aluno['total_respondidas'] > 0 ? round(($aluno['acertos'] / $aluno['total_respondidas']) * 100, 1) : 0;
                            $corNota = $pct >= 60 ? '#166534' : ($pct >= 40 ? '#92400e' : '#991b1b');
                            $bgNota = $pct >= 60 ? '#dcfce7' : ($pct >= 40 ? '#fef3c7' : '#fee2e2');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($aluno['aluno_nome']) ?></td>
                            <td><i class="far fa-calendar-alt" style="color:#a0aec0;"></i> <?= date('d/m/Y H:i', strtotime($aluno['data_envio'])) ?></td>
                            <td><?= $aluno['acertos'] ?> / <?= $aluno['total_respondidas'] ?></td>
                            <td>
                                <span class="badge badge-nota" style="background: <?= $bgNota ?>; color: <?= $corNota ?>;">
                                    <?= number_format($pct, 1, ',', '.') ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($ver_red_id > 0): ?>
        <!-- VISÃO DE ALUNOS DA TURMA (REDAÇÕES) -->
        <a href="resultados.php?tab=redacoes" class="btn-view back-btn"><i class="fas fa-arrow-left"></i> Voltar para Turmas</a>
        
        <div class="table-container">
            <h3 style="margin: 0 0 5px 0; color: var(--azul);"><?= htmlspecialchars($detalhes_redacao['titulo'] ?? 'Redação') ?></h3>
            <p style="color: #718096; margin: 0 0 20px 0; font-weight: bold;">
                Turma: <?= htmlspecialchars($ver_turma) ?>
            </p>

            <table>
                <thead>
                    <tr>
                        <th>Nome do Aluno</th>
                        <th>Data de Envio</th>
                        <th>Texto Recebido</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alunos_redacao)): ?>
                        <tr><td colspan="4" style="text-align:center; padding: 30px; color: #a0aec0;">Nenhum aluno encontrado para esta turma.</td></tr>
                    <?php else: ?>
                        <?php foreach($alunos_redacao as $aluno): ?>
                        <tr>
                            <td><?= htmlspecialchars($aluno['aluno_nome']) ?></td>
                            <td><i class="far fa-calendar-alt" style="color:#a0aec0;"></i> <?= date('d/m/Y H:i', strtotime($aluno['data_envio'])) ?></td>
                            <td>
                                <button class="btn-view" onclick="alert('Redação enviada pelo aluno:\n\n<?= addslashes(str_replace(array('\r','\n'), array('','\n'), $aluno['texto'])) ?>')"><i class="fas fa-eye"></i> Ler Texto</button>
                            </td>
                            <td>
                                <span class="badge badge-materia">Aguardando Correção</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <!-- VISÃO DE TURMAS/PROVAS GERAL -->
        <div class="tabs">
            <a href="resultados.php?tab=provas" class="tab <?= $tabAtiva === 'provas' ? 'active' : '' ?>"><i class="fas fa-file-alt"></i> Provas</a>
            <a href="resultados.php?tab=redacoes" class="tab <?= $tabAtiva === 'redacoes' ? 'active' : '' ?>"><i class="fas fa-pen-nib"></i> Redações</a>
        </div>

        <?php if ($tabAtiva === 'provas'): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Matéria</th>
                            <th>Avaliação (Prova)</th>
                            <th>Turma / Curso</th>
                            <th>Entregas</th>
                            <th>Última Resposta</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($agrupamentoProvas)): ?>
                            <tr><td colspan="6" style="text-align:center; padding: 40px; color: #a0aec0;">Nenhum aluno respondeu às suas provas online ainda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($agrupamentoProvas as $linha): ?>
                            <tr>
                                <td><span class="badge badge-materia"><?= htmlspecialchars($linha['materia']) ?></span></td>
                                <td style="color: var(--azul);"><?= htmlspecialchars($linha['titulo']) ?></td>
                                <td><?= htmlspecialchars($linha['turma'] ?: 'Sem Turma') ?></td>
                                <td><i class="fas fa-users" style="color:#a0aec0;"></i> <?= $linha['total_entregas'] ?> alunos</td>
                                <td><i class="far fa-clock" style="color:#a0aec0;"></i> <?= date('d/m/Y H:i', strtotime($linha['ultima_entrega'])) ?></td>
                                <td>
                                    <a href="resultados.php?ver_form=<?= $linha['form_id'] ?>&ver_turma=<?= urlencode($linha['turma']) ?>" class="btn-view">
                                        Ver Notas <i class="fas fa-chevron-right"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($tabAtiva === 'redacoes'): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Proposta de Redação</th>
                            <th>Turma / Curso</th>
                            <th>Entregas (Online)</th>
                            <th>Última Resposta</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($agrupamentoRedacoes)): ?>
                            <tr><td colspan="5" style="text-align:center; padding: 40px; color: #a0aec0;">Nenhum aluno enviou redações online ainda. Envie o link para os alunos responderem.</td></tr>
                        <?php else: ?>
                            <?php foreach ($agrupamentoRedacoes as $linha): ?>
                            <tr>
                                <td style="color: var(--azul);"><?= htmlspecialchars($linha['titulo']) ?></td>
                                <td><?= htmlspecialchars($linha['turma'] ?: 'Sem Turma') ?></td>
                                <td><i class="fas fa-users" style="color:#a0aec0;"></i> <?= $linha['total_entregas'] ?> alunos</td>
                                <td><i class="far fa-clock" style="color:#a0aec0;"></i> <?= date('d/m/Y H:i', strtotime($linha['ultima_entrega'])) ?></td>
                                <td>
                                    <a href="resultados.php?ver_redacao=<?= $linha['redacao_id'] ?>&ver_turma=<?= urlencode($linha['turma']) ?>" class="btn-view">
                                        Ler Textos <i class="fas fa-chevron-right"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php endif; ?>

  </div>

  <script>
    // Scripts de Sidebar (mesmo comportamento das outras telas)
    const hamburger = document.getElementById('hamburger');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    if(hamburger) hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    if(closeSidebar) closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));

    const perfilBtn = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    if(perfilBtn) perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
    if(closePerfil) closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    
    document.addEventListener('click', (e) => {
      if (sidebar && !sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active');
      if (menuPerfil && !menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active');
    });

  </script>
<script src="../js/calendario-sidebar.js"></script>
</body>
</html>
