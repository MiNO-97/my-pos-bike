<?php
include '../includes/auth_check.php';
include '../includes/db.php';
// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    // We can't include header.php here, so we'll redirect
    header('Location: ../index.php');
    exit;
}

// Handle export requests - MUST be before any HTML output
if (isset($_GET['export'])) {
    $table = $_GET['export'];
    $allowed_tables = [
        'users', 'employees', 'suppliers', 'customers', 'products', 
        'types', 'sales', 'sale_items', 'deliveries', 'payment_history'
    ];
    
    if (!in_array($table, $allowed_tables)) {
        // Redirect back with error
        header('Location: backup.php?error=invalid_table');
        exit;
    }
    
    try {
        // Get data
        $query = "SELECT * FROM $table";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        if (empty($data)) {
            header('Location: backup.php?error=no_data');
            exit;
        }
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $table . '_' . date('Y-m-d_H-i-s') . '.csv"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        
        // Create output stream
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Write headers
        fputcsv($output, array_keys($data[0]));
        
        // Write data
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
        
    } catch (PDOException $e) {
        header('Location: backup.php?error=export_failed');
        exit;
    }
}

// Handle full database backup - MUST be before any HTML output
if (isset($_GET['full_backup'])) {
    try {
        // Get all table names
        $tables = [];
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        
        // Set headers for SQL download
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="pos_bike_full_backup_' . date('Y-m-d_H-i-s') . '.sql"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        
        $output = fopen('php://output', 'w');
        
        // Write header
        fwrite($output, "-- POS Bike Database Backup\n");
        fwrite($output, "-- Generated on: " . date('Y-m-d H:i:s') . "\n");
        fwrite($output, "-- Database: pos_bike\n\n");
        
        foreach ($tables as $table) {
            // Get table structure
            $stmt = $pdo->query("SHOW CREATE TABLE $table");
            $createTable = $stmt->fetch(PDO::FETCH_NUM);
            fwrite($output, $createTable[1] . ";\n\n");
            
            // Get table data
            $stmt = $pdo->query("SELECT * FROM $table");
            $data = $stmt->fetchAll();
            
            if (!empty($data)) {
                fwrite($output, "-- Data for table `$table`\n");
                foreach ($data as $row) {
                    $values = array_map(function($value) {
                        if ($value === null) return 'NULL';
                        return "'" . addslashes($value) . "'";
                    }, $row);
                    fwrite($output, "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n");
                }
                fwrite($output, "\n");
            }
        }
        
        fclose($output);
        exit;
        
    } catch (PDOException $e) {
        header('Location: backup.php?error=backup_failed');
        exit;
    }
}


// Handle CSV import (this can be after header.php since it doesn't need headers)
if (isset($_POST['import']) && isset($_FILES['csv_file'])) {
    $table = $_POST['table'];
    $allowed_tables = ['customers', 'suppliers', 'products', 'types'];
    
    if (!in_array($table, $allowed_tables)) {
        echo '<div class="alert alert-danger">ຕາຕະລາງທີ່ບໍ່ຖືກຕ້ອງສຳລັບການນຳເຂົ້າ</div>';
    } else {
        $file = $_FILES['csv_file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo '<div class="alert alert-danger">ຂໍ້ຜິດພາດໃນການອັບໂຫຼດໄຟລ໌</div>';
        } else {
            try {
                $handle = fopen($file['tmp_name'], 'r');
                if ($handle === false) {
                    throw new Exception('ບໍ່ສາມາດເປີດໄຟລ໌ໄດ້');
                }
                
                // Skip BOM if present
                $bom = fread($handle, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($handle);
                }
                
                // Read headers
                $headers = fgetcsv($handle);
                if (!$headers) {
                    throw new Exception('ບໍ່ສາມາດອ່ານຫົວຂໍ້ຕາຕະລາງໄດ້');
                }
                
                // Start transaction
                $pdo->beginTransaction();
                
                $imported = 0;
                $errors = 0;
                
                while (($data = fgetcsv($handle)) !== false) {
                    if (count($data) !== count($headers)) {
                        $errors++;
                        continue;
                    }
                    
                    $row = array_combine($headers, $data);
                    
                    // Remove id if present (auto-increment)
                    unset($row['id']);
                    
                    // Build INSERT query
                    $columns = implode(', ', array_keys($row));
                    $placeholders = ':' . implode(', :', array_keys($row));
                    $query = "INSERT INTO $table ($columns) VALUES ($placeholders)";
                    
                    $stmt = $pdo->prepare($query);
                    if ($stmt->execute($row)) {
                        $imported++;
                    } else {
                        $errors++;
                    }
                }
                
                fclose($handle);
                $pdo->commit();
                
                echo '<div class="alert alert-success">ນຳເຂົ້າສຳເລັດ: ' . $imported . ' ລາຍການ';
                if ($errors > 0) {
                    echo ' (ຂໍ້ຜິດພາດ: ' . $errors . ' ລາຍການ)';
                }
                echo '</div>';
                
            } catch (Exception $e) {
                $pdo->rollBack();
                echo '<div class="alert alert-danger">ຂໍ້ຜິດພາດໃນການນຳເຂົ້າຂໍ້ມູນ: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}

// Display error messages if any
if (isset($_GET['error'])) {
    $error = $_GET['error'];
    switch ($error) {
        case 'invalid_table':
            echo '<div class="alert alert-danger">ຕາຕະລາງທີ່ບໍ່ຖືກຕ້ອງ</div>';
            break;
        case 'no_data':
            echo '<div class="alert alert-warning">ບໍ່ມີຂໍ້ມູນໃນຕາຕະລາງນີ້</div>';
            break;
        case 'export_failed':
            echo '<div class="alert alert-danger">ຂໍ້ຜິດພາດໃນການດາວໂຫຼດຂໍ້ມູນ</div>';
            break;
        case 'backup_failed':
            echo '<div class="alert alert-danger">ຂໍ້ຜິດພາດໃນການສຳຮອງຂໍ້ມູນ</div>';
            break;
    }
}

// Get table statistics
$stats = [];
$tables = [
    'users', 'employees', 'suppliers', 'customers', 'products', 
    'types', 'sales', 'sale_items', 'deliveries', 'payment_history'
];

foreach ($tables as $table) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        $stats[$table] = $count;
    } catch (PDOException $e) {
        $stats[$table] = 0; // Table might not exist
    }
}

// Get database size
try {
    $dbSize = $pdo->query("
        SELECT 
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb'
        FROM information_schema.tables 
        WHERE table_schema = 'pos_bike'
    ")->fetchColumn();
} catch (PDOException $e) {
    $dbSize = 0;
}

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>ການສຳຮອງຂໍ້ມູນ</h2>
        <div>
            <a href="?full_backup=1" class="btn btn-primary">
                <i class="fas fa-database"></i> ສຳຮອງຂໍ້ມູນທັງໝົດ (SQL)
            </a>
        </div>
    </div>

    <!-- Database Overview -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">ຂໍ້ມູນສະຫຼຸບຖານຂໍ້ມູນ</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-primary"><?= number_format($stats['products']) ?></h4>
                                <p class="text-muted">ສິນຄ້າ</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-success"><?= number_format($stats['customers']) ?></h4>
                                <p class="text-muted">ລູກຄ້າ</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-info"><?= number_format($stats['sales']) ?></h4>
                                <p class="text-muted">ການຂາຍ</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-warning"><?= $dbSize ?> MB</h4>
                                <p class="text-muted">ຂະໜາດຖານຂໍ້ມູນ</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">ສຳຮອງຂໍ້ມູນຕາຕະລາງ</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ຕາຕະລາງ</th>
                                    <th>ຈຳນວນລາຍການ</th>
                                    <th>ການດຳເນີນການ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>ຜູ້ໃຊ້ງານ</strong></td>
                                    <td><?= number_format($stats['users']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=users" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ສິນຄ້າ</strong></td>
                                    <td><?= number_format($stats['products']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=products" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ລູກຄ້າ</strong></td>
                                    <td><?= number_format($stats['customers']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=customers" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ຜູ້ສະໜອງ</strong></td>
                                    <td><?= number_format($stats['suppliers']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=suppliers" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ພະນັກງານ</strong></td>
                                    <td><?= number_format($stats['employees']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=employees" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ປະເພດສິນຄ້າ</strong></td>
                                    <td><?= number_format($stats['types']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=types" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ການຂາຍ</strong></td>
                                    <td><?= number_format($stats['sales']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=sales" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ລາຍການຂາຍ</strong></td>
                                    <td><?= number_format($stats['sale_items']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=sale_items" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ການຈັດສົ່ງ</strong></td>
                                    <td><?= number_format($stats['deliveries']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=deliveries" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>ປະຫວັດການຊຳລະ</strong></td>
                                    <td><?= number_format($stats['payment_history']) ?> ລາຍການ</td>
                                    <td>
                                        <a href="?export=payment_history" class="btn btn-sm btn-success">
                                            <i class="fas fa-download"></i> CSV
                                        </a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            

            <!-- Instructions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">ຄຳແນະນຳ</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle"></i> ການສຳຮອງຂໍ້ມູນ</h6>
                        <ul class="mb-0">
                            <li>ດາວໂຫຼດຂໍ້ມູນເປັນໄຟລ໌ CSV</li>
                            <li>ສາມາດເປີດດ້ວຍ Excel ຫຼື Google Sheets</li>
                            <li>ສຳຮອງຂໍ້ມູນເປັນປະຈຳ</li>
                            <li>ຮັບປະກັນຄວາມປອດໄພຂອງຂໍ້ມູນ</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle"></i> ຄຳເຕືອນ</h6>
                        <ul class="mb-0">
                            <li>ບໍ່ມີການສຳຮອງອັດຕະໂນມັດ</li>
                            <li>ກະລຸນາສຳຮອງດ້ວຍຕົນເອງ</li>
                            <li>ເກັບໄຟລ໌ໄວ້ໃນບ່ອນທີ່ປອດໄພ</li>
                            <li>ກວດສອບໄຟລ໌ CSV ກ່ອນນຳເຂົ້າ</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 