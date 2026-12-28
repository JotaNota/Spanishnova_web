<?php
if (!defined('ABSPATH')) exit;
/** Sign-in and email registration on the SpanishNova account page. WordPress owns users, passwords and sessions. */
function sn_account_url($args = []) {
    return spanishnova_tool('account', $args);
}
function sn_account_ip_key($action = 'signin') {
    $ip = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '';
    return 'sn_' . $action . '_' . substr(hash_hmac('sha256', $ip, wp_salt('nonce')), 0, 40);
}
function sn_account_messages() {
    return [
        'email-used' => 'We cannot create a new account with this email. If it is yours, sign in here or use “Forgot your password?”.',
        'google-exists' => 'You already have an account with this email. Sign in with your password. To use Google from now on, choose a new password first with “Forgot your password?”.',
        'signin-error' => 'The email or password is not correct. If you are new, create an account first.',
        'too-many' => 'Too many attempts. Please wait 15 minutes and try again.',
        'invalid' => 'Please enter your name and a valid email address.',
        'terms' => 'Please accept the Terms and Privacy Policy to create your account.',
        'password' => 'The password needs at least 8 characters, with letters and a number, and no backslash (\\).',
        'password-match' => 'The two passwords are not the same. Please type them again.',
        'error' => 'We could not process your request. Please try again.',
    ];
}
/** A new password as WordPress expects it (trimmed, still slashed), or '' when it is not acceptable. */
function sn_account_new_password($field) {
    $password = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    $plain = wp_unslash($password);
    $valid = strlen($plain) >= 8 && strlen($plain) <= 4096 && strpos($plain, '\\') === false
        && preg_match('/\p{L}/u', $plain) && preg_match('/[0-9]/', $plain);
    return $valid ? $password : '';
}
/** The same rule for the browser, in every field that sets a new password. */
function sn_account_new_password_attributes() {
    return 'type="password" autocomplete="new-password" minlength="8" pattern="(?=.*\p{L})(?=.*[0-9])[^\\\\]+" title="At least 8 characters, with letters and a number, and no backslash" required';
}
function sn_account_redirect($status, $view = '') {
    wp_safe_redirect(sn_account_url(array_filter(['view' => $view, 'status' => $status])));
    exit;
}

/** The account page is for guests; signed-in learners belong in My study. */
add_action('template_redirect', function () {
    if (spanishnova_active_tool() !== 'account') return;
    if (sn_account_needs_terms()) return;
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

/** Record the accepted Terms, send the welcome email and return the My study status. */
function sn_account_accept($id, $email) {
    update_user_meta($id, '_sn_terms_accepted_at', current_time('mysql', true));
    // Everybody joins the newsletter only through the button in the welcome email.
    $request = spanishnova_form_value('newsletter') === '1' ? spanishnova_newsletter_request($email, WEEK_IN_SECONDS) : null;
    $sent = sn_email_send_welcome($email, $request ? spanishnova_newsletter_link($request['id'], 'confirm', $request['token']) : '');
    return $request && $sent ? 'welcome-confirm' : 'welcome';
}
function sn_render_account_consent() {
    ?>
          <label class="sn-account-check"><input type="checkbox" name="terms" value="1" required> <span>I accept the <a href="<?php echo esc_url(home_url('/terms-of-use/')); ?>" target="_blank">Terms</a> and <a href="<?php echo esc_url(home_url('/privacy-and-cookies/')); ?>" target="_blank">Privacy Policy</a></span></label>
          <label class="sn-account-check"><input type="checkbox" name="newsletter" value="1" checked> <span>Yes, send me free Spanish lessons and tips by email</span></label>
    <?php
}

function sn_account_handle_register() {
    if (!sn_study_registration_open() || is_user_logged_in()) { wp_safe_redirect(spanishnova_tool('my-study')); exit; }
    if (!wp_verify_nonce(spanishnova_form_value('sn_account_nonce'), 'sn_account_register')
        || spanishnova_form_value('website') !== '') sn_account_redirect('error', 'create');
    $name = trim(sanitize_text_field(spanishnova_form_value('name')));
    $email = sanitize_email(spanishnova_form_value('email'));
    if ($name === '' || strlen($name) > 200 || !is_email($email)) sn_account_redirect('invalid', 'create');
    if (spanishnova_form_value('terms') !== '1') sn_account_redirect('terms', 'create');
    $password = sn_account_new_password('password');
    if ($password === '') sn_account_redirect('password', 'create');
    if ($password !== trim(is_string($_POST['password_repeat'] ?? null) ? $_POST['password_repeat'] : '')) sn_account_redirect('password-match', 'create');
    // Counts every attempt, so nobody can test long lists of addresses or send welcome emails in bulk.
    $key = sn_account_ip_key('register');
    $attempts = (int) get_transient($key);
    if ($attempts >= 10) sn_account_redirect('too-many', 'create');
    set_transient($key, $attempts + 1, 15 * MINUTE_IN_SECONDS);
    if (email_exists($email)) sn_account_redirect('email-used');

    // Learners are always Subscribers, whatever the site's default role is.
    $id = wp_insert_user([
        'user_login' => 'learner-' . strtolower(wp_generate_password(12, false)),
        'user_email' => wp_slash($email),
        'user_pass' => $password,
        'display_name' => wp_slash($name),
        'nickname' => wp_slash($name),
        'role' => 'subscriber',
    ]);
    if (is_wp_error($id)) {
        if ($id->get_error_code() === 'existing_user_email') sn_account_redirect('email-used');
        sn_account_redirect('error', 'create');
    }
    $status = sn_account_accept($id, $email);
    wp_new_user_notification($id, null, 'admin');

    // The account works even if the welcome email fails.
    $user = get_user_by('id', $id);
    wp_set_current_user($id);
    wp_set_auth_cookie($id, true);
    do_action('wp_login', $user->user_login, $user);
    wp_safe_redirect(spanishnova_tool('my-study', ['status' => $status]));
    exit;
}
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
    if (sn_account_needs_terms()) { sn_render_account_finish($status); return; }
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
      <p class="sn-study-note" data-sn-account-intro>Save your lessons and progress, and continue on any device.</p>
      <?php if ($message) : ?><p class="sn-account-message is-error" role="status"><?php echo esc_html($message); ?></p><?php endif; ?>
      <?php sn_render_google_button(); ?>
      <form class="sn-account-form"<?php if ($create) echo ' data-sn-register'; ?> method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php if ($create) : ?>
          <input type="hidden" name="action" value="sn_account_register">
          <?php wp_nonce_field('sn_account_register', 'sn_account_nonce'); ?>
          <div class="sn-engagement-hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="sn-account-step" data-sn-step>
          <label>Name <input name="name" autocomplete="name" maxlength="50" required></label>
          <label>Email <input type="email" name="email" autocomplete="email" required></label>
          <button type="button" data-sn-step-next hidden>Continue</button>
          </div>
          <div class="sn-account-step" data-sn-step>
          <button type="button" class="sn-account-back" data-sn-step-back hidden>&larr; Back</button>
          <label>Password <input name="password" <?php echo sn_account_new_password_attributes(); ?> aria-describedby="sn-password-help"></label>
          <p class="sn-password-hint" id="sn-password-help" data-sn-password-hint role="status">At least 8 characters, with letters and a number.</p>
          <label>Repeat password <input type="password" name="password_repeat" autocomplete="new-password" aria-describedby="sn-repeat-help" required></label>
          <p class="sn-password-hint" id="sn-repeat-help" data-sn-repeat-hint role="status"></p>
          <?php sn_render_account_consent(); ?>
          <button type="submit">Create account</button>
          </div>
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
