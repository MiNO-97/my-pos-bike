<?php
// Expense Management System Installation Script
// Run this file once to set up the database tables

include 'includes/db.php';

echo "<h2>Expense Management System Installation</h2>";
echo "<p>Setting up database tables...</p>";

try {
    // Create expense_categories table
    $create_categories_table = "
    CREATE TABLE IF NOT EXISTS `expense_categories` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `name` varchar(100) NOT NULL,
      `description` text DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $pdo->exec($create_categories_table);
    echo "<p style='color: green;'>✓ Expense categories table created successfully</p>";
    
    // Insert default categories
    $default_categories = [
        ['ຄ່າໄຟຟ້າ', 'ຄ່າໄຟຟ້າປະຈຳເດືອນ'],
        ['ຄ່ານ້ຳ', 'ຄ່ານ້ຳປະຈຳເດືອນ'],
        ['ຄ່າເຊົ່າຮ້ານ', 'ຄ່າເຊົ່າຮ້ານຄ້າ'],
        ['ຄ່າເດີນທາງ', 'ຄ່າເດີນທາງສຳລັບການຈັດສົ່ງ'],
        ['ຄ່າຈ້າງພະນັກງານ', 'ເງິນເດືອນພະນັກງານ'],
        ['ຄ່າຊື້ສິນຄ້າ', 'ຄ່າຊື້ສິນຄ້າຈາກຜູ້ສະໜອງ'],
        ['ຄ່າບຳລຸງຮັກສາ', 'ຄ່າບຳລຸງຮັກສາອຸປະກອນ'],
        ['ຄ່າປະກັນໄພ', 'ຄ່າປະກັນໄພຮ້ານຄ້າ'],
        ['ຄ່າອາກອນ', 'ຄ່າອາກອນຕ່າງໆ'],
        ['ຄ່າການໂຄສະນາ', 'ຄ່າການໂຄສະນາແລະການຕະຫຼາດ'],
        ['ຄ່າອື່ນໆ', 'ຄ່າໃຊ້ຈ່າຍອື່ນໆ']
    ];
    
    $insert_category_stmt = $pdo->prepare("INSERT INTO expense_categories (name, description) VALUES (?, ?)");
    
    foreach ($default_categories as $category) {
        try {
            $insert_category_stmt->execute($category);
        } catch (PDOException $e) {
            // Category might already exist, continue
        }
    }
    echo "<p style='color: green;'>✓ Default expense categories added</p>";
    
    // Create expenses table
    $create_expenses_table = "
    CREATE TABLE IF NOT EXISTS `expenses` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `category` int(11) NOT NULL,
      `description` varchar(255) NOT NULL,
      `amount` decimal(10,2) NOT NULL,
      `expense_date` date NOT NULL,
      `payment_method` enum('cash','bank_transfer','credit_card','other') NOT NULL DEFAULT 'cash',
      `receipt_number` varchar(50) DEFAULT NULL,
      `notes` text DEFAULT NULL,
      `created_by` int(11) DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`id`),
      KEY `category` (`category`),
      KEY `expense_date` (`expense_date`),
      KEY `created_by` (`created_by`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $pdo->exec($create_expenses_table);
    echo "<p style='color: green;'>✓ Expenses table created successfully</p>";
    
    // Add foreign key constraints if they don't exist
    try {
        $pdo->exec("ALTER TABLE `expenses` ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`category`) REFERENCES `expense_categories` (`id`) ON DELETE RESTRICT");
        echo "<p style='color: green;'>✓ Foreign key constraint for category added</p>";
    } catch (PDOException $e) {
        // Constraint might already exist
    }
    
    try {
        $pdo->exec("ALTER TABLE `expenses` ADD CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
        echo "<p style='color: green;'>✓ Foreign key constraint for created_by added</p>";
    } catch (PDOException $e) {
        // Constraint might already exist
    }
    
    // Insert sample data
    $sample_expenses = [
        [1, 'ຄ່າໄຟຟ້າມັງກອນ 2025', 150000.00, '2025-01-15', 'bank_transfer', 'ELEC001', 'ຄ່າໄຟຟ້າຮ້ານຄ້າ', 1],
        [2, 'ຄ່ານ້ຳມັງກອນ 2025', 25000.00, '2025-01-20', 'cash', 'WATER001', 'ຄ່ານ້ຳປະຈຳເດືອນ', 1],
        [3, 'ຄ່າເຊົ່າຮ້ານມັງກອນ', 800000.00, '2025-01-01', 'bank_transfer', 'RENT001', 'ຄ່າເຊົ່າຮ້ານຄ້າ', 1],
        [4, 'ຄ່າເດີນທາງຈັດສົ່ງ', 50000.00, '2025-01-10', 'cash', 'TRANS001', 'ຄ່າເດີນທາງສຳລັບການຈັດສົ່ງສິນຄ້າ', 1],
        [5, 'ເງິນເດືອນພະນັກງານມັງກອນ', 1200000.00, '2025-01-31', 'bank_transfer', 'SALARY001', 'ເງິນເດືອນພະນັກງານ 2 ຄົນ', 1]
    ];
    
    $insert_expense_stmt = $pdo->prepare("INSERT INTO expenses (category, description, amount, expense_date, payment_method, receipt_number, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    foreach ($sample_expenses as $expense) {
        try {
            $insert_expense_stmt->execute($expense);
        } catch (PDOException $e) {
            // Expense might already exist, continue
        }
    }
    echo "<p style='color: green;'>✓ Sample expense data added</p>";
    
    echo "<h3 style='color: green;'>🎉 Installation completed successfully!</h3>";
    echo "<p>Your expense management system is now ready to use.</p>";
    echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Dashboard</a></p>";
    echo "<p><a href='pages/expenses.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Manage Expenses</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 