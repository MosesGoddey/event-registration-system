<?php
// dashboard.php - User Dashboard
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

// Get user's registrations with event details (Complex JOIN query)
$registrationsQuery = "SELECT r.*, e.event_name, e.event_date, e.start_time, e.venue, 
                       e.registration_fee, ec.category_name,
                       p.payment_method, p.transaction_id, p.payment_date
                       FROM registrations r
                       INNER JOIN events e ON r.event_id = e.event_id
                       LEFT JOIN event_categories ec ON e.category_id = ec.category_id
                       LEFT JOIN payments p ON r.registration_id = p.registration_id
                       WHERE r.user_id = ?
                       ORDER BY e.event_date DESC";

$stmt = $conn->prepare($registrationsQuery);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$registrations = $stmt->get_result();
$stmt->close();

// Get statistics using aggregate functions
$statsQuery = "SELECT 
               COUNT(*) as total_registrations,
               SUM(CASE WHEN e.event_date >= CURDATE() THEN 1 ELSE 0 END) as upcoming_events,
               SUM(CASE WHEN e.event_date < CURDATE() THEN 1 ELSE 0 END) as past_events,
               SUM(r.amount_paid) as total_spent
               FROM registrations r
               INNER JOIN events e ON r.event_id = e.event_id
               WHERE r.user_id = ?";

$statsStmt = $conn->prepare($statsQuery);
$statsStmt->bind_param("i", $_SESSION['user_id']);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .nav { background: #0056b3; padding: 10px 20px; }
        .nav a { color: white; text-decoration: none; margin-right: 15px; padding: 5px 10px; }
        .nav a:hover { background: #004494; border-radius: 4px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .welcome { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .welcome h2 { color: #333; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 6px 15px rgba(0,0,0,0.2); animation: bounce 0.6s ease; }
        @keyframes bounce {
            0%, 100% { transform: translateY(-8px); }
            25% { transform: translateY(-12px); }
            50% { transform: translateY(-8px); }
            75% { transform: translateY(-10px); }
        }
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 10px; }
        .stat-card .stat-value { font-size: 36px; font-weight: bold; color: #007bff; }
        .section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .section h2 { color: #333; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #f8f9fa; padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6; }
        table td { padding: 12px; border-bottom: 1px solid #dee2e6; }
        table tr:hover { background: #f8f9fa; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-registered { background: #cce5ff; color: #004085; }
        .status-attended { background: #d4edda; color: #155724; }
        .btn-feedback { padding: 6px 12px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; }
        .btn-feedback:hover { background: #0056b3; }
        .btn-cancel { padding: 6px 12px; background: #dc3545; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; }
        .btn-cancel:hover { background: #c82333; }
        .no-data { text-align: center; padding: 40px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h1>My Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
    </div>
    
    <div class="nav">
        <a href="events.php">Browse Events</a>
        <a href="dashboard.php">My Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Registrations</h3>
                <div class="stat-value"><?php echo $stats['total_registrations']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Upcoming Events</h3>
                <div class="stat-value"><?php echo $stats['upcoming_events']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Past Events</h3>
                <div class="stat-value"><?php echo $stats['past_events']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Spent</h3>
                <div class="stat-value">₦<?php echo number_format($stats['total_spent'], 2); ?></div>
            </div>
        </div>
        
        <div class="section">
            <h2>My Event Registrations</h2>
            
            <?php if ($registrations->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Category</th>
                            <th>Date & Time</th>
                            <th>Venue</th>
                            <th>Amount Paid</th>
                            <th>Payment Status</th>
                            <th>Transaction ID</th>
                            <th>Attendance</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($reg = $registrations->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($reg['event_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($reg['category_name']); ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($reg['event_date'])); ?><br>
                                    <small><?php echo date('h:i A', strtotime($reg['start_time'])); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($reg['venue']); ?></td>
                                <td>₦<?php echo number_format($reg['amount_paid'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $reg['payment_status']; ?>">
                                        <?php echo ucfirst($reg['payment_status']); ?>
                                    </span>
                                </td>
                                <td><small><?php echo htmlspecialchars($reg['transaction_id']); ?></small></td>
                                <td>
                                    <span class="status-badge status-<?php echo $reg['attendance_status']; ?>">
                                        <?php echo ucfirst($reg['attendance_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (strtotime($reg['event_date']) < time() && $reg['attendance_status'] == 'attended'): ?>
                                        <a href="feedback.php?reg_id=<?php echo $reg['registration_id']; ?>" class="btn-feedback">Feedback</a>
                                    <?php elseif (strtotime($reg['event_date']) > time() && $reg['attendance_status'] == 'registered'): ?>
                                        <a href="cancel_registration.php?reg_id=<?php echo $reg['registration_id']; ?>" class="btn-cancel">Cancel</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <h3>No registrations yet</h3>
                    <p>Start exploring and register for events!</p>
                    <a href="events.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;">Browse Events</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>