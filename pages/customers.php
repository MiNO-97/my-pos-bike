<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// ການເພີ່ມລູກຄ້າ
if (isset($_POST['add_customer'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $phone, $email, $address]);
    $_SESSION['swal'] = 'add';
    header('Location: customers.php');
    exit;
}

// ການລຶບລູກຄ້າ
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['swal'] = 'delete';
    header('Location: customers.php');
    exit;
}

// ການແກ້ໄຂລູກຄ້າ
if (isset($_POST['edit_customer'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $stmt = $pdo->prepare("UPDATE customers SET name=?, phone=?, email=?, address=? WHERE id=?");
    $stmt->execute([$name, $phone, $email, $address, $id]);
    $_SESSION['swal'] = 'edit';
    header('Location: customers.php');
    exit;
}

// ດຶງຂໍ້ມູນລູກຄ້າ
$stmt = $pdo->query("SELECT * FROM customers");
$customers = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>ລູກຄ້າ</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCustomerModal">ເພີ່ມລູກຄ້າ</button>
</div>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>ຊື່ລູກຄ້າ</th>
            <th>ເບີໂທ</th>
            <th>ອີເມວ</th>
            <th>ທີ່ຢູ່</th>
            <th>ຈັດການ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($customers as $cus): ?>
        <tr>
            <td><?= $cus['id'] ?></td>
            <td><?= htmlspecialchars($cus['name']) ?></td>
            <td><?= htmlspecialchars($cus['phone']) ?></td>
            <td><?= htmlspecialchars($cus['email']) ?></td>
            <td><?= htmlspecialchars($cus['address']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCustomerModal<?= $cus['id'] ?>">ແກ້ໄຂ</button>
                <a href="?delete=<?= $cus['id'] ?>" class="btn btn-sm btn-danger btn-delete">ລຶບ</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Edit Modals -->
<?php foreach ($customers as $cus): ?>
<div class="modal fade" id="editCustomerModal<?= $cus['id'] ?>" tabindex="-1" aria-labelledby="editCustomerModalLabel<?= $cus['id'] ?>" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="editCustomerModalLabel<?= $cus['id'] ?>">ແກ້ໄຂລູກຄ້າ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $cus['id'] ?>">
          <div class="mb-3">
            <label>ຊື່ລູກຄ້າ</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($cus['name']) ?>" required>
          </div>
          <div class="mb-3">
            <label>ເບີໂທ</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($cus['phone']) ?>">
          </div>
          <div class="mb-3">
            <label>ອີເມວ</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($cus['email']) ?>">
          </div>
          <div class="mb-3">
            <label>ທີ່ຢູ່</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($cus['address']) ?>">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
          <button type="submit" name="edit_customer" class="btn btn-primary">ບັນທຶກ</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>

<!-- Add Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="addCustomerModalLabel">ເພີ່ມລູກຄ້າ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>ຊື່ລູກຄ້າ</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>ເບີໂທ</label>
            <input type="text" name="phone" class="form-control">
          </div>
          <div class="mb-3">
            <label>ອີເມວ</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="mb-3">
            <label>ທີ່ຢູ່</label>
            <input type="text" name="address" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
          <button type="submit" name="add_customer" class="btn btn-primary">ເພີ່ມລູກຄ້າ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
<script>
// SweetAlert2 for delete confirmation
const deleteLinks = document.querySelectorAll('.btn-delete');
deleteLinks.forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const href = this.getAttribute('href');
        Swal.fire({
            title: 'ທ່ານຕ້ອງການລຶບລູກຄ້ານີ້ບໍ?',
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

// SweetAlert2 for success actions
<?php if (isset($_SESSION['swal'])): ?>
    <?php if ($_SESSION['swal'] === 'add'): ?>
        Swal.fire('ສຳເລັດ!', 'ເພີ່ມລູກຄ້າສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'edit'): ?>
        Swal.fire('ສຳເລັດ!', 'ແກ້ໄຂລູກຄ້າສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'delete'): ?>
        Swal.fire('ສຳເລັດ!', 'ລຶບລູກຄ້າສຳເລັດ', 'success');
    <?php endif; unset($_SESSION['swal']); ?>
<?php endif; ?>
</script> 