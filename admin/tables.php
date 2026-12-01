<?php include 'layout/header.php'; ?>
<?php
// Handle delete
if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM tables WHERE id=?")->execute([$_GET['delete']]);
        $_SESSION['success'] = "Meja berhasil dihapus!";
    } catch(Exception $e) {
        $_SESSION['error'] = "Gagal menghapus meja: " . $e->getMessage();
    }
    echo "<script>window.location='tables.php';</script>";
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    try {
        if (isset($_POST['id']) && $_POST['id'] != '') {
            $pdo->prepare("UPDATE tables SET name=? WHERE id=?")->execute([$name, $_POST['id']]);
            $_SESSION['success'] = "Data meja berhasil diperbarui!";
        } else {
            $pdo->prepare("INSERT INTO tables (name) VALUES (?)")->execute([$name]);
            $_SESSION['success'] = "Meja baru berhasil ditambahkan!";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal menyimpan meja: " . $e->getMessage();
    }
    echo "<script>window.location='tables.php';</script>";
    exit;
}

$tables = $pdo->query("SELECT * FROM tables ORDER BY id DESC")->fetchAll();
?>
<div x-data="{ showModal: false, isEdit: false, formData: { id: '', name: '' } }">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Manajemen Meja</h1>
            <p class="text-sm font-medium text-slate-500 mt-1">Kelola data meja atau lokasi makan pelanggan.</p>
        </div>
        <button @click="showModal = true; isEdit = false; formData = { id: '', name: '' }" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-600/20 transform active:scale-95 transition-all flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Meja
        </button>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200">
                    <tr>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase w-16">ID</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Nama / Nomor Meja</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-center">Status</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($tables as $t): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-6 text-sm text-slate-400 font-bold">#<?php echo $t['id']; ?></td>
                        <td class="py-4 px-6 text-sm font-bold text-slate-700">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                    <i class="fa-solid fa-chair text-xs"></i>
                                </div>
                                <?php echo htmlspecialchars($t['name']); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm text-center">
                            <?php if($t['status'] === 'kosong'): ?>
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-black uppercase tracking-wider"><i class="fa-solid fa-check mr-1"></i>Kosong</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 bg-red-100 text-red-700 rounded-full text-[10px] font-black uppercase tracking-wider"><i class="fa-solid fa-ban mr-1"></i>Terisi</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-sm text-right">
                            <button @click="showModal = true; isEdit = true; formData = { id: '<?php echo $t['id']; ?>', name: '<?php echo addslashes($t['name']); ?>' }" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-500 hover:text-blue-600 transition-colors inline-flex items-center justify-center mr-1">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="?delete=<?php echo $t['id']; ?>" onclick="return confirm('Yakin ingin menghapus meja ini?')" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-red-50 text-slate-500 hover:text-red-600 transition-colors inline-flex items-center justify-center">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($tables)): ?>
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-400 text-sm font-medium">Belum ada data meja.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form -->
    <div x-cloak x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto bg-slate-900/50 backdrop-blur-sm" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md mx-auto p-8" @click.away="showModal = false" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-chair"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-800 tracking-tight" x-text="isEdit ? 'Edit Meja' : 'Tambah Meja'"></h2>
                    <p class="text-xs font-bold text-slate-500 mt-0.5">Isi identitas meja atau lokasi makan.</p>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id" x-model="formData.id">
                <div class="mb-8">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Nama / Nomor Meja</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-hashtag text-slate-400"></i>
                        </div>
                        <input type="text" name="name" x-model="formData.name" placeholder="Misal: Meja 1 / VIP 1" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                    </div>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="showModal = false" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-3 px-6 rounded-xl text-sm transition-colors">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-xl text-sm shadow-md shadow-blue-600/20 transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'layout/footer.php'; ?>
