<?php
// ============================================================
//  proxy_groq.php  —  Proxy seguro para a API do Groq
//  A chave NUNCA é exposta ao front-end.
// ============================================================

// ---------- Configuração ----------
// Coloque sua chave no config.php (ou diretamente aqui como fallback)
include_once __DIR__ . '/config.php';

// A chave pode vir de:
//   1. Constante definida no config.php  →  define('GROQ_API_KEY', 'gsk_...');
//   2. Variável de ambiente              →  GROQ_API_KEY no .env / painel Hostinger
//   3. Fallback direto (menos seguro)    →  substitua '' pela chave

$GROQ_API_KEY = defined('GROQ_API_KEY')
    ? GROQ_API_KEY
    : (getenv('GROQ_API_KEY') ?: '');  // ← Hostinger: defina como variável de ambiente

$GROQ_MODEL   = 'llama-3.3-70b-versatile';
$GROQ_URL     = 'https://api.groq.com/openai/v1/chat/completions';

// ---------- Segurança ----------

// Só aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['ok' => false, 'message' => 'Método não permitido.']));
}

// (Opcional) Restringe ao próprio domínio — descomente se quiser
// $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
// if (!str_contains($origin, $_SERVER['HTTP_HOST'])) {
//     http_response_code(403);
//     exit(json_encode(['ok' => false, 'message' => 'Origem não permitida.']));
// }

// Chave configurada?
if (!$GROQ_API_KEY) {
    http_response_code(500);
    exit(json_encode(['ok' => false, 'message' => 'Chave da API não configurada no servidor.']));
}

// ---------- Lê o body enviado pelo front-end ----------
$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!isset($data['prompt']) || trim($data['prompt']) === '') {
    http_response_code(400);
    exit(json_encode(['ok' => false, 'message' => 'Prompt ausente.']));
}

$prompt      = trim($data['prompt']);
$temperature = isset($data['temperature']) ? (float) $data['temperature'] : 0.7;
$max_tokens  = isset($data['max_tokens'])  ? (int)   $data['max_tokens']  : 4096;

// ---------- Monta a requisição para o Groq ----------
$payload = json_encode([
    'model'       => $GROQ_MODEL,
    'temperature' => $temperature,
    'max_tokens'  => $max_tokens,
    'messages'    => [
        ['role' => 'user', 'content' => $prompt]
    ]
]);

// ---------- Hash do prompt para cache ----------
$promptHash = md5($payload);

// ---------- Verifica Cache (24 horas) ----------
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ia_cache (
            hash VARCHAR(32) PRIMARY KEY,
            resposta LONGTEXT NOT NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ");

    $stmtCache = $pdo->prepare("SELECT resposta FROM ia_cache WHERE hash = ? AND criado_em > (NOW() - INTERVAL 24 HOUR) LIMIT 1");
    $stmtCache->execute([$promptHash]);
    if ($cached = $stmtCache->fetchColumn()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(200);
        echo $cached;
        exit;
    }
} catch (Exception $e) {
    // Ignora erro de cache e prossegue para a API
}

// ---------- Monta a requisição para o Groq ----------
$ch = curl_init($GROQ_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $GROQ_API_KEY,
    ],
    CURLOPT_TIMEOUT        => 60,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

// ---------- Trata erros de rede ----------
if ($curlErr || $httpCode !== 200) {
    http_response_code(502);
    exit(json_encode(['ok' => false, 'message' => 'Erro na IA: ' . ($curlErr ?: $response)]));
}

// ---------- Salva no Cache e Retorna ----------
try {
    $stmtInsert = $pdo->prepare("
        INSERT INTO ia_cache (hash, resposta, criado_em) 
        VALUES (?, ?, NOW()) 
        ON DUPLICATE KEY UPDATE resposta = VALUES(resposta), criado_em = NOW()
    ");
    $stmtInsert->execute([$promptHash, $response]);
} catch (Exception $e) { }

header('Content-Type: application/json; charset=utf-8');
http_response_code($httpCode);
echo $response;