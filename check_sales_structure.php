<?php
try {
    include 'includes/db.php';
    
    echo "Database connection successful\n";
    
    echo "Sales table structure:\n";
    $stmt = $pdo->query('DESCRIBE sales');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($columns as $col) {
        echo $col['Field'] . ' - ' . $col['Type'] . "\n";
    }
    
    echo "\nSample sales data:\n";
    $stmt = $pdo->query('SELECT * FROM sales LIMIT 3');
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($sales as $sale) {
        print_r($sale);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?> 