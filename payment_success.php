<?php
$amount = $_GET['amount'];
$worker_id = $_GET['worker_id'];
?>

<h2>✅ Payment Successful</h2>
<p>You’ve paid ₱<?= $amount ?> to worker #<?= $worker_id ?></p>
