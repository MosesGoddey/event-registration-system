<?php
// admin_reports.php - Admin Dashboard with Reports
// This demonstrates complex SQL queries with GROUP BY, HAVING, aggregate functions, subqueries

require_once 'config.php';

// Check if user is admin
requireAdmin();


$conn = getDBConnection();

// Report 1: Event Registration Statistics (GROUP BY with COUNT)
$eventStatsQuery = "SELECT e.event_id, e.event_name, e.event_date, ec.category_name,
                    COUNT(r.registration_id) as total_registrations,
                    SUM(CASE WHEN r.payment_status = 'paid' THEN 1 ELSE 0 END) as paid_registrations,
                    SUM(CASE WHEN r.attendance_status = 'attended' THEN 1 ELSE 0 END) as attended_count,
                    SUM(r.amount_paid) as total_revenue,
                    AVG(f.rating) as avg_rating,
                    e.max_attendees,
                    (COUNT(r.registration_id) / e.max_attendees * 100) as capacity_percentage
                    FROM events e
                    LEFT JOIN event_categories ec ON e.category_id = ec.category_id
                    LEFT JOIN registrations r ON e.event_id = r.event_id
                    LEFT JOIN feedback f ON r.registration_id = f.registration_id
                    GROUP BY e.event_id
                    ORDER BY e.event_date DESC";

$eventStats = $conn->query($eventStatsQuery);

// Report 2: Revenue by Category (GROUP BY with SUM)
$categoryRevenueQuery = "SELECT ec.category_name,
                          COUNT(DISTINCT e.event_id) as total_events,
                          COUNT(r.registration_id) as total_registrations,
                          SUM(r.amount_paid) as total_revenue,
                          AVG(r.amount_paid) as avg_ticket_price
                          FROM event_categories ec
                          LEFT JOIN events e ON ec.category_id = e.category_id
                          LEFT JOIN registrations r ON e.event_id = r.event_id
                          WHERE r.payment_status = 'paid'
                          GROUP BY ec.category_id
                          ORDER BY total_revenue DESC";

$categoryRevenue = $conn->query($categoryRevenueQuery);

// Report 3: Top Events by Revenue (Subquery example)
$topEventsQuery = "SELECT e.event_name, e.event_date,
                   (SELECT COUNT(*) FROM registrations WHERE event_id = e.event_id) as registrations,
                   (SELECT SUM(amount_paid) FROM registrations WHERE event_id = e.event_id AND payment_status = 'paid') as revenue
                   FROM events e
                   WHERE e.event_id IN (
                       SELECT event_id FROM registrations 
                       GROUP BY event_id 
                       HAVING SUM(amount_paid) > 0
                   )
                   ORDER BY revenue DESC
                   LIMIT 5";

$topEvents = $conn->query($topEventsQuery);

// Report 4: User Engagement Statistics
$userEngagementQuery = "SELECT u.user_id, u.first_name, u.last_name, u.email,
                        COUNT(r.registration_id) as events_registered,
                        SUM(r.amount_paid) as total_spent,
                        SUM(CASE WHEN r.attendance_status = 'attended' THEN 1 ELSE 0 END) as events_attended,
                        (SUM(CASE WHEN r.attendance_status = 'attended' THEN 1 ELSE 0 END) / COUNT(r.registration_id) * 100) as attendance_rate
                        FROM users u
                        LEFT JOIN registrations r ON u.user_id = r.user_id
                        GROUP BY u.user_id
                        HAVING events_registered > 0
                        ORDER BY events_registered DESC
                        LIMIT 10";

$userEngagement = $conn->query($userEngagementQuery);

// Report 5: Payment Method Analysis
$paymentAnalysisQuery = "SELECT p.payment_method,
                         COUNT(*) as transaction_count,
                         SUM(p.amount) as total_amount,
                         AVG(p.amount) as avg_amount,
                         MIN(p.amount) as min_amount,
                         MAX(p.amount) as max_amount
                         FROM payments p
                         GROUP BY p.payment_method
                         ORDER BY total_amount DESC";

$paymentAnalysis = $conn->query($paymentAnalysisQuery);

// Report 6: Monthly Revenue Trend
$monthlyRevenueQuery = "SELECT DATE_FORMAT(p.payment_date, '%Y-%m') as month,
                        COUNT(DISTINCT r.event_id) as events_count,
                        COUNT(*) as total_registrations,
                        SUM(p.amount) as monthly_revenue
                        FROM payments p
                        INNER JOIN registrations r ON p.registration_id = r.registration_id
                        GROUP BY month
                        ORDER BY month DESC
                        LIMIT 12";

$monthlyRevenue = $conn->query($monthlyRevenueQuery);

// Overall Statistics
$overallStats = $conn->query("SELECT 
    (SELECT COUNT(*) FROM events) as total_events,
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM registrations) as total_registrations,
    (SELECT SUM(amount) FROM payments) as total_revenue,
    (SELECT AVG(rating) FROM feedback) as overall_rating
")->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - Event System</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 6px 15px rgba(0,0,0,0.2); animation: bounce 0.6s ease; }
        @keyframes bounce {
            0%, 100% { transform: translateY(-8px); }
            25% { transform: translateY(-12px); }
            50% { transform: translateY(-8px); }
            75% { transform: translateY(-10px); }
        }
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 10px; }
        .stat-value { font-size: 32px; font-weight: bold; color: #007bff; }
        .report-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .report-section h2 { color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #007bff; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th { background: #f8f9fa; padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6; font-size: 14px; }
        table td { padding: 10px 12px; border-bottom: 1px solid #dee2e6; font-size: 14px; }
        table tr:hover { background: #f8f9fa; }
        .progress-bar { background: #e9ecef; height: 20px; border-radius: 10px; overflow: hidden; margin-top: 5px; }
        .progress-fill { background: linear-gradient(90deg, #007bff, #0056b3); height: 100%; transition: width 0.3s; }
        .rating-stars { color: #ffc107; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Admin Dashboard - Event Management Reports</h1>
        <p>Comprehensive Analytics and Statistics | Logged in as: <?php echo htmlspecialchars($_SESSION['user_name']); ?> (Admin)</p>
    </div>
    
    <div class="nav">
        <a href="admin_reports.php">📊 Reports Dashboard</a>
        <a href="admin_manage.php">⚙️ Manage Registrations</a>
        <a href="events.php">📅 View Events</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
    
    <div class="container">
        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Events</h3>
                <div class="stat-value"><?php echo $overallStats['total_events']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Users</h3>
                <div class="stat-value"><?php echo $overallStats['total_users']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Registrations</h3>
                <div class="stat-value"><?php echo $overallStats['total_registrations']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="stat-value">₦<?php echo number_format($overallStats['total_revenue'], 2); ?></div>
            </div>
            <div class="stat-card">
                <h3>Average Rating</h3>
                <div class="stat-value"><?php echo number_format($overallStats['overall_rating'], 1); ?> ★</div>
            </div>
        </div>
        
        <!-- Report 1: Event Statistics -->
        <div class="report-section">
            <h2>Event Registration & Performance Statistics</h2>
            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Registrations</th>
                        <th>Paid</th>
                        <th>Attended</th>
                        <th>Revenue</th>
                        <th>Avg Rating</th>
                        <th>Capacity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($event = $eventStats->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($event['event_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($event['category_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($event['event_date'])); ?></td>
                            <td><?php echo $event['total_registrations']; ?></td>
                            <td><span class="badge badge-success"><?php echo $event['paid_registrations']; ?></span></td>
                            <td><?php echo $event['attended_count']; ?></td>
                            <td>₦<?php echo number_format($event['total_revenue'], 2); ?></td>
                            <td class="rating-stars">
                                <?php echo $event['avg_rating'] ? number_format($event['avg_rating'], 1) . ' ★' : 'N/A'; ?>
                            </td>
                            <td>
                                <div><?php echo number_format($event['capacity_percentage'], 1); ?>%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo min($event['capacity_percentage'], 100); ?>%"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Report 2: Category Revenue -->
        <div class="report-section">
            <h2>Revenue by Event Category</h2>
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Events</th>
                        <th>Registrations</th>
                        <th>Total Revenue</th>
                        <th>Avg Ticket Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cat = $categoryRevenue->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                            <td><?php echo $cat['total_events']; ?></td>
                            <td><?php echo $cat['total_registrations']; ?></td>
                            <td>₦<?php echo number_format($cat['total_revenue'], 2); ?></td>
                            <td>₦<?php echo number_format($cat['avg_ticket_price'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Report 3: Top Revenue Events -->
        <div class="report-section">
            <h2>Top 5 Events by Revenue</h2>
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Event Name</th>
                        <th>Date</th>
                        <th>Registrations</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    while ($topEvent = $topEvents->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><strong>#<?php echo $rank++; ?></strong></td>
                            <td><?php echo htmlspecialchars($topEvent['event_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($topEvent['event_date'])); ?></td>
                            <td><?php echo $topEvent['registrations']; ?></td>
                            <td><strong>₦<?php echo number_format($topEvent['revenue'], 2); ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Report 4: User Engagement -->
        <div class="report-section">
            <h2>Top 10 Most Active Users</h2>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Events Registered</th>
                        <th>Events Attended</th>
                        <th>Attendance Rate</th>
                        <th>Total Spent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $userEngagement->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="badge badge-info"><?php echo $user['events_registered']; ?></span></td>
                            <td><?php echo $user['events_attended']; ?></td>
                            <td><?php echo number_format($user['attendance_rate'], 1); ?>%</td>
                            <td>₦<?php echo number_format($user['total_spent'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Report 5: Payment Methods -->
        <div class="report-section">
            <h2>Payment Method Analysis</h2>
            <table>
                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th>Transactions</th>
                        <th>Total Amount</th>
                        <th>Average Amount</th>
                        <th>Min Amount</th>
                        <th>Max Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($payment = $paymentAnalysis->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></strong></td>
                            <td><?php echo $payment['transaction_count']; ?></td>
                            <td>₦<?php echo number_format($payment['total_amount'], 2); ?></td>
                            <td>₦<?php echo number_format($payment['avg_amount'], 2); ?></td>
                            <td>₦<?php echo number_format($payment['min_amount'], 2); ?></td>
                            <td>₦<?php echo number_format($payment['max_amount'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Report 6: Monthly Revenue Trend -->
        <div class="report-section">
            <h2>Monthly Revenue Trend (Last 12 Months)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Events</th>
                        <th>Registrations</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($month = $monthlyRevenue->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></strong></td>
                            <td><?php echo $month['events_count']; ?></td>
                            <td><?php echo $month['total_registrations']; ?></td>
                            <td>₦<?php echo number_format($month['monthly_revenue'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

<?php closeDBConnection($conn); ?>