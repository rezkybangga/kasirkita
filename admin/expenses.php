<?php include 'layout/header.php'; ?>
<?php
// Handle delete
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("SELECT photo FROM expenses WHERE id=?");
        $stmt->execute([$_GET['delete']]);
        $old = $stmt->fetchColumn();
        if ($old && file_exists("../uploads/expenses/".$old)) {
            unlink("../uploads/expenses/".$old);
        }
        $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$_GET['delete']]);
        $_SESSION['success'] = "Pengeluaran berhasil dihapus!";
    } catch(Exception $e) {
        $_SESSION['error'] = "Gagal menghapus: " . $e->getMessage();
    }
    echo "<script>window.location='expenses.php';</script>";
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['expense_date'];
    $title = $_POST['title'];
    $amount = $_POST['amount'];
    $store_name = $_POST['store_name'];
    $store_address = $_POST['store_address'];
    $store_phone = $_POST['store_phone'];
    $id = $_POST['id'] ?? '';
    
    // Handle upload
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $photo = time() . '_' . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], '../uploads/expenses/' . $photo);
    }
    
    try {
        if ($id != '') {
            if ($photo != '') {
                // Delete old photo
                $stmt = $pdo->prepare("SELECT photo FROM expenses WHERE id=?");
                $stmt->execute([$id]);
                $old = $stmt->fetchColumn();
                if ($old && file_exists("../uploads/expenses/".$old)) unlink("../uploads/expenses/".$old);
                
                $pdo->prepare("UPDATE expenses SET expense_date=?, title=?, amount=?, store_name=?, store_address=?, store_phone=?, photo=? WHERE id=?")
                     ->execute([$date, $title, $amount, $store_name, $store_address, $store_phone, $photo, $id]);
            } else {
                $pdo->prepare("UPDATE expenses SET expense_date=?, title=?, amount=?, store_name=?, store_address=?, store_phone=? WHERE id=?")
                     ->execute([$date, $title, $amount, $store_name, $store_address, $store_phone, $id]);
            }
            $_SESSION['success'] = "Data pengeluaran berhasil diperbarui!";
        } else {
            $pdo->prepare("INSERT INTO expenses (expense_date, title, amount, store_name, store_address, store_phone, photo) VALUES (?, ?, ?, ?, ?, ?, ?)")
                 ->execute([$date, $title, $amount, $store_name, $store_address, $store_phone, $photo]);
            $_SESSION['success'] = "Pengeluaran baru berhasil dicatat!";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Gagal menyimpan pengeluaran: " . $e->getMessage();
    }
    echo "<script>window.location='expenses.php';</script>";
    exit;
}

$expenses = $pdo->query("SELECT e.*, u.name as user_name FROM expenses e LEFT JOIN users u ON e.user_id = u.id ORDER BY e.expense_date DESC, e.id DESC")->fetchAll();
?>
<div x-data="{ showModal: false, isEdit: false, formData: { id: '', date: '', title: '', amount: '', store_name: '', store_address: '', store_phone: '' } }">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Catatan Pengeluaran</h1>
            <p class="text-sm font-medium text-slate-500 mt-1">Kelola data pembelanjaan bahan baku atau biaya operasional.</p>
        </div>
        <button @click="showModal = true; isEdit = false; formData = { id: '', date: '<?php echo date('Y-m-d'); ?>', title: '', amount: '', store_name: '', store_address: '', store_phone: '' }" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-600/20 transform active:scale-95 transition-all flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Catat Pengeluaran
        </button>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200">
                    <tr>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Tanggal</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Judul Pengeluaran</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Total</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Supplier</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase">Pelapor</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-center">Nota</th>
                        <th class="py-4 px-6 text-[10px] font-bold tracking-wider text-slate-500 uppercase text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($expenses as $e): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-6 text-sm text-slate-500 font-bold"><?php echo date('d M Y', strtotime($e['expense_date'])); ?></td>
                        <td class="py-4 px-6 text-sm font-bold text-slate-700">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                                    <i class="fa-solid fa-money-bill-wave text-xs"></i>
                                </div>
                                <?php echo htmlspecialchars($e['title']); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm font-black text-red-500">Rp <?php echo number_format($e['amount'], 0, ',', '.'); ?></td>
                        <td class="py-4 px-6 text-sm">
                            <span class="block font-bold text-slate-700"><?php echo htmlspecialchars($e['store_name'] ?: '-'); ?></span>
                            <?php if($e['store_phone']): ?><span class="text-[10px] text-slate-400 font-bold"><i class="fa-solid fa-phone mr-1"></i><?php echo htmlspecialchars($e['store_phone']); ?></span><?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-sm">
                            <?php if($e['user_name']): ?>
                                <span class="px-2.5 py-1 bg-blue-50 text-blue-600 rounded-md text-[10px] font-bold whitespace-nowrap"><i class="fa-solid fa-user mr-1"></i><?php echo htmlspecialchars($e['user_name']); ?></span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 bg-slate-100 text-slate-500 rounded-md text-[10px] font-bold whitespace-nowrap">Admin</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-sm text-center">
                            <?php if($e['photo']): ?>
                                <a href="../uploads/expenses/<?php echo $e['photo']; ?>" target="_blank" class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition-colors inline-flex items-center justify-center mx-auto" title="Lihat Foto"><i class="fa-solid fa-image"></i></a>
                            <?php else: ?>
                                <span class="text-slate-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-sm text-right">
                            <button @click="showModal = true; isEdit = true; formData = { id: '<?php echo $e['id']; ?>', date: '<?php echo $e['expense_date']; ?>', title: '<?php echo addslashes($e['title']); ?>', amount: '<?php echo $e['amount']; ?>', store_name: '<?php echo addslashes($e['store_name']??''); ?>', store_address: '<?php echo addslashes($e['store_address']??''); ?>', store_phone: '<?php echo addslashes($e['store_phone']??''); ?>' }" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-blue-50 text-slate-500 hover:text-blue-600 transition-colors inline-flex items-center justify-center mr-1">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="?delete=<?php echo $e['id']; ?>" onclick="return confirm('Yakin ingin menghapus catatan ini?')" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-red-50 text-slate-500 hover:text-red-600 transition-colors inline-flex items-center justify-center">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($expenses)): ?>
                    <tr><td colspan="7" class="py-8 text-center text-slate-400 text-sm font-medium">Belum ada catatan pengeluaran.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form -->
    <div x-cloak x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto bg-slate-900/50 backdrop-blur-sm" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg mx-auto p-8 my-8" @click.away="showModal = false" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-800 tracking-tight" x-text="isEdit ? 'Edit Pengeluaran' : 'Catat Pengeluaran Baru'"></h2>
                    <p class="text-xs font-bold text-slate-500 mt-0.5">Detail bukti atau kuitansi pembelanjaan.</p>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" x-model="formData.id">
                
                <div class="grid grid-cols-2 gap-4 mb-5">
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Tanggal</label>
                        <div class="relative">
                            <input type="date" name="expense_date" x-model="formData.date" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Total Biaya (Rp)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span class="text-slate-400 font-bold">Rp</span>
                            </div>
                            <input type="number" name="amount" x-model="formData.amount" placeholder="0" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-12 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                        </div>
                    </div>
                </div>

                <div class="mb-5">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Nama Pengeluaran</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-tag text-slate-400"></i>
                        </div>
                        <input type="text" name="title" x-model="formData.title" placeholder="Misal: Beli Kopi 5kg, Sewa Ruko..." class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" required>
                    </div>
                </div>
                
                <div class="p-4 bg-slate-50 rounded-2xl mb-5 border border-slate-200/60">
                    <p class="text-[10px] font-bold text-slate-500 mb-3 uppercase tracking-widest flex items-center gap-2"><i class="fa-solid fa-shop"></i> Data Toko / Supplier (Opsional)</p>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <input type="text" name="store_name" x-model="formData.store_name" placeholder="Nama Toko" class="w-full bg-white border border-slate-200 text-slate-900 text-sm font-semibold rounded-lg py-2.5 px-3 focus:ring-2 focus:ring-blue-500 outline-none">
                        <input type="text" name="store_phone" x-model="formData.store_phone" placeholder="No HP/WA" class="w-full bg-white border border-slate-200 text-slate-900 text-sm font-semibold rounded-lg py-2.5 px-3 focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <textarea name="store_address" x-model="formData.store_address" placeholder="Alamat Toko" rows="2" class="w-full bg-white border border-slate-200 text-slate-900 text-sm font-semibold rounded-lg py-2.5 px-3 focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                </div>

                <div class="mb-8">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Upload Bukti Foto / Nota (Opsional)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer transition">
                    <p class="text-[10px] text-slate-400 mt-2 font-semibold" x-show="isEdit"><i class="fa-solid fa-circle-info mr-1"></i>Biarkan kosong jika tidak ingin mengubah foto.</p>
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
