<?php
include 'config.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS salary_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        amount DECIMAL(15,2),
        month VARCHAR(2),
        year VARCHAR(4),
        fixed_amount DECIMAL(15,2),
        commission_amount DECIMAL(15,2),
        payment_date DATE,
        status VARCHAR(20) DEFAULT 'Paid',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    echo "Table salary_payments created successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>