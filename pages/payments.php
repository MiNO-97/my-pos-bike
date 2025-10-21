<?php
include '../includes/header.php';

// Handle payment updates
if (isset($_POST['add_payment'])) {
    $sale_id = $_POST['sale_id'];
    $payment_method = $_POST['payment_method'];
    $amount = floatval($_POST['amount']);
    $notes = trim($_POST['notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        // Add payment to history
        $stmt = $pdo->prepare("INSERT INTO payment_history (sale_id, payment_method, amount, notes, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$sale_id, $payment_method, $amount, $notes, $_SESSION['user_id'] ?? null]);
        
        // Update sale payment information
        $stmt = $pdo->prepare("
            UPDATE sales 
            SET amount_paid = amount_paid + ?, 
                payment_status = CASE 
                    WHEN (amount_paid + ?) >= total THEN 'paid'
                    WHEN (amount_paid + ?) > 0 THEN 'partial'
                    ELSE 'pending'
                END
            WHERE id = ?
        ");
        $stmt->execute([$amount, $amount, $amount, $sale_id]);
        
        $pdo->commit();
        
        $_SESSION['swal'] = [
            'type' => 'success',
            'title' => 'ສຳເລັດ',
            'text' => 'ເພີ່ມການຊຳລະແລ້ວ'
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'ຜິດພາດ',
            'text' => 'ບໍ່ສາມາດເພີ່ມການຊຳລະໄດ້'
        ];
    }
    
    header('Location: payments.php');
    exit;
}

// Handle refunds
if (isset($_POST['add_refund'])) {
    $sale_id = $_POST['sale_id'];
    $refund_amount = floatval($_POST['refund_amount']);
    $refund_notes = trim($_POST['refund_notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        // Add refund to payment history (negative amount)
        $stmt = $pdo->prepare("INSERT INTO payment_history (sale_id, payment_method, amount, notes, created_by) VALUES (?, 'cash', ?, ?, ?)");
        $stmt->execute([$sale_id, -$refund_amount, 'Refund: ' . $refund_notes, $_SESSION['user_id'] ?? null]);
        
        // Update sale payment information
        $stmt = $pdo->prepare("
            UPDATE sales 
            SET amount_paid = amount_paid - ?, 
                payment_status = CASE 
                    WHEN (amount_paid - ?) <= 0 THEN 'pending'
                    WHEN (amount_paid - ?) < total THEN 'partial'
                    ELSE 'paid'
                END
            WHERE id = ?
        ");
        $stmt->execute([$refund_amount, $refund_amount, $refund_amount, $sale_id]);
        
        $pdo->commit();
        
        $_SESSION['swal'] = [
            'type' => 'success',
            'title' => 'ສຳເລັດ',
            'text' => 'ຄືນເງິນແລ້ວ'
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'ຜິດພາດ',
            'text' => 'ບໍ່ສາມາດຄືນເງິນໄດ້'
        ];
    }
    
    header('Location: payments.php');
    exit;
}

// Get sales with payment information
$query = "
    SELECT 
        s.id,
        s.sale_date,
        s.total,
        s.amount_paid,
        s.payment_status,
        s.payment_method,
        c.name as customer_name,
        c.phone as customer_phone,
        GROUP_CONCAT(CONCAT(p.name, ' (', si.quantity, ')') SEPARATOR ', ') as items
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN sale_items si ON s.id = si.sale_id
    LEFT JOIN products p ON si.product_id = p.id
    WHERE s.payment_status IN ('pending', 'partial')
    GROUP BY s.id
    ORDER BY s.sale_date DESC
";

$sales = $pdo->query($query)->fetchAll();

// Get payment history
$history_query = "
    SELECT 
        ph.*,
        s.total as sale_total,
        c.name as customer_name
    FROM payment_history ph
    JOIN sales s ON ph.sale_id = s.id
    LEFT JOIN customers c ON s.customer_id = c.id
    ORDER BY ph.payment_date DESC
    LIMIT 50
";

$payment_history = $pdo->query($history_query)->fetchAll();

// Success/alert session
$swal = $_SESSION['swal'] ?? null;
unset($_SESSION['swal']);
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>ການຈັດການການຊຳລະ</h2>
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

    <!-- Pending Payments -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">ການຊຳລະທີ່ລໍຖ້າ</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ລະຫັດການຂາຍ</th>
                            <th>ລູກຄ້າ</th>
                            <th>ສິນຄ້າ</th>
                            <th>ຍອດທັງໝົດ</th>
                            <th>ຈຳນວນທີ່ຊຳລະແລ້ວ</th>
                            <th>ຍອດຄ້າງ</th>
                            <th>ສະຖານະ</th>
                            <th>ການດຳເນີນການ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="8" class="text-center">ບໍ່ມີການຊຳລະທີ່ລໍຖ້າ</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                        <tr>
                            <td>#<?= $sale['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($sale['customer_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($sale['customer_phone']) ?></small>
                            </td>
                            <td><small><?= htmlspecialchars($sale['items']) ?></small></td>
                            <td>₭<?= number_format($sale['total'], 0) ?></td>
                            <td>₭<?= number_format($sale['amount_paid'], 0) ?></td>
                            <td>₭<?= number_format($sale['total'] - $sale['amount_paid'], 0) ?></td>
                            <td>
                                <?php
                                $status_class = $sale['payment_status'] == 'partial' ? 'bg-warning' : 'bg-danger';
                                $status_text = $sale['payment_status'] == 'partial' ? 'ຊຳລະບາງສ່ວນ' : 'ລໍຖ້າຊຳລະ';
                                ?>
                                <span class="badge <?= $status_class ?>"><?= $status_text ?></span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#paymentModal<?= $sale['id'] ?>">
                                    ເພີ່ມການຊຳລະ
                                </button>
                                <?php if ($sale['amount_paid'] > 0): ?>
                                <button type="button" class="btn btn-sm btn-warning" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#refundModal<?= $sale['id'] ?>">
                                    ຄືນເງິນ
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <!-- Payment Modal -->
                        <div class="modal fade" id="paymentModal<?= $sale['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">ເພີ່ມການຊຳລະ - #<?= $sale['id'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="post">
                                        <div class="modal-body">
                                            <input type="hidden" name="sale_id" value="<?= $sale['id'] ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label">ຍອດຄ້າງ</label>
                                                <div class="form-control-plaintext">
                                                    ₭<?= number_format($sale['total'] - $sale['amount_paid'], 0) ?>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="payment_method<?= $sale['id'] ?>" class="form-label">ວິທີການຊຳລະ</label>
                                                <select name="payment_method" id="payment_method<?= $sale['id'] ?>" class="form-select" required>
                                                    <option value="cash">ເງິນສົດ</option>
                                                    <option value="card">ບັດເຄຣດິດ</option>
                                                    <option value="bank_transfer">ໂອນເງິນ</option>
                                                    <option value="mobile_payment">ການຊຳລະທາງມືຖື</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="amount<?= $sale['id'] ?>" class="form-label">ຈຳນວນທີ່ຊຳລະ</label>
                                                <input type="number" step="0.01" name="amount" id="amount<?= $sale['id'] ?>" 
                                                       class="form-control" required 
                                                       max="<?= $sale['total'] - $sale['amount_paid'] ?>"
                                                       value="<?= $sale['total'] - $sale['amount_paid'] ?>">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="notes<?= $sale['id'] ?>" class="form-label">ໝາຍເຫດ</label>
                                                <textarea name="notes" id="notes<?= $sale['id'] ?>" class="form-control" rows="2"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                                            <button type="submit" name="add_payment" class="btn btn-primary">ບັນທຶກ</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Refund Modal -->
                        <?php if ($sale['amount_paid'] > 0): ?>
                        <div class="modal fade" id="refundModal<?= $sale['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">ຄືນເງິນ - #<?= $sale['id'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="post">
                                        <div class="modal-body">
                                            <input type="hidden" name="sale_id" value="<?= $sale['id'] ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label">ຈຳນວນທີ່ຊຳລະແລ້ວ</label>
                                                <div class="form-control-plaintext">
                                                    ₭<?= number_format($sale['amount_paid'], 0) ?>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="refund_amount<?= $sale['id'] ?>" class="form-label">ຈຳນວນທີ່ຄືນ</label>
                                                <input type="number" step="0.01" name="refund_amount" id="refund_amount<?= $sale['id'] ?>" 
                                                       class="form-control" required 
                                                       max="<?= $sale['amount_paid'] ?>">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="refund_notes<?= $sale['id'] ?>" class="form-label">ເຫດຜົນການຄືນເງິນ</label>
                                                <textarea name="refund_notes" id="refund_notes<?= $sale['id'] ?>" class="form-control" rows="2" required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                                            <button type="submit" name="add_refund" class="btn btn-warning">ຄືນເງິນ</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment History -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">ປະຫວັດການຊຳລະ</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>ວັນທີ</th>
                            <th>ລະຫັດການຂາຍ</th>
                            <th>ລູກຄ້າ</th>
                            <th>ວິທີການຊຳລະ</th>
                            <th>ຈຳນວນ</th>
                            <th>ໝາຍເຫດ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payment_history)): ?>
                        <tr><td colspan="6" class="text-center">ບໍ່ມີປະຫວັດການຊຳລະ</td></tr>
                        <?php else: ?>
                        <?php foreach ($payment_history as $payment): ?>
                        <tr class="<?= $payment['amount'] < 0 ? 'table-warning' : '' ?>">
                            <td><?= date('d/m/Y H:i', strtotime($payment['payment_date'])) ?></td>
                            <td>#<?= $payment['sale_id'] ?></td>
                            <td><?= htmlspecialchars($payment['customer_name']) ?></td>
                            <td>
                                <?php
                                $methods = [
                                    'cash' => 'ເງິນສົດ',
                                    'card' => 'ບັດເຄຣດິດ',
                                    'bank_transfer' => 'ໂອນເງິນ',
                                    'mobile_payment' => 'ການຊຳລະທາງມືຖື'
                                ];
                                echo $methods[$payment['payment_method']] ?? $payment['payment_method'];
                                ?>
                            </td>
                            <td class="<?= $payment['amount'] < 0 ? 'text-danger' : 'text-success' ?>">
                                <?= $payment['amount'] < 0 ? '-' : '+' ?>₭<?= number_format(abs($payment['amount']), 0) ?>
                            </td>
                            <td><small><?= htmlspecialchars($payment['notes']) ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 