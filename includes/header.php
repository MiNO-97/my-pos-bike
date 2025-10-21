<?php
// include 'includes/auth_check.php';
// include 'includes/db.php';

// Add supplier
if (isset($_POST['add_supplier'])) {
    // ... your code ...
    header('Location: suppliers.php');
    exit;
}

// Delete supplier
if (isset($_GET['delete'])) {
    // ... your code ...
    header('Location: suppliers.php');
    exit;
}

// Edit supplier
if (isset($_POST['edit_supplier'])) {
    // ... your code ...
    header('Location: suppliers.php');
    exit;
}

// Fetch suppliers
$stmt = $pdo->query("SELECT * FROM suppliers");
$suppliers = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="lo">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Bike</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Lao:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { 
            font-family: 'Noto Sans Lao', sans-serif; 
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #065f46 0%, #047857 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 1030;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar .nav-link {
            color: #d1fae5;
            font-weight: 500;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            margin: 0.15rem 0.75rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            overflow: hidden;
            position: relative;
            border: 1px solid transparent;
        }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
            border-color: rgba(255, 255, 255, 0.2);
        }
        .sidebar .nav-link i {
            width: 1.5em;
            font-size: 1.1em;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover i {
            transform: scale(1.1);
        }
        .sidebar .sidebar-header {
            font-size: 1.4rem;
            font-weight: bold;
            padding: 1.5rem 1.5rem 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75em;
            background: linear-gradient(135deg, #064e3b 0%, #065f46 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1rem;
        }
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
        }
        @media (max-width: 991.98px) {
            .sidebar {
                left: -250px;
            }
            .sidebar.show {
                left: 0;
            }
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
        .topbar {
            height: 70px;
            background: linear-gradient(135deg, #065f46 0%, #047857 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            position: sticky;
            top: 0;
            z-index: 1040;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-toggler {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            color: #fff;
            font-size: 1.2rem;
            margin-right: 1.5rem;
            padding: 0.75rem;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }
        .sidebar-toggler:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }
        .btn-outline-light {
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: transparent;
            color: #fff;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-outline-light:hover {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-color: transparent;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }
        .fw-bold {
            font-weight: 600 !important;
        }
        .gap-2 {
            gap: 0.75rem !important;
        }
        .gap-3 {
            gap: 1.5rem !important;
        }
        .nav-link {
            position: relative;
            overflow: hidden;
        }
        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s;
        }
        .nav-link:hover::before {
            left: 100%;
        }
    </style>
</head>
<body>
<?php if (isset($_SESSION['user_id'])): ?>
<div class="topbar">
    <div class="d-flex align-items-center">
        <button class="sidebar-toggler d-lg-none" onclick="document.querySelector('.sidebar').classList.toggle('show')">
            <i class="fas fa-bars"></i>
        </button>
        <span class="d-flex align-items-center gap-2 fw-bold">
            <i class="fas fa-motorcycle"></i> POS ລົດຈັກໄຟຟ້າ
        </span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="fw-bold"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
        <a href="#" id="logout-btn" class="btn btn-outline-light btn-sm"><i class="fas fa-sign-out-alt"></i> ອອກຈາກລະບົບ</a>
    </div>
</div>
<nav class="sidebar d-flex flex-column p-0">
    <div class="sidebar-header">
        <i class="fas fa-motorcycle"></i> <span>POS ລົດຈັກໄຟຟ້າ</span>
    </div>
    <ul class="nav flex-column mb-auto">
        <li><a class="nav-link" href="/index.php"><i class="fas fa-home"></i> ໜ້າຫຼັກ</a></li>
        <li><a class="nav-link" href="/pages/sales.php"><i class="fas fa-cash-register"></i> ຂາຍ</a></li>
        <li><a class="nav-link" href="/pages/list_orders.php"><i class="fas fa-list-alt"></i> ລາຍການຂາຍ</a></li>
        <li><a class="nav-link" href="/pages/products.php"><i class="fas fa-box"></i> ສິນຄ້າ</a></li>
        <li><a class="nav-link" href="/pages/types.php"><i class="fas fa-tags"></i> ປະເພດສິນຄ້າ</a></li>
        <li><a class="nav-link" href="/pages/inventory.php"><i class="fas fa-warehouse"></i> ຄັງສິນຄ້າ</a></li>
        <li><a class="nav-link" href="/pages/deliveries.php"><i class="fas fa-shipping-fast"></i> ການຈັດສົ່ງ</a></li>
        <li><a class="nav-link" href="/pages/employees.php"><i class="fas fa-user-tie"></i> ພະນັກງານ</a></li>
        <li><a class="nav-link" href="/pages/suppliers.php"><i class="fas fa-truck"></i> ຜູ້ສະໜອງ</a></li>
        <li><a class="nav-link" href="/pages/customers.php"><i class="fas fa-users"></i> ລູກຄ້າ</a></li>
        <!-- <li><a class="nav-link" href="/pages/purchase_orders.php"><i class="fas fa-file-invoice"></i> ຄຳສັ່ງຊື້</a></li> -->
        <!-- <li><a class="nav-link" href="/pages/payments.php"><i class="fas fa-credit-card"></i> ການຊຳລະ</a></li> -->
        <li><a class="nav-link" href="/pages/expenses.php"><i class="fas fa-receipt"></i> ຄ່າໃຊ້ຈ່າຍ</a></li>
        <li><a class="nav-link" href="/pages/expense_report.php"><i class="fas fa-chart-line"></i> ລາຍງານຄ່າໃຊ້ຈ່າຍ</a></li>
        <li><a class="nav-link" href="/pages/reports.php"><i class="fas fa-chart-bar"></i> ລາຍງານ</a></li>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <li><a class="nav-link" href="/pages/backup.php"><i class="fas fa-database"></i> ສຳຮອງຂໍ້ມູນ</a></li>
        <?php endif; ?>
    </ul>
</nav>
<div class="main-content">
<script>
document.addEventListener('DOMContentLoaded', function() {
  var logoutBtn = document.getElementById('logout-btn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function(e) {
      e.preventDefault();
      Swal.fire({
        title: 'ຢືນຢັນການອອກຈາກລະບົບ',
        text: 'ທ່ານແນ່ໃຈບໍວ່າຈະອອກຈາກລະບົບ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ອອກຈາກລະບົບ',
        cancelButtonText: 'ຍົກເລີກ'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = '/logout.php';
        }
      });
    });
  }
});
</script>
<?php else: ?>
<div class="container">
<?php endif; ?>
 