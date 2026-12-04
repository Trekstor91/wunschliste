<?php
declare(strict_types=1);

/**
 * Versendet eine Text-E-Mail – je nach Einstellung über PHP mail() oder SMTP.
 * Gibt true bei Erfolg zurück. Fehler werden ins PHP-Fehlerlog geschrieben.
 */
function send_mail(string $toEmail, string $toName, string $subject, string $body): bool
{
    $fromEmail = (string) setting('mail_from', '');
    if ($fromEmail === '') {
        $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $fromEmail = 'noreply@' . preg_replace('/^www\./', '', (string) $host);
    }
    $fromName = (string) setting('mail_from_name', setting('site_name', 'Wunschliste'));
    $toEmail = str_replace(["\r", "\n"], '', $toEmail);

    try {
        if (setting('mail_transport', 'mail') === 'smtp') {
            smtp_send($fromEmail, $fromName, $toEmail, $toName, $subject, $body);
            return true;
        }
        $headers = [
            'From: ' . mail_address($fromEmail, $fromName),
            'Reply-To: ' . $fromEmail,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $ok = mail(
            mail_address($toEmail, $toName),
            mb_encode_mimeheader($subject, 'UTF-8', 'B'),
            str_replace("\n", "\r\n", $body),
            implode("\r\n", $headers),
            filter_var($fromEmail, FILTER_VALIDATE_EMAIL) ? '-f' . $fromEmail : ''
        );
        if (!$ok) {
            error_log('Wunschliste: mail() an ' . $toEmail . ' fehlgeschlagen');
        }
        return $ok;
    } catch (Throwable $e) {
        error_log('Wunschliste: E-Mail-Versand fehlgeschlagen: ' . $e->getMessage());
        return false;
    }
}

function mail_address(string $email, string $name): string
{
    $name = trim(str_replace(["\r", "\n", '"'], '', $name));
    if ($name === '') {
        return $email;
    }
    return mb_encode_mimeheader($name, 'UTF-8', 'B') . ' <' . $email . '>';
}

/** Minimaler SMTP-Client (SSL/STARTTLS, AUTH LOGIN) */
function smtp_send(string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject, string $body): void
{
    $host = (string) setting('smtp_host', '');
    $port = (int) setting('smtp_port', '587');
    $enc  = (string) setting('smtp_encryption', 'tls'); // tls | ssl | none
    $user = (string) setting('smtp_user', '');
    $pass = (string) setting('smtp_pass', '');
    if ($host === '') {
        throw new RuntimeException('Kein SMTP-Server eingestellt.');
    }

    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new RuntimeException("SMTP-Verbindung fehlgeschlagen: $errstr ($errno)");
    }
    stream_set_timeout($fp, 20);

    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function (?string $c, array $expect) use ($fp, $read): string {
        if ($c !== null) {
            fwrite($fp, $c . "\r\n");
        }
        $resp = $read();
        $code = (int) substr($resp, 0, 3);
        if (!in_array($code, $expect, true)) {
            throw new RuntimeException('SMTP-Fehler: ' . trim($resp));
        }
        return $resp;
    };

    $ehloHost = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
    $cmd(null, [220]);
    $cmd('EHLO ' . $ehloHost, [250]);
    if ($enc === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('STARTTLS fehlgeschlagen.');
        }
        $cmd('EHLO ' . $ehloHost, [250]);
    }
    if ($user !== '') {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($user), [334]);
        $cmd(base64_encode($pass), [235]);
    }
    $cmd('MAIL FROM:<' . $fromEmail . '>', [250]);
    $cmd('RCPT TO:<' . $toEmail . '>', [250, 251]);
    $cmd('DATA', [354]);

    $headers = [
        'Date: ' . date('r'),
        'From: ' . mail_address($fromEmail, $fromName),
        'To: ' . mail_address($toEmail, $toName),
        'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B'),
        'Message-ID: <' . random_token(12) . '@' . $ehloHost . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $msg = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
    $cmd($msg . "\r\n.", [250]);
    $cmd('QUIT', [221]);
    fclose($fp);
}
