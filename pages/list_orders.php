<?php
include '../includes/auth_check.php';
include '../includes/db.php';
// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';
$payment_status = $_GET['payment_status'] ?? '';

// Build the query
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "s.status = ?";
    $params[] = $status_filter;
}

if ($date_from) {
    $where_conditions[] = "DATE(s.sale_date) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where_conditions[] = "DATE(s.sale_date) <= ?";
    $params[] = $date_to;
}

if ($search) {
    $where_conditions[] = "(c.name LIKE ? OR c.phone LIKE ? OR s.id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($payment_status) {
    $where_conditions[] = "s.payment_status = ?";
    $params[] = $payment_status;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$query = "
    SELECT 
        s.id,
        s.sale_date,
        s.status,
        s.payment_status,
        s.payment_method,
        s.total,
        s.subtotal,
        s.discount_amount,
        s.amount_paid,
        s.change_amount,
        c.name as customer_name,
        c.phone as customer_phone,
        c.address as customer_address,
        e.name as employee_name,
        GROUP_CONCAT(CONCAT(p.name, ' (', si.quantity, ')') SEPARATOR ', ') as items,
        COUNT(si.id) as item_count
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN employees e ON s.employee_id = e.id
    LEFT JOIN sale_items si ON s.id = si.sale_id
    LEFT JOIN products p ON si.product_id = p.id
    $where_clause
    GROUP BY s.id
    ORDER BY s.sale_date DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(total), 0) as total_revenue,
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_orders,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
        COUNT(CASE WHEN status = 'reserved' THEN 1 END) as reserved_orders,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders
    FROM sales s
    $where_clause
";

$stmt = $pdo->prepare($stats_query);
$stmt->execute($params);
$stats = $stmt->fetch();

// Success/alert session
$swal = $_SESSION['swal'] ?? null;
unset($_SESSION['swal']);

include '../includes/header.php';
?>

<style>
.order-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    border: 1px solid #e9ecef;
    overflow: hidden;
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.15);
}

.order-header {
    background: linear-gradient(135deg, #065f46 0%, #047857 100%);
    color: white;
    padding: 1rem;
    position: relative;
}

.order-number {
    font-size: 1.2rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.order-date {
    font-size: 0.9rem;
    opacity: 0.9;
}

.order-body {
    padding: 1.5rem;
}

.customer-info {
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.customer-name {
    font-weight: bold;
    color: #065f46;
    font-size: 1.1rem;
    margin-bottom: 0.25rem;
}

.customer-details {
    color: #6c757d;
    font-size: 0.9rem;
}

.items-summary {
    margin-bottom: 1rem;
    font-size: 0.9rem;
    color: #495057;
}

.price-info {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 10px;
    margin-bottom: 1rem;
}

.total-amount {
    font-size: 1.3rem;
    font-weight: bold;
    color: #065f46;
}

.status-badge {
    font-size: 0.8rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: 500;
}

.status-paid { background: #d1fae5; color: #065f46; }
.status-pending { background: #fef3c7; color: #92400e; }
.status-reserved { background: #dbeafe; color: #1e40af; }
.status-cancelled { background: #fee2e2; color: #dc2626; }

.payment-badge {
    font-size: 0.75rem;
    padding: 0.3rem 0.6rem;
    border-radius: 15px;
    margin-left: 0.5rem;
}

.payment-pending { background: #fef3c7; color: #92400e; }
.payment-partial { background: #fbbf24; color: #92400e; }
.payment-paid { background: #d1fae5; color: #065f46; }

.filter-section {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.stats-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 4px solid #065f46;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #065f46;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

@media (max-width: 768px) {
    .orders-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-action {
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-action:hover {
    transform: translateY(-2px);
}
</style>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-list-alt"></i> ລາຍການສັ່ງຊື້</h2>
        <div class="d-flex gap-2">
            <a href="sales.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> ສັ່ງຊື້ໃໝ່
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="fas fa-print"></i> ພິມ
            </button>
        </div>
    </div>

    <?php if ($swal): ?>
    <script>
        Swal.fire({
            icon: '<?= $swal['type'] ?>',
            title: '<?= $swal['title'] ?>',
            text: '<?= $swal['text'] ?>',
            timer: 3000,
            showConfirmButton: false
        });
    </script>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-cards">
        <div class="stat-card">
            <div class="stat-number"><?= number_format($stats['total_orders']) ?></div>
            <div class="stat-label">ລາຍການທັງໝົດ</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">₭<?= number_format($stats['total_revenue'], 0) ?></div>
            <div class="stat-label">ລາຍໄດ້ທັງໝົດ</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= number_format($stats['paid_orders']) ?></div>
            <div class="stat-label">ຈ່າຍແລ້ວ</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= number_format($stats['pending_orders']) ?></div>
            <div class="stat-label">ລໍຖ້າຈ່າຍ</div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">ສະຖານະ</label>
                <select name="status" class="form-select">
                    <option value="">ທັງໝົດ</option>
                    <option value="paid" <?= $status_filter == 'paid' ? 'selected' : '' ?>>ຈ່າຍແລ້ວ</option>
                    <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>ລໍຖ້າຈ່າຍ</option>
                    <option value="reserved" <?= $status_filter == 'reserved' ? 'selected' : '' ?>>ຈອງໄວ້</option>
                    <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>ຍົກເລີກ</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">ສະຖານະການຊຳລະ</label>
                <select name="payment_status" class="form-select">
                    <option value="">ທັງໝົດ</option>
                    <option value="paid" <?= $payment_status == 'paid' ? 'selected' : '' ?>>ຊຳລະແລ້ວ</option>
                    <option value="partial" <?= $payment_status == 'partial' ? 'selected' : '' ?>>ຊຳລະບາງສ່ວນ</option>
                    <option value="pending" <?= $payment_status == 'pending' ? 'selected' : '' ?>>ລໍຖ້າຊຳລະ</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">ວັນທີເລີ່ມ</label>
                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">ວັນທີສິ້ນສຸດ</label>
                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">ຄົ້ນຫາ</label>
                <input type="text" name="search" class="form-control" placeholder="ຊື່ລູກຄ້າ, ເບີໂທ, ລະຫັດສັ່ງຊື້" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-1">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="list_orders.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Orders Grid -->
    <div class="orders-grid">
        <?php if (empty($orders)): ?>
        <div class="col-12">
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> ບໍ່ມີລາຍການສັ່ງຊື້
            </div>
        </div>
        <?php else: ?>
        <?php foreach ($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div class="order-number">#<?= $order['id'] ?></div>
                <div class="order-date">
                    <i class="fas fa-calendar"></i> 
                    <?= date('d/m/Y H:i', strtotime($order['sale_date'])) ?>
                </div>
            </div>
            
            <div class="order-body">
                <div class="customer-info">
                    <div class="customer-name">
                        <i class="fas fa-user"></i> 
                        <?= htmlspecialchars($order['customer_name'] ?: 'ລູກຄ້າທົ່ວໄປ') ?>
                    </div>
                    <div class="customer-details">
                        <?php if ($order['customer_phone']): ?>
                        <div><i class="fas fa-phone"></i> <?= htmlspecialchars($order['customer_phone']) ?></div>
                        <?php endif; ?>
                        <?php if ($order['customer_address']): ?>
                        <div><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($order['customer_address']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="items-summary">
                    <strong><i class="fas fa-box"></i> ສິນຄ້າ (<?= $order['item_count'] ?> ລາຍການ):</strong><br>
                    <small><?= htmlspecialchars($order['items'] ?: 'ບໍ່ມີຂໍ້ມູນ') ?></small>
                </div>

                <div class="price-info">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="total-amount">₭<?= number_format($order['total'], 0) ?></div>
                            <?php if ($order['discount_amount'] > 0): ?>
                            <small class="text-success">
                                ສ່ວນຫຼຸດ: -₭<?= number_format($order['discount_amount'], 0) ?>
                            </small>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <span class="status-badge status-<?= $order['status'] ?>">
                                <?php
                                $status_text = '';
                                switch ($order['status']) {
                                    case 'paid': $status_text = 'ຈ່າຍແລ້ວ'; break;
                                    case 'pending': $status_text = 'ລໍຖ້າຈ່າຍ'; break;
                                    case 'reserved': $status_text = 'ຈອງໄວ້'; break;
                                    case 'cancelled': $status_text = 'ຍົກເລີກ'; break;
                                    default: $status_text = $order['status'];
                                }
                                echo $status_text;
                                ?>
                            </span>
                            <span class="payment-badge payment-<?= $order['payment_status'] ?>">
                                <?php
                                $payment_text = '';
                                switch ($order['payment_status']) {
                                    case 'paid': $payment_text = 'ຊຳລະແລ້ວ'; break;
                                    case 'partial': $payment_text = 'ຊຳລະບາງສ່ວນ'; break;
                                    case 'pending': $payment_text = 'ລໍຖ້າຊຳລະ'; break;
                                    default: $payment_text = $order['payment_status'];
                                }
                                echo $payment_text;
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($order['amount_paid'] > 0): ?>
                    <div class="mt-2">
                        <small class="text-muted">
                            ຈ່າຍແລ້ວ: ₭<?= number_format($order['amount_paid'], 0) ?>
                            <?php if ($order['change_amount'] > 0): ?>
                            | ທອນ: ₭<?= number_format($order['change_amount'], 0) ?>
                            <?php endif; ?>
                        </small>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="action-buttons">
                    <a href="receipt.php?sale_id=<?= $order['id'] ?>" class="btn-action btn btn-outline-primary">
                        <i class="fas fa-eye"></i> ເບິ່ງ
                    </a>
                    <!-- <a href="order_detail.php?sale_id=<?= $order['id'] ?>" class="btn-action btn btn-outline-info">
                        <i class="fas fa-eye"></i> ເບິ່ງ
                    </a> -->
                    <?php if ($order['status'] == 'pending' || $order['status'] == 'reserved'): ?>
                    <a href="payments.php?sale_id=<?= $order['id'] ?>" class="btn-action btn btn-outline-success">
                        <i class="fas fa-credit-card"></i> ຈ່າຍ
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-submit form when filters change
document.querySelectorAll('select[name="status"], select[name="payment_status"]').forEach(select => {
    select.addEventListener('change', function() {
        this.closest('form').submit();
    });
});

// Add print styles
if (window.matchMedia) {
    const mediaQueryList = window.matchMedia('print');
    mediaQueryList.addListener(function(mql) {
        if (mql.matches) {
            // Hide elements when printing
            document.querySelector('.filter-section').style.display = 'none';
            document.querySelector('.action-buttons').style.display = 'none';
        } else {
            // Show elements when not printing
            document.querySelector('.filter-section').style.display = 'block';
            document.querySelectorAll('.action-buttons').forEach(btn => {
                btn.style.display = 'flex';
            });
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?> 