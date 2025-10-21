<!-- <?php include 'includes/auth_check.php'; ?> -->

<!-- <?php include 'includes/db.php'; ?> -->
<style>
    .dashboard-bg {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        min-height: 100vh;
        padding-bottom: 40px;
    }
    .dashboard-card {
        border-radius: 18px;
        box-shadow: 0 4px 24px rgba(16, 185, 129, 0.08), 0 1.5px 6px rgba(0,0,0,0.04);
        transition: box-shadow 0.2s, transform 0.2s;
        border: none;
    }
    .dashboard-card:hover {
        box-shadow: 0 8px 32px rgba(16, 185, 129, 0.16), 0 3px 12px rgba(0,0,0,0.08);
        transform: translateY(-2px) scale(1.02);
    }
    .dashboard-card .card-title {
        font-size: 2.1rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    .dashboard-card .card-text {
        font-size: 1.1rem;
        font-weight: 500;
    }
    .dashboard-card small {
        font-size: 1rem;
        font-weight: 400;
    }
    .dashboard-table th, .dashboard-table td {
        vertical-align: middle;
        font-size: 1.05rem;
    }
    .dashboard-table thead th {
        background: #e0f2fe;
        font-weight: 700;
        border-top: none;
    }
    .dashboard-table tbody tr {
        border-radius: 12px;
        transition: background 0.2s;
    }
    .dashboard-table tbody tr:hover {
        background: #f3f4f6;
    }
    .badge.bg-success, .badge.bg-warning, .badge.bg-danger, .badge.bg-info, .badge.bg-dark {
        font-size: 1em;
        padding: 0.5em 1.1em;
        border-radius: 1.2em;
        font-weight: 600;
        letter-spacing: 0.03em;
        box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    }
    .dashboard-alert-card {
        border-radius: 16px;
        box-shadow: 0 2px 12px rgba(255,193,7,0.10);
        border: 1.5px solid #ffe082;
    }
    .dashboard-alert-card .card-header {
        border-radius: 16px 16px 0 0;
    }
    .dashboard-quick-btn .btn {
        border-radius: 14px;
        font-size: 1.1rem;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        margin-bottom: 0.5rem;
        transition: box-shadow 0.2s, transform 0.2s;
    }
    .dashboard-quick-btn .btn:hover {
        box-shadow: 0 4px 16px rgba(16, 185, 129, 0.13);
        transform: translateY(-2px) scale(1.04);
    }
    .dashboard-section-title {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 1rem;
        color: #047857;
        letter-spacing: 0.01em;
    }
</style>

<?php
// Get today's date
$today = date('Y-m-d');

// Get today's sales
$today_sales_query = "
    SELECT COUNT(*) as count, SUM(total) as total 
    FROM sales 
    WHERE DATE(sale_date) = ?
";
$stmt = $pdo->prepare($today_sales_query);
$stmt->execute([$today]);
$today_sales = $stmt->fetch();

// Get this month's sales
$month_start = date('Y-m-01');
$month_sales_query = "
    SELECT COUNT(*) as count, SUM(total) as total 
    FROM sales 
    WHERE DATE(sale_date) >= ?
";
$stmt = $pdo->prepare($month_sales_query);
$stmt->execute([$month_start]);
$month_sales = $stmt->fetch();

// Get inventory statistics
$inventory_stats_query = "
    SELECT 
        COUNT(*) as total_products,
        SUM(stock) as total_stock,
        SUM(stock * price) as total_value,
        COUNT(CASE WHEN stock <= min_stock THEN 1 END) as low_stock_count,
        COUNT(CASE WHEN stock = 0 THEN 1 END) as out_of_stock_count
    FROM products
";
$inventory_stats = $pdo->query($inventory_stats_query)->fetch();

// Get pending deliveries
$pending_deliveries_query = "
    SELECT COUNT(*) as count 
    FROM sales 
    WHERE status IN ('pending', 'paid', 'reserved')
";
$pending_deliveries = $pdo->query($pending_deliveries_query)->fetch()['count'];

// Get recent sales
$recent_sales_query = "
    SELECT s.id, s.sale_date, s.total, s.status, COALESCE(c.name, 'ລູກຄ້າທົ່ວໄປ') as customer_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    ORDER BY s.sale_date DESC
    LIMIT 5
";
$recent_sales = $pdo->query($recent_sales_query)->fetchAll();

// Get low stock products for alerts
$low_stock_products_query = "
    SELECT p.name, p.brand, p.stock, p.min_stock, s.name as supplier_name
    FROM products p
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE p.stock <= p.min_stock
    ORDER BY p.stock ASC
    LIMIT 5
";
$low_stock_products = $pdo->query($low_stock_products_query)->fetchAll();

// Get this month's expenses
$month_expenses_query = "
    SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total 
    FROM expenses 
    WHERE DATE(expense_date) >= ?
";
$stmt = $pdo->prepare($month_expenses_query);
$stmt->execute([$month_start]);
$month_expenses = $stmt->fetch();

// Get recent expenses
$recent_expenses_query = "
    SELECT e.description, e.amount, e.expense_date, ec.name as category_name
    FROM expenses e
    LEFT JOIN expense_categories ec ON e.category = ec.id
    ORDER BY e.expense_date DESC, e.id DESC
    LIMIT 5
";
$recent_expenses = $pdo->query($recent_expenses_query)->fetchAll();

include 'includes/header.php';
?>

<div class="container-fluid mt-4 dashboard-bg">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="text-center mb-4" style="font-weight:800; color:#047857; letter-spacing:0.02em;">ຍິນດີຕ້ອນຮັບສູ່ລະບົບ POS ລົດຈັກໄຟຟ້າ</h1>
        </div>
    </div>

    <!-- Key Metrics -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card text-center bg-primary text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($today_sales['count']) ?></h3>
                    <p class="card-text">ການຂາຍວັນນີ້</p>
                    <small>₭<?= number_format($today_sales['total'] ?? 0, 0) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-success text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($month_sales['count']) ?></h3>
                    <p class="card-text">ການຂາຍເດືອນນີ້</p>
                    <small>₭<?= number_format($month_sales['total'] ?? 0, 0) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-info text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($inventory_stats['total_products']) ?></h3>
                    <p class="card-text">ສິນຄ້າທັງໝົດ</p>
                    <small>₭<?= number_format($inventory_stats['total_value'], 0) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-warning text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($pending_deliveries) ?></h3>
                    <p class="card-text">ການຈັດສົ່ງລໍຖ້າ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-danger text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($inventory_stats['low_stock_count']) ?></h3>
                    <p class="card-text">ສິນຄ້າໃກ້ໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-dark text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($inventory_stats['out_of_stock_count']) ?></h3>
                    <p class="card-text">ສິນຄ້າໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-danger text-white dashboard-card">
                <div class="card-body">
                    <h3 class="card-title"><?= number_format($month_expenses['count']) ?></h3>
                    <p class="card-text">ຄ່າໃຊ້ຈ່າຍເດືອນນີ້</p>
                    <small>₭<?= number_format($month_expenses['total'], 0) ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Alerts -->
    <?php if (!empty($low_stock_products)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card dashboard-alert-card">
                <div class="card-header bg-warning text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle"></i> ການແຈ້ງເຕືອນຄັງສິນຄ້າ
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm dashboard-table">
                            <thead>
                                <tr>
                                    <th>ສິນຄ້າ</th>
                                    <th>ຍີ່ຫໍ້</th>
                                    <th>ຄັງສິນຄ້າ</th>
                                    <th>ຂັ້ນຕ່ຳ</th>
                                    <th>ຜູ້ສະໜອງ</th>
                                    <th>ການດຳເນີນການ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (
                                    $low_stock_products as $product): ?>
                                <tr class="<?= $product['stock'] == 0 ? 'table-danger' : 'table-warning' ?>">
                                    <td><?= htmlspecialchars($product['name']) ?></td>
                                    <td><?= htmlspecialchars($product['brand']) ?></td>
                                    <td>
                                        <span class="badge <?= $product['stock'] == 0 ? 'bg-danger' : 'bg-warning' ?>">
                                            <?= number_format($product['stock']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($product['min_stock']) ?></td>
                                    <td><?= htmlspecialchars($product['supplier_name']) ?></td>
                                    <td>
                                        <a href="pages/inventory.php" class="btn btn-sm btn-primary" aria-label="Update Inventory">
                                            <i class="fas fa-edit"></i> ປັບປຸງ
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="pages/inventory.php" class="btn btn-warning" aria-label="View All Inventory">
                            <i class="fas fa-boxes"></i> ເບິ່ງຄັງສິນຄ້າທັງໝົດ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="row mb-4 dashboard-quick-btn">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="card-title mb-0 dashboard-section-title">ການດຳເນີນການໄວ</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-2 mb-2">
                            <a href="pages/sales.php" class="btn btn-primary w-100" aria-label="Sell Product">
                                <i class="fas fa-shopping-cart"></i><br>
                                ຂາຍສິນຄ້າ
                            </a>
                        </div>
                        <div class="col-md-2 mb-2">
                            <a href="pages/products.php" class="btn btn-success w-100" aria-label="Manage Products">
                                <i class="fas fa-box"></i><br>
                                ຈັດການສິນຄ້າ
                            </a>
                        </div>
                        <div class="col-md-2 mb-2">
                            <a href="pages/inventory.php" class="btn btn-warning w-100" aria-label="Inventory">
                                <i class="fas fa-boxes"></i><br>
                                ຄັງສິນຄ້າ
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="pages/deliveries.php" class="btn btn-dark w-100" aria-label="Deliveries">
                                <i class="fas fa-truck"></i><br>
                                ການຈັດສົ່ງ
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="pages/reports.php" class="btn btn-secondary w-100" aria-label="Reports">
                                <i class="fas fa-chart-bar"></i><br>
                                ລາຍງານ
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="pages/expenses.php" class="btn btn-danger w-100" aria-label="Expenses">
                                <i class="fas fa-receipt"></i><br>
                                ຄ່າໃຊ້ຈ່າຍ
                            </a>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales -->
    <div class="row">
        <div class="col-md-8">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="card-title mb-0 dashboard-section-title">ການຂາຍຫຼ້າສຸດ</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_sales)): ?>
                        <p class="text-center text-muted">ບໍ່ມີການຂາຍຫຼ້າສຸດ</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm dashboard-table">
                                <thead>
                                    <tr>
                                        <th>ລະຫັດ</th>
                                        <th>ວັນທີ</th>
                                        <th>ລູກຄ້າ</th>
                                        <th>ລາຄາ</th>
                                        <th>ສະຖານະ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_sales as $sale): ?>
                                    <tr>
                                        <td>#<?= $sale['id'] ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td>
                                        <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                                        <td>₭<?= number_format($sale['total'], 0) ?></td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch ($sale['status']) {
                                                case 'completed':
                                                case 'paid':
                                                    $status_class = 'bg-success';
                                                    break;
                                                case 'pending':
                                                    $status_class = 'bg-warning';
                                                    break;
                                                case 'reserved':
                                                    $status_class = 'bg-info';
                                                    break;
                                                case 'cancelled':
                                                    $status_class = 'bg-danger';
                                                    break;
                                            }
                                            ?>
                                            <span class="badge <?= $status_class ?>"><?= $sale['status'] ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Inventory Summary -->
        <div class="col-md-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="card-title mb-0 dashboard-section-title">ສະຫຼຸບຄັງສິນຄ້າ</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2" style="background:#e0f2fe;">
                                <h4 class="text-primary" style="font-weight:700;"><?= number_format($inventory_stats['total_stock']) ?></h4>
                                <small>ຄັງສິນຄ້າທັງໝົດ</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2" style="background:#e0f2fe;">
                                <h4 class="text-success" style="font-weight:700;">₭<?= number_format($inventory_stats['total_value'], 0) ?></h4>
                                <small>ມູນຄ່າຄັງສິນຄ້າ</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2" style="background:#fffbe7;">
                                <h4 class="text-warning" style="font-weight:700;"><?= number_format($inventory_stats['low_stock_count']) ?></h4>
                                <small>ສິນຄ້າໃກ້ໝົດ</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2" style="background:#ffeaea;">
                                <h4 class="text-danger" style="font-weight:700;"><?= number_format($inventory_stats['out_of_stock_count']) ?></h4>
                                <small>ສິນຄ້າໝົດ</small>
                            </div>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <a href="pages/inventory.php" class="btn btn-primary btn-sm" aria-label="Manage Inventory">
                            <i class="fas fa-boxes"></i> ຈັດການຄັງສິນຄ້າ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Expenses Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="card-title mb-0 dashboard-section-title">
                        <i class="fas fa-receipt text-danger"></i> ຄ່າໃຊ້ຈ່າຍຫຼ້າສຸດ
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_expenses)): ?>
                        <p class="text-center text-muted">ບໍ່ມີຄ່າໃຊ້ຈ່າຍຫຼ້າສຸດ</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm dashboard-table">
                                <thead>
                                    <tr>
                                        <th>ວັນທີ</th>
                                        <th>ໝວດໝູ່</th>
                                        <th>ລາຍລະອຽດ</th>
                                        <th>ມູນຄ່າ</th>
                                        <th>ການດຳເນີນການ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_expenses as $expense): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($expense['expense_date'])) ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?= htmlspecialchars($expense['category_name']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($expense['description']) ?></td>
                                        <td class="text-danger fw-bold">₭<?= number_format($expense['amount'], 0) ?></td>
                                        <td>
                                            <a href="pages/expenses.php" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> ເບິ່ງ
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="pages/expenses.php" class="btn btn-danger" aria-label="View All Expenses">
                                <i class="fas fa-receipt"></i> ເບິ່ງຄ່າໃຊ້ຈ່າຍທັງໝົດ
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 