<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isServerless = (bool)(getenv('VERCEL') || getenv('NOW_REGION') || getenv('AWS_LAMBDA_FUNCTION_NAME'));
$basePath = '';

if (!$isServerless) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = realpath(__DIR__);
    if ($docRoot && $appRoot && strpos($appRoot, $docRoot) === 0) {
        $candidate = rtrim(str_replace('\\', '/', substr($appRoot, strlen($docRoot))), '/');
        $reqUri = $_SERVER['REQUEST_URI'] ?? '/';
        if ($candidate !== '' && strpos($reqUri, $candidate) === 0) {
            $basePath = $candidate;
        }
    }
}

$assetVer = @filemtime(__DIR__ . '/assets/svelte/kasirkita.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#ff3e00">
    <link rel="manifest" href="<?php echo htmlspecialchars($basePath); ?>/manifest.json">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($basePath); ?>/icon-192.png">
    <title>KasirKita — Svelte POS &amp; Roastery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        window.__KASIRKITA_BASE__ = <?php echo json_encode($basePath); ?>;
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($basePath); ?>/assets/svelte/kasirkita.css?v=<?php echo $assetVer; ?>">
</head>
<body class="bg-[#f8f9fa] dark:bg-slate-950 antialiased">
    <div id="app"></div>
    <script type="module" src="<?php echo htmlspecialchars($basePath); ?>/assets/svelte/kasirkita.js?v=<?php echo $assetVer; ?>"></script>
</body>
</html>
