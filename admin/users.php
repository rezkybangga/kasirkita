<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $username = trim($_POST['username']);
        $password = md5($_POST['password']);
        $name = trim($_POST['name']);
        $role = $_POST['role'];
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$username, $password, $name, $role, $phone, $address])) {
            $_SESSION['success'] = "Pengguna berhasil ditambahkan!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan pengguna.";
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'];
        $username = trim($_POST['username']);
        $name = trim($_POST['name']);
        $role = $_POST['role'];
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        if (!empty($_POST['password'])) {
            $password = md5($_POST['password']);
            $stmt = $pdo->prepare("UPDATE users SET username=?, password=?, name=?, role=?, phone=?, address=? WHERE id=?");
            $success = $stmt->execute([$username, $password, $name, $role, $phone, $address, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=?, name=?, role=?, phone=?, address=? WHERE id=?");
            $success = $stmt->execute([$username, $name, $role, $phone, $address, $id]);
        }
        
        if ($success) {
            $_SESSION['success'] = "Pengguna berhasil diperbarui!";
        } else {
            $_SESSION['error'] = "Gagal memperbarui pengguna.";
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        if ($id != $_SESSION['user_id']) {
            if ($pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id])) {
                $_SESSION['success'] = "Pengguna berhasil dihapus!";
            } else {
                $_SESSION['error'] = "Gagal menghapus pengguna.";
            }
        } else {
            $_SESSION['error'] = "Tidak dapat menghapus akun Anda sendiri saat sedang login.";
        }
    }
    header("Location: users.php");
    exit;
}

$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
$page_title = "Manajemen Pengguna";
include 'layout/header.php';
?>

<div x-data="{ showModalAdd: false, showModalEdit: false, editUser: {} }">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Daftar Pengguna</h1>
        <button @click="showModalAdd = true" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-200 transition-transform active:scale-95 flex items-center">
            <i class="fa-solid fa-plus mr-2"></i> Tambah Pengguna
        </button>
    </div>

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden mt-6 w-full relative">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th class="py-3 px-6 bg-slate-50 font-semibold text-[11px] text-slate-500 border-b uppercase tracking-wider">Nama Lengkap</th>
                        <th class="py-3 px-6 bg-slate-50 font-semibold text-[11px] text-slate-500 border-b uppercase tracking-wider">Username</th>
                        <th class="py-3 px-6 bg-slate-50 font-semibold text-[11px] text-slate-500 border-b uppercase tracking-wider">Role</th>
                        <th class="py-3 px-6 bg-slate-50 font-semibold text-[11px] text-slate-500 border-b uppercase tracking-wider">No. WhatsApp</th>
                        <th class="py-3 px-6 bg-slate-50 font-semibold text-[11px] text-slate-500 border-b uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-4 px-6 border-b">
                            <div class="font-bold text-sm text-slate-800"><?= htmlspecialchars($u['name']) ?></div>
                            <?php if(!empty($u['address'])): ?>
                                <div class="text-[10px] font-semibold text-slate-400 mt-1"><i class="fa-solid fa-location-dot mr-1"></i> <?= htmlspecialchars($u['address']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 border-b text-sm font-semibold text-slate-600"><?= htmlspecialchars($u['username']) ?></td>
                        <td class="py-4 px-6 border-b">
                            <?php if($u['role'] == 'admin'): ?>
                                <span class="px-2.5 py-1 bg-purple-100 text-purple-700 rounded-lg text-xs font-bold whitespace-nowrap">ADMIN</span>
                            <?php elseif($u['role'] == 'kitchen'): ?>
                                <span class="px-2.5 py-1 bg-orange-100 text-orange-700 rounded-lg text-xs font-bold whitespace-nowrap">KITCHEN</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-bold whitespace-nowrap">KASIR</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 border-b text-sm font-semibold text-slate-600"><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                        <td class="py-4 px-6 border-b text-right space-x-1">
                            <button @click="editUser = <?= htmlspecialchars(json_encode($u)) ?>; showModalEdit = true;" class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition inline-flex items-center justify-center">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <?php if($u['id'] != $_SESSION['user_id']): ?>
                            <a href="javascript:void(0)" onclick="if(confirm('Yakin ingin menghapus pengguna ini?')) { document.getElementById('delete-id').value = <?= $u['id'] ?>; document.getElementById('form-delete').submit(); }" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition inline-flex items-center justify-center">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Add -->
    <div x-cloak x-show="showModalAdd" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto bg-slate-900/50 backdrop-blur-sm" x-transition>
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg mx-auto p-6 my-8 relative" @click.away="showModalAdd = false">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-extrabold text-slate-800">Tambah Pengguna</h2>
                <button type="button" @click="showModalAdd = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Username</label>
                        <input type="text" name="username" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Password</label>
                        <input type="password" name="password" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Role / Level</label>
                        <select name="role" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="kasir">Karyawan (Kasir)</option>
                            <option value="kitchen">Karyawan (Kitchen)</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">No. WhatsApp</label>
                        <input type="text" name="phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Alamat Lengkap</label>
                    <textarea name="address" rows="2" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>
                <div class="pt-4 flex justify-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md transition">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div x-cloak x-show="showModalEdit" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto bg-slate-900/50 backdrop-blur-sm" x-transition>
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg mx-auto p-6 my-8 relative" @click.away="showModalEdit = false">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-extrabold text-slate-800">Edit Pengguna</h2>
                <button type="button" @click="showModalEdit = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" x-model="editUser.id">
                
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editUser.name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Username</label>
                        <input type="text" name="username" x-model="editUser.username" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Password Baru (Kosongkan jika tidak ubah)</label>
                        <input type="password" name="password" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Role / Level</label>
                        <select name="role" x-model="editUser.role" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="kasir">Karyawan (Kasir)</option>
                            <option value="kitchen">Karyawan (Kitchen)</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">No. WhatsApp</label>
                        <input type="text" name="phone" x-model="editUser.phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Alamat Lengkap</label>
                    <textarea name="address" x-model="editUser.address" rows="2" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm font-semibold focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>
                <div class="pt-4 flex justify-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form id="form-delete" method="POST" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete-id">
</form>

<?php include 'layout/footer.php'; ?>
