<?php
session_start();
require_once __DIR__ . '/../config.php';

// Verifica se é aluno
if (strtolower($_SESSION['cargo'] ?? '') !== 'aluno') {
    header('Location: ../login.php');
    exit;
}

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
$redacaoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($redacaoId <= 0) {
    die("Redação inválida.");
}

// Busca a redação enviada pelo aluno
$stmt = $pdo->prepare("
    SELECT ra.id AS redacao_aluno_id, ra.texto, ra.nota, r.tema 
    FROM redacoes_aluno ra
    JOIN redacoes r ON r.id = ra.redacao_id
    WHERE ra.usuario_id = :uid AND ra.redacao_id = :rid
    LIMIT 1
");
$stmt->execute([':uid' => $usuarioId, ':rid' => $redacaoId]);
$redacaoAluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$redacaoAluno) {
    die("Você ainda não enviou esta redação. <a href='painel.php'>Voltar ao painel</a>");
}

if ($redacaoAluno['nota'] !== null) {
    // Já corrigida
    header("Location: resultado_redacao.php?id=" . $redacaoId);
    exit;
}

// Configurações da API da Groq
$apiKey = GROQ_API_KEY;
$endpoint = "https://api.groq.com/openai/v1/chat/completions";

$prompt = "Você é um professor corretor rigoroso do ENEM.
O tema da redação proposta foi: \"{$redacaoAluno['tema']}\".
O texto escrito pelo aluno foi:
\"{$redacaoAluno['texto']}\"

Avalie a redação do aluno seguindo as 5 competências do ENEM.
Retorne sua resposta ESTRITAMENTE em formato JSON com as seguintes chaves:
- \"nota\": um número inteiro de 0 a 1000.
- \"feedback\": um texto em formato HTML detalhado, contendo parágrafos (<p>), listas (<ul><li>) dos pontos fortes e dos pontos que precisam de melhoria para alcançar a nota máxima. Não use markdown no HTML.

Retorne APENAS o JSON, sem texto antes ou depois.";

$data = [
    "model" => "llama3-70b-8192",
    "messages" => [
        [
            "role" => "system",
            "content" => "Você é um corretor automático que retorna apenas JSON."
        ],
        [
            "role" => "user",
            "content" => $prompt
        ]
    ],
    "temperature" => 0.2,
    "response_format" => ["type" => "json_object"]
];

$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 30s de timeout

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($httpCode === 200 && $response) {
    $result = json_decode($response, true);
    $content = $result['choices'][0]['message']['content'] ?? '';
    
    $jsonStart = strpos($content, '{');
    $jsonEnd = strrpos($content, '}');
    if ($jsonStart !== false && $jsonEnd !== false) {
        $content = substr($content, $jsonStart, $jsonEnd - $jsonStart + 1);
    }
    
    $aiData = json_decode($content, true);
    
    if (json_last_error() === JSON_ERROR_NONE && isset($aiData['nota']) && isset($aiData['feedback'])) {
        $nota = (float)$aiData['nota'];
        $feedback = $aiData['feedback'];
        
        // Atualiza no banco
        $stmtUpdate = $pdo->prepare("UPDATE redacoes_aluno SET nota = :nota, feedback_ia = :feedback WHERE id = :id");
        $stmtUpdate->execute([
            ':nota' => $nota,
            ':feedback' => $feedback,
            ':id' => $redacaoAluno['redacao_aluno_id']
        ]);
        
        header("Location: resultado_redacao.php?id=" . $redacaoId);
        exit;
    }
}

// Se chegou aqui, deu algum erro
die("Desculpe, ocorreu um erro ao corrigir sua redação usando a IA. Tente novamente mais tarde. <br><a href='painel.php'>Voltar ao painel</a>");
