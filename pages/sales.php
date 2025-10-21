<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// ດຶງປະເພດສິນຄ້າ
$types = $pdo->query("SELECT * FROM types")->fetchAll();

// ດຶງສິນຄ້າທັງໝົດ (ບໍ່ຈຳກັດ stock)
$products = $pdo->query("SELECT p.*, t.name AS type_name FROM products p LEFT JOIN types t ON p.type_id = t.id")->fetchAll();

// ກວດເຊັກ session ກະຕ່າ
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// ເພີ່ມສິນຄ້າໃສ່ກະຕ່າ
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = max(1, intval($_POST['quantity'] ?? 1));
    $product = null;
    foreach ($products as $p) {
        if ($p['id'] == $product_id) {
            $product = $p;
            break;
        }
    }
    if ($product && $quantity <= $product['stock']) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity
            ];
        }
    }
}

// ລຶບສິນຄ້າອອກຈາກກະຕ່າ
if (isset($_GET['remove'])) {
    $remove_id = $_GET['remove'];
    unset($_SESSION['cart'][$remove_id]);
    header('Location: sales.php');
    exit;
}

// ປັບປຸງຈຳນວນສິນຄ້າໃນກະຕ່າ
if (isset($_POST['update_qty'])) {
    $pid = $_POST['pid'];
    $qty = max(0, intval($_POST['qty']));
    if ($qty > 0) {
        $_SESSION['cart'][$pid]['quantity'] = $qty;
    } else {
        unset($_SESSION['cart'][$pid]);
    }
}

// ຈັດການສ່ວນຫຼຸດ
if (isset($_POST['apply_discount'])) {
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    
    if ($discount_value > 0) {
        $_SESSION['discount'] = [
            'type' => $discount_type,
            'value' => $discount_value
        ];
    }
}

// ລຶບສ່ວນຫຼຸດ
if (isset($_GET['remove_discount'])) {
    unset($_SESSION['discount']);
    header('Location: sales.php');
    exit;
}

// Success/alert session
$swal = $_SESSION['swal'] ?? null;
unset($_SESSION['swal']);

include '../includes/header.php';
?>
<style>
.product-card {
    cursor: pointer;
    transition: box-shadow 0.2s;
    border: 1px solid #eee;
    border-radius: 8px;
    padding: 10px;
    text-align: center;
    background: #fff;
    height: 100%;
}
.product-card:hover {
    box-shadow: 0 0 10px #b3b3b3;
}
.product-img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    margin-bottom: 10px;
    border-radius: 6px;
    background: #f8f8f8;
}
.badge-available {
    background: #28a745;
    color: #fff;
    font-size: 0.8em;
}
/* Make the order summary card a bit bigger and more readable */
.order-summary-card {
    font-size: 1.08em;
    padding: 1.2rem 1rem;
}
</style>
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-lg-7">
            <h2>ສັ່ງຊື້ສິນຄ້າ</h2>
            <!-- ຄົ້ນຫາສິນຄ້າ -->
            <div class="mb-3">
                <input type="text" id="productSearch" class="form-control form-control-sm" placeholder="ຄົ້ນຫາສິນຄ້າ..." aria-label="ຄົ້ນຫາສິນຄ້າ">
            </div>
            <!-- ປຸ່ມປະເພດ -->
            <div class="mb-3">
                <button class="btn btn-outline-primary btn-sm me-1 mb-1 filter-btn" data-type="all">ທັງໝົດ</button>
                <?php foreach ($types as $type): ?>
                    <button class="btn btn-outline-primary btn-sm me-1 mb-1 filter-btn" data-type="<?= $type['id'] ?>">
                        <?= htmlspecialchars($type['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <!-- ສິນຄ້າ -->
            <div class="row" id="productGrid">
                <?php foreach ($products as $prod): ?>
                <div class="col-6 col-md-4 col-lg-3 mb-3 product-item" data-type="<?= $prod['type_id'] ?>">
                    <form method="post" aria-label="ເພີ່ມສິນຄ້າໃສ່ກະຕ່າ">
                        <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <div class="product-card" tabindex="0">
                            <?php if ($prod['image']): ?>
                                <img src="../assets/uploads/<?= htmlspecialchars($prod['image']) ?>" class="product-img" alt="ຮູບສິນຄ້າ <?= htmlspecialchars($prod['name']) ?>">
                            <?php else: ?>
                                <div class="product-img d-flex align-items-center justify-content-center bg-light" aria-label="ບໍ່ມີຮູບ">ບໍ່ມີຮູບ</div>
                            <?php endif; ?>
                            <div class="fw-bold mb-1"><?= htmlspecialchars($prod['name']) ?></div>
                            <div class="mb-1 text-muted" style="font-size:0.9em;"><?= htmlspecialchars($prod['type_name']) ?></div>
                            <div class="mb-1">₭<?= number_format($prod['price'], 0) ?></div>
                            <?php if ($prod['stock'] > 0): ?>
                                <span class="badge badge-available">ມີສິນຄ້າ (<?= $prod['stock'] ?>)</span>
                                <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm mt-2 w-100" aria-label="ເພີ່ມ <?= htmlspecialchars($prod['name']) ?> ໃສ່ກະຕ່າ">ເພີ່ມໃສ່ກະຕ່າ</button>
                            <?php else: ?>
                                <span class="badge bg-danger">ສິນຄ້າໝົດ</span>
                                <button type="button" class="btn btn-secondary btn-sm mt-2 w-100" disabled>ສິນຄ້າໝົດ</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-5 ms-auto">
            <div class="card order-summary-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>ລາຍການສັ່ງຊື້</span>
                    <!-- <a href="sales.php" class="btn btn-sm btn-secondary">ລາຍການໃໝ່</a> -->
                </div>
                <div class="card-body p-2">
                    <table class="table table-sm mb-2">
                        <thead>
                            <tr>
                                <th>ຊື່ສິນຄ້າ</th>
                                <th>ຈຳນວນ</th>
                                <th>ລາຄາຕໍ່ຫນ່ວຍ</th>
                                <th>ລາຄາລວມ</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $cart_total = 0; ?>
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['name']) ?></td>
                                <td>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="pid" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="qty" value="<?= $item['quantity'] - 1 ?>">
                                        <button type="submit" name="update_qty" class="btn btn-sm btn-outline-secondary" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?> aria-label="ຫຼຸດຈຳນວນ">-</button>
                                    </form>
                                    <span class="mx-2"><?= $item['quantity'] ?></span>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="pid" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="qty" value="<?= $item['quantity'] + 1 ?>">
                                        <button type="submit" name="update_qty" class="btn btn-sm btn-outline-secondary" aria-label="ເພີ່ມຈຳນວນ">+</button>
                                    </form>
                                </td>
                                <td><?= number_format($item['price'], 0) ?></td>
                                <td><?= number_format($item['price'] * $item['quantity'], 0) ?></td>
                                <td><a href="?remove=<?= $item['id'] ?>" class="btn btn-danger btn-sm">ລຶບ</a></td>
                            </tr>
                            <?php $cart_total += $item['price'] * $item['quantity']; ?>
                        <?php endforeach; ?>
                        <?php if (empty($_SESSION['cart'])): ?>
                            <tr><td colspan="5" class="text-center">- ບໍ່ມີລາຍການ -</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- ສ່ວນຫຼຸດ -->
                    <div class="mb-3">
                        <h6 class="mb-2">ສ່ວນຫຼຸດ</h6>
                        <?php if (isset($_SESSION['discount'])): ?>
                            <div class="alert alert-success py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>
                                        <?php if ($_SESSION['discount']['type'] == 'percentage'): ?>
                                            ສ່ວນຫຼຸດ <?= $_SESSION['discount']['value'] ?>%
                                        <?php else: ?>
                                            ສ່ວນຫຼຸດ ₭<?= number_format($_SESSION['discount']['value'], 0) ?>
                                        <?php endif; ?>
                                    </span>
                                    <a href="?remove_discount=1" class="btn btn-sm btn-outline-danger">ລຶບ</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="post" class="row g-2">
                                <div class="col-4">
                                    <select name="discount_type" class="form-select form-select-sm">
                                        <option value="percentage">%</option>
                                        <option value="amount">₭</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <input type="number" name="discount_value" class="form-control form-control-sm" placeholder="ຈຳນວນ" step="0.01" min="0">
                                </div>
                                <div class="col-2">
                                    <button type="submit" name="apply_discount" class="btn btn-sm btn-outline-primary">ໃຊ້</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <?php 
                    // ຄຳນວນສ່ວນຫຼຸດ
                    $discount_amount = 0;
                    if (isset($_SESSION['discount'])) {
                        if ($_SESSION['discount']['type'] == 'percentage') {
                            $discount_amount = $cart_total * ($_SESSION['discount']['value'] / 100);
                        } else {
                            $discount_amount = min($_SESSION['discount']['value'], $cart_total);
                        }
                    }
                    $final_total = $cart_total - $discount_amount;
                    ?>
                    
                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span>ລວມທັງໝົດ:</span>
                            <span>₭<?= number_format($cart_total, 0) ?></span>
                        </div>
                        <?php if ($discount_amount > 0): ?>
                            <div class="d-flex justify-content-between text-success">
                                <span>ສ່ວນຫຼຸດ:</span>
                                <span>-₭<?= number_format($discount_amount, 0) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between fw-bold border-top pt-1">
                            <span>ຈ່າຍທັງໝົດ:</span>
                            <span>₭<?= number_format($final_total, 0) ?></span>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="order_detail.php" class="btn btn-success" <?= empty($_SESSION['cart']) ? 'disabled' : '' ?>>ດຳເນີນການສັ່ງຊື້</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ການກົດປຸ່ມປະເພດ
const filterBtns = document.querySelectorAll('.filter-btn');
const productItems = document.querySelectorAll('.product-item');
filterBtns.forEach(btn => {
    btn.addEventListener('click', function() {
        const type = this.getAttribute('data-type');
        filterBtns.forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        productItems.forEach(item => {
            if (type === 'all' || item.getAttribute('data-type') === type) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });
});
// ຄົ້ນຫາສິນຄ້າ
const productSearch = document.getElementById('productSearch');
productSearch.addEventListener('input', function() {
    const search = this.value.toLowerCase();
    productItems.forEach(item => {
        const name = item.querySelector('.fw-bold').textContent.toLowerCase();
        if (name.includes(search)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
});

// SweetAlert2 for delete confirmation
const deleteLinks = document.querySelectorAll('.btn-delete, .btn-danger.btn-sm');
deleteLinks.forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const href = this.getAttribute('href');
        Swal.fire({
            title: 'ທ່ານຕ້ອງການລຶບລາຍການນີ້ບໍ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ລຶບ',
            cancelButtonText: 'ຍົກເລີກ',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = href;
            }
        });
    });
});

// SweetAlert2 for success/error actions
<?php if ($swal): ?>
Swal.fire({
    icon: '<?= $swal['type'] ?>',
    title: '<?= $swal['title'] ?>',
    text: '<?= $swal['text'] ?>',
    confirmButtonText: 'ຕົກລົງ'
});
<?php endif; ?>

// SweetAlert2 for empty cart error
const checkoutBtn = document.querySelector('a[href="order_detail.php"]');
if (checkoutBtn) checkoutBtn.addEventListener('click', function(e) {
    if (<?= empty($_SESSION['cart']) ? 'true' : 'false' ?>) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'ຜິດພາດ',
            text: 'ກະຕ່າວ່າງ! ກະລຸນາເພີ່ມສິນຄ້າ',
            confirmButtonText: 'ຕົກລົງ'
        });
    }
});
</script>
<?php include '../includes/footer.php'; ?> 