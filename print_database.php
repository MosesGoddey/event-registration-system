<?php
require_once 'config.php';

// Check if user is admin (optional)
// requireAdmin();

$conn = getDBConnection();

// Get all tables
$tables = [
    'users' => 'User Accounts',
    'event_categories' => 'Event Categories',
    'events' => 'Events',
    'registrations' => 'Event Registrations',
    'organizers' => 'Event Organizers',
    'event_organizers' => 'Event-Organizer Links',
    'payments' => 'Payment Transactions',
    'feedback' => 'User Feedback'
];

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Database Report - Event Registration System</title>
    <style>
        @media print {
            .no-print { display: none; }
            body { font-size: 12px; }
        }
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px;
            background: white;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #007bff;
        }
        .header h1 { 
            color: #007bff; 
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
            font-size: 14px;
        }
        .print-btn {
            background: #28a745;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin: 20px 0;
        }
        .print-btn:hover { background: #218838; }
        .table-section {
            margin: 40px 0;
            page-break-after: always;
        }
        .table-section h2 {
            background: #007bff;
            color: white;
            padding: 10px 15px;
            margin: 0;
            border-radius: 5px 5px 0 0;
        }
        .table-info {
            background: #f8f9fa;
            padding: 10px 15px;
            border-left: 3px solid #007bff;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        table th {
            background: #343a40;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-size: 12px;
            border: 1px solid #ddd;
        }
        table td {
            padding: 8px;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .record-count {
            background: #d4edda;
            color: #155724;
            padding: 8px 15px;
            margin: 10px 0;
            border-radius: 4px;
            font-weight: bold;
        }
        .timestamp {
            text-align: center;
            color: #666;
            font-size: 12px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Database Report</h1>
        <h2>Event Registration System</h2>
        <p>Complete Database Structure and Records</p>
        <p><strong>Generated on:</strong> <?php echo date('l, F d, Y - h:i:s A'); ?></p>
    </div>

    <div class="no-print">
        <button onclick="window.print()" class="print-btn">🖨️ Print This Report</button>
        <button onclick="window.location.href='admin_reports.php'" class="print-btn" style="background: #007bff;">← Back to Dashboard</button>
    </div>

    <?php foreach ($tables as $table => $title): ?>
        <?php
        $result = $conn->query("SELECT * FROM $table");
        $rowCount = $result->num_rows;
        
        // Get column names
        $columns = [];
        if ($rowCount > 0) {
            $row = $result->fetch_assoc();
            $columns = array_keys($row);
            $result->data_seek(0); // Reset pointer
        }
        ?>
        
        <div class="table-section">
            <h2><?php echo $title; ?> (<?php echo $table; ?>)</h2>
            
            <div class="table-info">
                <strong>Table Name:</strong> <?php echo $table; ?><br>
                <strong>Total Records:</strong> <?php echo $rowCount; ?><br>
                <strong>Columns:</strong> <?php echo count($columns); ?>
            </div>

            <?php if ($rowCount > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <?php foreach ($columns as $col): ?>
                                <th><?php echo htmlspecialchars($col); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <?php foreach ($columns as $col): ?>
                                    <td><?php echo htmlspecialchars($row[$col] ?? 'NULL'); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="record-count">ℹ️ No records in this table</div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="timestamp">
        <p>Report generated by Event Registration System</p>
        <p>Database: <?php echo DB_NAME; ?> | Server: <?php echo DB_HOST; ?></p>
    </div>
</body>
</html>

<?php closeDBConnection($conn); ?>