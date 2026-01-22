<?php
/**
 * Cron Job to Send Pending SMS Notifications
 * Schedule this to run every 5 minutes: *php /path/to/cron/send_sms.php
 */

require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../includes/SMSNotification.php';

$sms = new SMSNotification($conn);

// Get pending notifications
$pending = $sms->getPendingSMS(50);

if ($pending && $pending->num_rows > 0) {
    $count = 0;
    while ($notification = $pending->fetch_assoc()) {
        // In production, send via actual SMS gateway
        // For now, just mark as sent
        $query = "UPDATE sms_notifications SET status = 'sent', sent_date = NOW() WHERE id = " . $notification['id'];
        if ($conn->query($query)) {
            $count++;
        }
    }
    
    echo "SMS Sent: $count\n";
} else {
    echo "No pending SMS\n";
}

// Send scheduled health tips to active mothers (daily)
if (date('H:i') === '08:00') { // Run at 8 AM
    $sent = $sms->scheduleDailyHealthTips();
    echo "Daily health tips sent to: $sent mothers\n";
}

$conn->close();

?>
