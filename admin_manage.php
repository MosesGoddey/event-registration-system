<?php
// admin_manage.php - Admin: Manage All Event Registrations
require_once 'config.php';

// Check if user is admin
requireAdmin();

$message = '';
$conn = getDBConnection();

// Handle admin actions (cancel registration, mark as attended, etc.)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $reg_id = (int)$_POST['reg_id'];
    
    if ($action == 'cancel') {
        $stmt = $conn->prepare("UPDATE registrations SET attendance_status = 'cancelled', payment_status = 'refunded' WHERE registration_id = ?");
        $stmt->bind_param("i", $reg_id);
        if ($stmt->execute()) {
            $message = "Registration cancelled successfully!";
        }
        $stmt->close();
    } elseif ($action == 'mark_attended') {
        $stmt = $conn->prepare("UPDATE registrations SET attendance_status = 'attended' WHERE registration_id = ?");
        $stmt->bind_param("i", $reg_id);
        if ($stmt->execute()) {
            $message = "Marked as attended!";
        }
        $stmt->close();
    } elseif ($action == 'mark_absent') {
        $stmt = $conn->prepare("UPDATE registrations SET attendance_status = 'absent' WHERE registration_id = ?");
        $stmt->bind_param("i", $reg_id);
        if ($stmt->execute()) {
            $message = "Marked as absent!";
        }
        $stmt->close();
    } elseif ($action == 'delete') {
        // Complete deletion (use with caution)
        $stmt = $conn->prepare("DELETE FROM registrations WHERE registration_id = ?");
        $stmt->bind_param("i", $reg_id);
        if ($stmt->execute()) {
            $message = "Registration deleted permanently!";
        }
        $stmt->close();
    }
}

// Get filter parameters
$event_filter = isset($_GET['event']) ? (int)$_GET['event'] : 0;
$status_filter = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';

// Build query
$query = "SELECT r.*, e.event_name, e.event_date, e.start_time,
          u.first_name, u.last_name, u.email, u.phone,
          p.payment_method, p.transaction_id
          FROM registrations r
          INNER JOIN events e ON r.event_id = e.event_id
          INNER JOIN users u ON r.user_id = u.user_id
          LEFT JOIN payments p ON r.registration_id = p.registration_id
          WHERE 1=1";

if ($event_filter > 0) {
    $query .= " AND r.event_id = $event_filter";
}

if (!empty($status_filter)) {
    $query .= " AND r.attendance_status = '$status_filter'";
}

$query .= " ORDER BY e.event_date DESC, r.registration_date DESC";

$registrations = $conn->query($query);

// Get all events for filter
$events = $conn->query("SELECT event_id, event_name FROM events ORDER BY event_date DESC");

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Registrations</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .header { background: #343a40; color: white; padding: 20px; text-align: center; }
        .nav { background: #23272b; padding: 10px 20px; }
.nav a { 
    color: white; 
    text-decoration: none; 
    margin-right: 15px; 
    padding: 8px 15px; 
    border-radius: 4px;
    transition: background 0.3s ease;
    display: inline-block;
}
.nav a:hover { 
    background: #007bff; 
    transform: translateY(-2px);
}
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        .filter-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .filter-section form { display: flex; gap: 10px; flex-wrap: wrap; align-items: end; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .filter-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-filter { padding: 8px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .btn-filter:hover { background: #0056b3; }
        .message { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .registrations-table { background: white; padding: 20px; border-radius: 8px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #343a40; color: white; padding: 12px; text-align: left; font-size: 13px; white-space: nowrap; }
        table td { padding: 10px 12px; border-bottom: 1px solid #dee2e6; font-size: 13px; }
        table tr:hover { background: #f8f9fa; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; display: inline-block; }
        .status-registered { background: #cce5ff; color: #004085; }
        .status-attended { background: #d4edda; color: #155724; }
        .status-absent { background: #fff3cd; color: #856404; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-refunded { background: #d1ecf1; color: #0c5460; }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
        .btn-action { padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; font-size: 11px; color: white; }
        .btn-attended { background: #28a745; }
        .btn-attended:hover { background: #218838; }
        .btn-absent { background: #ffc107; color: #333; }
        .btn-absent:hover { background: #e0a800; }
        .btn-cancel { background: #fd7e14; }
        .btn-cancel:hover { background: #e56b0c; }
        .btn-delete { background: #dc3545; }
        .btn-delete:hover { background: #c82333; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-box { background: white; padding: 15px; border-radius: 8px; text-align: center; transition: transform 0.3s ease, box-shadow 0.3s ease; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-box:hover { transform: translateY(-8px); box-shadow: 0 6px 15px rgba(0,0,0,0.2); animation: bounce 0.6s ease; }
        @keyframes bounce {
            0%, 100% { transform: translateY(-8px); }
            25% { transform: translateY(-12px); }
            50% { transform: translateY(-8px); }
            75% { transform: translateY(-10px); }
        }
        .stat-box h4 { color: #666; font-size: 12px; margin-bottom: 5px; }
        .stat-box .value { font-size: 24px; font-weight: bold; color: #007bff; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Admin Panel - Registration Management</h1>
        <p>Manage all event registrations and attendees | Logged in as: <?php echo htmlspecialchars($_SESSION['user_name']); ?> (Admin)</p>
    </div>
    
    <div class="nav">
        <a href="admin_reports.php">📊 Reports Dashboard</a>
        <a href="admin_manage.php">⚙️ Manage Registrations</a>
        <a href="events.php">📅 View Events</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php
        // Calculate quick stats
        $total = $registrations->num_rows;
        $registered = $attended = $absent = $cancelled = 0;
        $temp_data = [];
        while ($row = $registrations->fetch_assoc()) {
            $temp_data[] = $row;
            switch($row['attendance_status']) {
                case 'registered': $registered++; break;
                case 'attended': $attended++; break;
                case 'absent': $absent++; break;
                case 'cancelled': $cancelled++; break;
            }
        }
        ?>
        
        <div class="stats">
            <div class="stat-box">
                <h4>Total Registrations</h4>
                <div class="value"><?php echo $total; ?></div>
            </div>
            <div class="stat-box">
                <h4>Registered</h4>
                <div class="value" style="color: #007bff;"><?php echo $registered; ?></div>
            </div>
            <div class="stat-box">
                <h4>Attended</h4>
                <div class="value" style="color: #28a745;"><?php echo $attended; ?></div>
            </div>
            <div class="stat-box">
                <h4>Absent</h4>
                <div class="value" style="color: #ffc107;"><?php echo $absent; ?></div>
            </div>
            <div class="stat-box">
                <h4>Cancelled</h4>
                <div class="value" style="color: #dc3545;"><?php echo $cancelled; ?></div>
            </div>
        </div>
        
        <div class="filter-section">
            <form method="GET" action="">
                <div class="filter-group">
                    <label>Filter by Event:</label>
                    <select name="event">
                        <option value="0">All Events</option>
                        <?php while ($evt = $events->fetch_assoc()): ?>
                            <option value="<?php echo $evt['event_id']; ?>" <?php echo $event_filter == $evt['event_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($evt['event_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Filter by Status:</label>
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="registered" <?php echo $status_filter == 'registered' ? 'selected' : ''; ?>>Registered</option>
                        <option value="attended" <?php echo $status_filter == 'attended' ? 'selected' : ''; ?>>Attended</option>
                        <option value="absent" <?php echo $status_filter == 'absent' ? 'selected' : ''; ?>>Absent</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="btn-filter">Apply Filter</button>
            </form>
        </div>
        
        <div class="registrations-table">
            <h2 style="margin-bottom: 15px;">All Registrations</h2>
            
            <?php if (count($temp_data) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Attendee Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Transaction ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($temp_data as $reg): ?>
                            <tr>
                                <td><?php echo $reg['registration_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($reg['email']); ?></td>
                                <td><?php echo htmlspecialchars($reg['phone']); ?></td>
                                <td><?php echo htmlspecialchars($reg['event_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($reg['event_date'])); ?></td>
                                <td>₦<?php echo number_format($reg['amount_paid'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $reg['payment_status']; ?>">
                                        <?php echo ucfirst($reg['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $reg['attendance_status']; ?>">
                                        <?php echo ucfirst($reg['attendance_status']); ?>
                                    </span>
                                </td>
                                <td><small><?php echo htmlspecialchars($reg['transaction_id']); ?></small></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($reg['attendance_status'] != 'attended'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="reg_id" value="<?php echo $reg['registration_id']; ?>">
                                                <input type="hidden" name="action" value="mark_attended">
                                                <button type="submit" class="btn-action btn-attended" onclick="return confirm('Mark as attended?')">✓ Attended</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($reg['attendance_status'] == 'registered'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="reg_id" value="<?php echo $reg['registration_id']; ?>">
                                                <input type="hidden" name="action" value="mark_absent">
                                                <button type="submit" class="btn-action btn-absent" onclick="return confirm('Mark as absent?')">✗ Absent</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($reg['attendance_status'] != 'cancelled'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="reg_id" value="<?php echo $reg['registration_id']; ?>">
                                                <input type="hidden" name="action" value="cancel">
                                                <button type="submit" class="btn-action btn-cancel" onclick="return confirm('Cancel this registration?')">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="reg_id" value="<?php echo $reg['registration_id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn-action btn-delete" onclick="return confirm('PERMANENTLY DELETE? This cannot be undone!')">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #666;">No registrations found.</p>
            <?php endif; ?>
        </div>
    </div>
    
</body>
</html>