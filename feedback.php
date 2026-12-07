<?php
// feedback.php - Submit Event Feedback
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

// Verify registration belongs to user and get event details
$verifyQuery = "SELECT r.*, e.event_name, e.event_date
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

// Check if feedback already exists
$checkStmt = $conn->prepare("SELECT feedback_id FROM feedback WHERE registration_id = ?");
$checkStmt->bind_param("i", $reg_id);
$checkStmt->execute();
$feedbackExists = $checkStmt->get_result()->num_rows > 0;
$checkStmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$feedbackExists) {
    $rating = (int)$_POST['rating'];
    $comments = sanitizeInput($_POST['comments']);
    
    if ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating (1-5 stars)";
    } else {
        $insertStmt = $conn->prepare("INSERT INTO feedback (registration_id, rating, comments) VALUES (?, ?, ?)");
        $insertStmt->bind_param("iis", $reg_id, $rating, $comments);
        
        if ($insertStmt->execute()) {
            $success = "Thank you for your feedback!";
            $feedbackExists = true;
        } else {
            $error = "Failed to submit feedback: " . $conn->error;
        }
        $insertStmt->close();
    }
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Feedback</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .nav { background: #0056b3; padding: 10px 20px; }
        .nav a { color: white; text-decoration: none; margin-right: 15px; }
        .container { max-width: 600px; margin: 20px auto; padding: 0 20px; }
        .feedback-form { background: white; padding: 30px; border-radius: 8px; }
        .event-info { background: #e7f3ff; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .event-info h3 { color: #007bff; margin-bottom: 5px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 10px; font-weight: bold; color: #333; }
        .rating-group { display: flex; gap: 10px; }
        .star { font-size: 40px; cursor: pointer; color: #ddd; transition: color 0.2s; }
        .star:hover, .star.active { color: #ffc107; }
        textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-height: 120px; font-family: Arial, sans-serif; }
        .btn { padding: 12px 30px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #218838; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Event Feedback</h1>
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
        <?php endif; ?>
        
        <div class="feedback-form">
            <div class="event-info">
                <h3><?php echo htmlspecialchars($registration['event_name']); ?></h3>
                <p>Date: <?php echo date('F d, Y', strtotime($registration['event_date'])); ?></p>
            </div>
            
            <?php if ($feedbackExists): ?>
                <div class="alert-info">
                    You have already submitted feedback for this event. Thank you!
                </div>
            <?php else: ?>
                <form method="POST" action="" id="feedbackForm">
                    <div class="form-group">
                        <label>How would you rate this event?</label>
                        <div class="rating-group">
                            <span class="star" data-rating="1">★</span>
                            <span class="star" data-rating="2">★</span>
                            <span class="star" data-rating="3">★</span>
                            <span class="star" data-rating="4">★</span>
                            <span class="star" data-rating="5">★</span>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Comments (Optional):</label>
                        <textarea name="comments" placeholder="Share your experience..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn">Submit Feedback</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                ratingInput.value = rating;
                
                stars.forEach(s => {
                    if (s.getAttribute('data-rating') <= rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
            
            star.addEventListener('mouseenter', function() {
                const rating = this.getAttribute('data-rating');
                stars.forEach(s => {
                    if (s.getAttribute('data-rating') <= rating) {
                        s.style.color = '#ffc107';
                    } else {
                        s.style.color = '#ddd';
                    }
                });
            });
        });
        
        document.querySelector('.rating-group').addEventListener('mouseleave', function() {
            const currentRating = ratingInput.value;
            stars.forEach(s => {
                if (currentRating && s.getAttribute('data-rating') <= currentRating) {
                    s.style.color = '#ffc107';
                } else {
                    s.style.color = '#ddd';
                }
            });
        });
    </script>
</body>
</html>