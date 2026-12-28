<?php
if (!defined('ABSPATH')) exit;
/** Rules for accounts that arrive through Google (Nextend Social Login). The plugin owns the connection. */

/** Learners who arrived without our form have not accepted the Terms yet. */
function sn_account_needs_terms() {
    return sn_study_accounts_enabled() && is_user_logged_in() && !current_user_can('edit_posts')
        && !get_user_meta(get_current_user_id(), '_sn_terms_accepted_at', true);
}
/** Until they accept, every page leads to the last step, except the two documents they need to read. */
add_action('template_redirect', function () {
    if (!sn_account_needs_terms() || spanishnova_active_tool() === 'account' || is_page(['terms-of-use', 'privacy-and-cookies'])) return;
    wp_safe_redirect(sn_account_url());
    exit;
}, 1);
function sn_account_handle_finish() {
    if (!sn_account_needs_terms()) { wp_safe_redirect(spanishnova_tool('my-study')); exit; }
    if (!wp_verify_nonce(spanishnova_form_value('sn_account_nonce'), 'sn_account_finish')) sn_account_redirect('error');
    if (spanishnova_form_value('terms') !== '1') sn_account_redirect('terms');
    $user = wp_get_current_user();
    wp_safe_redirect(spanishnova_tool('my-study', ['status' => sn_account_accept($user->ID, $user->user_email)]));
    exit;
}
add_action('admin_post_sn_account_finish', 'sn_account_handle_finish');
function sn_render_account_finish($status) {
    $message = sn_account_messages()[$status] ?? '';
    ?>
    <div class="sn-account">
      <h1>One last step</h1>
      <?php if ($message) : ?><p class="sn-account-message is-error" role="status"><?php echo esc_html($message); ?></p><?php endif; ?>
      <form class="sn-account-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="sn_account_finish">
        <?php wp_nonce_field('sn_account_finish', 'sn_account_nonce'); ?>
        <?php sn_render_account_consent(); ?>
        <button type="submit">Start learning</button>
        <p><a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Sign out</a></p>
      </form>
    </div>
    <?php
}

/**
 * Registration by email does not prove who owns the address. Google may join such an account by itself
 * only after its password was chosen from an emailed link, and never an account that can edit the site.
 */
add_action('after_password_reset', function ($user) {
    if ($user instanceof WP_User) update_user_meta($user->ID, '_sn_email_verified', 1);
});
function sn_google_may_link($allowed, $provider, $user_id) {
    return $allowed && !user_can($user_id, 'edit_posts') && (bool) get_user_meta($user_id, '_sn_email_verified', true);
}
add_filter('nsl_google_auto_link_allowed', 'sn_google_may_link', 10, 3);
add_filter('nsl_autolink_error_redirect_url', function () {
    return sn_account_url(['status' => 'google-exists']);
});
/** New Google accounts follow our own registration, so "Anyone can register" can stay off in WordPress. */
add_filter('nsl_is_register_allowed', function () {
    return sn_study_registration_open();
}, 20);
/** Always a Subscriber, and without the WordPress email that asks to choose a password. Our welcome follows the last step. */
function sn_google_new_learner($id) {
    $user = new WP_User($id);
    $user->set_role('subscriber');
    remove_action('register_new_user', 'wp_send_new_user_notifications');
    wp_new_user_notification($id, null, 'admin');
}
add_action('nsl_google_register_new_user', 'sn_google_new_learner');
