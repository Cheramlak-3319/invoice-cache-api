<?php
require_once("../config/db.php");

// 🔥 External API URL
$url = "https://helloomarket.com/api/wfp/getgrowthchartsummary.php";

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Fallback to default if no input
$startMonth = $input['startMonth'] ?? "01";
$startYear  = $input['startYear']  ?? "2024";
$endMonth   = $input['endMonth']   ?? date("m", strtotime("last month"));
$endYear    = $input['endYear']    ?? date("Y", strtotime("last month"));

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
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    die("cURL Error: " . curl_error($ch));
}

curl_close($ch);

// Decode response
$data = json_decode($response, true);

// Validate response
if ($data['error'] === true || !isset($data['message']) || !is_array($data['message'])) {
    die("API returned error or no data");
}

// Loop through API data
foreach ($data['message'] as $row) {
    $month  = $row['month'];
    $year   = $row['year'];
    $count  = (int) $row['invoiceCount'];
    $amount = (float) $row['invoiceAmount'];

    // Insert or update cache
    $stmt = $conn->prepare("
        INSERT INTO invoice_growth_cache (month, year, invoiceCount, invoiceAmount)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            invoiceCount = VALUES(invoiceCount),
            invoiceAmount = VALUES(invoiceAmount)
    ");

    $stmt->bind_param("ssid", $month, $year, $count, $amount);
    $stmt->execute();
}

$stmt->close();
$conn->close();

echo "✅ Data fetched from API and cached successfully!";