<?php
if (!defined('ABSPATH')) exit;
/**
 * SpanishNova wording for the account emails that WordPress sends.
 * Delivery belongs to the site: any SMTP service or plugin works, whatever the hosting.
 */
add_filter('wp_mail_from_name', function ($name) {
    return $name === 'WordPress' ? 'SpanishNova' : $name;
});
add_filter('wp_mail_from', function ($email) {
    // Replace only the WordPress placeholder on the real domain; an SMTP setup keeps its own sender.
    return $email === 'wordpress@spanishnova.com' ? 'info@spanishnova.com' : $email;
});
/** The single-use password link that WordPress wrote in its message. */
function sn_email_password_link($message) {
    return is_string($message) && preg_match('~https?://\S*wp-login\.php\?\S*key=\S+~', $message, $match) ? $match[0] : '';
}
function sn_email_sign_off() {
    return "\r\n\r\nSpanishNova\r\n" . home_url('/') . "\r\n";
}
add_filter('wp_new_user_notification_email', function ($email) {
    $link = sn_study_accounts_enabled() ? sn_email_password_link($email['message'] ?? '') : '';
    if ($link === '') return $email;
    $email['subject'] = 'Welcome to SpanishNova: choose your password';
    $email['message'] = "Hi,\r\n\r\nThanks for joining SpanishNova. Open this link to choose your password:\r\n\r\n" . $link
        . "\r\n\r\nThen sign in with your email here:\r\n" . sn_account_url()
        . "\r\n\r\nIf you did not create this account, you can ignore this email." . sn_email_sign_off();
    return $email;
});
add_filter('retrieve_password_notification_email', function ($email) {
    $link = sn_study_accounts_enabled() ? sn_email_password_link($email['message'] ?? '') : '';
    if ($link === '') return $email;
    $email['subject'] = 'Reset your SpanishNova password';
    $email['message'] = "Hi,\r\n\r\nOpen this link to choose a new password:\r\n\r\n" . $link
        . "\r\n\r\nIf you did not ask for this, you can ignore this email. Your password will not change." . sn_email_sign_off();
    return $email;
});
add_filter('password_change_email', function ($email) {
    if (!sn_study_accounts_enabled()) return $email;
    $email['subject'] = 'Your SpanishNova password was changed';
    $email['message'] = "Hi,\r\n\r\nThe password of your SpanishNova account was changed.\r\n\r\nIf it was not you, reset it now:\r\n"
        . wp_lostpassword_url() . "\r\n\r\nor write to us: info@spanishnova.com" . sn_email_sign_off();
    return $email;
});
