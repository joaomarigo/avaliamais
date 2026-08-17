<?php
session_start();
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['erro_cadastro'] = 'Método inválido.';
    header('Location: cadastro_aluno.php');
    exit;
}

$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';
$codigo = trim($_POST['codigo_acesso'] ?? '');
$turmaId = empty($_POST['turma_id']) ? null : (int)$_POST['turma_id'];

if (empty($nome) || empty($email) || empty($senha) || empty($codigo)) {
    $_SESSION['erro_cadastro'] = 'Todos os campos são obrigatórios.';
    header('Location: cadastro_aluno.php');
    exit;
}

try {
    // 1. Validar se o código de acesso existe em alguma instituição
    $stmtInst = $pdo->prepare("SELECT id FROM instituicoes WHERE codigo_acesso = :codigo AND ativo = 1 LIMIT 1");
    $stmtInst->execute([':codigo' => $codigo]);
    $inst_id = $stmtInst->fetchColumn();

    if (!$inst_id) {
        $_SESSION['erro_cadastro'] = 'Código de acesso inválido ou escola não encontrada.';
        header('Location: cadastro_aluno.php');
        exit;
    }

    // 2. Verificar se o e-mail já está em uso
    $stmtEmail = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
    $stmtEmail->execute([':email' => $email]);
    if ($stmtEmail->fetchColumn()) {
        $_SESSION['erro_cadastro'] = 'Este e-mail já está em uso por outra conta.';
        header('Location: cadastro_aluno.php');
        exit;
    }

    // 3. Cadastrar o aluno
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    
    $stmtInsert = $pdo->prepare("
        INSERT INTO usuarios (nome, email, senha_hash, cargo, escola, materias, instituicao_id, turma_id, criado_em)
        VALUES (:nome, :email, :senha, 'aluno', 'Aluno', 'Aluno', :inst_id, :turma_id, NOW())
    ");
    
    $stmtInsert->execute([
        ':nome' => $nome,
        ':email' => $email,
        ':senha' => $senha_hash,
        ':inst_id' => $inst_id,
        ':turma_id' => $turmaId
    ]);

    $_SESSION['sucesso_cadastro'] = 'Cadastro realizado com sucesso! Faça seu login.';
    header('Location: cadastro_aluno.php');
    exit;

} catch (PDOException $e) {
    $_SESSION['erro_cadastro'] = 'Erro no servidor ao processar o cadastro.';
    header('Location: cadastro_aluno.php');
    exit;
}
