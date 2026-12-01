<?php include 'layout/header.php'; ?>
<?php
// Handle delete
if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$_GET['delete']]);
        $_SESSION['success'] = "Produk berhasil dihapus!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus produk: " . $e->getMessage();
    }
    echo "<script>window.location='products.php';</script>";
    exit;
}

// Handle add/edit/restock
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action']) && $_POST['action'] == 'restock') {
            $add_stock = (int)$_POST['add_stock'];
            $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id=?")->execute([$add_stock, $_POST['id']]);
            $_SESSION['success'] = "Stok berhasil ditambahkan!";
        } else {
            $name = $_POST['name'];
            $price = $_POST['price'];
            $category_id = $_POST['category_id'];
            $stock = (int)$_POST['stock'];
            
            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $uploadDir = '../uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9\.]/", "_", basename($_FILES['image']['name']));
                $targetFile = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                    $imagePath = 'uploads/' . $fileName;
                }
            }
            
            if (isset($_POST['id']) && $_POST['id'] != '') {
                if ($imagePath) {
                    $pdo->prepare("UPDATE products SET name=?, price=?, category_id=?, stock=?, image=? WHERE id=?")->execute([$name, $price, $category_id, $stock, $imagePath, $_POST['id']]);
                } else {
                    $pdo->prepare("UPDATE products SET name=?, price=?, category_id=?, stock=? WHERE id=?")->execute([$name, $price, $category_id, $stock, $_POST['id']]);
                }
                $_SESSION['success'] = "Produk berhasil diubah!";
            } else {
                $pdo->prepare("INSERT INTO products (name, price, category_id, stock, image) VALUES (?, ?, ?, ?, ?)")->execute([$name, $price, $category_id, $stock, $imagePath]);
                $_SESSION['success'] = "Produk berhasil ditambahkan!";
            }
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menyimpan produk: " . $e->getMessage();
    }
    echo "<script>window.location='products.php';</script>";
    exit;
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<div x-data="{ showModal: false, showRestockModal: false, isEdit: false, formData: { id: '', name: '', price: '', category_id: '', stock: '' }, restockData: { id: '', name: '', add_stock: '' } }">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Manajemen Produk</h1>
            <p class="text-sm font-medium text-slate-500 mt-1">Kelola data menu, harga, dan stok produk Anda.</p>
        </div>
        <button @click="showModal = true; isEdit = false; formData = { id: '', name: '', price: '', category_id: '', stock: '0' }" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-600/20 transform active:scale-95 transition-all flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Produk
        </button>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200">
                    <tr>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase w-16">ID</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Nama Produk</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Kategori</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Harga</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-center">Stok</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-right w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($products as $p): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-6 text-sm text-slate-400 font-bold">#<?php echo $p['id']; ?></td>
                        <td class="py-4 px-6 text-sm font-bold text-slate-700">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($p['image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($p['image']); ?>" alt="Menu" class="w-10 h-10 rounded-lg object-cover shadow-sm border border-slate-200">
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                        <i class="fa-solid fa-box text-sm"></i>
                                    </div>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm">
                            <span class="bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider">
                                <?php echo htmlspecialchars($p['category_name']); ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 text-sm font-black text-slate-800">Rp <?php echo number_format($p['price'], 0, ',', '.'); ?></td>
                        <td class="py-4 px-6 text-sm text-center">
                            <?php if ($p['stock'] <= 3 && $p['stock'] > 0): ?>
                                <span class="bg-orange-100 text-orange-700 px-2.5 py-1 rounded-md text-xs font-bold shadow-sm" title="Stok Menipis!"><?php echo $p['stock']; ?></span>
                            <?php elseif ($p['stock'] <= 0): ?>
                                <span class="bg-red-100 text-red-700 px-2.5 py-1 rounded-md text-xs font-bold shadow-sm" title="Stok Habis!">Habis</span>
                            <?php else: ?>
                                <span class="bg-emerald-50 text-emerald-600 px-2.5 py-1 rounded-md text-xs font-bold"><?php echo $p['stock']; ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-sm text-right">
                            <button @click="showRestockModal = true; restockData = { id: '<?php echo $p['id']; ?>', name: '<?php echo addslashes($p['name']); ?>', add_stock: '' }" class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 transition-colors inline-flex items-center justify-center mr-1" title="Restok">
                                <i class="fa-solid fa-boxes-packing"></i>
                            </button>
                            <button @click="showModal = true; isEdit = true; formData = { id: '<?php echo $p['id']; ?>', name: '<?php echo addslashes($p['name']); ?>', price: '<?php echo $p['price']; ?>', category_id: '<?php echo $p['category_id']; ?>', stock: '<?php echo $p['stock']; ?>' }" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-500 hover:text-blue-600 transition-colors inline-flex items-center justify-center mr-1" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="?delete=<?php echo $p['id']; ?>" onclick="return confirm('Yakin ingin menghapus produk ini?')" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-red-50 text-slate-500 hover:text-red-600 transition-colors inline-flex items-center justify-center" title="Hapus">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($products)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 text-sm font-medium">Belum ada data produk.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Tambah/Edit -->
    <div x-cloak x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto bg-slate-900/50 backdrop-blur-sm" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md mx-auto p-8" @click.away="showModal = false" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-box"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-800 tracking-tight" x-text="isEdit ? 'Edit Produk' : 'Tambah Produk'"></h2>
                    <p class="text-xs font-bold text-slate-500 mt-0.5">Isi detail menu atau produk baru.</p>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" x-model="formData.id">
                
                <div class="mb-5">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Foto / Gambar Menu (Opsional)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-image text-slate-400"></i>
                        </div>
                        <input type="file" name="image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-2.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <p class="text-[9px] text-slate-400 font-bold mt-1.5" x-show="isEdit">Biarkan kosong jika tidak ingin mengubah foto.</p>
                </div>
                <div class="mb-5">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Nama Produk</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-tag text-slate-400"></i>
                        </div>
                        <input type="text" name="name" x-model="formData.name" placeholder="Misal: Es Kopi Susu" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                    </div>
                </div>
                
                <div class="mb-5">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Kategori</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-layer-group text-slate-400"></i>
                        </div>
                        <select name="category_id" x-model="formData.category_id" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition appearance-none" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach($categories as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-chevron-down text-slate-400 text-xs"></i>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-8">
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Harga (Rp)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span class="text-slate-400 font-bold">Rp</span>
                            </div>
                            <input type="number" name="price" x-model="formData.price" placeholder="Misal: 15000" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-12 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Stok (Tersedia)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-boxes-stacked text-slate-400"></i>
                            </div>
                            <input type="number" name="stock" x-model="formData.stock" placeholder="0" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                        </div>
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

    <!-- Modal Restock -->
    <div x-cloak x-show="showRestockModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto bg-slate-900/50 backdrop-blur-sm" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-sm mx-auto p-8" @click.away="showRestockModal = false" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
            <div class="flex flex-col items-center text-center mb-6">
                <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-3xl mb-4">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
                <h2 class="text-xl font-black text-slate-800 tracking-tight">Restok Menu</h2>
                <p class="text-sm font-bold text-blue-600 mt-1" x-text="restockData.name"></p>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="restock">
                <input type="hidden" name="id" x-model="restockData.id">
                
                <div class="mb-8">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2 text-center">Jumlah Ditambahkan</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-plus text-slate-400"></i>
                        </div>
                        <input type="number" name="add_stock" x-model="restockData.add_stock" placeholder="Misal: 10" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-black text-center text-lg rounded-xl block py-4 px-11 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition" required>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="showRestockModal = false" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-3 px-6 rounded-xl text-sm transition-colors">Batal</button>
                    <button type="submit" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-6 rounded-xl text-sm shadow-md shadow-emerald-600/20 transition-colors flex justify-center items-center gap-2">
                        <i class="fa-solid fa-check"></i> Restok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'layout/footer.php'; ?>

