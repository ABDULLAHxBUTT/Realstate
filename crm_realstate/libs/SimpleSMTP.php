<?php
/**
 * Simple SMTP Class for PHP
 * Handles direct connection to SMTP servers like Gmail.
 */
class SimpleSMTP {
    private $host;
    private $port;
    private $user;
    private $pass;
    private $debug = false;

    public function __construct($host, $port, $user, $pass) {
        $this->host = $host;
        $this->port = $port;
        $this->user = $user;
        $this->pass = $pass;
    }

    public function send($to, $subject, $message, $from_email, $from_name, $custom_headers = []) {
        $header = [
            "To: <$to>",
            "From: $from_name <$from_email>",
            "Subject: $subject",
            "MIME-Version: 1.0"
        ];

        if (empty($custom_headers)) {
            $header[] = "Content-type: text/html; charset=UTF-8";
        } else {
            $header = array_merge($header, $custom_headers);
        }

        $content = implode("\r\n", $header) . "\r\n\r\n" . $message;

        try {
            // Step 1: Connect via TCP
            $socket = fsockopen($this->host, $this->port, $errno, $errstr, 30);
            if (!$socket) throw new Exception("Connection failed: $errstr ($errno)");

            $this->getResponse($socket); // 220

            // Step 2: Say Hello
            $this->sendCommand($socket, "EHLO " . $this->host);

            // Step 3: Start TLS for port 587
            if ($this->port == 587) {
                $this->sendCommand($socket, "STARTTLS");
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception("TLS encryption failed");
                }
                // Step 4: Say Hello again after TLS
                $this->sendCommand($socket, "EHLO " . $this->host);
            }

            // Step 5: Authenticate
            $res = $this->sendCommand($socket, "AUTH LOGIN");
            if (substr($res, 0, 3) != "334") throw new Exception("Auth Login failed: $res");

            $res = $this->sendCommand($socket, base64_encode($this->user));
            if (substr($res, 0, 3) != "334") throw new Exception("Username failed: $res");

            $res = $this->sendCommand($socket, base64_encode($this->pass));
            if (substr($res, 0, 3) != "235") throw new Exception("Password failed: $res");

            // Step 6: Send Mail
            $this->sendCommand($socket, "MAIL FROM: <$from_email>");
            $this->sendCommand($socket, "RCPT TO: <$to>");
            $this->sendCommand($socket, "DATA");
            
            // Send content in chunks to handle large messages (like Base64 images)
            $chunkSize = 8192;
            $offset = 0;
            $totalLength = strlen($content);
            while ($offset < $totalLength) {
                $chunk = substr($content, $offset, $chunkSize);
                fputs($socket, $chunk);
                $offset += $chunkSize;
            }
            
            fputs($socket, "\r\n.\r\n");
            $this->getResponse($socket);

            $this->sendCommand($socket, "QUIT");

            fclose($socket);
            return true;
        } catch (Exception $e) {
            error_log("SMTP ERROR: " . $e->getMessage());
            return false;
        }
    }

    private function sendCommand($socket, $command) {
        fputs($socket, $command . "\r\n");
        return $this->getResponse($socket);
    }

    private function getResponse($socket) {
        $response = "";
        while ($str = fgets($socket, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) == " ") break;
        }
        return $response;
    }
}
?>