<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_expense':
                $category = $_POST['category'];
                $description = $_POST['description'];
                $amount = $_POST['amount'];
                $expense_date = $_POST['expense_date'];
                $payment_method = $_POST['payment_method'];
                $receipt_number = $_POST['receipt_number'] ?? '';
                $notes = $_POST['notes'] ?? '';
                
                $query = "INSERT INTO expenses (category, description, amount, expense_date, payment_method, receipt_number, notes, created_by) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$category, $description, $amount, $expense_date, $payment_method, $receipt_number, $notes, $_SESSION['user_id'] ?? 1]);
                
                header('Location: expenses.php?success=expense_added');
                exit;
                break;
                
            case 'add_category':
                $category_name = $_POST['category_name'];
                $category_description = $_POST['category_description'] ?? '';
                
                $query = "INSERT INTO expense_categories (name, description) VALUES (?, ?)";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$category_name, $category_description]);
                
                header('Location: expenses.php?success=category_added');
                exit;
                break;
                
            case 'delete_expense':
                $expense_id = $_POST['expense_id'];
                $query = "DELETE FROM expenses WHERE id = ?";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$expense_id]);
                
                header('Location: expenses.php?success=expense_deleted');
                exit;
                break;
        }
    }
}

// Get filter parameters
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$payment_method_filter = $_GET['payment_method'] ?? '';

// Get expense categories
$categories_query = "SELECT * FROM expense_categories ORDER BY name";
$categories = $pdo->query($categories_query)->fetchAll();

// Get expenses with filters
$where_conditions = [];
$params = [];

if ($category_filter) {
    $where_conditions[] = "e.category = ?";
    $params[] = $category_filter;
}

if ($date_from) {
    $where_conditions[] = "DATE(e.expense_date) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "DATE(e.expense_date) <= ?";
    $params[] = $date_to;
}

if ($payment_method_filter) {
    $where_conditions[] = "e.payment_method = ?";
    $params[] = $payment_method_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$expenses_query = "
    SELECT e.*, ec.name as category_name 
    FROM expenses e 
    LEFT JOIN expense_categories ec ON e.category = ec.id 
    $where_clause 
    ORDER BY e.expense_date DESC, e.id DESC
";

$stmt = $pdo->prepare($expenses_query);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Calculate summary statistics
$summary_query = "
    SELECT 
        COUNT(*) as total_expenses,
        COALESCE(SUM(amount), 0) as total_amount,
        COALESCE(AVG(amount), 0) as avg_amount
    FROM expenses e 
    $where_clause
";

$stmt = $pdo->prepare($summary_query);
$stmt->execute($params);
$summary = $stmt->fetch();

// Get expenses by category for chart
$category_summary_query = "
    SELECT 
        ec.name as category_name,
        COALESCE(SUM(e.amount), 0) as total_amount,
        COUNT(e.id) as expense_count
    FROM expense_categories ec
    LEFT JOIN expenses e ON ec.id = e.category 
    $where_clause
    GROUP BY ec.id, ec.name
    ORDER BY total_amount DESC
";

$stmt = $pdo->prepare($category_summary_query);
$stmt->execute($params);
$category_summary = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
    .expense-card {
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        border: none;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .expense-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }
    .expense-table th {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-weight: 600;
        border: none;
    }
    .expense-table tbody tr:hover {
        background-color: #f8f9fa;
    }
    .expense-badge {
        font-size: 0.85em;
        padding: 0.4em 0.8em;
        border-radius: 20px;
    }
    .filter-card {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        border-radius: 16px;
    }
    .summary-card {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        color: white;
        border-radius: 16px;
    }
    .btn-expense {
        border-radius: 12px;
        font-weight: 600;
        padding: 0.6rem 1.2rem;
    }
</style>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="mb-0">
                    <i class="fas fa-receipt text-primary"></i> 
                    ການຈັດການຄ່າໃຊ້ຈ່າຍ
                </h2>
                <button type="button" class="btn btn-primary btn-expense" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                    <i class="fas fa-plus"></i> ເພີ່ມຄ່າໃຊ້ຈ່າຍ
                </button>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= number_format($summary['total_expenses']) ?></h3>
                    <p class="card-text">ຈຳນວນຄ່າໃຊ້ຈ່າຍ</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body text-center">
                    <h3 class="card-title">₭<?= number_format($summary['total_amount'], 0) ?></h3>
                    <p class="card-text">ມູນຄ່າທັງໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body text-center">
                    <h3 class="card-title">₭<?= number_format($summary['avg_amount'], 0) ?></h3>
                    <p class="card-text">ມູນຄ່າສະເລ່ຍ</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body text-center">
                    <h3 class="card-title"><?= count($categories) ?></h3>
                    <p class="card-text">ໝວດໝູ່ຄ່າໃຊ້ຈ່າຍ</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card filter-card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label text-white">ໝວດໝູ່:</label>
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
                            <label class="form-label text-white">ວັນທີເລີ່ມ:</label>
                            <input type="date" name="date_from" class="form-control" value="<?= $date_from ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-white">ວັນທີສິ້ນສຸດ:</label>
                            <input type="date" name="date_to" class="form-control" value="<?= $date_to ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-white">ວິທີການຊຳລະ:</label>
                            <select name="payment_method" class="form-select">
                                <option value="">ທັງໝົດ</option>
                                <option value="cash" <?= $payment_method_filter == 'cash' ? 'selected' : '' ?>>ເງິນສົດ</option>
                                <option value="bank_transfer" <?= $payment_method_filter == 'bank_transfer' ? 'selected' : '' ?>>ໂອນເງິນ</option>
                                <option value="credit_card" <?= $payment_method_filter == 'credit_card' ? 'selected' : '' ?>>ບັດເຄຣດິດ</option>
                                <option value="other" <?= $payment_method_filter == 'other' ? 'selected' : '' ?>>ອື່ນໆ</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-white">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-light btn-expense">
                                    <i class="fas fa-search"></i> ຄົ້ນຫາ
                                </button>
                                <a href="expenses.php" class="btn btn-outline-light btn-expense">
                                    <i class="fas fa-refresh"></i> ລື່ນໄຫຼ
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Expenses Table -->
    <div class="row">
        <div class="col-md-8">
            <div class="card expense-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list"></i> ລາຍການຄ່າໃຊ້ຈ່າຍ
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($expenses)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                            <p class="text-muted">ບໍ່ມີຄ່າໃຊ້ຈ່າຍ</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover expense-table">
                                <thead>
                                    <tr>
                                        <th>ວັນທີ</th>
                                        <th>ໝວດໝູ່</th>
                                        <th>ລາຍລະອຽດ</th>
                                        <th>ມູນຄ່າ</th>
                                        <th>ວິທີການຊຳລະ</th>
                                        <th>ການດຳເນີນການ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expenses as $expense): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($expense['expense_date'])) ?></td>
                                            <td>
                                                <span class="badge bg-primary expense-badge">
                                                    <?= htmlspecialchars($expense['category_name']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($expense['description']) ?></strong>
                                                <?php if ($expense['receipt_number']): ?>
                                                    <br><small class="text-muted">ເລກໃບຮັບ: <?= htmlspecialchars($expense['receipt_number']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="text-danger fw-bold">
                                                    ₭<?= number_format($expense['amount'], 0) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $method_badges = [
                                                    'cash' => 'bg-success',
                                                    'bank_transfer' => 'bg-info',
                                                    'credit_card' => 'bg-warning',
                                                    'other' => 'bg-secondary'
                                                ];
                                                $method_names = [
                                                    'cash' => 'ເງິນສົດ',
                                                    'bank_transfer' => 'ໂອນເງິນ',
                                                    'credit_card' => 'ບັດເຄຣດິດ',
                                                    'other' => 'ອື່ນໆ'
                                                ];
                                                ?>
                                                <span class="badge <?= $method_badges[$expense['payment_method']] ?? 'bg-secondary' ?> expense-badge">
                                                    <?= $method_names[$expense['payment_method']] ?? 'ອື່ນໆ' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewExpense(<?= $expense['id'] ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="deleteExpense(<?= $expense['id'] ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

        <!-- Category Summary -->
        <div class="col-md-4">
            <div class="card expense-card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie"></i> ສະຫຼຸບຕາມໝວດໝູ່
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($category_summary)): ?>
                        <p class="text-muted text-center">ບໍ່ມີຂໍ້ມູນ</p>
                    <?php else: ?>
                        <?php foreach ($category_summary as $cat): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="mb-0"><?= htmlspecialchars($cat['category_name']) ?></h6>
                                    <small class="text-muted"><?= $cat['expense_count'] ?> ລາຍການ</small>
                                </div>
                                <div class="text-end">
                                    <strong class="text-danger">₭<?= number_format($cat['total_amount'], 0) ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card expense-card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cogs"></i> ການດຳເນີນການໄວ
                    </h5>
                </div>
                <div class="card-body">
                    <button class="btn btn-success btn-expense w-100 mb-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus"></i> ເພີ່ມໝວດໝູ່
                    </button>
                    <a href="expense_report.php" class="btn btn-info btn-expense w-100 mb-2">
                        <i class="fas fa-chart-bar"></i> ລາຍງານຄ່າໃຊ້ຈ່າຍ
                    </a>
                    <button class="btn btn-warning btn-expense w-100" onclick="exportExpenses()">
                        <i class="fas fa-download"></i> ສົ່ງອອກ Excel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus"></i> ເພີ່ມຄ່າໃຊ້ຈ່າຍ
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_expense">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ໝວດໝູ່ <span class="text-danger">*</span></label>
                                <select name="category" class="form-select" required>
                                    <option value="">ເລືອກໝວດໝູ່</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ວັນທີ <span class="text-danger">*</span></label>
                                <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ລາຍລະອຽດ <span class="text-danger">*</span></label>
                        <input type="text" name="description" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ມູນຄ່າ (₭) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ວິທີການຊຳລະ <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="">ເລືອກວິທີການຊຳລະ</option>
                                    <option value="cash">ເງິນສົດ</option>
                                    <option value="bank_transfer">ໂອນເງິນ</option>
                                    <option value="credit_card">ບັດເຄຣດິດ</option>
                                    <option value="other">ອື່ນໆ</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ເລກໃບຮັບ</label>
                                <input type="text" name="receipt_number" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ໝາຍເຫດ</label>
                                <textarea name="notes" class="form-control" rows="1"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                    <button type="submit" class="btn btn-primary">ບັນທຶກ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus"></i> ເພີ່ມໝວດໝູ່ຄ່າໃຊ້ຈ່າຍ
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_category">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">ຊື່ໝວດໝູ່ <span class="text-danger">*</span></label>
                        <input type="text" name="category_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ຄຳອະທິບາຍ</label>
                        <textarea name="category_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                    <button type="submit" class="btn btn-primary">ບັນທຶກ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function deleteExpense(expenseId) {
    if (confirm('ທ່ານແນ່ໃຈບໍ່ວ່າຕ້ອງການລຶບຄ່າໃຊ້ຈ່າຍນີ້?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_expense">
            <input type="hidden" name="expense_id" value="${expenseId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function viewExpense(expenseId) {
    // Implement view expense details
    alert('ການເບິ່ງລາຍລະອຽດຄ່າໃຊ້ຈ່າຍ - ຈະພັດທະນາຕໍ່');
}

function exportExpenses() {
    // Implement export to Excel
    alert('ການສົ່ງອອກ Excel - ຈະພັດທະນາຕໍ່');
}
</script>

<?php include '../includes/footer.php'; ?> 