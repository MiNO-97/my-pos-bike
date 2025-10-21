<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Get report type and date range from query parameters
$report_type = $_GET['report_type'] ?? 'custom';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Set default dates based on report type
switch ($report_type) {
    case 'daily':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        break;
    case 'monthly':
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        break;
    case 'yearly':
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
        break;
}

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
}

if (strtotime($start_date) > strtotime($end_date)) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

try {
    // Get sales summary
    $sales_summary_query = "
        SELECT 
            COUNT(*) as total_sales,
            COALESCE(SUM(total), 0) as total_revenue,
            COALESCE(AVG(total), 0) as avg_sale,
            COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_sales,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_sales,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_sales
        FROM sales 
        WHERE DATE(sale_date) BETWEEN ? AND ?
    ";

    $stmt = $pdo->prepare($sales_summary_query);
    $stmt->execute([$start_date, $end_date]);
    $sales_summary = $stmt->fetch();

    // Get top selling products
    $top_products_query = "
        SELECT 
            p.name,
            p.brand,
            COALESCE(SUM(si.quantity), 0) as total_sold,
            COALESCE(SUM(si.quantity * si.price), 0) as total_revenue
        FROM products p
        LEFT JOIN sale_items si ON p.id = si.product_id
        LEFT JOIN sales s ON si.sale_id = s.id AND DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY p.id, p.name, p.brand
        HAVING total_sold > 0
        ORDER BY total_sold DESC
        LIMIT 10
    ";

    $stmt = $pdo->prepare($top_products_query);
    $stmt->execute([$start_date, $end_date]);
    $top_products = $stmt->fetchAll();

    // Get sales by time period for chart
    $time_group = '';
    switch ($report_type) {
        case 'daily':
            $time_group = 'HOUR(sale_date)';
            break;
        case 'monthly':
            $time_group = 'DATE(sale_date)';
            break;
        case 'yearly':
            $time_group = 'MONTH(sale_date)';
            break;
        default:
            $time_group = 'DATE(sale_date)';
    }

    $period_sales_query = "
        SELECT 
            $time_group as time_period,
            COUNT(*) as sales_count,
            COALESCE(SUM(total), 0) as period_revenue
        FROM sales 
        WHERE DATE(sale_date) BETWEEN ? AND ?
        GROUP BY $time_group
        ORDER BY time_period ASC
    ";

    $stmt = $pdo->prepare($period_sales_query);
    $stmt->execute([$start_date, $end_date]);
    $period_sales = $stmt->fetchAll();

    // Get low stock products
    $low_stock_query = "
        SELECT name, brand, stock, price
        FROM products 
        WHERE stock <= 5
        ORDER BY stock ASC
        LIMIT 10
    ";

    $low_stock_products = $pdo->query($low_stock_query)->fetchAll();

    // Get recent sales
    $recent_sales_query = "
        SELECT 
            s.id,
            s.sale_date,
            s.total,
            s.status,
            COALESCE(c.name, 'ລູກຄ້າທົ່ວໄປ') as customer_name,
            COALESCE(e.name, 'ບໍ່ຮູ້') as employee_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        LEFT JOIN employees e ON s.employee_id = e.id
        WHERE DATE(s.sale_date) BETWEEN ? AND ?
        ORDER BY s.sale_date DESC
        LIMIT 10
    ";

    $stmt = $pdo->prepare($recent_sales_query);
    $stmt->execute([$start_date, $end_date]);
    $recent_sales = $stmt->fetchAll();

    // Get sales by status for pie chart
    $status_sales_query = "
        SELECT 
            status,
            COUNT(*) as count,
            COALESCE(SUM(total), 0) as revenue
        FROM sales 
        WHERE DATE(sale_date) BETWEEN ? AND ?
        GROUP BY status
    ";

    $stmt = $pdo->prepare($status_sales_query);
    $stmt->execute([$start_date, $end_date]);
    $status_sales = $stmt->fetchAll();

} catch (PDOException $e) {
    $error_message = "ຂໍ້ຜິດພາດໃນການໂຫຼດຂໍ້ມູນ: " . $e->getMessage();
    $sales_summary = ['total_sales' => 0, 'total_revenue' => 0, 'avg_sale' => 0, 'completed_sales' => 0, 'pending_sales' => 0, 'cancelled_sales' => 0];
    $top_products = [];
    $period_sales = [];
    $low_stock_products = [];
    $recent_sales = [];
    $status_sales = [];
}

// Prepare chart data
$chart_labels = [];
$chart_revenue = [];
$chart_sales = [];

foreach ($period_sales as $period) {
    if ($report_type == 'daily') {
        $chart_labels[] = sprintf('%02d:00', $period['time_period']);
    } elseif ($report_type == 'monthly') {
        $chart_labels[] = date('d/m', strtotime($period['time_period']));
    } elseif ($report_type == 'yearly') {
        $month_names = ['', 'ມ.ກ.', 'ກ.ພ.', 'ມີ.ນ.', 'ເມ.ສ.', 'ພ.ພ.', 'ມິ.ຖ.', 'ກ.ລ.', 'ສ.ຫ.', 'ກ.ຍ.', 'ຕ.ລ.', 'ພ.ຈ.', 'ທ.ວ.'];
        $chart_labels[] = $month_names[$period['time_period']];
    } else {
        $chart_labels[] = date('d/m', strtotime($period['time_period']));
    }
    $chart_revenue[] = $period['period_revenue'];
    $chart_sales[] = $period['sales_count'];
}

$status_labels = [];
$status_data = [];
$status_colors = ['#10b981', '#f59e0b', '#ef4444', '#6b7280'];

foreach ($status_sales as $status) {
    $status_labels[] = $status['status'];
    $status_data[] = $status['count'];
}

// Get report title
$report_titles = [
    'daily' => 'ລາຍງານປະຈຳວັນ',
    'monthly' => 'ລາຍງານປະຈຳເດືອນ',
    'yearly' => 'ລາຍງານປະຈຳປີ',
    'custom' => 'ລາຍງານການຂາຍ'
];

$report_title = $report_titles[$report_type] ?? 'ລາຍງານການຂາຍ';

include '../includes/header.php';
?>

<!-- Add Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.report-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border: none;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}

.report-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.report-card .card-header {
    background: linear-gradient(135deg, #065f46 0%, #047857 100%);
    color: white;
    border: none;
    padding: 1.25rem;
    font-weight: 600;
}

.summary-card {
    background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);
    border: none;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.summary-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #10b981, #059669);
}

.summary-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.summary-card .card-body {
    padding: 1.5rem;
    text-align: center;
}

.summary-card .card-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.summary-card .card-text {
    color: #6b7280;
    font-weight: 500;
    margin: 0;
}

.chart-container {
    position: relative;
    height: 300px;
    margin: 1rem 0;
}

.date-filter {
    background: white;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    margin-bottom: 2rem;
}

.date-filter .form-control {
    border-radius: 8px;
    border: 2px solid #e5e7eb;
    transition: all 0.3s ease;
}

.date-filter .form-control:focus {
    border-color: #10b981;
    box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25);
}

.btn-filter {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none;
    border-radius: 8px;
    padding: 0.5rem 1.5rem;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-filter:hover {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-report-type {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border: 2px solid #e5e7eb;
    color: #374151;
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-report-type:hover {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border-color: #10b981;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-report-type.active {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border-color: #10b981;
    color: white;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.table-custom {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.table-custom thead th {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border: none;
    font-weight: 600;
    color: #374151;
    padding: 1rem;
}

.table-custom tbody td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: middle;
}

.table-custom tbody tr:hover {
    background-color: #f9fafb;
}

.badge-custom {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.875rem;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    color: #6b7280;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.error-alert {
    background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
    border: 1px solid #fecaca;
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 2rem;
    color: #dc2626;
}

.report-type-selector {
    background: white;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    margin-bottom: 2rem;
}
</style>

<div class="container-fluid mt-4">
    <?php if (isset($error_message)): ?>
    <div class="error-alert">
        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error_message) ?>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-chart-line"></i> <?= $report_title ?></h2>
            <p class="text-muted mb-0">
                <?php if ($report_type == 'daily'): ?>
                    ລາຍງານການຂາຍປະຈຳວັນ: <?= date('d/m/Y', strtotime($start_date)) ?>
                <?php elseif ($report_type == 'monthly'): ?>
                    ລາຍງານການຂາຍປະຈຳເດືອນ: <?= date('F Y', strtotime($start_date)) ?>
                <?php elseif ($report_type == 'yearly'): ?>
                    ລາຍງານການຂາຍປະຈຳປີ: <?= date('Y', strtotime($start_date)) ?>
                <?php else: ?>
                    ລາຍງານການຂາຍ: <?= date('d/m/Y', strtotime($start_date)) ?> - <?= date('d/m/Y', strtotime($end_date)) ?>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Report Type Selector -->
    <div class="report-type-selector">
        <div class="d-flex gap-2 flex-wrap">
            <a href="?report_type=daily" class="btn-report-type <?= $report_type == 'daily' ? 'active' : '' ?>">
                <i class="fas fa-calendar-day"></i> ປະຈຳວັນ
            </a>
            <a href="?report_type=monthly" class="btn-report-type <?= $report_type == 'monthly' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i> ປະຈຳເດືອນ
            </a>
            <a href="?report_type=yearly" class="btn-report-type <?= $report_type == 'yearly' ? 'active' : '' ?>">
                <i class="fas fa-calendar"></i> ປະຈຳປີ
            </a>
            <a href="?report_type=custom" class="btn-report-type <?= $report_type == 'custom' ? 'active' : '' ?>">
                <i class="fas fa-calendar-week"></i> ກຳນົດເອງ
            </a>
        </div>
    </div>

    <!-- Custom Date Filter (only for custom report type) -->
    <?php if ($report_type == 'custom'): ?>
    <div class="date-filter">
        <form method="get" class="d-flex gap-3 align-items-center">
            <input type="hidden" name="report_type" value="custom">
            <div class="d-flex align-items-center gap-2">
                <label class="form-label mb-0 fw-bold">ຈາກ:</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" class="form-control form-control-sm">
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="form-label mb-0 fw-bold">ຫາ:</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-filter btn-sm">
                <i class="fas fa-search"></i> ຄົ້ນຫາ
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="summary-card">
                <div class="card-body">
                    <div class="text-primary">
                        <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                    </div>
                    <h5 class="card-title text-primary"><?= number_format($sales_summary['total_sales']) ?></h5>
                    <p class="card-text">ການຂາຍທັງໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="summary-card">
                <div class="card-body">
                    <div class="text-success">
                        <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                    </div>
                    <h5 class="card-title text-success">₭<?= number_format($sales_summary['total_revenue'], 0) ?></h5>
                    <p class="card-text">ລາຍໄດ້ທັງໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="summary-card">
                <div class="card-body">
                    <div class="text-info">
                        <i class="fas fa-chart-bar fa-2x mb-2"></i>
                    </div>
                    <h5 class="card-title text-info">₭<?= number_format($sales_summary['avg_sale'], 0) ?></h5>
                    <p class="card-text">ລາຍໄດ້ສະເລ່ຍ</p>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="summary-card">
                <div class="card-body">
                    <div class="text-success">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                    </div>
                    <h5 class="card-title text-success"><?= number_format($sales_summary['paid_sales']) ?></h5>
                    <p class="card-text">ສຳເລັດແລ້ວ</p>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="summary-card">
                <div class="card-body">
                    <div class="text-warning">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                    </div>
                    <h5 class="card-title text-warning"><?= number_format($sales_summary['pending_sales']) ?></h5>
                    <p class="card-text">ລໍຖ້າການຈັດສົ່ງ</p>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="summary-card">
                <div class="card-body">
                    <div class="text-danger">
                        <i class="fas fa-times-circle fa-2x mb-2"></i>
                    </div>
                    <h5 class="card-title text-danger"><?= number_format($sales_summary['cancelled_sales']) ?></h5>
                    <p class="card-text">ຍົກເລີກ</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <!-- Sales Chart -->
        <div class="col-lg-8 mb-4">
            <div class="report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line"></i> 
                        <?php 
                        if ($report_type == 'daily') echo 'ການຂາຍຕາມຊົ່ວໂມງ';
                        elseif ($report_type == 'monthly') echo 'ການຂາຍຕາມວັນ';
                        elseif ($report_type == 'yearly') echo 'ການຂາຍຕາມເດືອນ';
                        else echo 'ການຂາຍຕາມວັນ';
                        ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($period_sales)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-line"></i>
                        <p>ບໍ່ມີຂໍ້ມູນການຂາຍໃນຊ່ວງວັນທີນີ້</p>
                    </div>
                    <?php else: ?>
                    <div class="chart-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sales Status Chart -->
        <div class="col-lg-4 mb-4">
            <div class="report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-chart-pie"></i> ສະຖານະການຂາຍ</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($status_sales)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-pie"></i>
                        <p>ບໍ່ມີຂໍ້ມູນສະຖານະການຂາຍ</p>
                    </div>
                    <?php else: ?>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Top Products -->
        <div class="col-lg-6 mb-4">
            <div class="report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-star"></i> ສິນຄ້າຂາຍດີ</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($top_products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box"></i>
                        <p>ບໍ່ມີຂໍ້ມູນສິນຄ້າຂາຍດີ</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>ສິນຄ້າ</th>
                                    <th>ຍີ່ຫໍ້</th>
                                    <th>ຈຳນວນຂາຍ</th>
                                    <th>ລາຍໄດ້</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_products as $product): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars($product['brand']) ?></span></td>
                                    <td><span class="badge bg-primary"><?= number_format($product['total_sold']) ?></span></td>
                                    <td><strong class="text-success">₭<?= number_format($product['total_revenue'], 0) ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Low Stock Products -->
        <div class="col-lg-6 mb-4">
            <div class="report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-exclamation-triangle"></i> ສິນຄ້າໃກ້ໝົດ</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($low_stock_products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-boxes"></i>
                        <p>ບໍ່ມີສິນຄ້າໃກ້ໝົດ</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>ສິນຄ້າ</th>
                                    <th>ຍີ່ຫໍ້</th>
                                    <th>ຄັງສິນຄ້າ</th>
                                    <th>ລາຄາ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $product): ?>
                                <tr class="<?= $product['stock'] == 0 ? 'table-danger' : 'table-warning' ?>">
                                    <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars($product['brand']) ?></span></td>
                                    <td><span class="badge <?= $product['stock'] == 0 ? 'bg-danger' : 'bg-warning' ?>"><?= number_format($product['stock']) ?></span></td>
                                    <td><strong>₭<?= number_format($product['price'], 0) ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-history"></i> ການຂາຍຫຼ້າສຸດ</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_sales)): ?>
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <p>ບໍ່ມີຂໍ້ມູນການຂາຍຫຼ້າສຸດ</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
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
                                    <td><strong>#<?= $sale['id'] ?></strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td>
                                    <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                                    <td><strong class="text-success">₭<?= number_format($sale['total'], 0) ?></strong></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($sale['status']) {
                                            case 'completed':
                                                $status_class = 'bg-success';
                                                break;
                                            case 'paid':
                                                $status_class = 'bg-success';
                                                break;
                                            case 'pending':
                                                $status_class = 'bg-warning';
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
    </div>
</div>

<script>
// Sales Chart
<?php if (!empty($period_sales)): ?>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'ລາຍໄດ້ (₭)',
            data: <?= json_encode($chart_revenue) ?>,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            yAxisID: 'y',
            tension: 0.4
        }, {
            label: 'ຈຳນວນການຂາຍ',
            data: <?= json_encode($chart_sales) ?>,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            yAxisID: 'y1',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        scales: {
            x: {
                display: true,
                title: {
                    display: true,
                    text: <?php 
                    if ($report_type == 'daily') echo "'ຊົ່ວໂມງ'";
                    elseif ($report_type == 'monthly') echo "'ວັນທີ'";
                    elseif ($report_type == 'yearly') echo "'ເດືອນ'";
                    else echo "'ວັນທີ'";
                    ?>
                }
            },
            y: {
                type: 'linear',
                display: true,
                position: 'left',
                title: {
                    display: true,
                    text: 'ລາຍໄດ້ (₭)'
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                title: {
                    display: true,
                    text: 'ຈຳນວນການຂາຍ'
                },
                grid: {
                    drawOnChartArea: false,
                },
            }
        },
        plugins: {
            legend: {
                position: 'top',
            },
            title: {
                display: true,
                text: <?php 
                if ($report_type == 'daily') echo "'ການຂາຍຕາມຊົ່ວໂມງ'";
                elseif ($report_type == 'monthly') echo "'ການຂາຍຕາມວັນ'";
                elseif ($report_type == 'yearly') echo "'ການຂາຍຕາມເດືອນ'";
                else echo "'ການຂາຍຕາມວັນ'";
                ?>
            }
        }
    }
});
<?php endif; ?>

// Status Chart
<?php if (!empty($status_sales)): ?>
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($status_labels) ?>,
        datasets: [{
            data: <?= json_encode($status_data) ?>,
            backgroundColor: <?= json_encode($status_colors) ?>,
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
            },
            title: {
                display: true,
                text: 'ສະຖານະການຂາຍ'
            }
        }
    }
});
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?> 