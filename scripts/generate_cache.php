<?php
require_once("../config/db.php");

// Only last 2 months
$query = "
SELECT 
    LPAD(MONTH(invoice_date), 2, '0') as month,
    YEAR(invoice_date) as year,
    COUNT(*) as invoiceCount,
    SUM(amount) as invoiceAmount
FROM invoices
WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 2 MONTH)
GROUP BY year, month
ORDER BY year, month
";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {

    $stmt = $conn->prepare("
        INSERT INTO invoice_growth_cache (month, year, invoiceCount, invoiceAmount)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            invoiceCount = VALUES(invoiceCount),
            invoiceAmount = VALUES(invoiceAmount)
    ");

    $stmt->bind_param(
        "ssii",
        $row['month'],
        $row['year'],
        $row['invoiceCount'],
        $row['invoiceAmount']
    );

    $stmt->execute();
}

echo "✅ Incremental cache updated!";