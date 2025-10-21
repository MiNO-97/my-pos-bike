<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// ການເພີ່ມຜູ້ສະໜອງ
if (isset($_POST['add_supplier'])) {
    $name = $_POST['name'];
    $contact_person = $_POST['contact_person'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $contact_person, $phone, $email, $address]);
    $_SESSION['swal'] = 'add';
    header('Location: suppliers.php');
    exit;
}

// ການລຶບຜູ້ສະໜອງ
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['swal'] = 'delete';
    header('Location: suppliers.php');
    exit;
}

// ການແກ້ໄຂຜູ້ສະໜອງ
if (isset($_POST['edit_supplier'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $contact_person = $_POST['contact_person'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $stmt = $pdo->prepare("UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=? WHERE id=?");
    $stmt->execute([$name, $contact_person, $phone, $email, $address, $id]);
    $_SESSION['swal'] = 'edit';
    header('Location: suppliers.php');
    exit;
}

// ດຶງຂໍ້ມູນຜູ້ສະໜອງ
$stmt = $pdo->query("SELECT * FROM suppliers");
$suppliers = $stmt->fetchAll();

include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>ຜູ້ສະໜອງ</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupplierModal">ເພີ່ມຜູ້ສະໜອງ</button>
</div>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>ຊື່ບໍລິສັດ</th>
            <th>ຜູ້ຕິດຕໍ່</th>
            <th>ເບີໂທ</th>
            <th>ອີເມວ</th>
            <th>ທີ່ຢູ່</th>
            <th>ຈັດການ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($suppliers as $sup): ?>
        <tr>
            <td><?= $sup['id'] ?></td>
            <td><?= htmlspecialchars($sup['name']) ?></td>
            <td><?= htmlspecialchars($sup['contact_person']) ?></td>
            <td><?= htmlspecialchars($sup['phone']) ?></td>
            <td><?= htmlspecialchars($sup['email']) ?></td>
            <td><?= htmlspecialchars($sup['address']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editSupplierModal<?= $sup['id'] ?>">ແກ້ໄຂ</button>
                <a href="?delete=<?= $sup['id'] ?>" class="btn btn-sm btn-danger btn-delete">ລຶບ</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Edit Modals -->
<?php foreach ($suppliers as $sup): ?>
<div class="modal fade" id="editSupplierModal<?= $sup['id'] ?>" tabindex="-1" aria-labelledby="editSupplierModalLabel<?= $sup['id'] ?>" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="editSupplierModalLabel<?= $sup['id'] ?>">ແກ້ໄຂຜູ້ສະໜອງ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $sup['id'] ?>">
          <div class="mb-3">
            <label>ຊື່ບໍລິສັດ</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($sup['name']) ?>" required>
          </div>
          <div class="mb-3">
            <label>ຜູ້ຕິດຕໍ່</label>
            <input type="text" name="contact_person" class="form-control" value="<?= htmlspecialchars($sup['contact_person']) ?>">
          </div>
          <div class="mb-3">
            <label>ເບີໂທ</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($sup['phone']) ?>">
          </div>
          <div class="mb-3">
            <label>ອີເມວ</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($sup['email']) ?>">
          </div>
          <div class="mb-3">
            <label>ທີ່ຢູ່</label>
            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($sup['address']) ?>">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
          <button type="submit" name="edit_supplier" class="btn btn-primary">ບັນທຶກ</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>

<!-- Add Modal -->
<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="addSupplierModalLabel">ເພີ່ມຜູ້ສະໜອງ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>ຊື່ບໍລິສັດ</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>ຜູ້ຕິດຕໍ່</label>
            <input type="text" name="contact_person" class="form-control">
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
          <button type="submit" name="add_supplier" class="btn btn-primary">ເພີ່ມຜູ້ສະໜອງ</button>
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
            title: 'ທ່ານຕ້ອງການລຶບຜູ້ສະໜອງນີ້ບໍ?',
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
        Swal.fire('ສຳເລັດ!', 'ເພີ່ມຜູ້ສະໜອງສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'edit'): ?>
        Swal.fire('ສຳເລັດ!', 'ແກ້ໄຂຜູ້ສະໜອງສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'delete'): ?>
        Swal.fire('ສຳເລັດ!', 'ລຶບຜູ້ສະໜອງສຳເລັດ', 'success');
    <?php endif; unset($_SESSION['swal']); ?>
<?php endif; ?>
</script> 