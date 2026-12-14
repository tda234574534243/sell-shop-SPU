<?php
require_once __DIR__ . '/../helper/email_settings.php';

class EmailHelper {
    private $fromEmail;
    private $fromName;
    private $config;

    public function __construct($fromEmail = null, $fromName = null) {
        $this->config = email_get_smtp_settings();
        $this->fromEmail = $this->config['from_email'] ?: ($fromEmail ?: 'no-reply@example.com');
        $this->fromName = $fromName ?: ($this->config['from_name'] ?? 'Sell Shop');
    }

    public function send($to, $subject, $htmlBody) {
        if (!empty($this->config['use_smtp'])) {
            return $this->sendSmtp($to, $subject, $htmlBody);
        }
        // fallback to PHP mail()
        $headers  = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: ' . $this->fromName . ' <' . $this->fromEmail . '>' . "\r\n";
        return @mail($to, $subject, $htmlBody, $headers);
    }

    private function sendSmtp($to, $subject, $htmlBody) {
        $host = $this->config['host'] ?? 'localhost';
        $port = $this->config['port'] ?? 25;
        $username = $this->config['username'] ?? '';
        $password = $this->config['password'] ?? '';
        $encryption = $this->config['encryption'] ?? '';

        if ($username === '' || $password === '') {
            error_log('SMTP is not configured with a username and App Password.');
            return false;
        }

        $timeout = 30;
        $errno = 0; $errstr = '';
        $scheme = strtolower($encryption) === 'ssl' ? 'ssl://' : 'tcp://';
        $remote = $scheme . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            error_log('SMTP connection failed (' . $errno . '): ' . $errstr);
            return false;
        }

        try {
            stream_set_timeout($socket, $timeout);
            if (!$this->expectSmtpResponse($socket, [220], 'greeting')) return false;

            $this->smtpCommand($socket, 'EHLO localhost');
            if (!$this->expectSmtpResponse($socket, [250], 'EHLO')) return false;

            if (strtolower($encryption) === 'tls') {
                $this->smtpCommand($socket, 'STARTTLS');
                if (!$this->expectSmtpResponse($socket, [220], 'STARTTLS')) return false;
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    error_log('SMTP TLS negotiation failed.');
                    return false;
                }
                $this->smtpCommand($socket, "EHLO localhost");
                if (!$this->expectSmtpResponse($socket, [250], 'EHLO after TLS')) return false;
            }

            $this->smtpCommand($socket, "AUTH LOGIN");
            if (!$this->expectSmtpResponse($socket, [334], 'AUTH LOGIN')) return false;
            $this->smtpCommand($socket, base64_encode($username));
            if (!$this->expectSmtpResponse($socket, [334], 'SMTP username')) return false;
            $this->smtpCommand($socket, base64_encode($password));
            if (!$this->expectSmtpResponse($socket, [235], 'SMTP authentication')) return false;

            $this->smtpCommand($socket, 'MAIL FROM: <' . $this->fromEmail . '>');
            if (!$this->expectSmtpResponse($socket, [250], 'MAIL FROM')) return false;
            $this->smtpCommand($socket, 'RCPT TO: <' . $to . '>');
            if (!$this->expectSmtpResponse($socket, [250, 251], 'RCPT TO')) return false;
            $this->smtpCommand($socket, 'DATA');
            if (!$this->expectSmtpResponse($socket, [354], 'DATA')) return false;

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers  = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=utf-8\r\n";
            $headers .= "Subject: {$encodedSubject}\r\n";
            $headers .= "To: {$to}\r\n";

            $data = $headers . "\r\n" . $htmlBody . "\r\n.";
            $this->smtpCommand($socket, $data);
            if (!$this->expectSmtpResponse($socket, [250], 'message delivery')) return false;

            $this->smtpCommand($socket, 'QUIT');
            return true;
        } finally {
            fclose($socket);
        }
    }

    private function expectSmtpResponse($socket, $expectedCodes, $stage) {
        $response = $this->getSmtpResponse($socket);
        $code = preg_match('/^(\d{3})/', $response, $matches) ? (int)$matches[1] : 0;
        if (!in_array($code, $expectedCodes, true)) {
            error_log('SMTP ' . $stage . ' failed with response code ' . $code . '.');
            return false;
        }

        return true;
    }

    private function smtpCommand($socket, $cmd) {
        $line = $cmd . "\r\n";
        fwrite($socket, $line);
    }

    private function getSmtpResponse($socket) {
        $data = '';
        while ($str = fgets($socket, 515)) {
            $data .= $str;
            // multi-line response ends when 4th char is space
            if (isset($str[3]) && $str[3] === ' ') break;
        }
        return $data;
    }
}

?>
