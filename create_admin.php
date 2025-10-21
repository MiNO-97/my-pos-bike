<?php
include 'includes/auth_check.php';
include 'includes/header.php';
include 'includes/db.php';
// session_start(); // REMOVE or comment out this line

$success = false;
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // Check if username exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $error = 'ຊື່ຜູ້ໃຊ້ນີ້ມີແລ້ວ';
    } else {
        $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
        if ($stmt->execute([$username, $hash, 'admin'])) {
            $success = true;
        } else {
            $error = 'ບັນທຶກບໍ່ສຳເລັດ';
        }
    }
}
?>
<div class="row justify-content-center mt-5">
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <h3 class="card-title text-center mb-4">ສ້າງຜູ້ດູແລລະບົບ (Admin)</h3>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">ຊື່ຜູ້ໃຊ້</label>
            <input type="text" name="username" class="form-control" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">ລະຫັດຜ່ານ</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">ສ້າງຜູ້ດູແລລະບົບ</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
<?php if ($success): ?>
<script>
Swal.fire('ສຳເລັດ!', 'ສ້າງຜູ້ດູແລລະບົບສຳເລັດ', 'success');
</script>
<?php elseif ($error): ?>
<script>
Swal.fire('ຜິດພາດ!', '<?= $error ?>', 'error');
</script>
<?php endif; ?>