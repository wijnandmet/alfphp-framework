<?php
namespace ALF;

class Mail {

    /**
     * @param string|array $to
     */
    public static function send(string|array $to, string $subject, string $body): bool {
        $to = (array) $to;
        $driver = self::driver();

        return match ($driver) {
            'smtp' => self::sendSmtp($to, $subject, $body),
            'mail' => self::sendMail($to, $subject, $body),
            default => self::sendLog($to, $subject, $body),
        };
    }

    private static function driver(): string {
        $debug = env('DEBUG');
        $isDebug = $debug === true || $debug === 'true' || $debug === '1' || $debug === 1;
        return env('MAIL_MAILER') ?: ($isDebug ? 'log' : 'mail');
    }

    private static function sendLog(array $to, string $subject, string $body): bool {
        $message = "[MAIL] To: " . implode(', ', $to) . "\nSubject: {$subject}\n\n{$body}\n";
        error_log($message);
        return true;
    }

    private static function sendMail(array $to, string $subject, string $body): bool {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . self::from() . "\r\n";
        return mail(implode(', ', $to), $subject, $body, $headers);
    }

    private static function sendSmtp(array $to, string $subject, string $body): bool {
        $host = env('MAIL_HOST') ?: 'localhost';
        $port = (int) (env('MAIL_PORT') ?: 587);
        $encryption = strtolower((string) (env('MAIL_ENCRYPTION') ?: 'tls'));
        $username = env('MAIL_USERNAME') ?: '';
        $password = env('MAIL_PASSWORD') ?: '';

        $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host;
        $socket = @fsockopen($remote, $port, $errno, $errstr, 15);
        if (!$socket) {
            error_log("[MAIL] SMTP connect failed: {$errstr} ({$errno})");
            return false;
        }
        stream_set_timeout($socket, 15);

        $read = function () use ($socket): string {
            $data = '';
            while ($line = fgets($socket, 515)) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $send = function (string $command) use ($socket, $read): string {
            fwrite($socket, $command . "\r\n");
            return $read();
        };
        $expect = function (string $response, array $codes) {
            $code = (int) substr($response, 0, 3);
            return in_array($code, $codes, true);
        };

        try {
            $read(); // greeting
            if (!$expect($send('EHLO ' . $host), [250])) {
                throw new \RuntimeException('EHLO failed');
            }

            if ($encryption === 'tls') {
                if (!$expect($send('STARTTLS'), [220])) {
                    throw new \RuntimeException('STARTTLS failed');
                }
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('TLS handshake failed');
                }
                $send('EHLO ' . $host);
            }

            if ($username !== '') {
                if (!$expect($send('AUTH LOGIN'), [334])) {
                    throw new \RuntimeException('AUTH LOGIN failed');
                }
                $send(base64_encode($username));
                if (!$expect($send(base64_encode($password)), [235])) {
                    throw new \RuntimeException('SMTP auth failed');
                }
            }

            $send('MAIL FROM:<' . self::fromAddress() . '>');
            foreach ($to as $recipient) {
                $send('RCPT TO:<' . $recipient . '>');
            }

            if (!$expect($send('DATA'), [354])) {
                throw new \RuntimeException('DATA failed');
            }

            $headers = "From: " . self::from() . "\r\n";
            $headers .= "To: " . implode(', ', $to) . "\r\n";
            $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: base64\r\n";

            fwrite($socket, $headers . "\r\n" . chunk_split(base64_encode($body)) . "\r\n.\r\n");
            $response = $read();
            $send('QUIT');
            fclose($socket);

            return $expect($response, [250]);
        } catch (\Throwable $e) {
            error_log('[MAIL] SMTP error: ' . $e->getMessage());
            @fwrite($socket, "QUIT\r\n");
            fclose($socket);
            return false;
        }
    }

    private static function from(): string {
        $address = self::fromAddress();
        $name = env('MAIL_FROM_NAME');
        return $name ? "{$name} <{$address}>" : $address;
    }

    private static function fromAddress(): string {
        return env('MAIL_FROM_ADDRESS') ?: 'noreply@localhost';
    }
}
