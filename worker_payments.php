<?php
session_start();
include('db.php'); 

// Check if worker is logged in
if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

// Get the logged-in worker's username
$worker_username = $_SESSION['worker_username'];

// Fetch worker information based on the session username
$worker_query = "SELECT id, full_name, gcash_number FROM workers WHERE username = ?";
$stmt = $conn->prepare($worker_query);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    echo "Worker account not found. Please contact support.";
    exit;
}

$worker = $result->fetch_assoc();
$worker_id = $worker['id'];
$gcash_number = $worker['gcash_number'] ?? '';

// Process GCash number update if submitted
if(isset($_POST['update_gcash'])) {
    $new_gcash_number = $_POST['gcash_number'];
    
    // Validate phone number (basic validation for Philippines)
    if(preg_match('/^09\d{9}$/', $new_gcash_number) || preg_match('/^\+639\d{9}$/', $new_gcash_number)) {
        $update_query = "UPDATE workers SET gcash_number = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("si", $new_gcash_number, $worker_id);
        
        if($update_stmt->execute()) {
            $gcash_number = $new_gcash_number;
            $update_message = "GCash number updated successfully!";
            $update_status = "success";
        } else {
            $update_message = "Failed to update GCash number. Please try again.";
            $update_status = "error";
        }
    } else {
        $update_message = "Please enter a valid Philippine mobile number (e.g., 09XXXXXXXXX or +639XXXXXXXXX).";
        $update_status = "error";
    }
}

// Check if payments table exists, create it if it doesn't
$check_table_query = "SHOW TABLES LIKE 'payments'";
$table_exists = mysqli_query($conn, $check_table_query);

if (mysqli_num_rows($table_exists) == 0) {
    // Create payments table if it doesn't exist
    $create_table_query = "CREATE TABLE payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NULL,
        worker_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        reference_number VARCHAR(50) NOT NULL,
        payment_date DATETIME NOT NULL,
        user_gcash VARCHAR(15),
        FOREIGN KEY (worker_id) REFERENCES workers(id)
    )";
    
    if (!mysqli_query($conn, $create_table_query)) {
        echo "Error creating payments table: " . mysqli_error($conn);
        exit;
    }
}

// Fetch payments for this worker
$payments_query = "SELECT p.amount, p.reference_number, p.payment_date, p.user_gcash 
                  FROM payments p
                  WHERE p.worker_id = ? 
                  ORDER BY p.payment_date DESC";
                  
$stmt = $conn->prepare($payments_query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$payments_result = $stmt->get_result();

// Define the commission rate (handling fee)
$commission_rate = 0.05; // 5%

// Calculate total earnings
$total_gross = 0;
$total_fees = 0;
$total_net = 0;

// Clone the result to calculate totals
$payments_for_total = $payments_result;
while($payment = $payments_for_total->fetch_assoc()) {
    $total_gross += $payment['amount'];
    $fee = $payment['amount'] * $commission_rate;
    $total_fees += $fee;
    $total_net += ($payment['amount'] - $fee);
}

// Reset the result pointer
$payments_result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/worker_payments.css">

    <style>
       
    </style>
</head>
<body>
    <div class="container">
        <!-- GCash Settings Section -->
        <div class="gcash-section">
            <h2><i class="fas fa-mobile-alt"></i> My GCash Details</h2>
            
            <div class="current-number">
                <i class="fas fa-phone"></i>
                <span class="label">Current GCash Number:</span>
                <span class="value"><?php echo !empty($gcash_number) ? htmlspecialchars($gcash_number) : '<span class="not-set">Not set</span>'; ?></span>
            </div>
            
            <form method="POST" action="" class="gcash-form">
                <div class="form-group">
                    <label for="gcash_number">Update GCash Number:</label>
                    <input type="text" id="gcash_number" name="gcash_number" placeholder="Enter your GCash number (e.g., 09XXXXXXXXX)" value="<?php echo htmlspecialchars($gcash_number); ?>" required>
                </div>
                <button type="submit" name="update_gcash" class="btn">
                    <i class="fas fa-save"></i> Update Number
                </button>
            </form>
            
            <?php if(isset($update_message)): ?>
                <div class="update-message <?php echo $update_status; ?>">
                    <i class="fas fa-<?php echo $update_status == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $update_message; ?>
                </div>
            <?php endif; ?>
        </div>
    
        <div class="card">
            <div class="card-header">
                <h1><i class="fas fa-wallet"></i> Payment History</h1>
                <a href="worker_home.php" class="btn"><i class="fas fa-home"></i> Back to Home</a>
            </div>
            <div class="card-body">
                <div class="welcome-message">
                    <span class="icon"><i class="fas fa-user-circle"></i></span>
                    <span>Welcome, <strong><?php echo htmlspecialchars($worker['full_name']); ?></strong></span>
                </div>
                
                <div class="info-box">
                    <span class="icon"><i class="fas fa-info-circle"></i></span>
                    <div>
                        <strong>Payment Policy:</strong> A 5% handling fee is automatically deducted from each payment you receive. Your net earnings are reflected in the table below.
                    </div>
                </div>
                
                <?php if($payments_result->num_rows > 0): ?>
                    <div class="dashboard">
                        <div class="dashboard-card total">
                            <div class="label">Total Gross Earnings</div>
                            <div class="value">₱<?php echo number_format($total_gross, 2); ?></div>
                        </div>
                        <div class="dashboard-card fees">
                            <div class="label">Total Fees (5%)</div>
                            <div class="value">₱<?php echo number_format($total_fees, 2); ?></div>
                        </div>
                        <div class="dashboard-card net">
                            <div class="label">Total Net Earnings</div>
                            <div class="value">₱<?php echo number_format($total_net, 2); ?></div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="payment-list">
                            <thead>
                                <tr>
                                    <th><i class="far fa-calendar-alt"></i> Date</th>
                                    <th><i class="fas fa-coins"></i> Gross</th>
                                    <th><i class="fas fa-minus-circle"></i> Fee (5%)</th>
                                    <th><i class="fas fa-hand-holding-usd"></i> Net</th>
                                    <th><i class="fas fa-mobile-alt"></i> From</th>
                                    <th><i class="fas fa-receipt"></i> Reference</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($payment = $payments_result->fetch_assoc()): 
                                    $handling_fee = $payment['amount'] * $commission_rate;
                                    $net_amount = $payment['amount'] - $handling_fee;
                                ?>
                                    <tr>
                                        <td><?php echo date('M d, Y h:i A', strtotime($payment['payment_date'])); ?></td>
                                        <td>₱<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td class="fee-column">₱<?php echo number_format($handling_fee, 2); ?></td>
                                        <td class="net-amount">₱<?php echo number_format($net_amount, 2); ?></td>
                                        <td><?php echo htmlspecialchars($payment['user_gcash']); ?></td>
                                        <td class="reference"><?php echo htmlspecialchars($payment['reference_number']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-message">
                        <i class="far fa-money-bill-alt"></i>
                        <p>You haven't received any payments yet.</p>
                        <p class="sub-text">Payments will appear here once clients pay for your services.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Add simple animation for counting numbers
        document.addEventListener('DOMContentLoaded', function() {
            const valueElements = document.querySelectorAll('.dashboard-card .value');
            valueElements.forEach((element, index) => {
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>