<?php
require_once("../config/db.php");

// 🔥 External API URL
$url = "https://helloomarket.com/api/wfp/getgrowthchartsummary.php";

// 👉 Calculate date range (from 2024 to LAST MONTH)
$startMonth = "01";
$startYear = "2026";

$endMonth = "02";
$endYear  = "2026";

// Request payload
$postData = json_encode([
    "startMonth" => $startMonth,
    "startYear" => $startYear,
    "endMonth" => $endMonth,
    "endYear" => $endYear
]);

// cURL setup
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json"
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    die("cURL Error: " . curl_error($ch));
}

curl_close($ch);

// Decode response
$data = json_decode($response, true);

// 🔥 Validate response
if ($data['error'] === true) {
    die("API returned error");
}


// Loop through API data
foreach ($data['message'] as $row) {

    $month = $row['month'];
    $year  = $row['year'];
    $count = $row['invoiceCount'];
    $amount = $row['invoiceAmount'];

    // Insert or update cache
    $stmt = $conn->prepare("
    INSERT INTO invoice_growth_cache (month, year, invoiceCount, invoiceAmount)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
        invoiceCount = VALUES(invoiceCount),
        invoiceAmount = VALUES(invoiceAmount)
    ");

    // Bind correctly: s = string, i = integer, d = double
    $stmt->bind_param("ssid", $month, $year, $count, $amount);
    $stmt->execute();
}

echo "✅ Data fetched from API and cached successfully!";