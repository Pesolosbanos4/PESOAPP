<?php
// Start session for user data
session_start();

// Include DB connection
$conn = new mysqli("localhost", "root", "", "capstone");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// For a real app, get client_id from session
$client_id = 1; // Example ID - in production use $_SESSION['client_id']

// Process the payment form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize inputs
    $worker_id = isset($_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
    $gcash_number = isset($_POST['gcash_number']) ? $conn->real_escape_string($_POST['gcash_number']) : '';
    $total_amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;

    // Validate inputs
    $errors = [];

    if ($worker_id <= 0) {
        $errors[] = "Invalid worker selected.";
    }

    if (empty($gcash_number)) {
        $errors[] = "GCash number is required.";
    }

    if ($total_amount <= 0) {
        $errors[] = "Invalid payment amount.";
    }

    // Check if worker exists
    $worker_check = $conn->prepare("SELECT id, full_name FROM workers WHERE id = ?");
    $worker_check->bind_param("i", $worker_id);
    $worker_check->execute();
    $worker_result = $worker_check->get_result();

    if ($worker_result->num_rows == 0) {
        $errors[] = "Selected worker does not exist.";
    } else {
        $worker_data = $worker_result->fetch_assoc();
    }
    $worker_check->close();

    // If no errors, process payment
    if (empty($errors)) {
        // Calculate fees
        $platform_fee = $total_amount * 0.10;
        $worker_amount = $total_amount - $platform_fee;

        // Insert payment record
        $stmt = $conn->prepare("INSERT INTO payments (client_id, worker_id, amount, gcash_ref, status, created_at, total_amount) VALUES (?, ?, ?, '', 'pending', NOW(), ?)");
        $stmt->bind_param("iidd", $client_id, $worker_id, $worker_amount, $total_amount);

        if ($stmt->execute()) {
            $payment_id = $stmt->insert_id;
            $stmt->close();

            // Redirect to success page
            $_SESSION['payment_success'] = true;
            $_SESSION['payment_id'] = $payment_id;
            $_SESSION['worker_name'] = $worker_data['full_name'];
            $_SESSION['amount'] = $total_amount;

            header("Location: payment_success.php");
            exit();
        } else {
            $errors[] = "Payment processing failed: " . $stmt->error;
        }
    }

    // Optionally show errors if any
    if (!empty($errors)) {
        foreach ($errors as $error) {
            echo "<p style='color:red;'>$error</p>";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Processing</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .error {
            color: #e74c3c;
            background-color: #f9e7e7;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 15px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Payment Processing</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="error">
                <strong>Error:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a href="javascript:history.back()" class="back-btn">Go Back and Try Again</a>
        <?php else: ?>
            <p>Processing your payment... Please wait.</p>
            <script>
                // If JavaScript is enabled, redirect immediately
                window.location.href = "payment_success.php";
            </script>
        <?php endif; ?>
    </div>
</body>
</html>