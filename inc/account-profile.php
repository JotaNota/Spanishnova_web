<?php
if (!defined('ABSPATH')) exit;
/** Learner profile: public name, email and password. */
function sn_profile_url($args = []) {
    return spanishnova_tool('profile', $args);
}
add_action('template_redirect', function () {
    if (spanishnova_active_tool() !== 'profile') return;
    if (!sn_study_accounts_enabled()) { wp_safe_redirect(spanishnova_tool('my-study')); exit; }
    if (!is_user_logged_in()) { wp_safe_redirect(sn_account_url()); exit; }
});
function sn_profile_messages() {
    return [
        'name-saved' => 'Your name was saved.',
        'password-saved' => 'Your password was changed.',
        'name-error' => 'Please enter your name.',
        'password-wrong' => 'The current password is not correct.',
        'password-short' => 'The new password needs at least 8 characters and no backslash (\\).',
        'too-many' => 'Too many attempts. Please wait 15 minutes and try again.',
        'error' => 'We could not save the change. Please try again.',
    ];
}
function sn_profile_redirect($status) {
    wp_safe_redirect(sn_profile_url(['status' => $status]));
    exit;
}
function sn_profile_handle() {
    if (!sn_study_accounts_enabled() || !is_user_logged_in()) { wp_safe_redirect(sn_account_url()); exit; }
    if (!wp_verify_nonce(spanishnova_form_value('sn_profile_nonce'), 'sn_profile')) sn_profile_redirect('error');
    $user = wp_get_current_user();

    if (spanishnova_form_value('part') === 'name') {
        $name = trim(sanitize_text_field(spanishnova_form_value('name')));
        if ($name === '' || strlen($name) > 200) sn_profile_redirect('name-error');
        $saved = wp_update_user(['ID' => $user->ID, 'display_name' => wp_slash($name), 'nickname' => wp_slash($name)]);
        sn_profile_redirect(is_wp_error($saved) ? 'error' : 'name-saved');
    }

    if (spanishnova_form_value('part') !== 'password') sn_profile_redirect('error');
    // WordPress stores and checks passwords as submitted, still slashed.
    $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    $new = is_string($_POST['new'] ?? null) ? trim($_POST['new']) : '';
    $key = 'sn_profile_pw_' . $user->ID;
    $failures = (int) get_transient($key);
    if ($failures >= 10) sn_profile_redirect('too-many');
    if (!wp_check_password($current, $user->user_pass, $user->ID)) {
        set_transient($key, $failures + 1, 15 * MINUTE_IN_SECONDS);
        sn_profile_redirect('password-wrong');
    }
    delete_transient($key);
    if (strlen(wp_unslash($new)) < 8 || strpos(wp_unslash($new), '\\') !== false) sn_profile_redirect('password-short');
    // Keeps this browser signed in and closes the sessions that used the old password.
    $saved = wp_update_user(['ID' => $user->ID, 'user_pass' => $new]);
    sn_profile_redirect(is_wp_error($saved) ? 'error' : 'password-saved');
}
add_action('admin_post_sn_profile', 'sn_profile_handle');
add_action('admin_post_nopriv_sn_profile', 'sn_profile_handle');

function sn_render_profile_page() {
    $user = wp_get_current_user();
    $status = is_string($_GET['status'] ?? null) ? sanitize_key(wp_unslash($_GET['status'])) : '';
    $message = sn_profile_messages()[$status] ?? '';
    $saved = in_array($status, ['name-saved', 'password-saved'], true);
    $action = admin_url('admin-post.php');
    ?>
    <div class="sn-account">
      <h1>Profile</h1>
      <?php if ($message) : ?><p class="sn-account-message<?php echo $saved ? '' : ' is-error'; ?>" role="status"><?php echo esc_html($message); ?></p><?php endif; ?>
      <form class="sn-account-form" method="post" action="<?php echo esc_url($action); ?>">
        <input type="hidden" name="action" value="sn_profile"><input type="hidden" name="part" value="name">
        <?php wp_nonce_field('sn_profile', 'sn_profile_nonce', true); ?>
        <label>Name <input name="name" autocomplete="name" maxlength="50" value="<?php echo esc_attr($user->display_name); ?>" required></label>
        <label>Email <input type="email" value="<?php echo esc_attr($user->user_email); ?>" readonly></label>
        <button type="submit">Save name</button>
      </form>
      <h2>Change password</h2>
      <form class="sn-account-form" method="post" action="<?php echo esc_url($action); ?>">
        <input type="hidden" name="action" value="sn_profile"><input type="hidden" name="part" value="password">
        <?php wp_nonce_field('sn_profile', 'sn_profile_nonce', true); ?>
        <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
        <label>New password <input type="password" name="new" autocomplete="new-password" minlength="8" required></label>
        <button type="submit">Change password</button>
        <p class="sn-study-note">Signed up with Google or forgot it? <a href="<?php echo esc_url(wp_lostpassword_url()); ?>">Get a link by email</a></p>
      </form>
    </div>
    <?php
}
