<?php
/* ============================
 *   DETECÇÃO AUTOMÁTICA DE AMBIENTE
 * ============================ */
$appEnv = getenv('APP_ENV') ?: 'local'; // 'docker', 'local', 'production'

$isLocalhost = in_array($appEnv, ['local', 'docker']);

/* ============================
 *   DB (PDO)
 * ============================ */
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_NAME = getenv('DB_NAME') ?: 'avaliamais';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_CHAR = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHAR}";
$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
  $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
  error_log("Erro de conexão ao banco de dados: " . $e->getMessage());
  http_response_code(500);
  echo "Ocorreu um erro interno. Por favor, tente novamente mais tarde.";
  exit;
}

/* ============================
 *   PATHS / URLs DO PROJETO
 * ============================ */
// Define BASE_URL baseado no ambiente
$appEnv = getenv('APP_ENV') ?: 'local';
$isLocalhost = in_array($appEnv, ['local', 'docker']);

if ($appEnv === 'docker') {
    define('BASE_URL', '');           // Docker: raiz
} elseif ($appEnv === 'local') {
    define('BASE_URL', '/avaliamais'); // XAMPP: subpasta
} else {
    define('BASE_URL', '');           // Produção: raiz
}

define('ASSETS_URL', rtrim(BASE_URL, '/').'/assets');

// Caminho FÍSICO (disco) para salvar fotos
if ($isLocalhost) {
    // Localhost (Windows/XAMPP)
    define(
      'UPLOAD_PERFIS_DIR',
      rtrim(dirname(__DIR__), DIRECTORY_SEPARATOR)
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'perfis'
    );
} else {
    // Produção (Hostinger - Linux)
    define(
      'UPLOAD_PERFIS_DIR',
      rtrim(dirname(__DIR__), DIRECTORY_SEPARATOR)
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'perfis'
    );
}

// Caminho RELATIVO que vai para o BD (e depois vira URL pública)
define('UPLOAD_PERFIS_URL', rtrim(BASE_URL, '/').'/uploads/perfis');

// Garante que a pasta exista
if (!is_dir(UPLOAD_PERFIS_DIR)) {
  @mkdir(UPLOAD_PERFIS_DIR, 0775, true);
}

/* ============================
 *   Helper de URL da foto
 * ============================ */
if (!function_exists('foto_public_url')) {
  function foto_public_url(?string $path): string {
    // Sem foto => padrão
    if (!$path || trim($path) === '') {
      return ASSETS_URL . '/perfil_padrao.png';
    }

    $path = trim($path);

    // Já é absoluta?
    if (preg_match('#^https?://#i', $path)) return $path;

    // Se já vier com a BASE_URL, devolve como está
    $base = rtrim(BASE_URL, '/').'/';
    if (BASE_URL !== '' && strpos($path, $base) === 0) return $path;

    // Só nome de arquivo? joga na pasta pública de perfis
    if (strpos($path, '/') === false) {
      $path = UPLOAD_PERFIS_URL . '/' . $path;
      return $path;
    }

    // Garante barra inicial e prefixa BASE_URL
    if ($path[0] !== '/') $path = '/'.ltrim($path, '/');
    
    // Se BASE_URL está vazio (produção), não adiciona barra duplicada
    if (BASE_URL === '') {
        return $path;
    }
    
    return rtrim(BASE_URL, '/') . $path;
  }
}

define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: '');