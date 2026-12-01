<?php
/**
 * Vercel Serverless Front-Controller Router for KasirKita.
 * Routes web & API requests to their target PHP script while keeping
 * relative paths and database-backed PHP sessions working smoothly.
 */

$rootDir = realpath(__DIR__ . '/..');
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Normalize directory index routes
if ($requestPath === '/' || $requestPath === '') {
    $requestPath = '/index.php';
} elseif (preg_match('#^/(admin|pos|kitchen)/?$#', $requestPath, $m)) {
    $requestPath = '/' . $m[1] . '/index.php';
}

$relativePath = ltrim($requestPath, '/');
$targetFile = realpath($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));

// Security validation: must exist inside project root, be a .php file, and not self/config
if (
    !$targetFile ||
    strpos($targetFile, $rootDir) !== 0 ||
    !is_file($targetFile) ||
    strtolower(pathinfo($targetFile, PATHINFO_EXTENSION)) !== 'php' ||
    basename($targetFile) === 'router.php' ||
    realpath($targetFile) === realpath($rootDir . DIRECTORY_SEPARATOR . 'config.php')
) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

// Initialize database connection & persistent PDO sessions for serverless runtime
require_once $rootDir . DIRECTORY_SEPARATOR . 'config.php';

if (isset($pdo) && $pdo instanceof PDO) {
    class PdoSessionHandler implements SessionHandlerInterface
    {
        private PDO $pdo;

        public function __construct(PDO $pdo)
        {
            $this->pdo = $pdo;
            try {
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS php_sessions (
                    id VARCHAR(128) NOT NULL PRIMARY KEY,
                    data MEDIUMTEXT NOT NULL,
                    last_accessed INT UNSIGNED NOT NULL
                )");
            } catch (Throwable $e) {
                // Ignore if table creation is restricted
            }
        }

        public function open(string $path, string $name): bool { return true; }
        public function close(): bool { return true; }

        public function read(string $id): string|false
        {
            try {
                $stmt = $this->pdo->prepare("SELECT data FROM php_sessions WHERE id = ? LIMIT 1");
                $stmt->execute([$id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return $row ? (string)$row['data'] : '';
            } catch (Throwable $e) {
                return '';
            }
        }

        public function write(string $id, string $data): bool
        {
            try {
                $stmt = $this->pdo->prepare(
                    "INSERT INTO php_sessions (id, data, last_accessed) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE data = VALUES(data), last_accessed = VALUES(last_accessed)"
                );
                return $stmt->execute([$id, $data, time()]);
            } catch (Throwable $e) {
                return false;
            }
        }

        public function destroy(string $id): bool
        {
            try {
                $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE id = ?");
                return $stmt->execute([$id]);
            } catch (Throwable $e) {
                return false;
            }
        }

        public function gc(int $max_lifetime): int|false
        {
            try {
                $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE last_accessed < ?");
                $stmt->execute([time() - $max_lifetime]);
                return $stmt->rowCount();
            } catch (Throwable $e) {
                return false;
            }
        }
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_set_save_handler(new PdoSessionHandler($pdo), true);
    }
}

// Emulate standard Apache/Nginx script variables for relative path & active-menu checks
$normalizedUri = '/' . ltrim(str_replace(DIRECTORY_SEPARATOR, '/', substr($targetFile, strlen($rootDir))), '/');
$_SERVER['PHP_SELF'] = $normalizedUri;
$_SERVER['SCRIPT_NAME'] = $normalizedUri;
$_SERVER['SCRIPT_FILENAME'] = $targetFile;

chdir(dirname($targetFile));
require $targetFile;
