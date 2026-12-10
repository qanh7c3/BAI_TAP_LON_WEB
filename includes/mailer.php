<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mail_config.php';

function get_app_base_url() {
    if (defined('SITE_BASE_URL') && SITE_BASE_URL !== '') {
        return rtrim(SITE_BASE_URL, '/');
    }
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $script_dir = $script_dir === '/' ? '' : rtrim($script_dir, '/');
        return $scheme . '://' . $_SERVER['HTTP_HOST'] . $script_dir;
    }
    return 'http://localhost/BAI_TAP_LON_WEB';
}

function smtp_read_response($socket) {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

function smtp_send_command($socket, $cmd, $expected_code, &$err) {
    fwrite($socket, $cmd . "\r\n");
    $resp = smtp_read_response($socket);
    if (strpos($resp, (string)$expected_code) !== 0) {
        $err = trim($resp);
        return false;
    }
    return true;
}

function send_smtp_mail($to, $subject, $html_body, &$err = '') {
    $socket = @stream_socket_client('tcp://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15);
    if (!$socket) {
        $err = "Không thể kết nối SMTP: $errstr ($errno)";
        return false;
    }
    stream_set_timeout($socket, 15);
    $greeting = smtp_read_response($socket);
    if (strpos($greeting, '220') !== 0) {
        $err = 'SMTP greeting error: ' . trim($greeting);
        fclose($socket);
        return false;
    }

    if (!smtp_send_command($socket, 'EHLO localhost', 250, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, 'STARTTLS', 220, $err)) {
        fclose($socket);
        return false;
    }
    if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        $err = 'Không thể bật mã hóa STARTTLS.';
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, 'EHLO localhost', 250, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, 'AUTH LOGIN', 334, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, base64_encode(SMTP_USER), 334, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, base64_encode(SMTP_PASS), 235, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, 'MAIL FROM:<' . SMTP_USER . '>', 250, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, 'RCPT TO:<' . $to . '>', 250, $err)) {
        fclose($socket);
        return false;
    }
    if (!smtp_send_command($socket, 'DATA', 354, $err)) {
        fclose($socket);
        return false;
    }

    $encoded_subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encoded_from = '=?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?=';
    $headers = [
        "From: $encoded_from <" . SMTP_USER . ">",
        "To: <$to>",
        "Subject: $encoded_subject",
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64'
    ];
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html_body)) . "\r\n.";
    if (!smtp_send_command($socket, $payload, 250, $err)) {
        fclose($socket);
        return false;
    }
    fwrite($socket, "QUIT\r\n");
    fclose($socket);
    return true;
}

function log_email_record($to, $subject, $body, $status, $error = '') {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, 'INSERT INTO tb_email_logs (to_email, subject, body, send_status, error_message) VALUES (?, ?, ?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sssss', $to, $subject, $body, $status, $error);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    $log_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0777, true);
    }
    $log_file = $log_dir . DIRECTORY_SEPARATOR . 'mail_outbox.log';
    $entry = "========================================\n"
        . 'Time: ' . date('Y-m-d H:i:s') . "\n"
        . "To: $to\n"
        . "Subject: $subject\n"
        . "Status: $status" . ($error !== '' ? " | Error: $error" : '') . "\n"
        . "Body:\n" . strip_tags(str_replace(['<br>', '<br/>', '</p>', '</li>'], "\n", $body)) . "\n";
    @file_put_contents($log_file, $entry, FILE_APPEND | LOCK_EX);
}

function send_admin_notification($subject, $html_body, $to = null) {
    $recipient = $to ?: ADMIN_GMAIL;
    $status = 'logged';
    $err = '';

    if (SMTP_ENABLED && SMTP_USER !== '' && SMTP_PASS !== '') {
        if (send_smtp_mail($recipient, $subject, $html_body, $err)) {
            $status = 'sent';
        } else {
            $status = 'failed';
        }
    }

    log_email_record($recipient, $subject, $html_body, $status, $err);
    return [
        'ok' => ($status !== 'failed'),
        'status' => $status,
        'error' => $err,
        'recipient' => $recipient
    ];
}

function send_user_email($to_email, $subject, $html_body) {
    $clean = trim((string)$to_email);
    if ($clean === '' || !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok' => false,
            'status' => 'failed',
            'error' => 'Địa chỉ Gmail nhận mã không hợp lệ.',
            'recipient' => $clean
        ];
    }
    return send_admin_notification($subject, $html_body, $clean);
}

function get_email_logs($limit = 50) {
    global $conn;
    connect_db();
    $limit = max(1, min(200, (int)$limit));
    $sql = "SELECT * FROM tb_email_logs ORDER BY created_at DESC, log_id DESC LIMIT $limit";
    $res = mysqli_query($conn, $sql);
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}
