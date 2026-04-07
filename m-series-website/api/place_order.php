<?php
require_once 'config.php';

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendResponse(false, 'Invalid input data');
}

// Validate required fields
$required = ['customer_name', 'customer_email', 'customer_phone', 'product_id', 'quantity', 'delivery_address'];
if (!validateInput($input, $required)) {
    sendResponse(false, 'Missing required fields');
}

$conn = getConnection();

// Start transaction
$conn->begin_transaction();

try {
    // Get product details
    $product_id = intval($input['product_id']);
    $quantity = intval($input['quantity']);
    
    $stmt = $conn->prepare("SELECT name, price, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Product not found');
    }
    
    $product = $result->fetch_assoc();
    
    // Check stock
    if ($product['stock'] < $quantity) {
        throw new Exception('Insufficient stock');
    }
    
    $total_amount = $product['price'] * $quantity;
    
    // Insert order
    $insert_sql = "INSERT INTO orders (customer_name, customer_email, customer_phone, product_id, product_name, quantity, price_per_unit, total_amount, delivery_address) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("sssisidss", 
        $input['customer_name'],
        $input['customer_email'],
        $input['customer_phone'],
        $product_id,
        $product['name'],
        $quantity,
        $product['price'],
        $total_amount,
        $input['delivery_address']
    );
    $stmt->execute();
    $order_id = $stmt->insert_id;
    
    // Update stock
    $update_sql = "UPDATE products SET stock = stock - ? WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ii", $quantity, $product_id);
    $stmt->execute();
    
    // Commit transaction
    $conn->commit();
    
    sendResponse(true, 'Order placed successfully', [
        'order_id' => $order_id,
        'total_amount' => $total_amount,
        'product_name' => $product['name']
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    sendResponse(false, $e->getMessage());
}

$stmt->close();
$conn->close();
?>