<?php
include '../includes/auth_check.php';
include '../includes/db.php';
include '../includes/header.php';

$sale_id = isset($_GET['sale_id']) ? intval($_GET['sale_id']) : 0;
if (!$sale_id) {
    echo '<div class="alert alert-danger mt-4">ບໍ່ພົບຂໍ້ມູນການຂາຍ</div>';
    include '../includes/footer.php';
    exit;
}

// Fetch sale
$stmt = $pdo->prepare('SELECT s.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address FROM sales s LEFT JOIN customers c ON s.customer_id = c.id WHERE s.id = ?');
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();
if (!$sale) {
    echo '<div class="alert alert-danger mt-4">ບໍ່ພົບຂໍ້ມູນການຂາຍ</div>';
    include '../includes/footer.php';
    exit;
}

// Fetch sale items
$stmt = $pdo->prepare('SELECT si.*, p.name FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?');
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll();

$status = isset($sale['status']) ? $sale['status'] : 'paid';
$is_reserved = ($status === 'reserved');

// Get payment method text
$payment_methods = [
    'cash' => 'ເງິນສົດ',
    'card' => 'ບັດເຄຣດິດ',
    'bank_transfer' => 'ໂອນເງິນ',
    'mobile_payment' => 'ການຊຳລະທາງມືຖື'
];

$payment_method_text = $payment_methods[$sale['payment_method'] ?? 'cash'] ?? 'ເງິນສົດ';

// Get payment status text
$payment_statuses = [
    'pending' => 'ລໍຖ້າຊຳລະ',
    'partial' => 'ຊຳລະບາງສ່ວນ',
    'paid' => 'ຊຳລະແລ້ວ',
    'refunded' => 'ຄືນເງິນແລ້ວ'
];

$payment_status_text = $payment_statuses[$sale['payment_status'] ?? 'pending'] ?? 'ລໍຖ້າຊຳລະ';

// Fetch delivery info
$delivery_date = '';
$delivery_address = '';
$stmt = $pdo->prepare('SELECT delivery_date, address FROM deliveries WHERE sale_id = ?');
$stmt->execute([$sale_id]);
$delivery = $stmt->fetch();
if ($delivery) {
    $delivery_date = $delivery['delivery_date'];
    $delivery_address = $delivery['address'];
}

// Invoice details
$invoice_no = 'IV' . str_pad($sale_id, 8, '0', STR_PAD_LEFT);
$invoice_date = date('d/m/Y H:i', strtotime($sale['sale_date']));
$staff = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$payment_type = $is_reserved ? 'ຈອງ/ສົ່ງ' : 'ເງິນສົດ';

?>
<style>
.invoice-box { background: #fff; border: 1px solid #ccc; padding: 24px; max-width: 900px; margin: 24px auto; font-size: 15px; }
.invoice-header { border-bottom: 2px solid #333; margin-bottom: 12px; }
.invoice-title { font-size: 1.3em; font-weight: bold; }
.invoice-table th, .invoice-table td { font-size: 14px; vertical-align: middle; }
.invoice-table th { background: #f2f2f2; }
.invoice-summary td { font-weight: bold; }
.signature-box { height: 60px; border-bottom: 1px solid #333; margin-bottom: 4px; }
@media print {
    .no-print { display: none !important; }
    .invoice-box { border: none; margin: 0; padding: 10px; }
}
</style>

<div id="receipt-area">
    <div class="invoice-box">
        <!-- Header -->
        <div class="row invoice-header align-items-center mb-2">
            <div class="col-7">
                <div class="invoice-title">ຮ້ານ ລົດຈັກໄຟຟ້າ NMOTO</div>
                <div>ສາຂາ: ສາຂາໃຫຍ່</div>
                <div>ທີ່ຢູ່: ບ້ານນາຄຳ ເມືອງ: ສີໂຄດຕະບອງ ນະຄອນຫຼວງວຽງຈັນ, ປະເທດລາວ</div>
                <div>Contact: 020 98969010</div>
                
            </div>
            <div class="col-5 text-end">
                <img src="https://dummyimage.com/120x40/cccccc/000000&text=LOGO" alt="Company Logo" style="height:40px;">
            </div>
        </div>
        <!-- Customer/Delivery Info -->
        <div class="row mb-2">
            <div class="col-6">
                <div><b>ລູກຄ້າ:</b> <?= htmlspecialchars($sale['customer_name']) ?></div>
                <div><b>ທີ່ຢູ່:</b> <?= htmlspecialchars($sale['customer_address']) ?></div>
                <div><b>ເບີໂທ:</b> <?= htmlspecialchars($sale['customer_phone']) ?></div>
            </div>
            <div class="col-6">
                <div><b>ວັນທີຈັດສົ່ງ:</b> <?= $delivery_date ? date('d/m/Y', strtotime($delivery_date)) : '-' ?></div>
                <div><b>ທີ່ຢູ່ຈັດສົ່ງ:</b> <?= htmlspecialchars($delivery_address ?: $sale['customer_address']) ?></div>
            </div>
        </div>
        <!-- Invoice Details -->
        <div class="row mb-2">
            <div class="col-6">
                <div><b>ເລກທີໃບບິນ:</b> <?= $invoice_no ?></div>
                <div><b>ວັນທີ:</b> <?= $invoice_date ?></div>
            </div>
            <div class="col-6">
                <div><b>ພະນັກງານ:</b> <?= htmlspecialchars($staff) ?></div>
                <div><b>ປະເພດການຈ່າຍ:</b> <?= $payment_type ?></div>
                <?php if (isset($sale['discount_type']) && $sale['discount_amount'] > 0): ?>
                    <div><b>ສ່ວນຫຼຸດ:</b> 
                        <?php if ($sale['discount_type'] == 'percentage'): ?>
                            <?= $sale['discount_value'] ?>%
                        <?php else: ?>
                            ₭<?= number_format($sale['discount_value'], 0) ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <!-- Product Table -->
        <table class="table table-bordered invoice-table mb-2">
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>ລາຍການສິນຄ້າ</th>
                    <th style="width:70px;">ຈຳນວນ</th>
                    <th style="width:60px;">ຫນ່ວຍ</th>
                    <th style="width:100px;">ລາຄາ</th>
                    
                    <th style="width:110px;">ຈຳນວນລວມ</th>
                </tr>
            </thead>
            <tbody>
            <?php $i=1; foreach ($items as $item): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>ຊິ້ນ</td>
                    <td><?= number_format($item['price'], 0) ?></td>
                    
                    <td><?= number_format($item['price'] * $item['quantity'], 0) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <!-- Note -->
        <div class="mb-2">ໝາຍເຫດ Note: ...............................................................</div>
        <!-- Signatures -->
        <div class="row mb-2">
            <div class="col-4 text-center">
                <div class="signature-box"></div>
                <div>ຜູ້ຮັບສິນຄ້າ Consignee</div>
            </div>
            <div class="col-4 text-center">
                <div class="signature-box"></div>
                <div>ຜູ້ຈ່າຍ Payee</div>
            </div>
            <div class="col-4 text-center">
                <div class="signature-box"></div>
                <div>ຜູ້ອະນຸມັດ Approver</div>
            </div>
        </div>
        <!-- Summary -->
        <table class="table table-bordered invoice-summary mb-0">
            <?php 
            // Calculate VAT (10% of total)
            $vat_amount = $sale['total'] * 0.10;
            $grand_total = $sale['total'] ;
            ?>
            <tr>
                <td style="width:200px;">ຈຳນວນລວມ Amount</td>
                <td><?= number_format($sale['subtotal'] ?? $sale['total'], 0) ?></td>
                <td style="width:200px;">ສ່ວນຫຼຸດ Discount</td>
                <td><?= number_format($sale['discount_amount'] ?? 0, 0) ?></td>
            </tr>
            <tr>
                <td>ຍອດຊຳລະ Total</td>
                <td><?= number_format($sale['total'], 0) ?></td>
                <td>ພາສີ VAT 10%</td>
                <td><?= number_format($vat_amount, 0) ?></td>
            </tr>
            <!-- <?php if ($sale['amount_paid'] > 0): ?>
            <tr>
                <td>ຈຳນວນທີ່ຊຳລະ Amount Paid</td>
                <td><?= number_format($sale['amount_paid'], 0) ?></td>
                <td>ເງິນທອນ Change</td>
                <td><?= number_format($sale['change_amount'], 0) ?></td>
            </tr>
            <?php endif; ?> -->
            <tr>
                <td colspan="2"><b>ຍອດຊຳລະທັງໝົດ Grand Total</b></td>
                <td colspan="2"><b><?= number_format($grand_total, 0) ?></b></td>
            </tr>
        </table>
    </div>
</div>

<div class="text-center mt-3 no-print">
    <button onclick="printReceipt()" class="btn btn-info">ພິມໃບບິນ</button>
    <a href="sales.php" class="btn btn-secondary ms-2">ກັບໄປຫນ້າຂາຍ</a>
</div>

<script>
function printReceipt() {
    window.print();
}
</script>

<?php include '../includes/footer.php'; ?> 