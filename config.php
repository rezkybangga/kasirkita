<?php
date_default_timezone_set('Asia/Jakarta');

$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'localhost');
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
$user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
$pass = getenv('DB_PASS');
if ($pass === false) {
    $pass = $_ENV['DB_PASS'] ?? '';
}
$dbname = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'kasirkita');
$useSsl = strtolower((string)(getenv('DB_SSL') ?: ($_ENV['DB_SSL'] ?? 'false')));

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

if ($useSsl === 'true' || $useSsl === '1' || $useSsl === 'required') {
    $caCandidates = array_filter([
        getenv('DB_SSL_CA') ?: ($_ENV['DB_SSL_CA'] ?? null),
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/pki/tls/certs/ca-bundle.crt',
        '/etc/ssl/cert.pem',
    ]);
    $caFound = null;
    foreach ($caCandidates as $candidate) {
        if (file_exists($candidate)) {
            $caFound = $candidate;
            break;
        }
    }
    $options[PDO::MYSQL_ATTR_SSL_CA] = $caFound ?: true;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
