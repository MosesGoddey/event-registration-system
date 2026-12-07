<?php
// register_event.php - Register for an Event
require_once 'config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

if ($event_id == 0) {
    header("Location: events.php");
    exit();
}

$conn = getDBConnection();

// Get event details with organizer info (JOIN example)
$eventQuery = "SELECT e.*, ec.category_name,
               GROUP_CONCAT(CONCAT(o.organizer_name, ' (', eo.role, ')') SEPARATOR ', ') as organizers
               FROM events e
               LEFT JOIN event_categories ec ON e.category_id = ec.category_id
               LEFT JOIN event_organizers eo ON e.event_id = eo.event_id
               LEFT JOIN organizers o ON eo.organizer_id = o.organizer_id
               WHERE e.event_id = ?
               GROUP BY e.event_id";

$stmt = $conn->prepare($eventQuery);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: events.php");
    exit();
}

$event = $result->fetch_assoc();
$stmt->close();

// Check current registrations count
$countStmt = $conn->prepare("SELECT COUNT(*) as count FROM registrations WHERE event_id = ?");
$countStmt->bind_param("i", $event_id);
$countStmt->execute();
$countResult = $countStmt->get_result();
$currentCount = $countResult->fetch_assoc()['count'];
$countStmt->close();

$is_full = $currentCount >= $event['max_attendees'];

// Check if user already registered
$checkStmt = $conn->prepare("SELECT registration_id FROM registrations WHERE user_id = ? AND event_id = ?");
$checkStmt->bind_param("ii", $_SESSION['user_id'], $event_id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();
$already_registered = $checkResult->num_rows > 0;
$checkStmt->close();

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$is_full && !$already_registered) {
    $payment_method = sanitizeInput($_POST['payment_method']);
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Insert registration
        $regStmt = $conn->prepare("INSERT INTO registrations (user_id, event_id, amount_paid, payment_status) VALUES (?, ?, ?, 'pending')");
        $regStmt->bind_param("iid", $_SESSION['user_id'], $event_id, $event['registration_fee']);
        $regStmt->execute();
        $registration_id = $conn->insert_id;
        $regStmt->close();
        
        // Insert payment record
        $transaction_id = 'TXN' . time() . rand(1000, 9999);
        $payStmt = $conn->prepare("INSERT INTO payments (registration_id, payment_method, transaction_id, amount) VALUES (?, ?, ?, ?)");
        $payStmt->bind_param("issd", $registration_id, $payment_method, $transaction_id, $event['registration_fee']);
        $payStmt->execute();
        $payStmt->close();
        
        // Update registration payment status
        $updateStmt = $conn->prepare("UPDATE registrations SET payment_status = 'paid' WHERE registration_id = ?");
        $updateStmt->bind_param("i", $registration_id);
        $updateStmt->execute();
        $updateStmt->close();
        
        // Commit transaction
        $conn->commit();
        
        $success = "Registration successful! Transaction ID: $transaction_id";
        $already_registered = true;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Registration failed: " . $e->getMessage();
    }
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register for Event</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .nav { background: #0056b3; padding: 10px 20px; }
        .nav a { color: white; text-decoration: none; margin-right: 15px; }
        .container { max-width: 800px; margin: 20px auto; padding: 0 20px; }
        .event-details { background: white; padding: 30px; border-radius: 8px; margin-bottom: 20px; }
        .event-details h2 { color: #333; margin-bottom: 20px; }
        .detail-row { margin: 10px 0; padding: 10px 0; border-bottom: 1px solid #eee; }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { font-weight: bold; color: #555; display: inline-block; width: 150px; }
        .category-badge { background: #007bff; color: white; padding: 5px 10px; border-radius: 4px; font-size: 14px; }
        .registration-form { background: white; padding: 30px; border-radius: 8px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .price-info { background: #e7f3ff; padding: 15px; border-radius: 4px; margin: 20px 0; }
        .price-info h3 { color: #007bff; margin-bottom: 10px; }
        .btn { padding: 12px 30px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #218838; }
        .btn:disabled { background: #6c757d; cursor: not-allowed; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Event Registration</h1>
    </div>
    
    <div class="nav">
        <a href="events.php">← Back to Events</a>
        <a href="dashboard.php">My Dashboard</a>
    </div>
    
    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="event-details">
            <h2><?php echo htmlspecialchars($event['event_name']); ?></h2>
            <span class="category-badge"><?php echo htmlspecialchars($event['category_name']); ?></span>
            
            <div class="detail-row">
                <span class="detail-label">Description:</span>
                <?php echo htmlspecialchars($event['description']); ?>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Date:</span>
                <?php echo date('l, F d, Y', strtotime($event['event_date'])); ?>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Time:</span>
                <?php echo date('h:i A', strtotime($event['start_time'])) . ' - ' . date('h:i A', strtotime($event['end_time'])); ?>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Venue:</span>
                <?php echo htmlspecialchars($event['venue']); ?>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Organizers:</span>
                <?php echo htmlspecialchars($event['organizers']); ?>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Capacity:</span>
                <?php echo $currentCount; ?> / <?php echo $event['max_attendees']; ?> registered
            </div>
        </div>
        
        <?php if ($already_registered): ?>
            <div class="alert-warning">
                <strong>Already Registered!</strong> You have already registered for this event.
            </div>
        <?php elseif ($is_full): ?>
            <div class="error">
                <strong>Event Full!</strong> This event has reached maximum capacity.
            </div>
        <?php else: ?>
            <div class="registration-form">
                <h2>Complete Registration</h2>
                
                <div class="price-info">
                    <h3>Registration Fee</h3>
                    <p style="font-size: 24px; font-weight: bold; color: #333;">
                        ₦<?php echo number_format($event['registration_fee'], 2); ?>
                    </p>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Payment Method:</label>
                        <select name="payment_method" required>
                            <option value="">Select payment method</option>
                            <option value="card">Credit/Debit Card</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="online">Online Payment</option>
                            <option value="cash">Cash</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Complete Registration</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>