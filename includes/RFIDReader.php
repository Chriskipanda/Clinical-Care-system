<?php
/**
 * RFID Reader Integration Script
 * Reads from serial port and sends to scan endpoint
 * Run on Windows or Linux with appropriate RFID reader
 */

class RFIDReader {
    private $port;
    private $baud;
    private $api_url;
    
    public function __construct($port = 'COM3', $baud = 9600) {
        $this->port = $port;
        $this->baud = $baud;
        $this->api_url = 'http://localhost/clinical%20care%20system/api/rfid/scan.php';
    }
    
    /**
     * Open serial port connection (Windows)
     */
    public function connect() {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            $this->openWindowsPort();
        } else {
            // Linux
            $this->openLinuxPort();
        }
    }
    
    private function openWindowsPort() {
        // Use COM library on Windows
        try {
            $this->port = new COM($this->port);
            $this->port->HandShake = 2; // XON/XOFF
            echo "Connected to port: " . $this->port . "\n";
        } catch (Exception $e) {
            echo "Failed to connect: " . $e->getMessage() . "\n";
        }
    }
    
    private function openLinuxPort() {
        // Use serial port functions on Linux
        echo "Linux serial connection setup needed\n";
    }
    
    /**
     * Read from RFID reader
     */
    public function read() {
        $data = '';
        
        if (is_object($this->port)) {
            // Windows
            while (true) {
                $char = $this->port->InBuffer;
                if (!empty($char)) {
                    $data .= $char;
                    
                    // If we have a complete card number (usually 12 characters)
                    if (strlen($data) >= 12) {
                        $this->sendToServer(trim($data));
                        $data = '';
                    }
                }
                sleep(1);
            }
        } else {
            echo "Port not connected\n";
        }
    }
    
    /**
     * Send card number to server
     */
    private function sendToServer($cardNumber) {
        echo "Card scanned: $cardNumber\n";
        
        $postData = http_build_query([
            'card_number' => $cardNumber
        ]);
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => 'Content-type: application/x-www-form-urlencoded',
                'content' => $postData
            ]
        ]);
        
        $response = @file_get_contents($this->api_url, false, $context);
        
        if ($response) {
            $data = json_decode($response, true);
            if ($data['success']) {
                echo "✓ Mother found: " . $data['mother']['first_name'] . "\n";
                // You can trigger a beep or LED here
                $this->alert('success');
            } else {
                echo "✗ " . $data['message'] . "\n";
                $this->alert('error');
            }
        }
    }
    
    /**
     * Audio/visual alert (Windows)
     */
    private function alert($type) {
        if ($type === 'success') {
            // Beep once for success
            echo "\x07"; // Bell character
        } else {
            // Beep twice for error
            echo "\x07\x07";
        }
    }
}

// Main execution
if (php_sapi_name() === 'cli') {
    $reader = new RFIDReader('COM3');
    $reader->connect();
    $reader->read();
} else {
    echo "This script must be run from command line\n";
}

?>
