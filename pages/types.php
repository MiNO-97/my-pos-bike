<?php 
include '../includes/auth_check.php';
include '../includes/db.php';

// ເພີ່ມປະເພດ
if (isset($_POST['add_type'])) {
    $name = $_POST['name'];
    $stmt = $pdo->prepare("INSERT INTO types (name) VALUES (?)");
    $stmt->execute([$name]);
    $_SESSION['swal'] = 'add';
    header('Location: types.php');
    exit;
}

// ລຶບປະເພດ
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM types WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['swal'] = 'delete';
    header('Location: types.php');
    exit;
}

// ແກ້ໄຂປະເພດ
if (isset($_POST['edit_type'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $stmt = $pdo->prepare("UPDATE types SET name=? WHERE id=?");
    $stmt->execute([$name, $id]);
    $_SESSION['swal'] = 'edit';
    header('Location: types.php');
    exit;
}

// ດຶງຂໍ້ມູນປະເພດ
$stmt = $pdo->query("SELECT * FROM types");
$types = $stmt->fetchAll();

include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>ປະເພດສິນຄ້າ</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTypeModal">ເພີ່ມປະເພດ</button>
</div>
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>ຊື່ປະເພດ</th>
            <th>ຈັດການ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($types as $type): ?>
        <tr>
            <td><?= $type['id'] ?></td>
            <td><?= htmlspecialchars($type['name']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editTypeModal<?= $type['id'] ?>">ແກ້ໄຂ</button>
                <a href="?delete=<?= $type['id'] ?>" class="btn btn-sm btn-danger btn-delete">ລຶບ</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<!-- Edit Modals -->
<?php foreach ($types as $type): ?>
<div class="modal fade" id="editTypeModal<?= $type['id'] ?>" tabindex="-1" aria-labelledby="editTypeModalLabel<?= $type['id'] ?>" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="editTypeModalLabel<?= $type['id'] ?>">ແກ້ໄຂປະເພດ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $type['id'] ?>">
          <div class="mb-3">
            <label>ຊື່ປະເພດ</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($type['name']) ?>" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
          <button type="submit" name="edit_type" class="btn btn-primary">ບັນທຶກ</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
<!-- Add Modal -->
<div class="modal fade" id="addTypeModal" tabindex="-1" aria-labelledby="addTypeModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="addTypeModalLabel">ເພີ່ມປະເພດ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>ຊື່ປະເພດ</label>
            <input type="text" name="name" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
          <button type="submit" name="add_type" class="btn btn-primary">ເພີ່ມປະເພດ</button>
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
            title: 'ທ່ານຕ້ອງການລຶບປະເພດນີ້ບໍ?',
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
        Swal.fire('ສຳເລັດ!', 'ເພີ່ມປະເພດສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'edit'): ?>
        Swal.fire('ສຳເລັດ!', 'ແກ້ໄຂປະເພດສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'delete'): ?>
        Swal.fire('ສຳເລັດ!', 'ລຶບປະເພດສຳເລັດ', 'success');
    <?php endif; unset($_SESSION['swal']); ?>
<?php endif; ?>
</script> 