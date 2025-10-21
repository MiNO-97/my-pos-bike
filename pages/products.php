<?php
include '../includes/auth_check.php';
include '../includes/db.php';
$upload_dir = '../assets/uploads/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// ດຶງປະເພດສິນຄ້າ
$types = $pdo->query("SELECT * FROM types")->fetchAll();

$upload_error = null; // For error messages
$allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
$max_size = 2 * 1024 * 1024; // 2MB

// ເພີ່ມສິນຄ້າ
if (isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $model = $_POST['model'];
    $brand = $_POST['brand'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $min_stock = $_POST['min_stock'] ?? 5;
    $reorder_quantity = $_POST['reorder_quantity'] ?? 10;
    $supplier_id = $_POST['supplier_id'] ?? null;
    $type_id = $_POST['type_id'] ?? null;
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_exts)) {
            $upload_error = 'ອະນຸຍາດເພີຍພາບ JPG, JPEG, PNG, GIF ເທົ່ານັ້ນ';
        } elseif ($_FILES['image']['size'] > $max_size) {
            $upload_error = 'ຂະໜາດຮູບພາບຕ້ອງບໍ່ເກີນ 2MB';
        } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $upload_error = 'ມີຂໍ້ຜິດພາດໃນການອັບໂຫຼດຮູບພາບ';
        } else {
            $image = uniqid('prod_', true) . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image)) {
                $upload_error = 'ບໍ່ສາມາດບັນທຶກຮູບພາບໄດ້';
            }
        }
    }
    if (!$upload_error) {
        $stmt = $pdo->prepare("INSERT INTO products (name, model, brand, price, stock, min_stock, reorder_quantity, supplier_id, type_id, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $model, $brand, $price, $stock, $min_stock, $reorder_quantity, $supplier_id, $type_id, $image]);
        $_SESSION['swal'] = 'add';
        header('Location: products.php');
        exit;
    }
}

// ລຶບສິນຄ້າ
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    // Delete image file
    $img = $pdo->query("SELECT image FROM products WHERE id=" . intval($id))->fetchColumn();
    if ($img && file_exists($upload_dir . $img)) unlink($upload_dir . $img);
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['swal'] = 'delete';
    header('Location: products.php');
    exit;
}

// ແກ້ໄຂສິນຄ້າ
if (isset($_POST['edit_product'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $model = $_POST['model'];
    $brand = $_POST['brand'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $min_stock = $_POST['min_stock'] ?? 5;
    $reorder_quantity = $_POST['reorder_quantity'] ?? 10;
    $supplier_id = $_POST['supplier_id'] ?? null;
    $type_id = $_POST['type_id'] ?? null;
    $image = $_POST['old_image'] ?? null;
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_exts)) {
            $upload_error = 'ອະນຸຍາດເພີຍພາບ JPG, JPEG, PNG, GIF ເທົ່ານັ້ນ';
        } elseif ($_FILES['image']['size'] > $max_size) {
            $upload_error = 'ຂະໜາດຮູບພາບຕ້ອງບໍ່ເກີນ 2MB';
        } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $upload_error = 'ມີຂໍ້ຜິດພາດໃນການອັບໂຫຼດຮູບພາບ';
        } else {
            // Delete old image
            if ($image && file_exists($upload_dir . $image)) unlink($upload_dir . $image);
            $image = uniqid('prod_', true) . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image)) {
                $upload_error = 'ບໍ່ສາມາດບັນທຶກຮູບພາບໄດ້';
            }
        }
    }
    if (!$upload_error) {
        $stmt = $pdo->prepare("UPDATE products SET name=?, model=?, brand=?, price=?, stock=?, min_stock=?, reorder_quantity=?, supplier_id=?, type_id=?, image=? WHERE id=?");
        $stmt->execute([$name, $model, $brand, $price, $stock, $min_stock, $reorder_quantity, $supplier_id, $type_id, $image, $id]);
        $_SESSION['swal'] = 'edit';
        header('Location: products.php');
        exit;
    }
}

// ດຶງຂໍ້ມູນສິນຄ້າ
$stmt = $pdo->query("SELECT p.*, s.name AS supplier_name, t.name AS type_name FROM products p LEFT JOIN suppliers s ON p.supplier_id = s.id LEFT JOIN types t ON p.type_id = t.id");
$products = $stmt->fetchAll();
// ດຶງຜູ້ສະໜອງ
$suppliers = $pdo->query("SELECT id, name FROM suppliers")->fetchAll();

include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>ສິນຄ້າ</h2>
    <div>
        <a href="inventory.php" class="btn btn-warning me-2">
            <i class="fas fa-boxes"></i> ຄັງສິນຄ້າ
        </a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">ເພີ່ມສິນຄ້າ</button>
    </div>
</div>

<?php if (isset($_SESSION['swal'])): ?>
<script>
    Swal.fire({
        icon: '<?= $_SESSION['swal'] === 'add' ? 'success' : ($_SESSION['swal'] === 'edit' ? 'info' : 'warning') ?>',
        title: '<?= $_SESSION['swal'] === 'add' ? 'ສຳເລັດ' : ($_SESSION['swal'] === 'edit' ? 'ສຳເລັດ' : 'ສຳເລັດ') ?>',
        text: '<?= $_SESSION['swal'] === 'add' ? 'ເພີ່ມສິນຄ້າແລ້ວ' : ($_SESSION['swal'] === 'edit' ? 'ແກ້ໄຂສິນຄ້າແລ້ວ' : 'ລຶບສິນຄ້າແລ້ວ') ?>',
        timer: 2000,
        showConfirmButton: false
    });
</script>
<?php unset($_SESSION['swal']); endif; ?>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>ຮູບພາບ</th>
            <th>ຊື່ສິນຄ້າ</th>
            <th>ປະເພດ</th>
            <th>ລຸ້ນ</th>
            <th>ຍີ່ຫໍ້</th>
            <th>ລາຄາ</th>
            <th>ຈຳນວນ</th>
            <!-- <th>ຂັ້ນຕ່ຳ</th> -->
            <!-- <th>ສັ່ງຊື້</th> -->
            <th>ສະຖານະ</th>
            <th>ຜູ້ສະໜອງ</th>
            <th>ຈັດການ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $prod): ?>
        <tr class="<?= $prod['stock'] <= ($prod['min_stock'] ?? 5) ? 'table-warning' : '' ?>">
            <td><?= $prod['id'] ?></td>
            <td><?php if ($prod['image']): ?><img src="../assets/uploads/<?= htmlspecialchars($prod['image']) ?>" alt="" style="width:60px;max-height:60px;object-fit:cover;"><?php endif; ?></td>
            <td><?= htmlspecialchars($prod['name']) ?></td>
            <td><?= htmlspecialchars($prod['type_name']) ?></td>
            <td><?= htmlspecialchars($prod['model']) ?></td>
            <td><?= htmlspecialchars($prod['brand']) ?></td>
            <td>₭<?= number_format($prod['price'], 0) ?></td>
            <td>
                <span class="badge <?= $prod['stock'] == 0 ? 'bg-danger' : ($prod['stock'] <= ($prod['min_stock'] ?? 5) ? 'bg-warning' : 'bg-success') ?>">
                    <?= number_format($prod['stock']) ?>
                </span>
            </td>
            <!-- <td><?= number_format($prod['min_stock'] ?? 5) ?></td> -->
            <!-- <td><?= number_format($prod['reorder_quantity'] ?? 10) ?></td> -->
            <td>
                <?php if ($prod['stock'] == 0): ?>
                    <span class="badge bg-danger">ໝົດ</span>
                <?php elseif ($prod['stock'] <= ($prod['min_stock'] ?? 5)): ?>
                    <span class="badge bg-warning">ໃກ້ໝົດ</span>
                <?php else: ?>
                    <span class="badge bg-success">ປົກກະຕິ</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($prod['supplier_name']) ?></td>
            <td>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editProductModal<?= $prod['id'] ?>">ແກ້ໄຂ</button>
                <a href="?delete=<?= $prod['id'] ?>" class="btn btn-sm btn-danger btn-delete">ລຶບ</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">ເພີ່ມສິນຄ້າ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <?php if ($upload_error && isset($_POST['add_product'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($upload_error) ?></div>
          <?php endif; ?>
          <div class="mb-3">
            <label>ຊື່ສິນຄ້າ</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>ປະເພດ</label>
            <select name="type_id" class="form-control">
              <option value="">-</option>
              <?php foreach ($types as $type): ?>
                <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label>ລຸ້ນ</label>
            <input type="text" name="model" class="form-control">
          </div>
          <div class="mb-3">
            <label>ຍີ່ຫໍ້</label>
            <input type="text" name="brand" class="form-control">
          </div>
          <div class="mb-3">
            <label>ລາຄາ</label>
            <input type="number" step="0.01" name="price" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>ຈຳນວນ</label>
            <input type="number" name="stock" class="form-control" value="0" required>
          </div>
          <!-- <div class="mb-3">
            <label>ຂັ້ນຕ່ຳຄັງສິນຄ້າ</label>
            <input type="number" name="min_stock" class="form-control" value="5" required>
          </div> -->
          <!-- <div class="mb-3">
            <label>ຈຳນວນສັ່ງຊື້</label>
            <input type="number" name="reorder_quantity" class="form-control" value="10" required>
          </div> -->
          <div class="mb-3">
            <label>ຜູ້ສະໜອງ</label>
            <select name="supplier_id" class="form-control">
              <option value="">-</option>
              <?php foreach ($suppliers as $sup): ?>
                <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label>ຮູບພາບ</label>
            <input type="file" name="image" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
          <button type="submit" name="add_product" class="btn btn-primary">ເພີ່ມສິນຄ້າ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modals -->
<?php foreach ($products as $prod): ?>
<div class="modal fade" id="editProductModal<?= $prod['id'] ?>" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">ແກ້ໄຂສິນຄ້າ</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <?php if ($upload_error && isset($_POST['edit_product']) && $_POST['id'] == $prod['id']): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($upload_error) ?></div>
          <?php endif; ?>
          <input type="hidden" name="id" value="<?= $prod['id'] ?>">
          <input type="hidden" name="old_image" value="<?= htmlspecialchars($prod['image']) ?>">
          <div class="mb-3">
            <label>ຊື່ສິນຄ້າ</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($prod['name']) ?>" required>
          </div>
          <div class="mb-3">
            <label>ປະເພດ</label>
            <select name="type_id" class="form-control">
              <option value="">-</option>
              <?php foreach ($types as $type): ?>
                <option value="<?= $type['id'] ?>" <?= $prod['type_id'] == $type['id'] ? 'selected' : '' ?>><?= htmlspecialchars($type['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label>ລຸ້ນ</label>
            <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($prod['model']) ?>">
          </div>
          <div class="mb-3">
            <label>ຍີ່ຫໍ້</label>
            <input type="text" name="brand" class="form-control" value="<?= htmlspecialchars($prod['brand']) ?>">
          </div>
          <div class="mb-3">
            <label>ລາຄາ</label>
            <input type="number" step="0.01" name="price" class="form-control" value="<?= $prod['price'] ?>" required>
          </div>
          <div class="mb-3">
            <label>ຈຳນວນ</label>
            <input type="number" name="stock" class="form-control" value="<?= $prod['stock'] ?>" required>
          </div>
          <!-- <div class="mb-3">
            <label>ຂັ້ນຕ່ຳຄັງສິນຄ້າ</label>
            <input type="number" name="min_stock" class="form-control" value="<?= $prod['min_stock'] ?? 5 ?>" required>
          </div> -->
          <!-- <div class="mb-3">
            <label>ຈຳນວນສັ່ງຊື້</label>
            <input type="number" name="reorder_quantity" class="form-control" value="<?= $prod['reorder_quantity'] ?? 10 ?>" required>
          </div> -->
          <div class="mb-3">
            <label>ຜູ້ສະໜອງ</label>
            <select name="supplier_id" class="form-control">
              <option value="">-</option>
              <?php foreach ($suppliers as $sup): ?>
                <option value="<?= $sup['id'] ?>" <?= $prod['supplier_id'] == $sup['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sup['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label>ຮູບພາບ</label>
            <?php if ($prod['image']): ?><br><img src="../assets/uploads/<?= htmlspecialchars($prod['image']) ?>" alt="" style="width:80px;max-height:80px;object-fit:cover;" class="mb-2"><?php endif; ?>
            <input type="file" name="image" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ຍົກເລີກ</button>
          <button type="submit" name="edit_product" class="btn btn-primary">ແກ້ໄຂສິນຄ້າ</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>

<script>
document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (!confirm('ທ່ານແນ່ໃຈບໍ່ວ່າຕ້ອງການລຶບສິນຄ້ານີ້?')) {
            e.preventDefault();
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?> 