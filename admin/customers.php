<?php include 'layout/header.php'; ?>
<?php
// Handle delete
if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM customers WHERE id=?")->execute([$_GET['delete']]);
        $_SESSION['success'] = "Pelanggan berhasil dihapus!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus pelanggan: " . $e->getMessage();
    }
    echo "<script>window.location='customers.php';</script>";
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    
    try {
        if (isset($_POST['id']) && $_POST['id'] != '') {
            $pdo->prepare("UPDATE customers SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $_POST['id']]);
            $_SESSION['success'] = "Pelanggan berhasil diubah!";
        } else {
            $pdo->prepare("INSERT INTO customers (name, phone) VALUES (?, ?)")->execute([$name, $phone]);
            $_SESSION['success'] = "Pelanggan berhasil ditambahkan!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menyimpan pelanggan: " . $e->getMessage();
    }
    echo "<script>window.location='customers.php';</script>";
}

$customers = $pdo->query("SELECT * FROM customers ORDER BY id DESC")->fetchAll();
?>
<div x-data="{ showModal: false, isEdit: false, formData: { id: '', name: '', phone: '' } }">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Data Pelanggan</h1>
            <p class="text-sm font-medium text-slate-500 mt-1">Kelola data pelanggan untuk kebutuhan member atau pesanan.</p>
        </div>
        <button @click="showModal = true; isEdit = false; formData = { id: '', name: '', phone: '' }" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-600/20 transform active:scale-95 transition-all flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Pelanggan
        </button>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200">
                    <tr>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase w-16">ID</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Nama Pelanggan</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">No. Telepon / HP</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($customers as $c): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-6 text-sm text-slate-400 font-bold">#<?php echo $c['id']; ?></td>
                        <td class="py-4 px-6 text-sm font-bold text-slate-700">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                    <i class="fa-solid fa-user text-xs"></i>
                                </div>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm font-medium text-slate-600">
                            <?php echo htmlspecialchars($c['phone']) ?: '<span class="text-slate-400 italic">Tidak ada no. hp</span>'; ?>
                        </td>
                        <td class="py-4 px-6 text-sm text-right">
                            <?php if($c['id'] != 1): // Prevent delete default customer 'Umum' ?>
                            <button @click="showModal = true; isEdit = true; formData = { id: '<?php echo $c['id']; ?>', name: '<?php echo addslashes($c['name']); ?>', phone: '<?php echo addslashes($c['phone']); ?>' }" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-500 hover:text-blue-600 transition-colors inline-flex items-center justify-center mr-1">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="?delete=<?php echo $c['id']; ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-red-50 text-slate-500 hover:text-red-600 transition-colors inline-flex items-center justify-center">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                            <?php else: ?>
                            <span class="bg-slate-100 text-slate-400 text-[10px] font-bold px-2 py-1 rounded uppercase tracking-wider">Default</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($customers)): ?>
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-400 text-sm font-medium">Belum ada data pelanggan.</td>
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
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-800 tracking-tight" x-text="isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan'"></h2>
                    <p class="text-xs font-bold text-slate-500 mt-0.5">Isi biodata pelanggan atau member.</p>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id" x-model="formData.id">
                <div class="mb-5">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Nama Pelanggan</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-user text-slate-400"></i>
                        </div>
                        <input type="text" name="name" x-model="formData.name" placeholder="Misal: Budi Santoso" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                    </div>
                </div>
                <div class="mb-8">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">No. HP / Whatsapp</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-phone text-slate-400"></i>
                        </div>
                        <input type="text" name="phone" x-model="formData.phone" placeholder="Misal: 08123456789" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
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

