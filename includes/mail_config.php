<?php
/**
 * Cấu hình gửi email thông báo tới Admin Doof Food.
 * Để gửi email thật qua Gmail SMTP, đặt SMTP_ENABLED = true và điền Mật khẩu ứng dụng (App Password) 16 ký tự vào SMTP_PASS hoặc tệp includes/mail_secret.local.php (đã đưa vào .gitignore).
 */

if (file_exists(__DIR__ . '/mail_secret.local.php')) {
    require_once __DIR__ . '/mail_secret.local.php';
}

if (!defined('ADMIN_GMAIL')) {
    define('ADMIN_GMAIL', 'qanh7c3@gmail.com');
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', 'Doof Food System');
}
if (!defined('SMTP_ENABLED')) {
    define('SMTP_ENABLED', false);
}
if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
}
if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', 587);
}
if (!defined('SMTP_USER')) {
    define('SMTP_USER', 'qanh7c3@gmail.com');
}
if (!defined('SMTP_PASS')) {
    define('SMTP_PASS', '');
}
if (!defined('SITE_BASE_URL')) {
    define('SITE_BASE_URL', '');
}
