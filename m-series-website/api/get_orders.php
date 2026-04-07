<?php
require_once 'config.php';

$conn = getConnection();

$sql = "SELECT * FROM order_summary ORDER BY created_at DESC LIMIT 50";
$result = $conn->query($sql);

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

sendResponse(true, 'Orders fetched successfully', $orders);

$conn->close();
?>