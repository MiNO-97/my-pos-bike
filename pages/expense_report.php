<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Get report parameters
$report_type = $_GET['report_type'] ?? 'monthly';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$category_filter = $_GET['category'] ?? '';

// Set default dates based on report type
switch ($report_type) {
    case 'daily':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        break;
    case 'weekly':
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date = date('Y-m-d', strtotime('sunday this week'));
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

// Get expense categories
$categories_query = "SELECT * FROM expense_categories ORDER BY name";
$categories = $pdo->query($categories_query)->fetchAll();

// Build where clause for filtering
$where_conditions = ["DATE(e.expense_date) BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if ($category_filter) {
    $where_conditions[] = "e.category = ?";
    $params[] = $category_filter;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get expense summary
$summary_query = "
    SELECT 
        COUNT(*) as total_expenses,
        COALESCE(SUM(amount), 0) as total_amount,
        COALESCE(AVG(amount), 0) as avg_amount,
        COALESCE(MIN(amount), 0) as min_amount,
        COALESCE(MAX(amount), 0) as max_amount
    FROM expenses e 
    $where_clause
";

$stmt = $pdo->prepare($summary_query);
$stmt->execute($params);
$summary = $stmt->fetch();

// Get expenses by category
$category_expenses_query = "
    SELECT 
        ec.name as category_name,
        COALESCE(SUM(e.amount), 0) as total_amount,
        COUNT(e.id) as expense_count,
        COALESCE(AVG(e.amount), 0) as avg_amount
    FROM expense_categories ec
    LEFT JOIN expenses e ON ec.id = e.category 
    $where_clause
    GROUP BY ec.id, ec.name
    ORDER BY total_amount DESC
";

$stmt = $pdo->prepare($category_expenses_query);
$stmt->execute($params);
$category_expenses = $stmt->fetchAll();

// Get expenses by payment method
$payment_method_query = "
    SELECT 
        payment_method,
        COALESCE(SUM(amount), 0) as total_amount,
        COUNT(*) as expense_count
    FROM expenses e 
    $where_clause
    GROUP BY payment_method
    ORDER BY total_amount DESC
";

$stmt = $pdo->prepare($payment_method_query);
$stmt->execute($params);
$payment_methods = $stmt->fetchAll();

// Get daily expenses for chart
$daily_expenses_query = "
    SELECT 
        DATE(expense_date) as date,
        COALESCE(SUM(amount), 0) as daily_total,
        COUNT(*) as expense_count
    FROM expenses e 
    $where_clause
    GROUP BY DATE(expense_date)
    ORDER BY date ASC
";

$stmt = $pdo->prepare($daily_expenses_query);
$stmt->execute($params);
$daily_expenses = $stmt->fetchAll();

// Get top expenses
$top_expenses_query = "
    SELECT 
        e.description,
        e.amount,
        e.expense_date,
        ec.name as category_name,
        e.payment_method
    FROM expenses e
    LEFT JOIN expense_categories ec ON e.category = ec.id
    $where_clause
    ORDER BY e.amount DESC
    LIMIT 10
";

$stmt = $pdo->prepare($top_expenses_query);
$stmt->execute($params);
$top_expenses = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
    .report-card {
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        border: none;
        transition: transform 0.2s;
    }
    .report-card:hover {
        transform: translateY(-2px);
    }
    .summary-stat {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 16px;
        padding: 1.5rem;
    }
    .chart-container {
        position: relative;
        height: 300px;
    }
    .expense-table th {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        font-weight: 600;
        border: none;
    }
    .progress-custom {
        height: 8px;
        border-radius: 4px;
    }
</style>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="mb-0">
                    <i class="fas fa-chart-bar text-primary"></i> 
                    ລາຍງານຄ່າໃຊ້ຈ່າຍ
                </h2>
                <div>
                    <button class="btn btn-success" onclick="window.print()">
                        <i class="fas fa-print"></i> ພິມ
                    </button>
                    <a href="expenses.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> ກັບຄືນ
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card report-card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">ປະເພດລາຍງານ:</label>
                            <select name="report_type" class="form-select" onchange="this.form.submit()">
                                <option value="daily" <?= $report_type == 'daily' ? 'selected' : '' ?>>ປະຈຳວັນ</option>
                                <option value="weekly" <?= $report_type == 'weekly' ? 'selected' : '' ?>>ປະຈຳອາທິດ</option>
                                <option value="monthly" <?= $report_type == 'monthly' ? 'selected' : '' ?>>ປະຈຳເດືອນ</option>
                                <option value="yearly" <?= $report_type == 'yearly' ? 'selected' : '' ?>>ປະຈຳປີ</option>
                                <option value="custom" <?= $report_type == 'custom' ? 'selected' : '' ?>>ກຳນົດເອງ</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">ວັນທີເລີ່ມ:</label>
                            <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">ວັນທີສິ້ນສຸດ:</label>
                            <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">ໝວດໝູ່:</label>
                            <select name="category" class="form-select">
                                <option value="">ທັງໝົດ</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> ຄົ້ນຫາ
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="summary-stat text-center">
                <h3><?= number_format($summary['total_expenses']) ?></h3>
                <p class="mb-0">ຈຳນວນຄ່າໃຊ້ຈ່າຍ</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="summary-stat text-center">
                <h3>₭<?= number_format($summary['total_amount'], 0) ?></h3>
                <p class="mb-0">ມູນຄ່າທັງໝົດ</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="summary-stat text-center">
                <h3>₭<?= number_format($summary['avg_amount'], 0) ?></h3>
                <p class="mb-0">ມູນຄ່າສະເລ່ຍ</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="summary-stat text-center">
                <h3>₭<?= number_format($summary['min_amount'], 0) ?></h3>
                <p class="mb-0">ມູນຄ່າຕ່ຳສຸດ</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="summary-stat text-center">
                <h3>₭<?= number_format($summary['max_amount'], 0) ?></h3>
                <p class="mb-0">ມູນຄ່າສູງສຸດ</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="summary-stat text-center">
                <h3><?= $summary['total_amount'] > 0 ? number_format(($summary['total_amount'] / $summary['total_expenses']), 0) : 0 ?></h3>
                <p class="mb-0">ມູນຄ່າສະເລ່ຍຕໍ່ລາຍການ</p>
            </div>
        </div>
    </div>

    <!-- Charts and Analytics -->
    <div class="row mb-4">
        <!-- Daily Expenses Chart -->
        <div class="col-md-8">
            <div class="card report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line"></i> ຄ່າໃຊ້ຈ່າຍຕາມວັນທີ
                    </h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="dailyExpensesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="col-md-4">
            <div class="card report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-credit-card"></i> ຕາມວິທີການຊຳລະ
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($payment_methods as $method): ?>
                        <?php
                        $method_names = [
                            'cash' => 'ເງິນສົດ',
                            'bank_transfer' => 'ໂອນເງິນ',
                            'credit_card' => 'ບັດເຄຣດິດ',
                            'other' => 'ອື່ນໆ'
                        ];
                        $percentage = $summary['total_amount'] > 0 ? ($method['total_amount'] / $summary['total_amount']) * 100 : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span><?= $method_names[$method['payment_method']] ?? $method['payment_method'] ?></span>
                                <span class="text-muted"><?= number_format($percentage, 1) ?>%</span>
                            </div>
                            <div class="progress progress-custom">
                                <div class="progress-bar" style="width: <?= $percentage ?>%"></div>
                            </div>
                            <small class="text-muted">
                                ₭<?= number_format($method['total_amount'], 0) ?> (<?= $method['expense_count'] ?> ລາຍການ)
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Breakdown and Top Expenses -->
    <div class="row">
        <!-- Category Breakdown -->
        <div class="col-md-6">
            <div class="card report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie"></i> ຕາມໝວດໝູ່
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($category_expenses as $cat): ?>
                        <?php
                        $percentage = $summary['total_amount'] > 0 ? ($cat['total_amount'] / $summary['total_amount']) * 100 : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold"><?= htmlspecialchars($cat['category_name']) ?></span>
                                <span class="text-danger fw-bold">₭<?= number_format($cat['total_amount'], 0) ?></span>
                            </div>
                            <div class="progress progress-custom mb-1">
                                <div class="progress-bar bg-primary" style="width: <?= $percentage ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <small class="text-muted"><?= number_format($percentage, 1) ?>%</small>
                                <small class="text-muted"><?= $cat['expense_count'] ?> ລາຍການ</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Top Expenses -->
        <div class="col-md-6">
            <div class="card report-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list-ol"></i> ຄ່າໃຊ້ຈ່າຍສູງສຸດ 10 ລາຍການ
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>ລາຍລະອຽດ</th>
                                    <th>ໝວດໝູ່</th>
                                    <th>ມູນຄ່າ</th>
                                    <th>ວັນທີ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_expenses as $expense): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($expense['description']) ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?= htmlspecialchars($expense['category_name']) ?></span>
                                        </td>
                                        <td class="text-danger fw-bold">₭<?= number_format($expense['amount'], 0) ?></td>
                                        <td><?= date('d/m/Y', strtotime($expense['expense_date'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Daily Expenses Chart
const dailyData = <?= json_encode($daily_expenses) ?>;
const labels = dailyData.map(item => {
    const date = new Date(item.date);
    return date.toLocaleDateString('lo-LA', { day: '2-digit', month: '2-digit' });
});
const values = dailyData.map(item => item.daily_total);

const ctx = document.getElementById('dailyExpensesChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'ຄ່າໃຊ້ຈ່າຍ (₭)',
            data: values,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₭' + value.toLocaleString();
                    }
                }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?> 