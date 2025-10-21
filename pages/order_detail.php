<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);


if (session_status() === PHP_SESSION_NONE) session_start();

// Debug: Check cart contents
error_log("Cart contents: " . print_r($_SESSION['cart'] ?? [], true));
error_log("Session ID: " . session_id());

// Debug: Show cart info on page
$cart_debug = "Session ID: " . session_id() . "<br>";
$cart_debug .= "Cart exists: " . (isset($_SESSION['cart']) ? 'Yes' : 'No') . "<br>";
$cart_debug .= "Cart count: " . count($_SESSION['cart'] ?? []) . "<br>";
if (!empty($_SESSION['cart'])) {
    $cart_debug .= "Cart items: " . implode(', ', array_keys($_SESSION['cart'])) . "<br>";
}

// Check if cart exists and is not empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    include '../includes/header.php';
    echo '<div class="alert alert-warning mt-4">ກະຕ່າວ່າງ! ກະລຸນາກັບໄປເລືອກສິນຄ້າ</div>';
    echo '<div class="alert alert-info mt-2"><strong>Debug Info:</strong><br>' . $cart_debug . '</div>';
    echo '<div class="text-center mt-3"><a href="sales.php" class="btn btn-primary">ກັບໄປຫນ້າຂາຍ</a></div>';
    include '../includes/footer.php';  
    exit;
}

$error_message = '';
$redirect_sale_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $order_type = $_POST['order_type'] ?? 'paid';
    $delivery_date = $_POST['delivery_date'] ?? '';
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $amount_paid = floatval($_POST['amount_paid'] ?? 0);

    // Validation
    if ($customer_name === '' || $customer_phone === '' || $customer_address === '') {
        $error_message = 'ກະລຸນາປ້ອນຂໍ້ມູນລູກຄ້າ ແລະ ທີ່ຢູ່';
    } elseif ($order_type === 'reserved' && ($delivery_date === '' || $delivery_address === '')) {
        $error_message = 'ກະລຸນາປ້ອນວັນທີ ແລະ ທີ່ຢູ່ຈັດສົ່ງ';
    }

    if ($error_message === '') {
        try {
            $pdo->beginTransaction();
            // Save customer (always new for simplicity)
            $stmt = $pdo->prepare("INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)");
            $stmt->execute([$customer_name, $customer_phone, $customer_address]);
            $customer_id = $pdo->lastInsertId();

            // Calculate total
            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['price'] * $item['quantity'];
            }

            // Calculate discount
            $discount_amount = 0;
            $discount_type = null;
            $discount_value = 0;
            $subtotal = $total;
            
            if (isset($_SESSION['discount'])) {
                $discount_type = $_SESSION['discount']['type'];
                $discount_value = $_SESSION['discount']['value'];
                
                if ($discount_type == 'percentage') {
                    $discount_amount = $total * ($discount_value / 100);
                } else {
                    $discount_amount = min($discount_value, $total);
                }
                
                $total = $subtotal - $discount_amount;
            }

            // Calculate payment status and change
            $change_amount = 0;
            $payment_status = 'pending';
            
            if ($order_type === 'paid') {
                if ($amount_paid >= $total) {
                    $payment_status = 'paid';
                    $change_amount = $amount_paid - $total;
                } elseif ($amount_paid > 0) {
                    $payment_status = 'partial';
                }
            }

            // Save sale with payment information
            $status = ($order_type === 'reserved') ? 'reserved' : 'paid';
            $stmt = $pdo->prepare("INSERT INTO sales (subtotal, total, sale_date, status, payment_method, payment_status, amount_paid, change_amount, customer_id, discount_type, discount_value, discount_amount) VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$subtotal, $total, $status, $payment_method, $payment_status, $amount_paid, $change_amount, $customer_id, $discount_type, $discount_value, $discount_amount]);
            $sale_id = $pdo->lastInsertId();

            // Save payment history if payment was made
            if ($amount_paid > 0) {
                $stmt = $pdo->prepare("INSERT INTO payment_history (sale_id, payment_method, amount, created_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$sale_id, $payment_method, $amount_paid, $_SESSION['user_id'] ?? null]);
            }

            // Save delivery information to deliveries table
            if ($order_type === 'reserved' && !empty($delivery_date)) {
                $stmt = $pdo->prepare("INSERT INTO deliveries (sale_id, delivery_date, address, delivery_status) VALUES (?, ?, ?, 'pending')");
                $stmt->execute([$sale_id, $delivery_date, $delivery_address]);
            }

            // Save sale items and update stock
            $stmt_item = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt_stock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($_SESSION['cart'] as $item) {
                $stmt_item->execute([$sale_id, $item['id'], $item['quantity'], $item['price']]);
                $stmt_stock->execute([$item['quantity'], $item['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            unset($_SESSION['discount']);
            $redirect_sale_id = $sale_id;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = 'ບັນທຶກບໍ່ສຳເລັດ: ' . $e->getMessage();
        }
    }
}

// Include header after all potential redirects

// Handle redirect after header is included
if ($redirect_sale_id) {
    echo '<script>window.location.href = "receipt.php?sale_id=' . $redirect_sale_id . '";</script>';
    exit;
}

?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Lao:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body, .order-detail-container, .cart-summary, .form-label, .form-control, .btn, .table, .table th, .table td, h2, h5 {
    font-family: 'Noto Sans Lao', sans-serif !important;
}
.order-detail-container {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    padding: 30px;
    margin-bottom: 30px;
}
.cart-summary {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}
.total-row {
    background-color: #e8f5e8;
    font-weight: bold;
}
.btn-back { margin-bottom: 20px; }
</style>
<div class="container mt-4">
    <div class="btn-back">
        <a href="sales.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> ກັບໄປຫນ້າຂາຍ
        </a>
    </div>
    <div class="order-detail-container">
        <h2 class="mb-4 text-center">
            <i class="fas fa-clipboard-list"></i> ລາຍລະອຽດການສັ່ງຊື້
        </h2>
        <?php if ($error_message): ?>
            <script>
            Swal.fire({ icon: 'error', title: 'ຜິດພາດ', text: '<?= addslashes($error_message) ?>', confirmButtonText: 'ຕົກລົງ' });
            </script>
        <?php endif; ?>
        <form method="post" id="orderForm">
            <div class="row mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-bold">ຊື່ລູກຄ້າ <span class="text-danger">*</span></label>
                    <input type="text" name="customer_name" class="form-control" required value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">ເບີໂທ <span class="text-danger">*</span></label>
                    <input type="text" name="customer_phone" class="form-control" required value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">ທີ່ຢູ່ <span class="text-danger">*</span></label>
                    <input type="text" name="customer_address" class="form-control" required value="<?= htmlspecialchars($_POST['customer_address'] ?? '') ?>">
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-bold">ປະເພດການສັ່ງຊື້</label>
                    <select name="order_type" class="form-select" id="orderType">
                        <option value="paid" <?= (isset($_POST['order_type']) && $_POST['order_type'] == 'paid') ? 'selected' : '' ?>>ຊຳລະເງິນ</option>
                        <option value="pending" <?= (isset($_POST['order_type']) && $_POST['order_type'] == 'pending') ? 'selected' : '' ?>>ຈອງສິນຄ້າ/ສຳລັບສົ່ງ</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">ວັນທີຈັດສົ່ງ</label>
                    <input type="date" name="delivery_date" class="form-control" id="deliveryDate" value="<?= htmlspecialchars($_POST['delivery_date'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">ທີ່ຢູ່ຈັດສົ່ງ</label>
                    <input type="text" name="delivery_address" class="form-control" id="deliveryAddress" value="<?= htmlspecialchars($_POST['delivery_address'] ?? '') ?>">
                </div>
            </div>
            
            <!-- Payment Information -->
            <div class="row mb-4" id="paymentSection">
                <div class="col-md-4">
                    <label class="form-label fw-bold">ວິທີການຊຳລະ</label>
                    <select name="payment_method" class="form-select" id="paymentMethod">
                        <option value="cash" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'selected' : '' ?>>ເງິນສົດ</option>
                        <option value="bank_transfer" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'bank_transfer') ? 'selected' : '' ?>>ໂອນເງິນ</option>
                        <!-- <option value="mobile_payment" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'mobile_payment') ? 'selected' : '' ?>>ການຊຳລະທາງມືຖື</option> -->
                        <option value="card" <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == 'card') ? 'selected' : '' ?>>ບັດເຄຣດິດ</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">ຈຳນວນເງິນທີ່ຊຳລະ</label>
                    <input type="number" step="0.01" name="amount_paid" class="form-control" id="amountPaid" value="<?= htmlspecialchars($_POST['amount_paid'] ?? '') ?>" placeholder="0.00">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">ເງິນທອນ</label>
                    <div class="form-control-plaintext" id="changeAmount">₭0.00</div>
                </div>
            </div>
            
            <div class="form-section">
                <h5><i class="fas fa-shopping-cart"></i> ລາຍການສິນຄ້າໃນກະຕ່າ</h5>
                <div class="cart-summary">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ຊື່ສິນຄ້າ</th>
                                <th class="text-center">ຈຳນວນ</th>
                                <th class="text-end">ລາຄາຕໍ່ຫນ່ວຍ</th>
                                <th class="text-end">ລາຄາລວມ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $cart_total = 0; ?>
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                    <td class="text-end">₭<?= number_format($item['price'], 0) ?></td>
                                    <td class="text-end">₭<?= number_format($item['price'] * $item['quantity'], 0) ?></td>
                                </tr>
                                <?php $cart_total += $item['price'] * $item['quantity']; ?>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <th colspan="3" class="text-end">ລວມທັງໝົດ:</th>
                                <th class="text-end h5">₭<?= number_format($cart_total, 0) ?></th>
                            </tr>
                            <?php if (isset($_SESSION['discount'])): ?>
                                <?php 
                                $discount_amount = 0;
                                if ($_SESSION['discount']['type'] == 'percentage') {
                                    $discount_amount = $cart_total * ($_SESSION['discount']['value'] / 100);
                                } else {
                                    $discount_amount = min($_SESSION['discount']['value'], $cart_total);
                                }
                                $final_total = $cart_total - $discount_amount;
                                ?>
                                <tr class="table-success">
                                    <th colspan="3" class="text-end">
                                        <?php if ($_SESSION['discount']['type'] == 'percentage'): ?>
                                            ສ່ວນຫຼຸດ (<?= $_SESSION['discount']['value'] ?>%):
                                        <?php else: ?>
                                            ສ່ວນຫຼຸດ (₭<?= number_format($_SESSION['discount']['value'], 0) ?>):
                                        <?php endif; ?>
                                    </th>
                                    <th class="text-end text-success">-₭<?= number_format($discount_amount, 0) ?></th>
                                </tr>
                                <tr class="total-row">
                                    <th colspan="3" class="text-end">ຈ່າຍທັງໝົດ:</th>
                                    <th class="text-end h5">₭<?= number_format($final_total, 0) ?></th>
                                </tr>
                            <?php endif; ?>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="text-end">
                <a href="sales.php" class="btn btn-secondary me-2">
                    <i class="fas fa-times"></i> ຍົກເລີກ
                </a>
                <button type="submit" name="confirm_order" class="btn btn-primary btn-lg" id="confirmBtn">
                    <i class="fas fa-check"></i> ຢືນຢັນການສັ່ງຊື້
                </button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const orderType = document.getElementById('orderType');
    const deliveryDate = document.getElementById('deliveryDate');
    const deliveryAddress = document.getElementById('deliveryAddress');
    const paymentSection = document.getElementById('paymentSection');
    const amountPaid = document.getElementById('amountPaid');
    const changeAmount = document.getElementById('changeAmount');
    
    // Calculate cart total
    let cartTotal = 0;
    <?php foreach ($_SESSION['cart'] as $item): ?>
        cartTotal += <?= $item['price'] * $item['quantity'] ?>;
    <?php endforeach; ?>
    
    // Calculate discount
    let discountAmount = 0;
    <?php if (isset($_SESSION['discount'])): ?>
        <?php if ($_SESSION['discount']['type'] == 'percentage'): ?>
            discountAmount = cartTotal * (<?= $_SESSION['discount']['value'] ?> / 100);
        <?php else: ?>
            discountAmount = Math.min(<?= $_SESSION['discount']['value'] ?>, cartTotal);
        <?php endif; ?>
    <?php endif; ?>
    
    const finalTotal = cartTotal - discountAmount;
    
    function toggleDeliveryFields() {
        if (orderType.value === 'reserved') {
            deliveryDate.required = true;
            deliveryAddress.required = true;
            paymentSection.style.display = 'none';
        } else {
            deliveryDate.required = false;
            deliveryAddress.required = false;
            paymentSection.style.display = 'block';
        }
    }
    
    function calculateChange() {
        const paid = parseFloat(amountPaid.value) || 0;
        const change = paid - finalTotal;
        changeAmount.textContent = `₭${change >= 0 ? change.toLocaleString() : '0.00'}`;
        
        if (change >= 0) {
            changeAmount.style.color = '#28a745';
        } else {
            changeAmount.style.color = '#dc3545';
        }
    }
    
    orderType.addEventListener('change', toggleDeliveryFields);
    amountPaid.addEventListener('input', calculateChange);
    
    toggleDeliveryFields();
    calculateChange();
    
    // Set minimum date for delivery to today
    if (deliveryDate) {
        const today = new Date().toISOString().split('T')[0];
        deliveryDate.min = today;
    }
    
    // Auto-fill amount paid with cart total
    amountPaid.addEventListener('focus', function() {
        if (!this.value) {
            this.value = finalTotal.toFixed(2);
            calculateChange();
        }
    });
});
</script>
<?php include '../includes/footer.php'; ?> 