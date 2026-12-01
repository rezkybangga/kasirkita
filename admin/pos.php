<?php include 'layout/header.php'; ?>
<?php
// Fetch Data for POS
$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$tables = $pdo->query("SELECT * FROM tables WHERE status = 'kosong'")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="h-[calc(100vh-120px)] flex gap-6" x-data="posDesktop()">
    <!-- Kiri: Produk & Menu -->
    <div class="flex-1 flex flex-col bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
        
        <!-- Header POS Kiri -->
        <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-4 bg-slate-50/50">
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="fa-solid fa-search text-slate-400"></i>
                </div>
                <input type="text" x-model="search" placeholder="Cari menu produk..." class="w-full bg-white border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3 px-4 focus:ring-2 focus:ring-blue-500 outline-none transition">
            </div>
            
            <div class="flex gap-2 overflow-x-auto no-scrollbar py-1">
                <button @click="activeCategory = 'all'" 
                        :class="activeCategory === 'all' ? 'bg-slate-800 text-white shadow-md' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                        class="px-5 py-2.5 rounded-xl text-sm font-bold whitespace-nowrap transition-all">
                    Semua
                </button>
                <?php foreach($categories as $c): ?>
                <button @click="activeCategory = '<?php echo $c['id']; ?>'"
                        :class="activeCategory === '<?php echo $c['id']; ?>' ? 'bg-slate-800 text-white shadow-md' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                        class="px-5 py-2.5 rounded-xl text-sm font-bold whitespace-nowrap transition-all">
                    <?php echo htmlspecialchars($c['name']); ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Grid Produk -->
        <div class="flex-1 overflow-y-auto p-5 bg-slate-50/30">
            <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <template x-for="product in filteredProducts()" :key="product.id">
                    <div @click="addToCart(product)" :class="getLiveStock(product.id) <= 0 ? 'opacity-50 cursor-not-allowed bg-slate-50' : 'cursor-pointer hover:border-blue-500 hover:shadow-md bg-white'" class="border border-slate-200 rounded-2xl p-4 transition-all group flex flex-col h-full relative overflow-hidden">
                        <!-- Image / Icon -->
                        <template x-if="product.image">
                            <img :src="'../' + product.image" alt="" class="w-full h-32 object-cover rounded-xl mb-4 group-hover:scale-105 transition-transform duration-300 shadow-sm border border-slate-100">
                        </template>
                        <template x-if="!product.image">
                            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-utensils"></i>
                            </div>
                        </template>
                        <div class="mt-auto">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest" x-text="product.category_name || 'Umum'"></span>
                            <h3 class="font-bold text-slate-800 text-sm leading-tight mb-1" x-text="product.name"></h3>
                            <div class="flex justify-between items-center mt-2">
                                <p class="text-blue-600 font-black" x-text="formatRupiah(product.price)"></p>
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md" :class="getLiveStock(product.id) <= 3 ? 'bg-red-50 text-red-600' : 'bg-slate-50 text-slate-500'">
                                    Stok: <span x-text="getLiveStock(product.id)"></span>
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
                <!-- Kosong -->
                <div x-show="filteredProducts().length === 0" class="col-span-full py-12 text-center">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center text-slate-300 text-2xl mx-auto mb-3">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                    <p class="text-slate-500 font-bold">Produk tidak ditemukan</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Kanan: Keranjang & Pembayaran -->
    <div class="w-96 flex flex-col bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden shrink-0">
        <div class="p-5 border-b border-slate-100 bg-slate-800 text-white">
            <h2 class="text-lg font-black tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-basket-shopping text-blue-400"></i> Keranjang Kasir
            </h2>
        </div>

        <!-- Daftar Keranjang -->
        <div class="flex-1 overflow-y-auto p-4 bg-slate-50/50">
            <template x-if="cart.length === 0">
                <div class="h-full flex flex-col items-center justify-center text-center opacity-50 py-10">
                    <i class="fa-solid fa-cart-arrow-down text-4xl text-slate-400 mb-3"></i>
                    <p class="text-slate-500 font-bold text-sm">Keranjang masih kosong</p>
                    <p class="text-[10px] text-slate-400 mt-1">Pilih menu di samping untuk menambahkan.</p>
                </div>
            </template>

            <div class="space-y-3">
                <template x-for="item in cart" :key="item.id">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-bold text-slate-800 truncate" x-text="item.name"></h4>
                            <p class="text-xs font-black text-blue-600" x-text="formatRupiah(item.price)"></p>
                        </div>
                        <div class="flex items-center gap-2 bg-slate-50 rounded-lg p-1 border border-slate-100">
                            <button @click="updateQty(item.id, -1)" class="w-7 h-7 rounded bg-white shadow-sm text-slate-600 hover:text-red-500 font-bold flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-minus text-[10px]"></i>
                            </button>
                            <span class="w-6 text-center text-sm font-bold text-slate-800" x-text="item.qty"></span>
                            <button @click="updateQty(item.id, 1)" :disabled="getLiveStock(item.id) <= 0" :class="getLiveStock(item.id) <= 0 ? 'opacity-50 cursor-not-allowed text-slate-300' : 'text-slate-600 hover:text-blue-500'" class="w-7 h-7 rounded bg-white shadow-sm font-bold flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Panel Checkout Bawah -->
        <div class="border-t border-slate-200 p-5 bg-white">
            <div class="flex justify-between items-end mb-4">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Total Tagihan</p>
                    <p class="text-2xl font-black text-slate-800" x-text="formatRupiah(getTotal())"></p>
                </div>
                <div class="text-right">
                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-600 text-[10px] font-bold rounded uppercase tracking-wider" x-text="cart.length + ' Item'"></span>
                </div>
            </div>

            <!-- Tombol Checkout -> Membuka Modal -->
            <button @click="openCheckout()" :disabled="cart.length === 0" 
                    class="w-full bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-black py-4 rounded-xl shadow-md shadow-blue-600/20 transition-all flex justify-center items-center gap-2 text-lg">
                <i class="fa-solid fa-wallet"></i> Bayar Sekarang
            </button>
        </div>
    </div>

    <!-- Modal Pembayaran -->
    <div x-cloak x-show="checkoutModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm" x-transition.opacity>
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-3xl flex overflow-hidden mx-4" @click.away="!isProcessing && (checkoutModal = false)" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
            
            <!-- Modal Kiri: Form Data -->
            <div class="flex-1 p-8 bg-slate-50/50">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <h2 class="text-xl font-black text-slate-800">Detail Pesanan</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Nama Pelanggan (Opsional)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-user text-slate-400"></i>
                            </div>
                            <input type="text" x-model="customerName" placeholder="Umum" class="w-full bg-white border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Pilih Meja (Opsional)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-chair text-slate-400"></i>
                            </div>
                            <select x-model="selectedTable" class="w-full bg-white border border-slate-200 text-slate-900 font-bold text-sm rounded-xl block pl-11 py-3.5 px-4 focus:ring-2 focus:ring-blue-500 outline-none appearance-none">
                                <option value="">-- Bawa Pulang / Tanpa Meja --</option>
                                <?php foreach($tables as $t): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-chevron-down text-slate-400 text-xs"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Metode Pembayaran</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer">
                                <input type="radio" x-model="paymentMethod" value="cash" class="peer sr-only">
                                <div class="p-3 text-center rounded-xl border border-slate-200 bg-white font-bold text-sm text-slate-600 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 transition-all">
                                    <i class="fa-solid fa-money-bill-wave mr-1"></i> Tunai (Cash)
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" x-model="paymentMethod" value="qris" class="peer sr-only">
                                <div class="p-3 text-center rounded-xl border border-slate-200 bg-white font-bold text-sm text-slate-600 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 transition-all">
                                    <i class="fa-solid fa-qrcode mr-1"></i> QRIS / Transfer
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Kanan: Bayar -->
            <div class="w-80 bg-white p-8 border-l border-slate-100 flex flex-col">
                <div class="mb-6 bg-slate-50 rounded-2xl p-4 border border-slate-100 text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Total Tagihan</p>
                    <p class="text-3xl font-black text-slate-800" x-text="formatRupiah(getTotal())"></p>
                </div>

                <div x-show="paymentMethod === 'cash'" x-transition class="mb-6 flex-1">
                    <label class="block text-[10px] text-slate-500 font-bold uppercase tracking-widest mb-2">Uang Diterima (Rp)</label>
                    <input type="number" x-model="cashAmount" placeholder="0" class="w-full bg-slate-50 border border-slate-200 text-slate-900 font-black text-xl rounded-xl py-4 px-5 focus:ring-2 focus:ring-blue-500 outline-none text-right tracking-wider">
                    
                    <!-- Uang Cepat -->
                    <div class="grid grid-cols-2 gap-2 mt-3">
                        <button type="button" @click="cashAmount = getTotal()" class="py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-lg transition-colors border border-slate-200">Uang Pas</button>
                        <button type="button" @click="cashAmount = 50000" class="py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-lg transition-colors border border-slate-200">50K</button>
                        <button type="button" @click="cashAmount = 100000" class="py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-lg transition-colors border border-slate-200">100K</button>
                        <button type="button" @click="cashAmount = ''" class="py-2 bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs rounded-lg transition-colors border border-red-100">Reset</button>
                    </div>

                    <div class="mt-6 pt-5 border-t border-slate-100 flex justify-between items-center" x-show="cashAmount > 0">
                        <p class="text-sm font-bold text-slate-500">Kembalian</p>
                        <p class="text-xl font-black" :class="getChange() < 0 ? 'text-red-500' : 'text-emerald-500'" x-text="formatRupiah(getChange())"></p>
                    </div>
                </div>

                <div x-show="paymentMethod === 'qris'" x-transition class="flex-1 flex flex-col items-center justify-center text-center mb-6">
                    <img src="../assets/img/qris.jpg" alt="QRIS" class="w-56 h-auto rounded-2xl shadow-sm mb-4 border border-slate-200 object-contain bg-white p-2">
                    <p class="text-sm font-bold text-slate-500">Pastikan pembayaran berhasil sebelum memproses.</p>
                </div>

                <div class="mt-auto pt-4 gap-3 flex flex-col">
                    <button @click="processPayment()" :disabled="!canProcess() || isProcessing" 
                            class="w-full bg-slate-900 hover:bg-black disabled:bg-slate-300 disabled:text-slate-500 text-white font-black py-4 rounded-xl shadow-xl transition-all flex justify-center items-center gap-2 text-lg">
                        <span x-show="!isProcessing"><i class="fa-solid fa-check"></i> Selesaikan</span>
                        <span x-show="isProcessing"><i class="fa-solid fa-spinner fa-spin"></i> Memproses...</span>
                    </button>
                    <button @click="checkoutModal = false" :disabled="isProcessing" class="w-full py-3 text-slate-500 font-bold hover:text-slate-700 text-sm">Batal</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function posDesktop() {
    return {
        products: <?php echo json_encode($products); ?>,
        cart: [],
        search: '',
        activeCategory: 'all',
        checkoutModal: false,
        customerName: '',
        selectedTable: '',
        paymentMethod: 'qris',
        cashAmount: '',
        isProcessing: false,
        
        filteredProducts() {
            return this.products.filter(p => {
                const matchCategory = this.activeCategory === 'all' || p.category_id == this.activeCategory;
                const matchSearch = p.name.toLowerCase().includes(this.search.toLowerCase());
                return matchCategory && matchSearch;
            });
        },
        getItemQty(id) {
            const item = this.cart.find(i => i.id === id);
            return item ? item.qty : 0;
        },
        getLiveStock(id) {
            const product = this.products.find(p => p.id == id);
            if (!product) return 0;
            return parseInt(product.stock) - this.getItemQty(id);
        },
        addToCart(product) {
            if (this.getLiveStock(product.id) <= 0) {
                alert('Stok habis!');
                return;
            }
            let item = this.cart.find(i => i.id === product.id);
            if (item) {
                item.qty++;
            } else {
                this.cart.push({ ...product, qty: 1 });
            }
        },
        updateQty(id, change) {
            if (change > 0 && this.getLiveStock(id) <= 0) {
                alert('Stok tidak mencukupi!');
                return;
            }
            let item = this.cart.find(i => i.id === id);
            if (item) {
                item.qty += change;
                if (item.qty <= 0) {
                    this.cart = this.cart.filter(i => i.id !== id);
                }
            }
        },
        getTotal() {
            return this.cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
        },
        formatRupiah(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
        },
        openCheckout() {
            this.checkoutModal = true;
            this.cashAmount = '';
            this.paymentMethod = 'qris';
        },
        getChange() {
            let total = this.getTotal();
            let cash = parseFloat(this.cashAmount) || 0;
            return cash - total;
        },
        canProcess() {
            if (this.cart.length === 0) return false;
            if (this.paymentMethod === 'cash') {
                return (parseFloat(this.cashAmount) || 0) >= this.getTotal();
            }
            return true; // QRIS always can process
        },
        processPayment() {
            if (!this.canProcess()) return;
            this.isProcessing = true;
            
            let total = this.getTotal();
            let cash = this.paymentMethod === 'cash' ? (parseFloat(this.cashAmount) || total) : total;
            let change = cash - total;
            
            const payload = {
                items: this.cart,
                total: total,
                cash: cash,
                change: change,
                payment_method: this.paymentMethod,
                customer_name: this.customerName,
                customer_phone: '',
                table_id: this.selectedTable
            };

            fetch('../api/process_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                this.isProcessing = false;
                if (data.success) {
                    // Reset
                    this.cart = [];
                    this.checkoutModal = false;
                    this.customerName = '';
                    this.selectedTable = '';
                    // Buka Struk di tab baru
                    window.open('receipt.php?id=' + data.order_id, '_blank');
                    // Notification fallback
                    alert("Transaksi Berhasil!");
                } else {
                    alert('Gagal: ' + data.message);
                }
            })
            .catch(err => {
                this.isProcessing = false;
                alert('Terjadi kesalahan jaringan.');
            });
        }
    }
}
</script>

<?php include 'layout/footer.php'; ?>
