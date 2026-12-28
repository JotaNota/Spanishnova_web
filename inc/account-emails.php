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
/** Table layout and inline styles: email apps ignore theme stylesheets. Text is escaped here. */
function sn_email_html($title, $paragraphs, $button, $url, $notes) {
    $home = home_url('/');
    $logo = get_template_directory_uri() . '/assets/images/Logo_spanishnova-4-jul-2025.png';
    $font = "font-family:Inter,'Segoe UI',Helvetica,Arial,sans-serif;";
    $text = static function ($lines, $style) {
        $html = '';
        foreach ($lines as $line) $html .= '<p style="margin:0 0 16px;' . $style . '">' . esc_html($line) . '</p>';
        return $html;
    };
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#fffaf3;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fffaf3;"><tr><td align="center" style="padding:28px 12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e2d3c1;border-radius:12px;border-collapse:separate;overflow:hidden;">'
        . '<tr><td style="padding:20px 28px;background:#1f1b18;border-bottom:3px solid #f26b2f;"><table role="presentation" cellpadding="0" cellspacing="0"><tr>'
        . '<td><img src="' . esc_url($logo) . '" width="48" height="48" alt="" style="display:block;border:0;"></td>'
        . '<td style="padding-left:12px;' . $font . 'font-size:20px;font-weight:800;color:#ffffff;">SpanishNova</td></tr></table></td></tr>'
        . '<tr><td style="padding:32px 28px 16px;' . $font . '">'
        . '<h1 style="margin:0 0 16px;font-family:Georgia,\'Times New Roman\',serif;font-size:26px;line-height:1.25;color:#1f1b18;">' . esc_html($title) . '</h1>'
        . $text($paragraphs, 'font-size:16px;line-height:1.6;color:#1f1b18;')
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;"><tr><td style="background:#b94f21;border-radius:8px;">'
        . '<a href="' . esc_url($url) . '" style="display:inline-block;padding:13px 26px;' . $font . 'font-size:16px;font-weight:700;color:#ffffff;text-decoration:none;">' . esc_html($button) . '</a></td></tr></table>'
        . '<p style="margin:0 0 20px;font-size:13px;line-height:1.6;color:#5f5a54;">If the button does not work, copy this link into your browser:<br><a href="' . esc_url($url) . '" style="color:#b94f21;word-break:break-all;">' . esc_html($url) . '</a></p>'
        . $text($notes, 'font-size:13px;line-height:1.6;color:#5f5a54;')
        . '</td></tr><tr><td style="padding:16px 28px;background:#fff0e6;border-top:1px solid #e2d3c1;' . $font . 'font-size:13px;color:#5f5a54;">'
        . '<a href="' . esc_url($home) . '" style="color:#b94f21;font-weight:700;text-decoration:none;">SpanishNova</a> &middot; Learn Spanish, step by step</td></tr></table>'
        . '</td></tr></table></body></html>';
}
/** Fill a WordPress email with the branded page and remember its plain-text version. */
function sn_email_branded($email, $subject, $title, $paragraphs, $button, $url, $notes) {
    $email['subject'] = $subject;
    $email['message'] = sn_email_html($title, $paragraphs, $button, $url, $notes);
    $email['headers'] = ['Content-Type: text/html; charset=UTF-8'];
    $GLOBALS['sn_email_plain'] = [
        'html' => $email['message'],
        'text' => implode("\n\n", array_merge([$title], $paragraphs, [$button . ":\n" . $url], $notes, ["SpanishNova\n" . home_url('/')])),
    ];
    return $email;
}
add_action('phpmailer_init', function ($mailer) {
    $plain = $GLOBALS['sn_email_plain'] ?? null;
    if ($plain && $mailer->Body === $plain['html']) $mailer->AltBody = $plain['text'];
    elseif ($plain && $mailer->AltBody === $plain['text']) $mailer->AltBody = '';
});
/** Welcome after registering on the account page. With a link, its button confirms the newsletter. */
function sn_email_send_welcome($to, $confirm_url = '') {
    // The name is left out: anyone can type any text there and send it to somebody else's address.
    $email = $confirm_url !== ''
        ? sn_email_branded([], 'Welcome to SpanishNova: confirm your free lessons', 'Welcome to SpanishNova!',
            ['Your account is ready. You can save your lessons and progress, and continue on any device.',
             'You also asked for free Spanish lessons and tips by email. Press the button to confirm that you want them.'],
            'Yes, send me free lessons', $confirm_url,
            ['This button works for 7 days. If you do not press it, we will not send you lessons by email, and your account will work the same.',
             'If you did not create this account, write to us at info@spanishnova.com and we will delete it.'])
        : sn_email_branded([], 'Welcome to SpanishNova', 'Welcome to SpanishNova!',
            ['Your account is ready. You can save your lessons and progress, and continue on any device.'],
            'Go to My study', spanishnova_tool('my-study'),
            ['If you did not create this account, write to us at info@spanishnova.com and we will delete it.']);
    return wp_mail($to, $email['subject'], $email['message'], $email['headers']);
}
/** Accounts created by an administrator still choose their password from the emailed link. */
add_filter('wp_new_user_notification_email', function ($email) {
    $link = sn_study_accounts_enabled() ? sn_email_password_link($email['message'] ?? '') : '';
    if ($link === '') return $email;
    return sn_email_branded($email, 'Welcome to SpanishNova: choose your password', 'Welcome to SpanishNova!',
        ['Thanks for joining. Choose your password to start saving your lessons and progress.'],
        'Choose my password', $link,
        ['After that, sign in with your email.', 'If you did not create this account, you can ignore this email.']);
});
add_filter('retrieve_password_notification_email', function ($email) {
    $link = sn_study_accounts_enabled() ? sn_email_password_link($email['message'] ?? '') : '';
    if ($link === '') return $email;
    return sn_email_branded($email, 'Reset your SpanishNova password', 'Reset your password',
        ['We received a request to change the password of your account.'],
        'Choose a new password', $link,
        ['If you did not ask for this, you can ignore this email. Your password will not change.']);
});
add_filter('password_change_email', function ($email) {
    if (!sn_study_accounts_enabled()) return $email;
    return sn_email_branded($email, 'Your SpanishNova password was changed', 'Your password was changed',
        ['The password of your SpanishNova account was just changed. If it was you, there is nothing else to do.'],
        'It was not me: reset it', wp_lostpassword_url(),
        ['You can also write to us at info@spanishnova.com.']);
});
