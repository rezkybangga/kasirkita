<?php include 'layout/header.php'; ?>
<?php
// Handle delete
if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$_GET['delete']]);
        $_SESSION['success'] = "Kategori berhasil dihapus!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus kategori: " . $e->getMessage();
    }
    echo "<script>window.location='categories.php';</script>";
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    
    try {
        if (isset($_POST['id']) && $_POST['id'] != '') {
            $pdo->prepare("UPDATE categories SET name=? WHERE id=?")->execute([$name, $_POST['id']]);
            $_SESSION['success'] = "Kategori berhasil diubah!";
        } else {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
            $_SESSION['success'] = "Kategori berhasil ditambahkan!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menyimpan kategori: " . $e->getMessage();
    }
    echo "<script>window.location='categories.php';</script>";
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>
<div x-data="{ showModal: false, isEdit: false, formData: { id: '', name: '' } }">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Kategori Produk</h1>
            <p class="text-sm font-medium text-slate-500 mt-1">Kelola jenis kategori menu restoran Anda.</p>
        </div>
        <button @click="showModal = true; isEdit = false; formData = { id: '', name: '' }" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-600/20 transform active:scale-95 transition-all flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Kategori
        </button>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200">
                    <tr>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase w-16">ID</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Nama Kategori</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($categories as $c): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-6 text-sm text-slate-400 font-bold">#<?php echo $c['id']; ?></td>
                        <td class="py-4 px-6 text-sm font-bold text-slate-700">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                    <i class="fa-solid fa-layer-group text-xs"></i>
                                </div>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm text-right">
                            <button @click="showModal = true; isEdit = true; formData = { id: '<?php echo $c['id']; ?>', name: '<?php echo addslashes($c['name']); ?>' }" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-500 hover:text-blue-600 transition-colors inline-flex items-center justify-center mr-1">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="?delete=<?php echo $c['id']; ?>" onclick="return confirm('Yakin ingin menghapus kategori ini?')" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-red-50 text-slate-500 hover:text-red-600 transition-colors inline-flex items-center justify-center">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($categories)): ?>
                    <tr>
                        <td colspan="3" class="py-8 text-center text-slate-400 text-sm font-medium">Belum ada kategori ditambahkan.</td>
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
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-800 tracking-tight" x-text="isEdit ? 'Edit Kategori' : 'Tambah Kategori'"></h2>
                    <p class="text-xs font-bold text-slate-500 mt-0.5">Isi detail nama kategori di bawah.</p>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id" x-model="formData.id">
                <div class="mb-8">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Nama Kategori</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-tag text-slate-400"></i>
                        </div>
                        <input type="text" name="name" x-model="formData.name" placeholder="Misal: Minuman Dingin" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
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

