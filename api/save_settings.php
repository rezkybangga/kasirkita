<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = trim($_POST['store_name'] ?? '');
    $store_address = trim($_POST['store_address'] ?? '');
    $store_phone = trim($_POST['store_phone'] ?? '');
    $receipt_footer = trim($_POST['receipt_footer'] ?? '');
    $printer_width = $_POST['printer_width'] ?? '58mm';
    $print_method = $_POST['print_method'] ?? 'browser';

    try {
        // Handle Logo Upload
        $store_logo = null;
        $setting_old = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
        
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
                    if (!empty($setting_old['store_logo']) && file_exists('../uploads/settings/' . $setting_old['store_logo'])) {
                        unlink('../uploads/settings/' . $setting_old['store_logo']);
                    }
                }
            }
        } else {
            $store_logo = $setting_old['store_logo'] ?? null;
        }

        if (isset($_POST['ringtone_source'])) {
            $ringtone_enabled = isset($_POST['ringtone_enabled']) ? (int)$_POST['ringtone_enabled'] : 0;
            $ringtone_source = $_POST['ringtone_source'];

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
                        // Optional: Delete old custom audio
                        if (!empty($setting_old['ringtone_source']) && strpos($setting_old['ringtone_source'], '../uploads/settings/') === 0 && file_exists($setting_old['ringtone_source'])) {
                            unlink($setting_old['ringtone_source']);
                        }
                    }
                }
            } else {
                if ($ringtone_source === 'custom') {
                    $ringtone_source = $setting_old['ringtone_source'];
                }
            }
        } else {
            $ringtone_enabled = $setting_old['ringtone_enabled'] ?? 0;
            $ringtone_source = $setting_old['ringtone_source'] ?? 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg';
        }

        $stmt = $pdo->prepare("UPDATE settings SET store_name = ?, store_address = ?, store_phone = ?, receipt_footer = ?, printer_width = ?, print_method = ?, store_logo = ?, ringtone_enabled = ?, ringtone_source = ? WHERE id = 1");
        $stmt->execute([$store_name, $store_address, $store_phone, $receipt_footer, $printer_width, $print_method, $store_logo, $ringtone_enabled, $ringtone_source]);
        echo json_encode(['success' => true, 'message' => 'Pengaturan berhasil disimpan', 'store_logo' => $store_logo]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
}