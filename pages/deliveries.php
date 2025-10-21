<?php
include '../includes/auth_check.php';
include '../includes/db.php';
// Handle status updates
if (isset($_POST['update_status'])) {
    $sale_id = $_POST['sale_id'];
    $new_status = $_POST['delivery_status'];
    $delivery_date = $_POST['delivery_date'] ?: null;
    
    try {
        // Update sale status
        $stmt = $pdo->prepare("UPDATE sales SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $sale_id]);
        
        // Update or create delivery record
        if ($delivery_date) {
            // Check if delivery record exists
            $existing = $pdo->prepare("SELECT id FROM deliveries WHERE sale_id = ?");
            $existing->execute([$sale_id]);
            
            if ($existing->fetch()) {
                // Update existing delivery record
                $stmt = $pdo->prepare("UPDATE deliveries SET delivery_date = ?, address = ?, delivery_status = ? WHERE sale_id = ?");
                $stmt->execute([$delivery_date, $_POST['delivery_address'] ?? '', $new_status, $sale_id]);
            } else {
                // Create new delivery record
                $stmt = $pdo->prepare("INSERT INTO deliveries (sale_id, delivery_date, address, delivery_status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$sale_id, $delivery_date, $_POST['delivery_address'] ?? '', $new_status]);
            }
        } else {
            // Update delivery status even without delivery date
            $existing = $pdo->prepare("SELECT id FROM deliveries WHERE sale_id = ?");
            $existing->execute([$sale_id]);
            
            if ($existing->fetch()) {
                // Update existing delivery record status
                $stmt = $pdo->prepare("UPDATE deliveries SET delivery_status = ? WHERE sale_id = ?");
                $stmt->execute([$new_status, $sale_id]);
            } else {
                // Create new delivery record with status only
                $stmt = $pdo->prepare("INSERT INTO deliveries (sale_id, delivery_status) VALUES (?, ?)");
                $stmt->execute([$sale_id, $new_status]);
            }
        }
        
        $_SESSION['swal'] = [
            'type' => 'success',
            'title' => 'ສຳເລັດ',
            'text' => 'ອັບເດດສະຖານະການຈັດສົ່ງແລ້ວ'
        ];
    } catch (Exception $e) {
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'ຜິດພາດ',
            'text' => 'ບໍ່ສາມາດອັບເດດສະຖານະໄດ້'
        ];
    }
    
    header('Location: deliveries.php');
    exit;
}

// Get all sales with delivery information from deliveries table
$query = "
    SELECT 
        s.id,
        s.sale_date,
        s.status,
        s.total,
        c.name as customer_name,
        c.phone as customer_phone,
        c.address as customer_address,
        e.name as employee_name,
        d.delivery_date,
        d.address as delivery_address,
        d.delivery_status,
        GROUP_CONCAT(CONCAT(p.name, ' (', si.quantity, ')') SEPARATOR ', ') as items
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN employees e ON s.employee_id = e.id
    LEFT JOIN sale_items si ON s.id = si.sale_id
    LEFT JOIN products p ON si.product_id = p.id
    LEFT JOIN deliveries d ON s.id = d.sale_id
    WHERE s.status IN ('paid', 'reserved', 'pending', 'completed', 'cancelled')
    GROUP BY s.id
    ORDER BY s.sale_date DESC
";

$sales = $pdo->query($query)->fetchAll();

// Success/alert session
$swal = $_SESSION['swal'] ?? null;
unset($_SESSION['swal']);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>ການຈັດສົ່ງ</h2>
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

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ລະຫັດການຂາຍ</th>
                            <th>ວັນທີຂາຍ</th>
                            <th>ລູກຄ້າ</th>
                            <th>ສິນຄ້າ</th>
                            <th>ລາຄາລວມ</th>
                            <th>ສະຖານະ</th>
                            <th>ວັນທີຈັດສົ່ງ</th>
                            <th>ພະນັກງານ</th>
                            <th>ການດຳເນີນການ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="9" class="text-center">ບໍ່ມີລາຍການຈັດສົ່ງ</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                        <tr>
                            <td>#<?= $sale['id'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($sale['customer_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($sale['customer_phone']) ?></small>
                                <?php if ($sale['customer_address']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($sale['customer_address']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small><?= htmlspecialchars($sale['items']) ?></small>
                            </td>
                            <td>₭<?= number_format($sale['total'], 0) ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch ($sale['status']) {
                                    case 'pending':
                                        $status_class = 'bg-warning';
                                        $status_text = 'ກຳລັງຈັດສົ່ງ';
                                        break;
                                    case 'paid':
                                        $status_class = 'bg-info';
                                        $status_text = 'ຈ່າຍເງິນສຳເລັດ';
                                        break;
                                    case 'reserved':
                                        $status_class = 'bg-secondary';
                                        $status_text = 'ກຳລັງຈັດສົ່ງ';
                                        break;
                                    case 'completed':
                                        $status_class = 'bg-success';
                                        $status_text = 'ສົ່ງມອບແລ້ວ';
                                        break;
                                    case 'cancelled':
                                        $status_class = 'bg-danger';
                                        $status_text = 'ຍົກເລີກ';
                                        break;
                                }
                                ?>
                                <span class="badge <?= $status_class ?>"><?= $status_text ?></span>
                            </td>
                            <td>
                                <?= $sale['delivery_date'] ? date('d/m/Y', strtotime($sale['delivery_date'])) : '-' ?>
                                <?php if ($sale['delivery_address']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($sale['delivery_address']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($sale['employee_name']) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deliveryModal<?= $sale['id'] ?>">
                                    ອັບເດດສະຖານະ
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Delivery Status Modal -->
                        <div class="modal fade" id="deliveryModal<?= $sale['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">ອັບເດດສະຖານະການຈັດສົ່ງ - #<?= $sale['id'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="post">
                                        <div class="modal-body">
                                            <input type="hidden" name="sale_id" value="<?= $sale['id'] ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label">ສະຖານະປັດຈຸບັນ</label>
                                                <div class="form-control-plaintext">
                                                    <span class="badge <?= $status_class ?>"><?= $status_text ?></span>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="delivery_status<?= $sale['id'] ?>" class="form-label">ສະຖານະໃໝ່</label>
                                                <select name="delivery_status" id="delivery_status<?= $sale['id'] ?>" class="form-select" required>
                                                    <option value="pending" <?= $sale['status'] == 'pending' ? 'selected' : '' ?>>ກຳລັງຈັດສົ່ງ</option>
                                                    <option value="paid" <?= $sale['status'] == 'paid' ? 'selected' : '' ?>>ຈ່າຍເງິນສຳເລັດ</option>
                                                    <!-- <option value="reserved" <?= $sale['status'] == 'reserved' ? 'selected' : '' ?>>ຈອງໄວ້</option> -->
                                                    <option value="completed" <?= $sale['status'] == 'completed' ? 'selected' : '' ?>>ສົ່ງມອບແລ້ວ</option>
                                                    <option value="cancelled" <?= $sale['status'] == 'cancelled' ? 'selected' : '' ?>>ຍົກເລີກ</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="delivery_date<?= $sale['id'] ?>" class="form-label">ວັນທີຈັດສົ່ງ</label>
                                                <input type="date" name="delivery_date" id="delivery_date<?= $sale['id'] ?>" 
                                                       class="form-control" value="<?= $sale['delivery_date'] ?>">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="delivery_address<?= $sale['id'] ?>" class="form-label">ທີ່ຢູ່ຈັດສົ່ງ</label>
                                                <input type="text" name="delivery_address" id="delivery_address<?= $sale['id'] ?>" 
                                                       class="form-control" value="<?= htmlspecialchars($sale['delivery_address'] ?? '') ?>">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                                            <button type="submit" name="update_status" class="btn btn-primary">ບັນທຶກ</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 