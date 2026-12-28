<?php
if (!defined('ABSPATH')) exit;
/** Sign-in and email registration on the SpanishNova account page. WordPress owns users, passwords and sessions. */
function sn_account_url($args = []) {
    return spanishnova_tool('account', $args);
}
function sn_account_ip_key() {
    $ip = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '';
    return 'sn_signin_' . substr(hash_hmac('sha256', $ip, wp_salt('nonce')), 0, 40);
}
function sn_account_messages() {
    return [
        'check-email' => 'Check your email. If the address is new, we sent a link to choose your password. If you already have an account, sign in or reset your password.',
        'signin-error' => 'The email or password is not correct. If you are new, create an account first.',
        'too-many' => 'Too many attempts. Please wait 15 minutes and try again.',
        'wait' => 'Please wait a minute before trying again.',
        'invalid' => 'Please enter your name and a valid email address.',
        'terms' => 'Please accept the Terms and Privacy Policy to create your account.',
        'mail-error' => 'We could not send the email, so the account was not created. Please try again later.',
        'error' => 'We could not process your request. Please try again.',
    ];
}
function sn_account_redirect($status, $view = '') {
    wp_safe_redirect(sn_account_url(array_filter(['view' => $view, 'status' => $status])));
    exit;
}

/** The account page is for guests; signed-in learners belong in My study. */
add_action('template_redirect', function () {
    if (spanishnova_active_tool() !== 'account') return;
    if (!sn_study_accounts_enabled() || is_user_logged_in()) {
        wp_safe_redirect(spanishnova_tool('my-study'));
        exit;
    }
});

function sn_account_handle_signin() {
    if (!sn_study_accounts_enabled() || is_user_logged_in()) { wp_safe_redirect(spanishnova_tool('my-study')); exit; }
    if (!wp_verify_nonce(spanishnova_form_value('sn_account_nonce'), 'sn_account_signin')) sn_account_redirect('error');
    $key = sn_account_ip_key();
    $failures = (int) get_transient($key);
    if ($failures >= 10) sn_account_redirect('too-many');
    $user = wp_signon([
        'user_login' => trim(spanishnova_form_value('email')),
        // WordPress stores and checks passwords as submitted, still slashed.
        'user_password' => is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
        'remember' => spanishnova_form_value('remember') === '1',
    ]);
    if (is_wp_error($user)) {
        set_transient($key, $failures + 1, 15 * MINUTE_IN_SECONDS);
        sn_account_redirect('signin-error');
    }
    delete_transient($key);
    wp_safe_redirect(spanishnova_tool('my-study'));
    exit;
}
add_action('admin_post_nopriv_sn_account_signin', 'sn_account_handle_signin');
add_action('admin_post_sn_account_signin', 'sn_account_handle_signin');

function sn_account_handle_register() {
    if (!sn_study_registration_open() || is_user_logged_in()) { wp_safe_redirect(spanishnova_tool('my-study')); exit; }
    if (!wp_verify_nonce(spanishnova_form_value('sn_account_nonce'), 'sn_account_register')
        || spanishnova_form_value('website') !== '') sn_account_redirect('error', 'create');
    $name = trim(sanitize_text_field(spanishnova_form_value('name')));
    $email = sanitize_email(spanishnova_form_value('email'));
    if ($name === '' || strlen($name) > 200 || !is_email($email)) sn_account_redirect('invalid', 'create');
    if (spanishnova_form_value('terms') !== '1') sn_account_redirect('terms', 'create');
    if (!spanishnova_public_rate_limit('register')) sn_account_redirect('wait', 'create');
    // Same answer as a new address: never reveal who has an account.
    if (email_exists($email)) sn_account_redirect('check-email');

    $mail_failed = false;
    $watch = static function () use (&$mail_failed) { $mail_failed = true; };
    // Set the public name before anything can show the generated username.
    $public_name = static function ($data) use ($name) { $data['display_name'] = $name; return $data; };
    // Learners are always Subscribers, whatever the site's default role is.
    $role = static function () { return 'subscriber'; };
    add_filter('pre_option_default_role', $role);
    add_action('wp_mail_failed', $watch);
    add_filter('wp_pre_insert_user_data', $public_name);
    // Core creates the user and emails the link to choose a password.
    $id = register_new_user('learner-' . strtolower(wp_generate_password(12, false)), $email);
    remove_filter('wp_pre_insert_user_data', $public_name);
    remove_action('wp_mail_failed', $watch);
    remove_filter('pre_option_default_role', $role);
    if (is_wp_error($id)) sn_account_redirect('error', 'create');
    if ($mail_failed) {
        // Without the email nobody can use this new account, and it would block a second try.
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($id);
        sn_account_redirect('mail-error', 'create');
    }
    wp_update_user(['ID' => $id, 'nickname' => wp_slash($name)]);
    update_user_meta($id, '_sn_terms_accepted_at', current_time('mysql', true));
    // Joins the newsletter once the learner opens the emailed link, which proves the address is theirs.
    if (spanishnova_form_value('newsletter') === '1') update_user_meta($id, '_sn_newsletter_optin', current_time('mysql', true));
    sn_account_redirect('check-email');
}
add_action('after_password_reset', function ($user) {
    if (!$user instanceof WP_User || !get_user_meta($user->ID, '_sn_newsletter_optin', true)) return;
    if (spanishnova_newsletter_add_confirmed($user->user_email)) delete_user_meta($user->ID, '_sn_newsletter_optin');
});
add_action('admin_post_nopriv_sn_account_register', 'sn_account_handle_register');
add_action('admin_post_sn_account_register', 'sn_account_handle_register');

/** Learners do not need the WordPress toolbar. */
add_filter('show_admin_bar', function ($show) {
    return sn_study_accounts_enabled() && !current_user_can('edit_posts') ? false : $show;
});

function sn_render_google_button() {
    if (!shortcode_exists('nextend_social_login')) return;
    // Nextend prints nothing until its Google provider is configured and enabled.
    $button = trim(do_shortcode('[nextend_social_login provider="google" redirect="' . esc_url(spanishnova_tool('my-study')) . '" customlabel="Continue with {{providerName}}"]'));
    if ($button !== '') echo '<div class="sn-account-google">' . $button . '</div><p class="sn-account-or"><span>or</span></p>';
}

function sn_render_account_page() {
    $view = is_string($_GET['view'] ?? null) ? sanitize_key(wp_unslash($_GET['view'])) : '';
    $status = is_string($_GET['status'] ?? null) ? sanitize_key(wp_unslash($_GET['status'])) : '';
    $open = sn_study_registration_open();
    $create = $view === 'create' && $open;
    $message = sn_account_messages()[$status] ?? '';
    ?>
    <div class="sn-account">
      <h1><?php echo $create ? 'Create your account' : 'Sign in'; ?></h1>
      <?php if ($open) : ?>
        <nav class="sn-account-tabs" aria-label="Account options">
          <a href="<?php echo esc_url(sn_account_url()); ?>"<?php if (!$create) echo ' aria-current="page"'; ?>>Sign in</a>
          <a href="<?php echo esc_url(sn_account_url(['view' => 'create'])); ?>"<?php if ($create) echo ' aria-current="page"'; ?>>I'm new: create account</a>
        </nav>
      <?php endif; ?>
      <p class="sn-study-note">Save your lessons and progress, and continue on any device.</p>
      <?php if ($message) : ?><p class="sn-account-message<?php echo $status === 'check-email' ? '' : ' is-error'; ?>" role="status"><?php echo esc_html($message); ?></p><?php endif; ?>
      <?php sn_render_google_button(); ?>
      <form class="sn-account-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php if ($create) : ?>
          <input type="hidden" name="action" value="sn_account_register">
          <?php wp_nonce_field('sn_account_register', 'sn_account_nonce'); ?>
          <div class="sn-engagement-hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
          <label>Name <input name="name" autocomplete="name" maxlength="50" required></label>
          <label>Email <input type="email" name="email" autocomplete="email" required></label>
          <label class="sn-account-check"><input type="checkbox" name="terms" value="1" required> <span>I accept the <a href="<?php echo esc_url(home_url('/terms-of-use/')); ?>" target="_blank">Terms</a> and <a href="<?php echo esc_url(home_url('/privacy-and-cookies/')); ?>" target="_blank">Privacy Policy</a></span></label>
          <label class="sn-account-check"><input type="checkbox" name="newsletter" value="1" checked> <span>Yes, send me free Spanish lessons and tips by email</span></label>
          <p class="sn-study-note">We will email you a link to choose your password.</p>
          <button type="submit">Create account</button>
        <?php else : ?>
          <input type="hidden" name="action" value="sn_account_signin">
          <?php wp_nonce_field('sn_account_signin', 'sn_account_nonce'); ?>
          <label>Email <input name="email" autocomplete="username" autocapitalize="none" required></label>
          <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
          <label class="sn-account-remember"><input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
          <button type="submit">Sign in</button>
          <p><a href="<?php echo esc_url(wp_lostpassword_url()); ?>">Forgot your password?</a></p>
        <?php endif; ?>
      </form>
    </div>
    <?php
}

/** Published lessons of each level and module; the browser or account supplies the completed ones. */
function sn_study_levels() {
    $links = spanishnova_learning_level_links();
    $levels = [];
    foreach (sn_curriculum_index() as $slug => $rows) {
        if (!$rows || empty($links[$slug])) continue;
        $modules = [];
        foreach ($rows as $row) {
            $number = (int) $row['module'];
            if (!isset($modules[$number])) $modules[$number] = ['label' => $row['module_label'], 'ids' => []];
            $modules[$number]['ids'][$row['id']] = (int) $row['id'];
        }
        $levels[$slug] = $links[$slug] + ['modules' => $modules, 'ids' => array_unique(array_map('intval', array_column($rows, 'id')))];
    }
    return $levels;
}
function sn_render_progress($ids, $label) {
    return '<span class="sn-progress" data-sn-progress-ids="' . esc_attr(implode(',', $ids)) . '">'
        . '<span class="sn-progress-count" data-sn-progress-count>0 of ' . count($ids) . '</span>'
        . '<span class="sn-progress-bar" role="progressbar" aria-label="' . esc_attr($label . ' completed lessons') . '" aria-valuemin="0" aria-valuemax="' . count($ids) . '" aria-valuenow="0"><span></span></span></span>';
}
function sn_render_study_levels($levels) {
    foreach ($levels as $level) {
        echo '<details class="sn-study-level"><summary><strong>' . esc_html($level['label']) . '</strong>' . sn_render_progress($level['ids'], $level['label']) . '</summary><ul>';
        foreach ($level['modules'] as $number => $module) {
            echo '<li><a href="' . esc_url($level['url'] . '#sn-module-' . $number) . '">' . esc_html($number . '. ' . $module['label']) . '</a>' . sn_render_progress($module['ids'], $module['label']) . '</li>';
        }
        echo '</ul></details>';
    }
}

/** Filter and search for Saved and Completed; shown by the script when there are lessons. */
function sn_render_study_list_tools($kind) {
    echo '<div class="sn-list-tools" data-sn-list-tools="' . esc_attr($kind) . '" hidden><div role="group" aria-label="Filter lessons">';
    foreach (['all' => 'All', 'course' => 'Course', 'extra' => 'Extra'] as $value => $label) {
        echo '<button type="button" data-sn-filter="' . esc_attr($value) . '" aria-pressed="' . ($value === 'all' ? 'true' : 'false') . '">' . esc_html($label) . ' <span></span></button>';
    }
    echo '</div><input type="search" data-sn-list-search placeholder="Search lessons..." aria-label="' . esc_attr('Search ' . $kind . ' lessons') . '"></div>';
}
