<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Database Schema Diagram</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f4f4f4; }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; }
        h1 { text-align: center; color: #007bff; }
        .tables-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 30px; }
        .table-box { border: 2px solid #007bff; border-radius: 8px; overflow: hidden; }
        .table-header { background: #007bff; color: white; padding: 15px; font-weight: bold; font-size: 16px; }
        .table-body { padding: 0; }
        .column { padding: 10px 15px; border-bottom: 1px solid #eee; font-size: 13px; }
        .column:last-child { border-bottom: none; }
        .pk { background: #fff3cd; font-weight: bold; }
        .fk { background: #d4edda; }
        .legend { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .legend span { margin-right: 20px; padding: 5px 10px; border-radius: 3px; }
        .btn-print { background: #28a745; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        @media print { .btn-print { display: none; } }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Database Schema - Event Registration System</h1>
        <button onclick="window.print()" class="btn-print">🖨️ Print Schema</button>
       

        <div class="tables-grid">
            <!-- Users Table -->
            <div class="table-box">
                <div class="table-header">👥 users</div>
                <div class="table-body">
                    <div class="column pk">🔑 user_id (PK)</div>
                    <div class="column">first_name</div>
                    <div class="column">last_name</div>
                    <div class="column">email (UNIQUE)</div>
                    <div class="column">phone</div>
                    <div class="column">password_hash</div>
                    <div class="column">user_role</div>
                    <div class="column">created_at</div>
                </div>
            </div>

            <!-- Event Categories -->
            <div class="table-box">
                <div class="table-header">📂 event_categories</div>
                <div class="table-body">
                    <div class="column pk">🔑 category_id (PK)</div>
                    <div class="column">category_name</div>
                    <div class="column">description</div>
                </div>
            </div>

            <!-- Events -->
            <div class="table-box">
                <div class="table-header">📅 events</div>
                <div class="table-body">
                    <div class="column pk">🔑 event_id (PK)</div>
                    <div class="column">event_name</div>
                    <div class="column fk">🔗 category_id (FK)</div>
                    <div class="column">description</div>
                    <div class="column">venue</div>
                    <div class="column">event_date</div>
                    <div class="column">start_time</div>
                    <div class="column">end_time</div>
                    <div class="column">max_attendees</div>
                    <div class="column">registration_fee</div>
                    <div class="column">status</div>
                    <div class="column">created_at</div>
                </div>
            </div>

            <!-- Registrations -->
            <div class="table-box">
                <div class="table-header">📝 registrations</div>
                <div class="table-body">
                    <div class="column pk">🔑 registration_id (PK)</div>
                    <div class="column fk">🔗 user_id (FK)</div>
                    <div class="column fk">🔗 event_id (FK)</div>
                    <div class="column">registration_date</div>
                    <div class="column">payment_status</div>
                    <div class="column">attendance_status</div>
                    <div class="column">amount_paid</div>
                </div>
            </div>

            <!-- Organizers -->
            <div class="table-box">
                <div class="table-header">👔 organizers</div>
                <div class="table-body">
                    <div class="column pk">🔑 organizer_id (PK)</div>
                    <div class="column">organizer_name</div>
                    <div class="column">contact_email</div>
                    <div class="column">contact_phone</div>
                    <div class="column">organization</div>
                </div>
            </div>

            <!-- Event Organizers -->
            <div class="table-box">
                <div class="table-header">🔗 event_organizers</div>
                <div class="table-body">
                    <div class="column pk fk">🔑🔗 event_id (PK, FK)</div>
                    <div class="column pk fk">🔑🔗 organizer_id (PK, FK)</div>
                    <div class="column">role</div>
                </div>
            </div>

            <!-- Payments -->
            <div class="table-box">
                <div class="table-header">💳 payments</div>
                <div class="table-body">
                    <div class="column pk">🔑 payment_id (PK)</div>
                    <div class="column fk">🔗 registration_id (FK)</div>
                    <div class="column">payment_method</div>
                    <div class="column">transaction_id</div>
                    <div class="column">amount</div>
                    <div class="column">payment_date</div>
                </div>
            </div>

            <!-- Feedback -->
            <div class="table-box">
                <div class="table-header">⭐ feedback</div>
                <div class="table-body">
                    <div class="column pk">🔑 feedback_id (PK)</div>
                    <div class="column fk">🔗 registration_id (FK)</div>
                    <div class="column">rating</div>
                    <div class="column">comments</div>
                    <div class="column">feedback_date</div>
                </div>
            </div>
        </div>

        <div style="margin-top: 30px; text-align: center; color: #666;">
            <p><strong>Total Tables:</strong> 8 | <strong>Generated:</strong> <?php echo date('F d, Y - h:i A'); ?></p>
        </div>
    </div>
</body>
</html>