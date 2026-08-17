<?php
session_start();
require_once __DIR__ . '/../config.php';

// Apenas coordenadores (e admins) podem acessar
if (strtolower($_SESSION['cargo'] ?? '') === 'professor') {
    die("Acesso negado.");
}

$instituicaoId = (int)($_SESSION['instituicao_id'] ?? 1);

// Processa formulário de adição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'adicionar') {
    $nomeTurma = trim($_POST['nome_turma'] ?? '');
    if (!empty($nomeTurma)) {
        $stmt = $pdo->prepare("INSERT INTO turmas (nome, instituicao_id) VALUES (:nome, :inst_id)");
        $stmt->execute([':nome' => $nomeTurma, ':inst_id' => $instituicaoId]);
        header("Location: turmas.php?sucesso=adicionado");
        exit;
    }
}

// Processa exclusão
if (isset($_GET['excluir'])) {
    $idExcluir = (int)$_GET['excluir'];
    $stmt = $pdo->prepare("DELETE FROM turmas WHERE id = :id AND instituicao_id = :inst_id");
    $stmt->execute([':id' => $idExcluir, ':inst_id' => $instituicaoId]);
    header("Location: turmas.php?sucesso=excluido");
    exit;
}

// Busca as turmas
$stmt = $pdo->prepare("SELECT * FROM turmas WHERE instituicao_id = :inst_id ORDER BY criado_em DESC");
$stmt->execute([':inst_id' => $instituicaoId]);
$turmas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Gestão de Turmas - Avalia+</title>
  <link rel="stylesheet" href="../css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; margin: 0; padding: 20px; color: #333; }
    .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    h1 { color: #1a3a7c; margin-bottom: 30px; display: flex; align-items: center; gap: 10px; border-bottom: 2px solid #eef0f5; padding-bottom: 15px; }
    
    .add-form { display: flex; gap: 15px; margin-bottom: 40px; }
    .add-form input { flex: 1; padding: 12px 15px; border: 1px solid #cbd5e0; border-radius: 8px; font-size: 16px; outline: none; }
    .add-form input:focus { border-color: #1a3a7c; }
    .btn-add { background: #1a3a7c; color: #fff; border: none; padding: 0 25px; border-radius: 8px; font-weight: bold; cursor: pointer; transition: 0.2s; }
    .btn-add:hover { background: #122859; }

    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { text-align: left; padding: 15px; border-bottom: 1px solid #eef0f5; }
    th { color: #718096; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; }
    td { font-size: 16px; color: #2d3748; font-weight: 500; }
    
    .btn-excluir { background: #fee2e2; color: #dc2626; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; transition: 0.2s; }
    .btn-excluir:hover { background: #dc2626; color: #fff; }
    
    .btn-voltar { display: inline-flex; align-items: center; gap: 8px; color: #4a5568; text-decoration: none; font-weight: bold; margin-bottom: 20px;}
    .btn-voltar:hover { color: #1a3a7c; }
  </style>
</head>
<body>

<div class="container">
    <a href="painel.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar ao Painel</a>
    <h1><i class="fas fa-users"></i> Gestão de Turmas</h1>
    
    <form method="POST" class="add-form">
        <input type="hidden" name="acao" value="adicionar">
        <input type="text" name="nome_turma" placeholder="Nome da nova turma (Ex: 1º Ano A)" required>
        <button type="submit" class="btn-add"><i class="fas fa-plus"></i> Adicionar</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Nome da Turma</th>
                <th style="width: 100px; text-align: center;">Ação</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($turmas)): ?>
            <tr>
                <td colspan="2" style="text-align: center; color: #718096;">Nenhuma turma cadastrada na escola.</td>
            </tr>
            <?php else: ?>
                <?php foreach ($turmas as $t): ?>
                <tr>
                    <td><?= htmlspecialchars($t['nome']) ?></td>
                    <td style="text-align: center;">
                        <a href="?excluir=<?= $t['id'] ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir esta turma?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('sucesso')) {
        let msg = urlParams.get('sucesso') === 'adicionado' ? 'Turma criada!' : 'Turma excluída!';
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg, showConfirmButton: false, timer: 3000 });
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>

</body>
</html>
