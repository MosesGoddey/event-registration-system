<?php
// events.php - Display All Events
require_once 'config.php';

$conn = getDBConnection();

// Get filter parameters
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Build query with JOIN to get category names
$query = "SELECT e.*, ec.category_name,
          (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.event_id) as registered_count
          FROM events e
          LEFT JOIN event_categories ec ON e.category_id = ec.category_id
          WHERE e.status = 'upcoming'";

if ($category_filter > 0) {
    $query .= " AND e.category_id = $category_filter";
}

if (!empty($search)) {
    $query .= " AND (e.event_name LIKE '%$search%' OR e.description LIKE '%$search%')";
}

$query .= " ORDER BY e.event_date ASC";

$events = $conn->query($query);

// Get all categories for filter
$categories = $conn->query("SELECT * FROM event_categories ORDER BY category_name");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Events</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .header h1 { margin-bottom: 10px; }
        .nav { background: #0056b3; padding: 10px 20px; }
        .nav a { color: white; text-decoration: none; margin-right: 15px; padding: 5px 10px; }
        .nav a:hover { background: #004494; border-radius: 4px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .filter-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .filter-section form { display: flex; gap: 10px; flex-wrap: wrap; align-items: end; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .filter-group input, .filter-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-filter { padding: 8px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .btn-filter:hover { background: #0056b3; }
        .events-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .event-card { background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .event-card:hover { transform: translateY(-10px); box-shadow: 0 8px 20px rgba(0,0,0,0.2); animation: bounce 0.6s ease; }
        @keyframes bounce {
            0%, 100% { transform: translateY(-10px); }
            25% { transform: translateY(-15px); }
            50% { transform: translateY(-10px); }
            75% { transform: translateY(-12px); }
        }
        .event-card h3 { color: #333; margin-bottom: 10px; }
        .event-category { display: inline-block; background: #007bff; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; margin-bottom: 10px; }
        .event-info { margin: 10px 0; color: #666; font-size: 14px; }
        .event-info strong { color: #333; }
        .event-capacity { margin: 10px 0; }
        .capacity-bar { background: #e0e0e0; height: 20px; border-radius: 10px; overflow: hidden; }
        .capacity-fill { background: #28a745; height: 100%; transition: width 0.3s; }
        .btn-register { display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px; }
        .btn-register:hover { background: #218838; }
        .btn-register.full { background: #dc3545; cursor: not-allowed; }
        .no-events { text-align: center; padding: 40px; background: white; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Event Registration System</h1>
        <p>Discover and register for amazing events</p>
    </div>
    
    <div class="nav">
    <a href="events.php">Browse Events</a>
    <?php if (isLoggedIn()): ?>
        <?php if (isAdmin()): ?>
            <a href="admin_reports.php">Admin Dashboard</a>
        <?php else: ?>
            <a href="dashboard.php">My Dashboard</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
    <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    <?php endif; ?>
</div>
    
    <div class="container">
        <div class="filter-section">
            <form method="GET" action="">
                <div class="filter-group">
                    <label>Search Events:</label>
                    <input type="text" name="search" placeholder="Event name or description..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-group">
                    <label>Category:</label>
                    <select name="category">
                        <option value="0">All Categories</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn-filter">Filter</button>
            </form>
        </div>
        
        <div class="events-grid">
            <?php if ($events->num_rows > 0): ?>
                <?php while ($event = $events->fetch_assoc()): ?>
                    <?php
                    $capacity_percent = ($event['registered_count'] / $event['max_attendees']) * 100;
                    $is_full = $event['registered_count'] >= $event['max_attendees'];
                    ?>
                    <div class="event-card">
                        <span class="event-category"><?php echo htmlspecialchars($event['category_name']); ?></span>
                        <h3><?php echo htmlspecialchars($event['event_name']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($event['description'], 0, 100)) . '...'; ?></p>
                        
                        <div class="event-info">
                            <strong>Date:</strong> <?php echo date('F d, Y', strtotime($event['event_date'])); ?><br>
                            <strong>Time:</strong> <?php echo date('h:i A', strtotime($event['start_time'])) . ' - ' . date('h:i A', strtotime($event['end_time'])); ?><br>
                            <strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?><br>
                            <strong>Fee:</strong> ₦<?php echo number_format($event['registration_fee'], 2); ?>
                        </div>
                        
                        <div class="event-capacity">
                            <strong>Capacity:</strong> <?php echo $event['registered_count']; ?> / <?php echo $event['max_attendees']; ?>
                            <div class="capacity-bar">
                                <div class="capacity-fill" style="width: <?php echo $capacity_percent; ?>%"></div>
                            </div>
                        </div>
                        
                        <?php if ($is_full): ?>
                            <span class="btn-register full">Event Full</span>
                        <?php else: ?>
                            <a href="register_event.php?event_id=<?php echo $event['event_id']; ?>" class="btn-register">Register Now</a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-events">
                    <h2>No events found</h2>
                    <p>Try adjusting your search or filter criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php closeDBConnection($conn); ?>