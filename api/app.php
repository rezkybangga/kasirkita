<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

function jsonResponse(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

function getRequestInput(): array
{
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $decoded;
    }
    return $_POST;
}

function requireAuth(?string $role = null): array
{
    if (!isset($_SESSION['user_id'])) {
        jsonResponse(['success' => false, 'unauthorized' => true, 'message' => 'Silakan login terlebih dahulu.'], 401);
    }
    if ($role !== null && ($_SESSION['role'] ?? '') !== $role) {
        jsonResponse(['success' => false, 'forbidden' => true, 'message' => 'Akses ditolak untuk peran Anda.'], 403);
    }
    return [
        'id' => (int)$_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'name' => $_SESSION['name'] ?? '',
        'role' => $_SESSION['role'] ?? 'kasir',
    ];
}

function ensureRoastingTables(PDO $pdo): void
{
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS roasting_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            roast_date DATE NOT NULL,
            bean_name VARCHAR(150) NOT NULL,
            batch_no VARCHAR(50) NULL,
            green_weight DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
            roasted_weight DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
            weight_loss_pct DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
            roast_level VARCHAR(50) DEFAULT 'Medium',
            roaster_machine VARCHAR(100) DEFAULT 'Pratter Roaster',
            operator_name VARCHAR(100) DEFAULT 'Roaster Barista',
            duration_minutes INT DEFAULT NULL,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS roaster_status (
            id INT AUTO_INCREMENT PRIMARY KEY,
            machine_name VARCHAR(100) NOT NULL UNIQUE,
            status VARCHAR(20) DEFAULT 'disconnected',
            last_sync_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_ip VARCHAR(50) NULL,
            last_batch_no VARCHAR(50) NULL,
            last_bean VARCHAR(150) NULL
        )");

        $check = (int)$pdo->query("SELECT COUNT(*) FROM roaster_status")->fetchColumn();
        if ($check === 0) {
            $pdo->exec("INSERT IGNORE INTO roaster_status (machine_name, status) VALUES
                ('Pratter Roaster', 'disconnected'),
                ('SAS Roaster', 'disconnected'),
                ('ALBA Roaster', 'disconnected'),
                ('Mesin Roaster Utama', 'disconnected')");
        }
    } catch (Throwable $e) {
    }
}

function isMachineOnline(?array $mInfo): bool
{
    if (!$mInfo || ($mInfo['status'] ?? '') !== 'connected' || empty($mInfo['last_sync_at'])) {
        return false;
    }
    return (time() - strtotime($mInfo['last_sync_at'])) < 86400;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$input = getRequestInput();
if ($action === '' && isset($input['action'])) {
    $action = (string)$input['action'];
}

try {
    // Public store settings for login / app header
    $storeSetting = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch() ?: [
        'store_name' => 'KasirKita Cafe',
        'store_address' => '',
        'store_phone' => '',
        'receipt_footer' => 'Terima kasih atas kunjungan Anda!',
        'printer_width' => '58mm',
        'print_method' => 'browser',
        'store_logo' => null,
        'ringtone_enabled' => 0,
        'ringtone_source' => 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg',
    ];

    switch ($action) {
        case 'me':
            $loggedIn = isset($_SESSION['user_id']);
            jsonResponse([
                'success' => true,
                'logged_in' => $loggedIn,
                'user' => $loggedIn ? [
                    'id' => (int)$_SESSION['user_id'],
                    'username' => $_SESSION['username'] ?? '',
                    'name' => $_SESSION['name'] ?? '',
                    'role' => $_SESSION['role'] ?? 'kasir',
                ] : null,
                'setting' => $storeSetting,
            ]);
            break;

        case 'login':
            $username = trim((string)($input['username'] ?? ''));
            $password = (string)($input['password'] ?? '');
            if ($username === '' || $password === '') {
                jsonResponse(['success' => false, 'message' => 'Username dan password wajib diisi!'], 400);
            }
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ? LIMIT 1");
            $stmt->execute([$username, md5($password)]);
            $user = $stmt->fetch();
            if (!$user) {
                jsonResponse(['success' => false, 'message' => 'Username atau password salah!'], 401);
            }
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            jsonResponse([
                'success' => true,
                'user' => [
                    'id' => (int)$user['id'],
                    'username' => $user['username'],
                    'name' => $user['name'],
                    'role' => $user['role'],
                ],
                'setting' => $storeSetting,
            ]);
            break;

        case 'logout':
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            jsonResponse(['success' => true]);
            break;

        case 'dashboard':
            requireAuth('admin');
            ensureRoastingTables($pdo);

            $today = date('Y-m-d');
            $thisMonth = date('m');
            $thisYear = date('Y');

            $totalSalesToday = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today'")->fetchColumn() ?: 0);
            $totalOrdersToday = (int)($pdo->query("SELECT COUNT(id) FROM orders WHERE DATE(created_at) = '$today'")->fetchColumn() ?: 0);
            $totalSalesMonth = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE MONTH(created_at) = '$thisMonth' AND YEAR(created_at) = '$thisYear'")->fetchColumn() ?: 0);

            $expenseToday = (float)($pdo->query("SELECT SUM(amount) FROM expenses WHERE expense_date = '$today'")->fetchColumn() ?: 0);
            $expenseMonth = (float)($pdo->query("SELECT SUM(amount) FROM expenses WHERE MONTH(expense_date) = '$thisMonth' AND YEAR(expense_date) = '$thisYear'")->fetchColumn() ?: 0);

            $totalProducts = (int)($pdo->query("SELECT COUNT(id) FROM products")->fetchColumn() ?: 0);
            $totalCustomers = (int)($pdo->query("SELECT COUNT(id) FROM customers")->fetchColumn() ?: 0);

            $last7Labels = [];
            $last7Sales = [];
            $last7Orders = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $last7Labels[] = date('D', strtotime("-$i days"));
                $last7Sales[] = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$d'")->fetchColumn() ?: 0);
                $last7Orders[] = (int)($pdo->query("SELECT COUNT(id) FROM orders WHERE DATE(created_at) = '$d'")->fetchColumn() ?: 0);
            }

            $overviewLabels = ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $overviewSales = array_fill(0, 9, 0.0);
            $overviewExpenses = array_fill(0, 9, 0.0);

            $rawMonthlySales = $pdo->query("SELECT MONTH(created_at) as m, SUM(total) as tot FROM orders WHERE YEAR(created_at) = '$thisYear' GROUP BY MONTH(created_at)")->fetchAll();
            $salesByMonth = [];
            foreach ($rawMonthlySales as $r) {
                $salesByMonth[(int)$r['m']] = (float)$r['tot'];
            }
            $rawMonthlyExpenses = $pdo->query("SELECT MONTH(expense_date) as m, SUM(amount) as tot FROM expenses WHERE YEAR(expense_date) = '$thisYear' GROUP BY MONTH(expense_date)")->fetchAll();
            $expensesByMonth = [];
            foreach ($rawMonthlyExpenses as $r) {
                $expensesByMonth[(int)$r['m']] = (float)$r['tot'];
            }
            for ($m = 4; $m <= 12; $m++) {
                $idx = $m - 4;
                $overviewSales[$idx] = $salesByMonth[$m] ?? 0.0;
                $overviewExpenses[$idx] = $expensesByMonth[$m] ?? 0.0;
            }

            $roastingTodayKg = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0);
            $roastingTodayBatches = (int)($pdo->query("SELECT COUNT(id) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0);

            $roasterRows = $pdo->query("SELECT * FROM roaster_status")->fetchAll();
            $onlineRoasters = 0;
            foreach ($roasterRows as $rr) {
                if (isMachineOnline($rr)) {
                    $onlineRoasters++;
                }
            }

            $bestSellers = $pdo->query("SELECT p.name, c.name as category, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.price) as total_revenue
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                LEFT JOIN categories c ON p.category_id = c.id
                GROUP BY p.id, p.name, c.name
                ORDER BY total_sold DESC
                LIMIT 5")->fetchAll();

            $recentOrders = $pdo->query("SELECT o.*, c.name as customer_name, u.name as kasir_name
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.id
                LEFT JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC LIMIT 6")->fetchAll();

            jsonResponse([
                'success' => true,
                'stats' => [
                    'total_sales_today' => $totalSalesToday,
                    'total_orders_today' => $totalOrdersToday,
                    'total_sales_month' => $totalSalesMonth,
                    'expense_today' => $expenseToday,
                    'expense_month' => $expenseMonth,
                    'net_profit_month' => $totalSalesMonth - $expenseMonth,
                    'total_products' => $totalProducts,
                    'total_customers' => $totalCustomers,
                    'roasting_today_kg' => $roastingTodayKg,
                    'roasting_today_batches' => $roastingTodayBatches,
                    'online_roasters' => $onlineRoasters,
                ],
                'charts' => [
                    'last7_labels' => $last7Labels,
                    'last7_sales' => $last7Sales,
                    'last7_orders' => $last7Orders,
                    'overview_labels' => $overviewLabels,
                    'overview_sales' => $overviewSales,
                    'overview_expenses' => $overviewExpenses,
                ],
                'best_sellers' => $bestSellers,
                'recent_orders' => $recentOrders,
            ]);
            break;

        case 'pos_init':
            $authUser = requireAuth();
            $today = date('Y-m-d');
            $uid = (int)$authUser['id'];
            $isAdmin = ($authUser['role'] === 'admin');

            $products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
            $categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
            $tables = $pdo->query("SELECT * FROM tables ORDER BY id ASC")->fetchAll();

            $userWhere = $isAdmin ? '' : " AND o.user_id = $uid";
            $userWhereSimple = $isAdmin ? '' : " AND user_id = $uid";

            $totalSales = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' $userWhereSimple")->fetchColumn() ?: 0);
            $totalCustomersToday = (int)($pdo->query("SELECT COUNT(DISTINCT customer_id) FROM orders WHERE DATE(created_at) = '$today' $userWhereSimple")->fetchColumn() ?: 0);
            $cashToday = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND payment_method = 'cash' $userWhereSimple")->fetchColumn() ?: 0);
            $qrisToday = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND payment_method = 'qris' $userWhereSimple")->fetchColumn() ?: 0);
            $transferToday = (float)($pdo->query("SELECT SUM(total) FROM orders WHERE DATE(created_at) = '$today' AND payment_method = 'transfer' $userWhereSimple")->fetchColumn() ?: 0);

            $history = $pdo->query("SELECT o.id, o.total, o.created_at, o.payment_method, c.name as customer_name, t.name as table_name
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.id
                LEFT JOIN tables t ON o.table_id = t.id
                WHERE DATE(o.created_at) = '$today' $userWhere
                ORDER BY o.id DESC")->fetchAll();

            $bestSellers = $pdo->query("SELECT p.name, SUM(oi.quantity) as total_sold
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                JOIN products p ON oi.product_id = p.id
                WHERE DATE(o.created_at) = '$today'
                GROUP BY p.id, p.name
                ORDER BY total_sold DESC LIMIT 5")->fetchAll();

            jsonResponse([
                'success' => true,
                'products' => $products,
                'categories' => $categories,
                'tables' => $tables,
                'setting' => $storeSetting,
                'stats' => [
                    'total_sales' => $totalSales,
                    'total_customers_today' => $totalCustomersToday,
                    'cash_today' => $cashToday,
                    'qris_today' => $qrisToday,
                    'transfer_today' => $transferToday,
                ],
                'history' => $history,
                'best_sellers' => $bestSellers,
            ]);
            break;

        case 'kitchen_init':
            $authUser = requireAuth();
            if (!in_array($authUser['role'], ['admin', 'kitchen'], true)) {
                jsonResponse(['success' => false, 'message' => 'Hanya akses Dapur / Admin.'], 403);
            }
            $today = date('Y-m-d');
            $stmt = $pdo->query("SELECT o.id as order_id, o.created_at, o.payment_method, c.name as customer_name, t.name as table_name,
                    oi.quantity, p.name as product_name
                FROM orders o
                LEFT JOIN customers c ON o.customer_id = c.id
                LEFT JOIN tables t ON o.table_id = t.id
                JOIN order_items oi ON o.id = oi.order_id
                JOIN products p ON oi.product_id = p.id
                WHERE DATE(o.created_at) = '$today'
                ORDER BY o.id DESC");
            $rawOrders = $stmt->fetchAll();

            $ordersMap = [];
            foreach ($rawOrders as $row) {
                $oid = $row['order_id'];
                if (!isset($ordersMap[$oid])) {
                    $ordersMap[$oid] = [
                        'id' => (int)$oid,
                        'time' => date('H:i', strtotime($row['created_at'])),
                        'customer' => $row['customer_name'] ?: 'Pelanggan',
                        'table' => $row['table_name'] ?: 'Bawa Pulang / Tanpa Meja',
                        'payment_method' => $row['payment_method'] ?: 'cash',
                        'items' => [],
                    ];
                }
                $ordersMap[$oid]['items'][] = [
                    'qty' => (int)$row['quantity'],
                    'name' => $row['product_name'],
                ];
            }
            $expenses = $pdo->query("SELECT * FROM expenses WHERE DATE(expense_date) = '$today' ORDER BY id DESC")->fetchAll();
            jsonResponse([
                'success' => true,
                'orders' => array_values($ordersMap),
                'expenses' => $expenses,
                'setting' => $storeSetting,
            ]);
            break;

        case 'categories_list':
            requireAuth('admin');
            $rows = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) as product_count FROM categories c ORDER BY c.id DESC")->fetchAll();
            jsonResponse(['success' => true, 'categories' => $rows]);
            break;

        case 'categories_save':
            requireAuth('admin');
            $id = (int)($input['id'] ?? 0);
            $name = trim((string)($input['name'] ?? ''));
            if ($name === '') {
                jsonResponse(['success' => false, 'message' => 'Nama kategori wajib diisi.'], 400);
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$name, $id]);
                jsonResponse(['success' => true, 'message' => 'Kategori berhasil diperbarui.']);
            } else {
                $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
                jsonResponse(['success' => true, 'message' => 'Kategori berhasil ditambahkan.']);
            }
            break;

        case 'categories_delete':
            requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Kategori berhasil dihapus.']);
            break;

        case 'products_list':
            requireAuth('admin');
            $products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
            $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
            jsonResponse(['success' => true, 'products' => $products, 'categories' => $categories]);
            break;

        case 'products_save':
            requireAuth('admin');
            $id = (int)($_POST['id'] ?? $input['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? $input['name'] ?? ''));
            $price = (float)($_POST['price'] ?? $input['price'] ?? 0);
            $categoryId = (int)($_POST['category_id'] ?? $input['category_id'] ?? 0) ?: null;
            $stock = (int)($_POST['stock'] ?? $input['stock'] ?? 0);

            if ($name === '' || $price < 0) {
                jsonResponse(['success' => false, 'message' => 'Nama produk dan harga valid wajib diisi.'], 400);
            }

            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }
                if (is_writable($uploadDir)) {
                    $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9\.]/', '_', basename($_FILES['image']['name']));
                    if (@move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
                        $imagePath = 'uploads/' . $fileName;
                    }
                }
            }

            if ($id > 0) {
                if ($imagePath) {
                    $pdo->prepare("UPDATE products SET name = ?, price = ?, category_id = ?, stock = ?, image = ? WHERE id = ?")
                        ->execute([$name, $price, $categoryId, $stock, $imagePath, $id]);
                } else {
                    $pdo->prepare("UPDATE products SET name = ?, price = ?, category_id = ?, stock = ? WHERE id = ?")
                        ->execute([$name, $price, $categoryId, $stock, $id]);
                }
                jsonResponse(['success' => true, 'message' => 'Produk berhasil diubah!']);
            } else {
                $pdo->prepare("INSERT INTO products (name, price, category_id, stock, image) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$name, $price, $categoryId, $stock, $imagePath]);
                jsonResponse(['success' => true, 'message' => 'Produk berhasil ditambahkan!']);
            }
            break;

        case 'products_restock':
            requireAuth('admin');
            $id = (int)($input['id'] ?? 0);
            $addStock = (int)($input['add_stock'] ?? 0);
            if ($id <= 0 || $addStock === 0) {
                jsonResponse(['success' => false, 'message' => 'Jumlah stok tidak valid.'], 400);
            }
            $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$addStock, $id]);
            jsonResponse(['success' => true, 'message' => 'Stok berhasil ditambahkan!']);
            break;

        case 'products_delete':
            requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Produk berhasil dihapus!']);
            break;

        case 'tables_list':
            requireAuth('admin');
            $tables = $pdo->query("SELECT * FROM tables ORDER BY id DESC")->fetchAll();
            jsonResponse(['success' => true, 'tables' => $tables]);
            break;

        case 'tables_save':
            requireAuth('admin');
            $id = (int)($input['id'] ?? 0);
            $name = trim((string)($input['name'] ?? ''));
            if ($name === '') {
                jsonResponse(['success' => false, 'message' => 'Nama meja wajib diisi.'], 400);
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE tables SET name = ? WHERE id = ?")->execute([$name, $id]);
                jsonResponse(['success' => true, 'message' => 'Data meja berhasil diperbarui!']);
            } else {
                $pdo->prepare("INSERT INTO tables (name, status) VALUES (?, 'kosong')")->execute([$name]);
                jsonResponse(['success' => true, 'message' => 'Meja baru berhasil ditambahkan!']);
            }
            break;

        case 'tables_toggle':
            requireAuth('admin');
            $id = (int)($input['id'] ?? 0);
            $status = ($input['status'] ?? 'kosong') === 'terisi' ? 'terisi' : 'kosong';
            $pdo->prepare("UPDATE tables SET status = ? WHERE id = ?")->execute([$status, $id]);
            jsonResponse(['success' => true, 'message' => 'Status meja diperbarui.']);
            break;

        case 'tables_delete':
            requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM tables WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Meja berhasil dihapus!']);
            break;

        case 'customers_list':
            requireAuth('admin');
            $customers = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) as order_count FROM customers c ORDER BY c.id DESC")->fetchAll();
            jsonResponse(['success' => true, 'customers' => $customers]);
            break;

        case 'customers_save':
            requireAuth('admin');
            $id = (int)($input['id'] ?? 0);
            $name = trim((string)($input['name'] ?? ''));
            $phone = trim((string)($input['phone'] ?? ''));
            $email = trim((string)($input['email'] ?? ''));
            if ($name === '') {
                jsonResponse(['success' => false, 'message' => 'Nama pelanggan wajib diisi.'], 400);
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE customers SET name = ?, phone = ?, email = ? WHERE id = ?")->execute([$name, $phone, $email, $id]);
                jsonResponse(['success' => true, 'message' => 'Data pelanggan diperbarui!']);
            } else {
                $pdo->prepare("INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)")->execute([$name, $phone, $email]);
                jsonResponse(['success' => true, 'message' => 'Pelanggan berhasil ditambahkan!']);
            }
            break;

        case 'customers_delete':
            requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM customers WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Pelanggan berhasil dihapus!']);
            break;

        case 'history_list':
            requireAuth('admin');
            $filterDate = trim((string)($_GET['date'] ?? date('Y-m-d')));
            $filterName = trim((string)($_GET['name'] ?? ''));

            $query = "SELECT o.*, u.name as cashier_name, c.name as customer_name, t.name as table_name
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      LEFT JOIN customers c ON o.customer_id = c.id
                      LEFT JOIN tables t ON o.table_id = t.id
                      WHERE 1=1";
            $params = [];
            if ($filterDate !== '') {
                $query .= " AND DATE(o.created_at) = ?";
                $params[] = $filterDate;
            }
            if ($filterName !== '') {
                $query .= " AND c.name LIKE ?";
                $params[] = "%$filterName%";
            }
            $query .= " ORDER BY o.id DESC LIMIT 200";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $orders = $stmt->fetchAll();

            $totalRevenue = 0.0;
            foreach ($orders as $o) {
                $totalRevenue += (float)$o['total'];
            }
            jsonResponse(['success' => true, 'orders' => $orders, 'total_revenue' => $totalRevenue]);
            break;

        case 'expenses_list':
            requireAuth('admin');
            $expenses = $pdo->query("SELECT e.*, u.name as user_name FROM expenses e LEFT JOIN users u ON e.user_id = u.id ORDER BY e.expense_date DESC, e.id DESC")->fetchAll();
            jsonResponse(['success' => true, 'expenses' => $expenses]);
            break;

        case 'expenses_save':
            $authUser = requireAuth('admin');
            $id = (int)($_POST['id'] ?? $input['id'] ?? 0);
            $date = trim((string)($_POST['expense_date'] ?? $input['expense_date'] ?? date('Y-m-d')));
            $title = trim((string)($_POST['title'] ?? $input['title'] ?? ''));
            $amount = (float)($_POST['amount'] ?? $input['amount'] ?? 0);
            $storeName = trim((string)($_POST['store_name'] ?? $input['store_name'] ?? ''));
            $storeAddress = trim((string)($_POST['store_address'] ?? $input['store_address'] ?? ''));
            $storePhone = trim((string)($_POST['store_phone'] ?? $input['store_phone'] ?? ''));

            if ($title === '' || $amount <= 0) {
                jsonResponse(['success' => false, 'message' => 'Keterangan dan nominal biaya wajib diisi.'], 400);
            }

            $photo = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
                $expDir = __DIR__ . '/../uploads/expenses/';
                if (!is_dir($expDir)) {
                    @mkdir($expDir, 0777, true);
                }
                if (is_writable($expDir)) {
                    $photo = time() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '_', basename($_FILES['photo']['name']));
                    if (!@move_uploaded_file($_FILES['photo']['tmp_name'], $expDir . $photo)) {
                        $photo = '';
                    }
                }
            }

            if ($id > 0) {
                if ($photo !== '') {
                    $pdo->prepare("UPDATE expenses SET expense_date=?, title=?, amount=?, store_name=?, store_address=?, store_phone=?, photo=? WHERE id=?")
                        ->execute([$date, $title, $amount, $storeName, $storeAddress, $storePhone, $photo, $id]);
                } else {
                    $pdo->prepare("UPDATE expenses SET expense_date=?, title=?, amount=?, store_name=?, store_address=?, store_phone=? WHERE id=?")
                        ->execute([$date, $title, $amount, $storeName, $storeAddress, $storePhone, $id]);
                }
                jsonResponse(['success' => true, 'message' => 'Data pengeluaran berhasil diperbarui!']);
            } else {
                $pdo->prepare("INSERT INTO expenses (expense_date, title, amount, store_name, store_address, store_phone, user_id, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$date, $title, $amount, $storeName, $storeAddress, $storePhone, $authUser['id'], $photo]);
                jsonResponse(['success' => true, 'message' => 'Pengeluaran baru berhasil dicatat!']);
            }
            break;

        case 'expenses_delete':
            requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM expenses WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Pengeluaran berhasil dihapus!']);
            break;

        case 'reports_data':
            requireAuth('admin');
            $month = $_GET['month'] ?? date('m');
            $year = $_GET['year'] ?? date('Y');

            $stmt = $pdo->prepare("SELECT SUM(total) FROM orders WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
            $stmt->execute([$month, $year]);
            $totalIncome = (float)($stmt->fetchColumn() ?: 0);

            $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
            $stmt->execute([$month, $year]);
            $totalExpense = (float)($stmt->fetchColumn() ?: 0);

            $stmt = $pdo->prepare("SELECT DATE(created_at) as date, SUM(total) as income FROM orders WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? GROUP BY DATE(created_at) ORDER BY date DESC");
            $stmt->execute([$month, $year]);
            $dailyIncomes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $stmt = $pdo->prepare("SELECT expense_date as date, SUM(amount) as expense FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ? GROUP BY expense_date ORDER BY date DESC");
            $stmt->execute([$month, $year]);
            $dailyExpenses = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $allDates = array_unique(array_merge(array_keys($dailyIncomes), array_keys($dailyExpenses)));
            rsort($allDates);
            $dailyRows = [];
            foreach ($allDates as $d) {
                $inc = (float)($dailyIncomes[$d] ?? 0);
                $exp = (float)($dailyExpenses[$d] ?? 0);
                $dailyRows[] = [
                    'date' => $d,
                    'income' => $inc,
                    'expense' => $exp,
                    'profit' => $inc - $exp,
                ];
            }

            $stmt = $pdo->prepare("SELECT * FROM expenses WHERE MONTH(expense_date) = ? AND YEAR(expense_date) = ? ORDER BY expense_date DESC");
            $stmt->execute([$month, $year]);
            $detailedExpenses = $stmt->fetchAll();

            $stmt = $pdo->prepare("SELECT id, created_at, payment_method, total FROM orders WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? ORDER BY created_at DESC");
            $stmt->execute([$month, $year]);
            $detailedIncomes = $stmt->fetchAll();

            jsonResponse([
                'success' => true,
                'summary' => [
                    'total_income' => $totalIncome,
                    'total_expense' => $totalExpense,
                    'profit' => $totalIncome - $totalExpense,
                ],
                'daily_rows' => $dailyRows,
                'detailed_expenses' => $detailedExpenses,
                'detailed_incomes' => $detailedIncomes,
                'setting' => $storeSetting,
            ]);
            break;

        case 'roasting_init':
            requireAuth('admin');
            ensureRoastingTables($pdo);

            $filterMachine = trim((string)($_GET['machine'] ?? ''));
            $today = date('Y-m-d');
            $thisMonth = date('m');
            $thisYear = date('Y');

            $roastedTodayKg = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0);
            $batchesToday = (int)($pdo->query("SELECT COUNT(id) FROM roasting_logs WHERE roast_date = '$today'")->fetchColumn() ?: 0);
            $roastedMonthKg = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE MONTH(roast_date) = '$thisMonth' AND YEAR(roast_date) = '$thisYear'")->fetchColumn() ?: 0);
            $batchesMonth = (int)($pdo->query("SELECT COUNT(id) FROM roasting_logs WHERE MONTH(roast_date) = '$thisMonth' AND YEAR(roast_date) = '$thisYear'")->fetchColumn() ?: 0);
            $avgWeightLoss = (float)($pdo->query("SELECT AVG(weight_loss_pct) FROM roasting_logs WHERE weight_loss_pct > 0 AND MONTH(roast_date) = '$thisMonth' AND YEAR(roast_date) = '$thisYear'")->fetchColumn() ?: 0);

            $pratterToday = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today' AND roaster_machine LIKE '%Pratter%'")->fetchColumn() ?: 0);
            $sasToday = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today' AND roaster_machine LIKE '%SAS%'")->fetchColumn() ?: 0);
            $albaToday = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$today' AND roaster_machine LIKE '%ALBA%'")->fetchColumn() ?: 0);

            $rows = $pdo->query("SELECT * FROM roaster_status")->fetchAll();
            $machineStatuses = [];
            foreach ($rows as $r) {
                $machineStatuses[$r['machine_name']] = $r;
            }

            $pratterOnline = isMachineOnline($machineStatuses['Pratter Roaster'] ?? null);
            $sasOnline = isMachineOnline($machineStatuses['SAS Roaster'] ?? null);
            $albaOnline = isMachineOnline($machineStatuses['ALBA Roaster'] ?? null);
            $anyOnline = $pratterOnline || $sasOnline || $albaOnline;

            $latestSyncMachine = null;
            $latestSyncTime = null;
            foreach ($machineStatuses as $name => $info) {
                if (!empty($info['last_sync_at']) && ($info['status'] ?? '') === 'connected') {
                    if (!$latestSyncTime || strtotime($info['last_sync_at']) > strtotime($latestSyncTime)) {
                        $latestSyncMachine = $name;
                        $latestSyncTime = $info['last_sync_at'];
                    }
                }
            }

            $chartLabels = [];
            $chartRoasted = [];
            $chartGreen = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $chartLabels[] = date('d M', strtotime("-$i days"));
                $chartRoasted[] = (float)($pdo->query("SELECT SUM(roasted_weight) FROM roasting_logs WHERE roast_date = '$d'")->fetchColumn() ?: 0);
                $chartGreen[] = (float)($pdo->query("SELECT SUM(green_weight) FROM roasting_logs WHERE roast_date = '$d'")->fetchColumn() ?: 0);
            }

            if ($filterMachine !== '') {
                $stmt = $pdo->prepare("SELECT * FROM roasting_logs WHERE roaster_machine LIKE ? ORDER BY roast_date DESC, id DESC LIMIT 50");
                $stmt->execute(["%$filterMachine%"]);
                $logs = $stmt->fetchAll();
            } else {
                $logs = $pdo->query("SELECT * FROM roasting_logs ORDER BY roast_date DESC, id DESC LIMIT 50")->fetchAll();
            }

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https://' : 'http://';
            $scriptDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/app.php'))), '/');
            $webhookUrl = $protocol . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $scriptDir . '/api/roast_sync.php';

            jsonResponse([
                'success' => true,
                'summary' => [
                    'roasted_today_kg' => $roastedTodayKg,
                    'batches_today' => $batchesToday,
                    'roasted_month_kg' => $roastedMonthKg,
                    'batches_month' => $batchesMonth,
                    'avg_weight_loss' => round($avgWeightLoss, 2),
                ],
                'brands' => [
                    'Pratter Roaster' => [
                        'key' => 'Pratter',
                        'short' => 'PR',
                        'today_kg' => $pratterToday,
                        'online' => $pratterOnline,
                        'info' => $machineStatuses['Pratter Roaster'] ?? null,
                    ],
                    'SAS Roaster' => [
                        'key' => 'SAS',
                        'short' => 'SAS',
                        'today_kg' => $sasToday,
                        'online' => $sasOnline,
                        'info' => $machineStatuses['SAS Roaster'] ?? null,
                    ],
                    'ALBA Roaster' => [
                        'key' => 'ALBA',
                        'short' => 'ALB',
                        'today_kg' => $albaToday,
                        'online' => $albaOnline,
                        'info' => $machineStatuses['ALBA Roaster'] ?? null,
                    ],
                ],
                'connection' => [
                    'any_online' => $anyOnline,
                    'latest_machine' => $latestSyncMachine,
                    'latest_time' => $latestSyncTime ? date('d/m/Y H:i', strtotime($latestSyncTime)) : null,
                ],
                'chart' => [
                    'labels' => $chartLabels,
                    'roasted' => $chartRoasted,
                    'green' => $chartGreen,
                ],
                'logs' => $logs,
                'webhook_url' => $webhookUrl,
            ]);
            break;

        case 'roasting_add':
            $authUser = requireAuth('admin');
            ensureRoastingTables($pdo);

            $roastDate = trim((string)($input['roast_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
            $beanName = trim((string)($input['bean_name'] ?? ''));
            $batchNo = trim((string)($input['batch_no'] ?? '')) ?: ('B-' . date('Ymd-His'));
            $greenWeight = (float)($input['green_weight'] ?? 0);
            $roastedWeight = (float)($input['roasted_weight'] ?? 0);
            $roastLevel = trim((string)($input['roast_level'] ?? 'Medium')) ?: 'Medium';
            $roasterMachine = trim((string)($input['roaster_machine'] ?? 'Pratter Roaster')) ?: 'Pratter Roaster';
            $operatorName = trim((string)($input['operator_name'] ?? '')) ?: $authUser['name'];
            $durationMinutes = !empty($input['duration_minutes']) ? (int)$input['duration_minutes'] : null;
            $notes = trim((string)($input['notes'] ?? ''));

            if ($beanName === '' || $roastedWeight <= 0) {
                jsonResponse(['success' => false, 'message' => 'Nama biji kopi dan berat hasil sangrai wajib diisi!'], 400);
            }

            $weightLossPct = ($greenWeight > 0 && $roastedWeight > 0)
                ? round((($greenWeight - $roastedWeight) / $greenWeight) * 100, 2)
                : 0.0;

            $stmt = $pdo->prepare("INSERT INTO roasting_logs (roast_date, bean_name, batch_no, green_weight, roasted_weight, weight_loss_pct, roast_level, roaster_machine, operator_name, duration_minutes, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$roastDate, $beanName, $batchNo, $greenWeight, $roastedWeight, $weightLossPct, $roastLevel, $roasterMachine, $operatorName, $durationMinutes, $notes]);

            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $pdo->prepare("INSERT INTO roaster_status (machine_name, status, last_sync_at, last_ip, last_batch_no, last_bean)
                VALUES (?, 'connected', NOW(), ?, ?, ?)
                ON DUPLICATE KEY UPDATE status='connected', last_sync_at=NOW(), last_ip=?, last_batch_no=?, last_bean=?")
                ->execute([$roasterMachine, $clientIp, $batchNo, $beanName, $clientIp, $batchNo, $beanName]);

            jsonResponse(['success' => true, 'message' => "Batch roasting $beanName ($roastedWeight Kg) berhasil dicatat!"]);
            break;

        case 'roasting_delete':
            requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM roasting_logs WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Catatan batch roasting berhasil dihapus.']);
            break;

        case 'users_list':
            requireAuth('admin');
            $users = $pdo->query("SELECT id, username, name, role, phone, address, created_at FROM users ORDER BY id DESC")->fetchAll();
            jsonResponse(['success' => true, 'users' => $users]);
            break;

        case 'users_save':
            requireAuth('admin');
            $id = (int)($input['id'] ?? 0);
            $username = trim((string)($input['username'] ?? ''));
            $name = trim((string)($input['name'] ?? ''));
            $role = trim((string)($input['role'] ?? 'kasir'));
            $phone = trim((string)($input['phone'] ?? ''));
            $address = trim((string)($input['address'] ?? ''));
            $password = (string)($input['password'] ?? '');

            if (!in_array($role, ['admin', 'kasir', 'kitchen'], true)) {
                $role = 'kasir';
            }
            if ($username === '' || $name === '') {
                jsonResponse(['success' => false, 'message' => 'Username dan nama lengkap wajib diisi.'], 400);
            }

            if ($id > 0) {
                if ($password !== '') {
                    $pdo->prepare("UPDATE users SET username=?, password=?, name=?, role=?, phone=?, address=? WHERE id=?")
                        ->execute([$username, md5($password), $name, $role, $phone, $address, $id]);
                } else {
                    $pdo->prepare("UPDATE users SET username=?, name=?, role=?, phone=?, address=? WHERE id=?")
                        ->execute([$username, $name, $role, $phone, $address, $id]);
                }
                jsonResponse(['success' => true, 'message' => 'Data pengguna berhasil diperbarui!']);
            } else {
                if ($password === '') {
                    jsonResponse(['success' => false, 'message' => 'Password wajib diisi untuk pengguna baru.'], 400);
                }
                $pdo->prepare("INSERT INTO users (username, password, name, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$username, md5($password), $name, $role, $phone, $address]);
                jsonResponse(['success' => true, 'message' => 'Pengguna berhasil ditambahkan!']);
            }
            break;

        case 'users_delete':
            $authUser = requireAuth('admin');
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            if ($id === $authUser['id']) {
                jsonResponse(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri yang sedang login.'], 400);
            }
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Pengguna berhasil dihapus!']);
            break;

        case 'settings_get':
            requireAuth('admin');
            jsonResponse(['success' => true, 'setting' => $storeSetting]);
            break;

        default:
            jsonResponse(['success' => false, 'message' => 'Action API tidak dikenal.'], 404);
    }
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
