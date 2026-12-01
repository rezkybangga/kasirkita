<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } elseif ($_SESSION['role'] === 'kitchen') {
        header("Location: kitchen/index.php");
    } else {
        header("Location: pos/index.php");
    }
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Using MD5 as requested
    $hashed_password = md5($password);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $hashed_password]);
    $user = $stmt->fetch();
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] === 'admin') {
            header("Location: admin/index.php");
        } elseif ($user['role'] === 'kitchen') {
            header("Location: kitchen/index.php");
        } else {
            header("Location: pos/index.php");
        }
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#131B2A">
    <!-- PWA / iOS Support -->
    <link rel="manifest" href="manifest.json">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="KasirKita">
    <link rel="apple-touch-icon" href="icon-192.png">
    <title>Login - KasirKita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap');
        body { font-family: 'Nunito', sans-serif; -webkit-tap-highlight-color: transparent; }
        .bg-pattern {
            background-color: #131B2A;
            background-image: radial-gradient(circle at 100% 100%, #1e293b 0, #1e293b 6px, transparent 6px), radial-gradient(circle at 0 0, #1e293b 0, #1e293b 6px, transparent 6px), radial-gradient(circle at 100% 0, #1e293b 0, #1e293b 6px, transparent 6px), radial-gradient(circle at 0 100%, #1e293b 0, #1e293b 6px, transparent 6px);
            background-size: 24px 24px;
            background-position: center;
        }
    </style>
    <!-- Add Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="h-[100dvh] w-full flex items-center justify-center bg-slate-50 overflow-hidden relative">
    <!-- Abstract Background Decor -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-amber-400/20 blur-[100px] pointer-events-none"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-blue-600/10 blur-[100px] pointer-events-none"></div>

    <div class="w-full max-w-4xl mx-auto p-4 md:p-8 z-10">
        <div class="bg-white rounded-[2rem] shadow-2xl shadow-slate-200/50 overflow-hidden flex flex-col md:flex-row w-full max-h-[90vh]">
            
                        <!-- Left Side / Branding -->
            <div class="bg-[#0B1121] w-full md:w-5/12 p-10 flex flex-col items-center justify-center text-center relative overflow-hidden hidden md:flex border-r border-slate-800/50">
                <!-- IT/Tech Grid Background -->
                <div class="absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(#3b82f6 1px, transparent 1px), linear-gradient(to right, #3b82f6 1px, transparent 1px); background-size: 30px 30px;"></div>
                
                <!-- Glowing Tech Orbs -->
                <div class="absolute -top-32 -left-32 w-72 h-72 bg-blue-600/30 rounded-full blur-[80px]"></div>
                <div class="absolute -bottom-32 -right-32 w-72 h-72 bg-amber-500/20 rounded-full blur-[80px]"></div>

                <div class="relative z-10 w-full max-w-sm">
                    <!-- Icon Container (IT + Kasir) -->
                    <div class="w-40 h-40 mx-auto mb-10 relative group">
                        <!-- Glow effect -->
                        <div class="absolute inset-0 rounded-[2.5rem] bg-gradient-to-tr from-blue-500 to-amber-500 opacity-20 blur-xl group-hover:opacity-40 transition-opacity duration-500"></div>
                        <!-- Glass Box -->
                        <div class="w-full h-full bg-[#131C31]/90 backdrop-blur-md border border-slate-700/50 rounded-[2.5rem] flex flex-col items-center justify-center shadow-2xl relative transform transition-transform duration-500 group-hover:scale-105">
                            
                            <!-- Background Code/Data decorative -->
                            <div class="absolute inset-0 overflow-hidden rounded-[2.5rem] opacity-10">
                                <i class="fa-solid fa-code text-6xl absolute -top-4 -left-2 text-blue-400 transform -rotate-12"></i>
                                <i class="fa-solid fa-database text-5xl absolute -bottom-2 -right-2 text-amber-500 transform rotate-12"></i>
                            </div>

                            <!-- IT Elements Mini Icons -->
                            <i class="fa-solid fa-network-wired text-blue-400/60 text-xl absolute top-4 left-4"></i>
                            <i class="fa-solid fa-microchip text-amber-500/60 text-xl absolute bottom-4 right-4"></i>
                            
                            <!-- Main POS Element -->
                            <div class="relative z-10 flex flex-col items-center">
                                <i class="fa-solid fa-cash-register text-6xl text-slate-100 drop-shadow-[0_0_15px_rgba(255,255,255,0.2)]"></i>
                                <div class="mt-3 flex items-center gap-2">
                                    <i class="fa-solid fa-wifi text-blue-400 text-[10px] animate-pulse"></i>
                                    <div class="w-12 h-1 bg-gradient-to-r from-blue-500 to-amber-500 rounded-full"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h1 class="text-3xl font-black text-white mb-4 tracking-tight drop-shadow-md">
                        <span class="bg-gradient-to-r from-blue-300 to-blue-100 bg-clip-text text-transparent">Kasir</span><span class="text-amber-500">Kita</span> <span class="text-xs align-top bg-white/10 px-2 py-0.5 rounded-md border border-white/10 text-white font-bold ml-1">PRO</span>
                    </h1>
                    <p class="text-slate-400 text-[13px] font-semibold leading-relaxed px-4">
                        Sistem Point of Sale Berbasis <span class="text-blue-400">Teknologi Cloud</span>. Pintar, Terintegrasi, dan Andal untuk Era Digital.
                    </p>
                    
                    <!-- Decorative Loading/Server Status -->
                    <div class="mt-12 flex gap-2 justify-center items-center opacity-40">
                        <div class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-ping"></div>
                        <div class="text-[9px] font-mono text-blue-300 uppercase tracking-widest ml-1">System Online</div>
                    </div>
                </div>
            </div>

            <!-- Right Side / Login Form -->
            <div class="w-full md:w-7/12 p-8 md:p-12 lg:p-16 flex flex-col justify-center bg-white relative">
                <!-- Mobile Only Branding Header -->
                <div class="md:hidden text-center mb-8 relative">
                    <div class="w-28 h-28 mx-auto mb-6 relative group">
                        <div class="absolute inset-0 rounded-[2rem] bg-gradient-to-tr from-blue-500 to-amber-500 opacity-20 blur-lg"></div>
                        <div class="w-full h-full bg-[#0B1121] border border-slate-800 rounded-[2rem] flex flex-col items-center justify-center shadow-xl relative overflow-hidden">
                            <!-- Background Grid -->
                            <div class="absolute inset-0 opacity-[0.15]" style="background-image: linear-gradient(#3b82f6 1px, transparent 1px), linear-gradient(to right, #3b82f6 1px, transparent 1px); background-size: 15px 15px;"></div>
                            
                            <i class="fa-solid fa-cash-register text-4xl text-slate-100 relative z-10 mb-2 drop-shadow-lg"></i>
                            <div class="flex items-center gap-2 relative z-10">
                                <i class="fa-solid fa-microchip text-amber-500 text-[10px]"></i>
                                <div class="w-8 h-1 bg-gradient-to-r from-blue-500 to-amber-500 rounded-full"></div>
                            </div>
                        </div>
                    </div>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                        Kasir<span class="text-amber-500">Kita</span> <span class="text-[10px] align-middle bg-[#0B1121] px-2 py-0.5 rounded-md text-white font-bold ml-1">PRO</span>
                    </h1>
                </div>

                <div class="mb-8">
                    <h2 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">Selamat Datang!</h2>
                    <p class="text-slate-500 font-bold text-sm mt-2">Silakan masuk menggunakan akun Anda.</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center animate-bounce">
                        <i class="fa-solid fa-circle-exclamation mr-3 text-lg"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-5">
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2" for="username">
                            Username
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-user text-slate-400"></i>
                            </div>
                            <input class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition" id="username" name="username" type="text" placeholder="Masukkan username" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2" for="password">
                            Password
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-lock text-slate-400"></i>
                            </div>
                            <input class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition" id="password" name="password" type="password" placeholder="••••••••" required>
                        </div>
                    </div>
                    <div class="pt-2">
                        <button class="w-full bg-amber-500 hover:bg-amber-600 text-[#131B2A] font-black py-4 px-4 rounded-xl shadow-lg shadow-amber-500/30 transform active:scale-[0.98] transition-all duration-200 flex items-center justify-center text-base" type="submit">
                            <span>Masuk ke Sistem</span>
                            <i class="fa-solid fa-arrow-right-to-bracket ml-2"></i>
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-10">
                    <p class="text-xs font-bold text-slate-400">&copy; <?php echo date('Y'); ?> KasirKita PRO. All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js')
                    .then(registration => {
                        console.log('SW registered: ', registration);
                    })
                    .catch(registrationError => {
                        console.log('SW registration failed: ', registrationError);
                    });
            });
        }
    </script>
</body>
</html>

