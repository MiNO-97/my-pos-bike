<?php
include '../includes/auth_check.php';
include '../includes/db.php';

// Handle Add Employee
if (isset($_POST['add_employee'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $hire_date = $_POST['hire_date'];
    $stmt = $pdo->prepare("INSERT INTO employees (name, email, phone, address, hire_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $address, $hire_date]);
    $_SESSION['swal'] = 'add';
    header('Location: employees.php');
    exit;
}

// Handle Delete Employee
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['swal'] = 'delete';
    header('Location: employees.php');
    exit;
}

// Handle Edit Employee
if (isset($_POST['edit_employee'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $hire_date = $_POST['hire_date'];
    $stmt = $pdo->prepare("UPDATE employees SET name=?, email=?, phone=?, address=?, hire_date=? WHERE id=?");
    $stmt->execute([$name, $email, $phone, $address, $hire_date, $id]);
    $_SESSION['swal'] = 'edit';
    header('Location: employees.php');
    exit;
}

// Fetch Employees
$stmt = $pdo->query("SELECT * FROM employees");
$employees = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>ພະນັກງານ</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">ເພີ່ມພະນັກງານ</button>
</div>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>ຊື່</th>
            <th>ອີເມວ</th>
            <th>ເບີໂທ</th>
            <th>ທີ່ຢູ່</th>
            <th>ວັນທີຮັບເຂົ້າ</th>
            <th>ຈັດການ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($employees as $emp): ?>
        <tr>
            <td><?= $emp['id'] ?></td>
            <td><?= htmlspecialchars($emp['name']) ?></td>
            <td><?= htmlspecialchars($emp['email']) ?></td>
            <td><?= htmlspecialchars($emp['phone']) ?></td>
            <td><?= htmlspecialchars($emp['address']) ?></td>
            <td><?= htmlspecialchars($emp['hire_date']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editEmployeeModal<?= $emp['id'] ?>">ແກ້ໄຂ</button>
                <a href="?delete=<?= $emp['id'] ?>" class="btn btn-sm btn-danger btn-delete">ລຶບ</a>
            </td>
        </tr>
        <!-- Edit Modal -->
        <div class="modal fade" id="editEmployeeModal<?= $emp['id'] ?>" tabindex="-1" aria-labelledby="editEmployeeModalLabel<?= $emp['id'] ?>" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <form method="post">
                <div class="modal-header">
                  <h5 class="modal-title" id="editEmployeeModalLabel<?= $emp['id'] ?>">ແກ້ໄຂພະນັກງານ</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                  <div class="mb-3">
                    <label>ຊື່</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($emp['name']) ?>" required>
                  </div>
                  <div class="mb-3">
                    <label>ອີເມວ</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($emp['email']) ?>">
                  </div>
                  <div class="mb-3">
                    <label>ເບີໂທ</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($emp['phone']) ?>">
                  </div>
                  <div class="mb-3">
                    <label>ທີ່ຢູ່</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($emp['address']) ?>">
                  </div>
                  <div class="mb-3">
                    <label>ວັນທີຮັບເຂົ້າ</label>
                    <input type="date" name="hire_date" class="form-control" value="<?= htmlspecialchars($emp['hire_date']) ?>">
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
                  <button type="submit" name="edit_employee" class="btn btn-primary">ບັນທຶກ</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Add Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-labelledby="addEmployeeModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="addEmployeeModalLabel">ເພີ່ມພະນັກງານ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>ຊື່</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>ອີເມວ</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="mb-3">
            <label>ເບີໂທ</label>
            <input type="text" name="phone" class="form-control">
          </div>
          <div class="mb-3">
            <label>ທີ່ຢູ່</label>
            <input type="text" name="address" class="form-control">
          </div>
          <div class="mb-3">
            <label>ວັນທີຮັບເຂົ້າ</label>
            <input type="date" name="hire_date" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ປິດ</button>
          <button type="submit" name="add_employee" class="btn btn-primary">ເພີ່ມພະນັກງານ</button>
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
            title: 'ທ່ານຕ້ອງການລຶບພະນັກງານນີ້ບໍ?',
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
        Swal.fire('ສຳເລັດ!', 'ເພີ່ມພະນັກງານສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'edit'): ?>
        Swal.fire('ສຳເລັດ!', 'ແກ້ໄຂພະນັກງານສຳເລັດ', 'success');
    <?php elseif ($_SESSION['swal'] === 'delete'): ?>
        Swal.fire('ສຳເລັດ!', 'ລຶບພະນັກງານສຳເລັດ', 'success');
    <?php endif; unset($_SESSION['swal']); ?>
<?php endif; ?>
</script> 