<?php
/**
 * Application Constants
 */

define('APP_NAME', 'Clinical Care System');
define('APP_VERSION', '1.0.0');

// SMS Configuration (using Twilio or local SMS gateway)
define('SMS_API_KEY', 'your_sms_api_key');
define('SMS_SENDER', 'CLINICCARE');
define('TWILIO_SID', 'your_twilio_sid');
define('TWILIO_AUTH', 'your_twilio_auth_token');
define('TWILIO_PHONE', '+1234567890');

// RFID Configuration
define('RFID_READER_PORT', 'COM3'); // Serial port for RFID reader

// Application Settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_UPLOAD_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

// Visit Types for postpartum checkups
define('VISIT_TYPES', [
    '2_weeks' => '2 Weeks Postpartum',
    '6_weeks' => '6 Weeks Postpartum',
    '3_months' => '3 Months Checkup',
    '6_months' => '6 Months Checkup',
    'routine' => 'Routine Visit'
]);

// Health tips for SMS notifications
define('HEALTH_TIPS', [
    'Breastfeeding: Ensure proper latch for baby\'s health and your comfort.',
    'Rest: Get adequate sleep when baby sleeps to help your body recover.',
    'Nutrition: Eat healthy foods to support milk production and healing.',
    'Exercise: Gentle postpartum exercises can help restore your strength.',
    'Mental health: Talk to someone if you feel sad or overwhelmed (postpartum depression).',
    'Hygiene: Keep incision area clean and dry if you had a cesarean delivery.',
    'Hydration: Drink plenty of water throughout the day.',
    'Pain management: Use prescribed pain relievers if needed during recovery.'
]);

// Notification Status
define('NOTIFICATION_PENDING', 0);
define('NOTIFICATION_SENT', 1);
define('NOTIFICATION_FAILED', 2);

?>
