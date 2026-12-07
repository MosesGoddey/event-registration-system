<?php
// cancel_registration.php - Cancel Event Registration
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$reg_id = isset($_GET['reg_id']) ? (int)$_GET['reg_id'] : 0;

if ($reg_id == 0) {
    header("Location: dashboard.php");
    exit();
}

$conn = getDBConnection();

// Verify registration belongs to user and get details
$verifyQuery = "SELECT r.*, e.event_name, e.event_date, e.start_time
                FROM registrations r
                INNER JOIN events e ON r.event_id = e.event_id
                WHERE r.registration_id = ? AND r.user_id = ?";

$stmt = $conn->prepare($verifyQuery);
$stmt->bind_param("ii", $reg_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: dashboard.php");
    exit();
}

$registration = $result->fetch_assoc();
$stmt->close();

// Check if event is still in the future (can only cancel future events)
$event_datetime = strtotime($registration['event_date'] . ' ' . $registration['start_time']);
$can_cancel = $event_datetime > time() && $registration['attendance_status'] == 'registered';

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $can_cancel) {
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';
    
    if ($confirm == 'yes') {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Update registration status to cancelled
            $updateStmt = $conn->prepare("UPDATE registrations 
                                          SET attendance_status = 'cancelled' 
                                          WHERE registration_id = ?");
            $updateStmt->bind_param("i", $reg_id);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Update payment status to refunded (if applicable)
            if ($registration['payment_status'] == 'paid') {
                $refundStmt = $conn->prepare("UPDATE registrations 
                                              SET payment_status = 'refunded' 
                                              WHERE registration_id = ?");
                $refundStmt->bind_param("i", $reg_id);
                $refundStmt->execute();
                $refundStmt->close();
            }
            
            // Commit transaction
            $conn->commit();
            
            $success = "Registration cancelled successfully! Your refund will be processed within 5-7 business days.";
            $can_cancel = false; // Prevent further cancellation
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Cancellation failed: " . $e->getMessage();
        }
    } else {
        $error = "Please confirm cancellation by checking the box.";
    }
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Registration</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .header { background: #dc3545; color: white; padding: 20px; text-align: center; }
        .nav { background: #c82333; padding: 10px 20px; }
        .nav a { color: white; text-decoration: none; margin-right: 15px; }
        .container { max-width: 700px; margin: 20px auto; padding: 0 20px; }
        .cancel-form { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .event-info { background: #fff3cd; padding: 20px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #ffc107; }
        .event-info h3 { color: #856404; margin-bottom: 10px; }
        .detail-row { margin: 8px 0; color: #666; }
        .detail-row strong { color: #333; }
        .warning-box { background: #f8d7da; color: #721c24; padding: 20px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #dc3545; }
        .warning-box h3 { margin-bottom: 10px; }
        .warning-box ul { margin-left: 20px; margin-top: 10px; }
        .warning-box li { margin: 5px 0; }
        .confirmation { margin: 20px 0; }
        .confirmation label { display: flex; align-items: center; font-size: 16px; cursor: pointer; }
        .confirmation input[type="checkbox"] { margin-right: 10px; width: 20px; height: 20px; cursor: pointer; }
        .btn { padding: 12px 30px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-right: 10px; text-decoration: none; display: inline-block; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-danger:disabled { background: #6c757d; cursor: not-allowed; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .refund-info { background: #d4edda; padding: 15px; border-radius: 4px; margin: 20px 0; }
        .refund-info strong { color: #155724; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cancel Event Registration</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">← Back to Dashboard</a>
        <a href="events.php">Browse Events</a>
    </div>
    
    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
            <a href="dashboard.php" class="btn btn-secondary">Return to Dashboard</a>
        <?php else: ?>
            <div class="cancel-form">
                <div class="event-info">
                    <h3><?php echo htmlspecialchars($registration['event_name']); ?></h3>
                    <div class="detail-row">
                        <strong>Date:</strong> <?php echo date('l, F d, Y', strtotime($registration['event_date'])); ?>
                    </div>
                    <div class="detail-row">
                        <strong>Time:</strong> <?php echo date('h:i A', strtotime($registration['start_time'])); ?>
                    </div>
                    <div class="detail-row">
                        <strong>Amount Paid:</strong> ₦<?php echo number_format($registration['amount_paid'], 2); ?>
                    </div>
                    <div class="detail-row">
                        <strong>Payment Status:</strong> <?php echo ucfirst($registration['payment_status']); ?>
                    </div>
                </div>
                
                <?php if (!$can_cancel): ?>
                    <div class="alert-info">
                        <strong>Cannot Cancel Registration</strong><br>
                        <?php if ($event_datetime < time()): ?>
                            This event has already occurred. You cannot cancel past events.
                        <?php elseif ($registration['attendance_status'] == 'cancelled'): ?>
                            This registration has already been cancelled.
                        <?php elseif ($registration['attendance_status'] == 'attended'): ?>
                            You have already attended this event.
                        <?php endif; ?>
                    </div>
                    <a href="dashboard.php" class="btn btn-secondary">Return to Dashboard</a>
                <?php else: ?>
                    <div class="warning-box">
                        <h3>⚠️ Important Information</h3>
                        <p>Before cancelling, please note:</p>
                        <ul>
                            <li>Your registration will be permanently cancelled</li>
                            <li>You will need to re-register if you change your mind</li>
                            <li>The event may be fully booked by then</li>
                            <?php if ($registration['payment_status'] == 'paid'): ?>
                                <li><strong>Refund will be processed within 5-7 business days</strong></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    
                    <?php if ($registration['payment_status'] == 'paid'): ?>
                        <div class="refund-info">
                            <strong>💰 Refund Amount: ₦<?php echo number_format($registration['amount_paid'], 2); ?></strong>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" onsubmit="return confirmCancel()">
                        <div class="confirmation">
                            <label>
                                <input type="checkbox" name="confirm" value="yes" required>
                                <span>I understand and want to cancel this registration</span>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-danger">Cancel Registration</button>
                        <a href="dashboard.php" class="btn btn-secondary">Keep Registration</a>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function confirmCancel() {
            return confirm('Are you absolutely sure you want to cancel this registration? This action cannot be undone.');
        }
    </script>
</body>
</html>