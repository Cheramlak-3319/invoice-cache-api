<?php
header("Content-Type: application/json");
require_once("../config/db.php");

$data = json_decode(file_get_contents("php://input"), true);

// Validation
if (!$data || !isset($data['startMonth'], $data['startYear'], $data['endMonth'], $data['endYear'])) {
    echo json_encode([
        "error" => true,
        "message" => "Invalid input"
    ]);
    exit;
}

$startMonth = $data['startMonth'];
$startYear  = $data['startYear'];
$endMonth   = $data['endMonth'];
$endYear    = $data['endYear'];

// Query
$query = "
SELECT month, year, invoiceCount, invoiceAmount
FROM invoice_growth_cache
WHERE 
    (year > ? OR (year = ? AND month >= ?))
AND 
    (year < ? OR (year = ? AND month <= ?))
ORDER BY year, month
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ssssss", $startYear, $startYear, $startMonth, $endYear, $endYear, $endMonth);
$stmt->execute();

$result = $stmt->get_result();

$response = [];

while ($row = $result->fetch_assoc()) {
    $response[] = $row;
}

echo json_encode([
    "error" => false,
    "message" => $response
]);