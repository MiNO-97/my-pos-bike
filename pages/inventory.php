<?php
include '../includes/auth_check.php';  
include '../includes/db.php';
// Handle bulk stock updates
if (isset($_POST['bulk_update_stock'])) {
    $product_ids = $_POST['product_ids'] ?? [];
    $stock_changes = $_POST['stock_changes'] ?? [];
    $adjustment_reason = $_POST['adjustment_reason'] ?? 'correction';
    $notes = $_POST['bulk_notes'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        foreach ($product_ids as $product_id) {
            if (isset($stock_changes[$product_id]) && $stock_changes[$product_id] != 0) {
                $change = intval($stock_changes[$product_id]);
                
                // Get current stock
                $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $current_stock = $stmt->fetchColumn();
                
                $new_stock = $current_stock + $change;
                
                // Update product stock
                $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $stmt->execute([$new_stock, $product_id]);
                
                // Record stock movement
                $stmt = $pdo->prepare("
                    INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reference_type, notes, created_by)
                    VALUES (?, 'adjustment', ?, ?, ?, 'bulk', ?, ?)
                ");
                $stmt->execute([$product_id, $change, $current_stock, $new_stock, $notes, $_SESSION['user_id'] ?? null]);
                
                // Record adjustment
                $adjustment_type = $change > 0 ? 'add' : 'subtract';
                $stmt = $pdo->prepare("
                    INSERT INTO inventory_adjustments (product_id, adjustment_type, quantity, reason, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$product_id, $adjustment_type, abs($change), $adjustment_reason, $notes, $_SESSION['user_id'] ?? null]);
            }
        }
        
        $pdo->commit();
        $_SESSION['swal'] = [
            'type' => 'success',
            'title' => 'ສຳເລັດ',
            'text' => 'ອັບເດດຄັງສິນຄ້າແລ້ວ'
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'ຜິດພາດ',
            'text' => 'ບໍ່ສາມາດອັບເດດຄັງສິນຄ້າໄດ້'
        ];
    }
    
    header('Location: inventory.php');
    exit;
}

// Handle individual stock adjustment
if (isset($_POST['adjust_stock'])) {
    $product_id = $_POST['product_id'];
    $adjustment_type = $_POST['adjustment_type'];
    $quantity = intval($_POST['quantity']);
    $reason = $_POST['reason'];
    $notes = trim($_POST['notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        // Get current stock
        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $current_stock = $stmt->fetchColumn();
        
        // Calculate new stock
        $change = 0;
        switch ($adjustment_type) {
            case 'add':
                $new_stock = $current_stock + $quantity;
                $change = $quantity;
                break;
            case 'subtract':
                $new_stock = $current_stock - $quantity;
                $change = -$quantity;
                break;
            case 'set':
                $new_stock = $quantity;
                $change = $quantity - $current_stock;
                break;
        }
        
        // Update product stock
        $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $stmt->execute([$new_stock, $product_id]);
        
        // Record stock movement
        $stmt = $pdo->prepare("
            INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reference_type, notes, created_by)
            VALUES (?, 'adjustment', ?, ?, ?, 'manual', ?, ?)
        ");
        $stmt->execute([$product_id, $change, $current_stock, $new_stock, $notes, $_SESSION['user_id'] ?? null]);
        
        // Record adjustment
        $stmt = $pdo->prepare("
            INSERT INTO inventory_adjustments (product_id, adjustment_type, quantity, reason, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$product_id, $adjustment_type, $quantity, $reason, $notes, $_SESSION['user_id'] ?? null]);
        
        $pdo->commit();
        $_SESSION['swal'] = [
            'type' => 'success',
            'title' => 'ສຳເລັດ',
            'text' => 'ປັບປຸງຄັງສິນຄ້າແລ້ວ'
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'ຜິດພາດ',
            'text' => 'ບໍ່ສາມາດປັບປຸງຄັງສິນຄ້າໄດ້'
        ];
    }
    
    header('Location: inventory.php');
    exit;
}

// Get inventory statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_products,
        SUM(stock) as total_stock,
        SUM(stock * price) as total_value,
        COUNT(CASE WHEN stock <= min_stock THEN 1 END) as low_stock_count,
        COUNT(CASE WHEN stock = 0 THEN 1 END) as out_of_stock_count
    FROM products
";
$stats = $pdo->query($stats_query)->fetch();

// Get low stock products
$low_stock_query = "
    SELECT p.*, s.name as supplier_name, t.name as type_name
    FROM products p
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    LEFT JOIN types t ON p.type_id = t.id
    WHERE p.stock <= p.min_stock
    ORDER BY p.stock ASC, p.name ASC
";
$low_stock_products = $pdo->query($low_stock_query)->fetchAll();

// Get all products for inventory management
$products_query = "
    SELECT p.*, s.name as supplier_name, t.name as type_name
    FROM products p
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    LEFT JOIN types t ON p.type_id = t.id
    ORDER BY p.name ASC
";
$products = $pdo->query($products_query)->fetchAll();

// Get recent stock movements
$movements_query = "
    SELECT sm.*, p.name as product_name, p.brand
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    ORDER BY sm.created_at DESC
    LIMIT 20
";
$recent_movements = $pdo->query($movements_query)->fetchAll();

// Success/alert session
$swal = $_SESSION['swal'] ?? null;
unset($_SESSION['swal']);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>ການຈັດການຄັງສິນຄ້າ</h2>
        <div>
            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#bulkUpdateModal">
                <i class="fas fa-edit"></i> ປັບປຸງຫຼາຍລາຍການ
            </button>
            <a href="products.php" class="btn btn-primary">
                <i class="fas fa-box"></i> ຈັດການສິນຄ້າ
            </a>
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

    <!-- Inventory Statistics -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card text-center bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title"><?= number_format($stats['total_products']) ?></h5>
                    <p class="card-text">ສິນຄ້າທັງໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title"><?= number_format($stats['total_stock']) ?></h5>
                    <p class="card-text">ຄັງສິນຄ້າທັງໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">₭<?= number_format($stats['total_value'], 0) ?></h5>
                    <p class="card-text">ມູນຄ່າຄັງສິນຄ້າ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title"><?= number_format($stats['low_stock_count']) ?></h5>
                    <p class="card-text">ສິນຄ້າໃກ້ໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title"><?= number_format($stats['out_of_stock_count']) ?></h5>
                    <p class="card-text">ສິນຄ້າໝົດ</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-secondary text-white">
                <div class="card-body">
                    <h5 class="card-title"><?= count($recent_movements) ?></h5>
                    <p class="card-text">ການເຄື່ອນໄຫວຫຼ້າສຸດ</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Low Stock Alert -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle text-warning"></i> ສິນຄ້າໃກ້ໝົດ
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($low_stock_products)): ?>
                        <p class="text-center text-success">ບໍ່ມີສິນຄ້າໃກ້ໝົດ</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>ສິນຄ້າ</th>
                                        <th>ຍີ່ຫໍ້</th>
                                        <th>ຄັງສິນຄ້າ</th>
                                        <!-- <th>ຂັ້ນຕ່ຳ</th> -->
                                        <th>ການດຳເນີນການ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($low_stock_products as $product): ?>
                                    <tr class="<?= $product['stock'] == 0 ? 'table-danger' : 'table-warning' ?>">
                                        <td><?= htmlspecialchars($product['name']) ?></td>
                                        <td><?= htmlspecialchars($product['brand']) ?></td>
                                        <td>
                                            <span class="badge <?= $product['stock'] == 0 ? 'bg-danger' : 'bg-warning' ?>">
                                                <?= number_format($product['stock']) ?>
                                            </span>
                                        </td>
                                        <!-- <td><?= number_format($product['min_stock']) ?></td> -->
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#adjustStockModal<?= $product['id'] ?>">
                                                ປັບປຸງ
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

        <!-- Recent Stock Movements -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history"></i> ການເຄື່ອນໄຫວຫຼ້າສຸດ
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_movements)): ?>
                        <p class="text-center text-muted">ບໍ່ມີການເຄື່ອນໄຫວ</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>ວັນທີ</th>
                                        <th>ສິນຄ້າ</th>
                                        <th>ປະເພດ</th>
                                        <th>ຈຳນວນ</th>
                                        <th>ຄັງສິນຄ້າ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_movements as $movement): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($movement['created_at'])) ?></td>
                                        <td><?= htmlspecialchars($movement['product_name']) ?></td>
                                        <td>
                                            <?php
                                            $type_labels = [
                                                'sale' => 'ຂາຍອອກ',
                                                'purchase' => 'ຊື້ເຂົ້າ',
                                                'adjustment' => 'ການປັບປຸງ',
                                                'return' => 'ສົ່ງຄືນ',
                                                'damage' => 'ເສຍຫາຍ',
                                                'transfer' => 'ແລກປ່ຽນ'
                                            ];
                                            echo $type_labels[$movement['movement_type']] ?? $movement['movement_type'];
                                            ?>
                                        </td>
                                        <td class="<?= $movement['quantity'] > 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= $movement['quantity'] > 0 ? '+' : '' ?><?= number_format($movement['quantity']) ?>
                                        </td>
                                        <td><?= number_format($movement['new_stock']) ?></td>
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

    <!-- Full Inventory Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">ຄັງສິນຄ້າທັງໝົດ</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="inventoryTable">
                    <thead>
                        <tr>
                            <th>ສິນຄ້າ</th>
                            <th>ຍີ່ຫໍ້</th>
                            <th>ປະເພດ</th>
                            <th>ຄັງສິນຄ້າ</th>
                            <!-- <th>ຂັ້ນຕ່ຳ</th> -->
                            <th>ລາຄາ</th>
                            <th>ມູນຄ່າ</th>
                            <th>ສະຖານະ</th>
                            <th>ການດຳເນີນການ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr class="<?= $product['stock'] <= $product['min_stock'] ? 'table-warning' : '' ?>">
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td><?= htmlspecialchars($product['brand']) ?></td>
                            <td><?= htmlspecialchars($product['type_name']) ?></td>
                            <td>
                                <span class="badge <?= $product['stock'] == 0 ? 'bg-danger' : ($product['stock'] <= $product['min_stock'] ? 'bg-warning' : 'bg-success') ?>">
                                    <?= number_format($product['stock']) ?>
                                </span>
                            </td>
                            <!-- <td><?= number_format($product['min_stock']) ?></td> -->
                            <td>₭<?= number_format($product['price'], 0) ?></td>
                            <td>₭<?= number_format($product['stock'] * $product['price'], 0) ?></td>
                            <td>
                                <?php if ($product['stock'] == 0): ?>
                                    <span class="badge bg-danger">ໝົດ</span>
                                <?php elseif ($product['stock'] <= $product['min_stock']): ?>
                                    <span class="badge bg-warning">ໃກ້ໝົດ</span>
                                <?php else: ?>
                                    <span class="badge bg-success">ປົກກະຕິ</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#adjustStockModal<?= $product['id'] ?>">
                                    ປັບປຸງ
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Update Modal -->
<div class="modal fade" id="bulkUpdateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ປັບປຸງຄັງສິນຄ້າຫຼາຍລາຍການ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <!-- <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">ເຫດຜົນ</label>
                            <select name="adjustment_reason" class="form-select" required>
                                <option value="correction">ເພິ່ມສະຕ໋ອກ</option>
                                <option value="damage">ສິນຄ້າເສຍຫາຍ</option>
                                <option value="loss">ສູນຫາຍ</option>
                                <option value="found">ການປັບປຸງ</option>
                                <option value="other">ອື່ນໆ</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ໝາຍເຫດ</label>
                            <input type="text" name="bulk_notes" class="form-control" placeholder="ໝາຍເຫດການປັບປຸງ">
                        </div>
                    </div> -->
                    
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="selectAll"></th>
                                    <th>ສິນຄ້າ</th>
                                    <th>ຄັງສິນຄ້າປັດຈຸບັນ</th>
                                    <th>ປັບປຸງ (+/-)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="product_ids[]" value="<?= $product['id'] ?>" class="product-checkbox">
                                    </td>
                                    <td><?= htmlspecialchars($product['name']) ?></td>
                                    <td><?= number_format($product['stock']) ?></td>
                                    <td>
                                        <input type="number" name="stock_changes[<?= $product['id'] ?>]" 
                                               class="form-control form-control-sm" value="0" 
                                               placeholder="+10 ຫຼື -5">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                    <button type="submit" name="bulk_update_stock" class="btn btn-primary">ບັນທຶກ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Individual Stock Adjustment Modals -->
<?php foreach ($products as $product): ?>
<div class="modal fade" id="adjustStockModal<?= $product['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ປັບປຸງຄັງສິນຄ້າ - <?= htmlspecialchars($product['name']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">ຄັງສິນຄ້າປັດຈຸບັນ</label>
                        <div class="form-control-plaintext">
                            <strong><?= number_format($product['stock']) ?></strong> ຊິ້ນ
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="adjustment_type<?= $product['id'] ?>" class="form-label">ປະເພດການປັບປຸງ</label>
                        <select name="adjustment_type" id="adjustment_type<?= $product['id'] ?>" class="form-select" required>
                            <option value="add">ເພີ່ມ (+)</option>
                            <option value="subtract">ຫຼຸດ (-)</option>
                            <option value="set">ຕັ້ງຄ່າ (=)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="quantity<?= $product['id'] ?>" class="form-label">ຈຳນວນ</label>
                        <input type="number" name="quantity" id="quantity<?= $product['id'] ?>" 
                               class="form-control" required min="0">
                    </div>
                    
                    <div class="mb-3">
                        <label for="reason<?= $product['id'] ?>" class="form-label">ເຫດຜົນ</label>
                        <select name="reason" id="reason<?= $product['id'] ?>" class="form-select" required>
                            <option value="correction">ການປັບປຸງ</option>
                            <!-- <option value="damage">ສິນຄ້າເສຍຫາຍ</option>
                            <option value="loss">ສູນຫາຍ</option>
                            <option value="found">ການປັບປຸງ</option>
                            <option value="other">ອື່ນໆ</option> -->
                        </select>
                    </div>
                    
                    <!-- <div class="mb-3">
                        <label for="notes<?= $product['id'] ?>" class="form-label">ໝາຍເຫດ</label>
                        <textarea name="notes" id="notes<?= $product['id'] ?>" class="form-control" rows="2"></textarea>
                    </div> -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
                    <button type="submit" name="adjust_stock" class="btn btn-primary">ບັນທຶກ</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all functionality
    const selectAll = document.getElementById('selectAll');
    const productCheckboxes = document.querySelectorAll('.product-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            productCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Update select all when individual checkboxes change
    productCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const allChecked = Array.from(productCheckboxes).every(cb => cb.checked);
            const someChecked = Array.from(productCheckboxes).some(cb => cb.checked);
            
            if (selectAll) {
                selectAll.checked = allChecked;
                selectAll.indeterminate = someChecked && !allChecked;
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?> 