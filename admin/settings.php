<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = trim($_POST['store_name']);
    $store_address = trim($_POST['store_address']);
    $store_phone = trim($_POST['store_phone']);
    $receipt_footer = trim($_POST['receipt_footer']);
    $printer_width = $_POST['printer_width'] ?? '58mm';
    $print_method = $_POST['print_method'] ?? 'browser';

    $setting_old = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
    
    // Handle Logo Upload
    $store_logo = null;
    if (isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['store_logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $logo_name = 'logo_' . time() . '.' . $ext;
            if (!is_dir('../uploads/settings')) {
                mkdir('../uploads/settings', 0777, true);
            }
            if (move_uploaded_file($_FILES['store_logo']['tmp_name'], '../uploads/settings/' . $logo_name)) {
                $store_logo = $logo_name;
                // Delete old logo
                if (!empty($setting_old['store_logo']) && file_exists('../uploads/settings/' . $setting_old['store_logo'])) {
                    unlink('../uploads/settings/' . $setting_old['store_logo']);
                }
            }
        }
    } else {
        $store_logo = $setting_old['store_logo'] ?? null;
    }

    // Handle Ringtone
    $ringtone_enabled = isset($_POST['ringtone_enabled']) ? (int)$_POST['ringtone_enabled'] : 0;
    $ringtone_source = $_POST['ringtone_source'] ?? $setting_old['ringtone_source'] ?? 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg';

    // Handle Ringtone Upload
    if (isset($_FILES['ringtone_file']) && $_FILES['ringtone_file']['error'] === 0) {
        $allowed_audio = ['mp3', 'wav', 'ogg', 'm4a'];
        $ext_audio = strtolower(pathinfo($_FILES['ringtone_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext_audio, $allowed_audio)) {
            $audio_name = 'ringtone_' . time() . '.' . $ext_audio;
            if (!is_dir('../uploads/settings')) {
                mkdir('../uploads/settings', 0777, true);
            }
            if (move_uploaded_file($_FILES['ringtone_file']['tmp_name'], '../uploads/settings/' . $audio_name)) {
                $ringtone_source = '../uploads/settings/' . $audio_name;
                // Optional: Delete old custom audio if it exists and was a local file
                if (!empty($setting_old['ringtone_source']) && strpos($setting_old['ringtone_source'], '../uploads/settings/') === 0 && file_exists($setting_old['ringtone_source'])) {
                    unlink($setting_old['ringtone_source']);
                }
            }
        }
    } else {
        // Jika pilih custom tapi tidak upload file baru, gunakan yang lama
        if ($ringtone_source === 'custom') {
            $ringtone_source = $setting_old['ringtone_source'];
        }
    }

    $stmt = $pdo->prepare("UPDATE settings SET store_name = ?, store_address = ?, store_phone = ?, receipt_footer = ?, printer_width = ?, print_method = ?, store_logo = ?, ringtone_enabled = ?, ringtone_source = ? WHERE id = 1");
    if ($stmt->execute([$store_name, $store_address, $store_phone, $receipt_footer, $printer_width, $print_method, $store_logo, $ringtone_enabled, $ringtone_source])) {
        $_SESSION['success'] = "Pengaturan toko dan printer berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal memperbarui pengaturan.";
    }
    header("Location: settings.php");
    exit;
}

$setting = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
$page_title = "Pengaturan Toko";
include 'layout/header.php';
?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-800 dark:text-white tracking-tight">Pengaturan Toko</h1>
        <p class="text-sm font-semibold text-slate-500 dark:text-slate-400 mt-1">Konfigurasi informasi bisnis dan nota struk pembelian.</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center">
            <i class="fa-solid fa-check-circle mr-3 text-lg"></i>
            <span><?= $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 text-sm font-bold flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-3 text-lg"></i>
            <span><?= $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-[2rem] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden relative">
        <div class="p-8">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    
                    <!-- Left Column: Basic Info -->
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mr-3">
                                    <i class="fa-solid fa-store text-sm"></i>
                                </div>
                                Informasi Dasar
                            </h3>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Logo Toko (Opsional)</label>
                            <?php if (!empty($setting['store_logo'])): ?>
                                <div class="mb-3">
                                    <img src="../uploads/settings/<?= htmlspecialchars($setting['store_logo']) ?>" class="max-w-[120px] rounded-xl border border-slate-200 p-1 bg-white">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="store_logo" accept="image/*" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-2 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                            <p class="text-[10px] text-slate-400 mt-1">Format: JPG, PNG. Rekomendasi ukuran hitam-putih untuk struk thermal.</p>
                        </div>
                        
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Nama Toko</label>
                            <input type="text" name="store_name" value="<?= htmlspecialchars($setting['store_name']) ?>" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Nomor Telepon / HP</label>
                            <input type="text" name="store_phone" value="<?= htmlspecialchars($setting['store_phone']) ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Alamat Lengkap</label>
                            <textarea name="store_address" rows="3" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none"><?= htmlspecialchars($setting['store_address']) ?></textarea>
                        </div>

                        <hr class="border-slate-100 dark:border-slate-800 my-4">

                        <div>
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center mr-3">
                                    <i class="fa-solid fa-print text-sm"></i>
                                </div>
                                Pengaturan Hardware Printer
                            </h3>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Lebar Kertas</label>
                                <select name="printer_width" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none">
                                    <option value="58mm" <?= ($setting['printer_width'] ?? '58mm') == '58mm' ? 'selected' : '' ?>>58 mm (Kecil)</option>
                                    <option value="80mm" <?= ($setting['printer_width'] ?? '58mm') == '80mm' ? 'selected' : '' ?>>80 mm (Besar)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Metode Cetak</label>
                                <select name="print_method" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none">
                                    <option value="browser" <?= ($setting['print_method'] ?? 'browser') == 'browser' ? 'selected' : '' ?>>Browser (Standar)</option>
                                    <option value="rawbt" <?= ($setting['print_method'] ?? 'browser') == 'rawbt' ? 'selected' : '' ?>>RawBT (Otomatis & Cepat)</option>
                                </select>
                            </div>
                        </div>
                        <p class="text-xs text-slate-500 mt-2">
                            <i class="fa-solid fa-circle-info mr-1"></i> Jika menggunakan <strong>RawBT</strong>, pastikan Anda telah menginstal aplikasi RawBT Print Service di HP Android Anda.
                        </p>

                        <!-- Notification Settings -->
                        <div class="mt-8 pt-8 border-t border-slate-100 dark:border-slate-800">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center">
                                <div class="w-8 h-8 rounded-lg bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 flex items-center justify-center mr-3">
                                    <i class="fa-solid fa-bell text-sm"></i>
                                </div>
                                Notifikasi Transaksi
                            </h3>
                            
                            <div class="mb-4">
                                <label class="flex items-center cursor-pointer">
                                    <div class="relative">
                                        <input type="checkbox" name="ringtone_enabled" class="sr-only" value="1" <?= (isset($setting['ringtone_enabled']) && $setting['ringtone_enabled'] == 1) ? 'checked' : '' ?>>
                                        <div class="block bg-slate-200 dark:bg-slate-700 w-10 h-6 rounded-full transition"></div>
                                        <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition"></div>
                                    </div>
                                    <div class="ml-3 text-sm font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                                        Bunyikan Dering Pesanan Baru
                                    </div>
                                </label>
                            </div>
                            
                            <div class="mb-2">
                                <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Pilihan Nada Dering</label>
                                <div class="flex gap-2">
                                    <select name="ringtone_source" id="ringtone_source" onchange="toggleRingtoneUpload()" class="flex-1 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none">
                                        <?php 
                                            $current_rt = $setting['ringtone_source'] ?? 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg'; 
                                            $ringtones = [
                                                'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg' => 'Dinner Bell',
                                                'https://actions.google.com/sounds/v1/alarms/digital_watch_alarm_long.ogg' => 'Digital Watch',
                                                'https://actions.google.com/sounds/v1/water/droplet_reverb.ogg' => 'Water Droplet',
                                                'https://actions.google.com/sounds/v1/doors/wood_door_open_close.ogg' => 'Door Chime'
                                            ];
                                            $is_custom = !array_key_exists($current_rt, $ringtones);
                                            
                                            foreach($ringtones as $url => $label):
                                        ?>
                                        <option value="<?= $url ?>" <?= (!$is_custom && $current_rt == $url) ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                        <?php if($is_custom): ?>
                                        <option value="<?= htmlspecialchars($current_rt) ?>" selected>Audio Kustom Tersimpan</option>
                                        <?php endif; ?>
                                        <option value="custom">-- Upload Audio Sendiri --</option>
                                    </select>
                                    <button type="button" onclick="playPreview()" class="bg-indigo-50 text-indigo-600 px-4 py-2 rounded-xl text-sm font-bold hover:bg-indigo-100 transition border border-indigo-100">
                                        <i class="fa-solid fa-play"></i> Test
                                    </button>
                                </div>
                                <div id="ringtone_upload_div" class="mt-3 <?= $is_custom ? 'hidden' : 'hidden' ?>">
                                    <input type="file" name="ringtone_file" accept="audio/*" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-2 text-sm font-semibold outline-none focus:ring-2 focus:ring-indigo-500">
                                    <p class="text-[10px] text-slate-400 mt-1">Pilih file audio (.mp3, .wav, .ogg, .m4a)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Receipt Settings -->
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-4 flex items-center">
                                <div class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-500/10 text-orange-600 dark:text-orange-400 flex items-center justify-center mr-3">
                                    <i class="fa-solid fa-receipt text-sm"></i>
                                </div>
                                Pengaturan Nota
                            </h3>
                        </div>
                        
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Ucapan Bawah Nota</label>
                            <textarea name="receipt_footer" rows="3" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-indigo-500 outline-none transition-all resize-none" placeholder="Terima kasih atas kunjungan Anda!"><?= htmlspecialchars($setting['receipt_footer']) ?></textarea>
                            <p class="text-xs text-slate-400 mt-2"><i class="fa-solid fa-circle-info mr-1"></i> Kalimat ini akan dicetak tepat di bagian paling bawah pada kertas struk kasir.</p>
                        </div>
                        
                        <!-- Visual Preview -->
                        <div class="mt-6 border border-slate-200 dark:border-slate-700 rounded-xl p-6 bg-slate-50 dark:bg-slate-950/50 flex flex-col items-center justify-center relative overflow-hidden">
                            <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjIiIGZpbGw9IiNlMmU4ZjAiLz48L3N2Zz4=')] opacity-50 dark:opacity-10"></div>
                            <div class="bg-white dark:bg-slate-800 shadow-md p-4 w-48 text-center text-xs font-mono rounded relative z-10 text-slate-700 dark:text-slate-300 border border-dashed border-slate-300 dark:border-slate-600">
                                <div id="preview-logo-container" class="mb-2" style="<?= empty($setting['store_logo']) ? 'display: none;' : '' ?>">
                                    <img id="preview-logo" src="<?= !empty($setting['store_logo']) ? '../uploads/settings/' . htmlspecialchars($setting['store_logo']) : '' ?>" class="mx-auto max-h-12 object-contain filter grayscale">
                                </div>
                                <div class="font-bold border-b border-dashed border-slate-300 dark:border-slate-600 pb-2 mb-2" id="preview-name"><?= htmlspecialchars($setting['store_name']) ?: 'Nama Toko' ?></div>
                                <div class="text-[9px] mb-2" id="preview-address"><?= htmlspecialchars($setting['store_address']) ?: 'Alamat Toko' ?></div>
                                <div class="text-[9px] border-b border-dashed border-slate-300 dark:border-slate-600 pb-2 mb-2" id="preview-phone">Telp: <?= htmlspecialchars($setting['store_phone']) ?: '-' ?></div>
                                <div class="py-2 opacity-50">... (Detail Pesanan) ...</div>
                                <div class="border-t border-dashed border-slate-300 dark:border-slate-600 pt-2 mt-2 text-[10px] italic" id="preview-footer"><?= htmlspecialchars($setting['receipt_footer']) ?: 'Terima kasih!' ?></div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="mt-10 pt-6 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-xl text-sm font-bold shadow-lg shadow-indigo-200 dark:shadow-none transition-transform active:scale-95 flex items-center">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Checkbox Custom Style */
input:checked ~ .block {
    background-color: #4f46e5 !important;
}
input:checked ~ .dot {
    transform: translateX(100%);
}
</style>

<script>
    function toggleRingtoneUpload() {
        const select = document.getElementById('ringtone_source');
        const uploadDiv = document.getElementById('ringtone_upload_div');
        if (select.value === 'custom') {
            uploadDiv.classList.remove('hidden');
        } else {
            uploadDiv.classList.add('hidden');
        }
    }
    // Initialize state
    document.addEventListener('DOMContentLoaded', () => toggleRingtoneUpload());

    function playPreview() {
        const select = document.getElementById('ringtone_source');
        if (select && select.value) {
            if (select.value === 'custom') {
                const fileInput = document.querySelector('input[name="ringtone_file"]');
                if (fileInput.files && fileInput.files[0]) {
                    const url = URL.createObjectURL(fileInput.files[0]);
                    const audio = new Audio(url);
                    audio.play();
                } else {
                    alert('Silakan pilih file audio terlebih dahulu.');
                }
            } else {
                const audio = new Audio(select.value);
                audio.play();
            }
        }
    }

    // Live Preview Script
    const logoInput = document.querySelector('input[name="store_logo"]');
    const nameInput = document.querySelector('input[name="store_name"]');
    const addressInput = document.querySelector('textarea[name="store_address"]');
    const phoneInput = document.querySelector('input[name="store_phone"]');
    const footerInput = document.querySelector('textarea[name="receipt_footer"]');

    const previewLogoContainer = document.getElementById('preview-logo-container');
    const previewLogo = document.getElementById('preview-logo');
    const previewName = document.getElementById('preview-name');
    const previewAddress = document.getElementById('preview-address');
    const previewPhone = document.getElementById('preview-phone');
    const previewFooter = document.getElementById('preview-footer');

    logoInput.addEventListener('change', (e) => {
        if (e.target.files && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                previewLogo.src = e.target.result;
                previewLogoContainer.style.display = 'block';
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });

    nameInput.addEventListener('input', (e) => previewName.textContent = e.target.value || 'Nama Toko');
    addressInput.addEventListener('input', (e) => previewAddress.textContent = e.target.value || 'Alamat Toko');
    phoneInput.addEventListener('input', (e) => previewPhone.textContent = 'Telp: ' + (e.target.value || '-'));
    footerInput.addEventListener('input', (e) => previewFooter.textContent = e.target.value || 'Terima kasih!');
</script>

<?php include 'layout/footer.php'; ?>