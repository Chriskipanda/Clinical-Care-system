<?php
/**
 * SMS Notification Handler
 */

class SMSNotification {
    private $conn;
    private $api_key;
    private $sender_id;
    
    public function __construct($db_conn) {
        $this->conn = $db_conn;
        $this->api_key = SMS_API_KEY;
        $this->sender_id = SMS_SENDER;
    }
    
    /**
     * Send appointment reminder SMS
     */
    public function sendAppointmentReminder($mother_id, $phone_number, $appointment_date) {
        $message = "Hi! This is a reminder to visit your clinic for your postpartum checkup on " . 
                  date('M d, Y', strtotime($appointment_date)) . ". Take care!";
        
        return $this->sendSMS($mother_id, $phone_number, $message, 'appointment_reminder', $appointment_date);
    }
    
    /**
     * Send health tip SMS
     */
    public function sendHealthTip($mother_id, $phone_number, $tip = null) {
        if (!$tip) {
            $tips = HEALTH_TIPS;
            $tip = $tips[array_rand($tips)];
        }
        
        $message = "Health Tip: " . $tip;
        
        return $this->sendSMS($mother_id, $phone_number, $message, 'health_tip');
    }
    
    /**
     * Send urgent alert SMS
     */
    public function sendUrgentAlert($mother_id, $phone_number, $message) {
        return $this->sendSMS($mother_id, $phone_number, $message, 'urgent_alert');
    }
    
    /**
     * Main SMS sending function
     */
    private function sendSMS($mother_id, $phone_number, $message, $type = 'health_tip', $scheduled_date = null) {
        $phone_number = $this->formatPhoneNumber($phone_number);
        $message = $this->conn->real_escape_string($message);
        
        // Schedule SMS in database
        $status = 'pending';
        $scheduled_time = $scheduled_date ? "'" . $this->conn->real_escape_string($scheduled_date) . "'" : 'NULL';
        
        $query = "INSERT INTO sms_notifications (mother_id, phone_number, message, message_type, scheduled_date, status)
                 VALUES ('$mother_id', '$phone_number', '$message', '$type', $scheduled_time, '$status')";
        
        if ($this->conn->query($query)) {
            $sms_id = $this->conn->insert_id;
            
            // Try to send immediately if not scheduled or scheduled for now
            if (!$scheduled_date || strtotime($scheduled_date) <= time()) {
                return $this->processSendSMS($sms_id);
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Process and send SMS using external gateway
     */
    private function processSendSMS($sms_id) {
        $query = "SELECT id, phone_number, message FROM sms_notifications WHERE id = '$sms_id'";
        $result = $this->conn->query($query);
        $sms = $result->fetch_assoc();
        
        // Use Twilio, Africa's Talking, or local SMS gateway
        // This is a placeholder - implement with your actual SMS provider
        $sent = $this->sendViaTwilio($sms['phone_number'], $sms['message']);
        
        if ($sent) {
            $this->updateSMSStatus($sms_id, 'sent');
            return true;
        } else {
            $this->updateSMSStatus($sms_id, 'failed');
            return false;
        }
    }
    
    /**
     * Send via Twilio (example)
     */
    private function sendViaTwilio($phone_number, $message) {
        // Implement Twilio API call
        // For now, return true - integrate with actual Twilio API
        // require 'vendor/autoload.php';
        // use Twilio\Rest\Client;
        // $client = new Client(TWILIO_SID, TWILIO_AUTH);
        // $message = $client->messages->create($phone_number, ['from' => TWILIO_PHONE, 'body' => $message]);
        // return !empty($message->sid);
        
        return true; // Placeholder
    }
    
    /**
     * Update SMS status
     */
    private function updateSMSStatus($sms_id, $status, $error_msg = null) {
        $error = $error_msg ? ", error_message = '" . $this->conn->real_escape_string($error_msg) . "'" : "";
        $sent_date = ($status === 'sent') ? ", sent_date = NOW()" : "";
        
        $query = "UPDATE sms_notifications SET status = '$status' $sent_date $error WHERE id = '$sms_id'";
        return $this->conn->query($query);
    }
    
    /**
     * Format phone number to international format
     */
    private function formatPhoneNumber($phone) {
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // If starts with 0, replace with country code (e.g., +254 for Kenya)
        if (substr($phone, 0, 1) === '0') {
            $phone = '+254' . substr($phone, 1);
        }
        
        return $phone;
    }
    
    /**
     * Get pending SMS notifications
     */
    public function getPendingSMS($limit = 100) {
        $query = "SELECT * FROM sms_notifications 
                 WHERE status = 'pending' 
                 AND (scheduled_date IS NULL OR scheduled_date <= NOW())
                 LIMIT $limit";
        
        return $this->conn->query($query);
    }
    
    /**
     * Schedule daily health tips for all mothers
     */
    public function scheduleDailyHealthTips() {
        $query = "SELECT id, phone FROM mothers WHERE is_active = 1";
        $result = $this->conn->query($query);
        
        $count = 0;
        while ($mother = $result->fetch_assoc()) {
            $tips = HEALTH_TIPS;
            $tip = $tips[array_rand($tips)];
            
            if ($this->sendHealthTip($mother['id'], $mother['phone'], $tip)) {
                $count++;
            }
        }
        
        return $count;
    }
}

?>
