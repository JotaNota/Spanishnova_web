<?php
if (!defined('ABSPATH')) exit;

function spanishnova_is_donations_page() {
    return is_page(['donations', 'donate']);
}
add_action('template_redirect', function () {
    if (spanishnova_is_donations_page()) nocache_headers();
});

/** No payment processor is configured. Collect a request, never payment/card details. */
function spanishnova_donation_amount($raw) {
    if (!is_string($raw)) return '';
    $amount = trim(wp_unslash($raw));
    if (!preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D', $amount) || (float)$amount < 1) return '';
    return number_format((float)$amount, 2, '.', '');
}
function spanishnova_donation_result() {
    $amount = spanishnova_donation_amount($_POST['sn_donation_amount'] ?? '');
    if ($amount === '') return ['message'=>'Please enter a valid amount.', 'status'=>400];
    return spanishnova_contact_result(
        ['subject'=>'SpanishNova — Donation request'],
        'Donation request: USD ' . $amount . '. Please reply with payment instructions.'
    );
}
function spanishnova_handle_donation_request() {
    $result = spanishnova_donation_result();
    $page_id = isset($_POST['sn_donation_page']) && is_string($_POST['sn_donation_page']) ? absint($_POST['sn_donation_page']) : 0;
    $page = $page_id ? get_post($page_id) : null;
    $url = $page instanceof WP_Post && $page->post_type === 'page' &&
        $page->post_status === 'publish' && !$page->post_password &&
        in_array($page->post_name, ['donations','donate'], true) ? get_permalink($page) : home_url('/donations/');
    wp_safe_redirect(add_query_arg('sn_donation_status', $result['status'] === 200 ? 'sent' : 'error', $url) . '#sn-donate-form', 303);
    exit;
}
add_action('admin_post_spanishnova_donation_request', 'spanishnova_handle_donation_request');
add_action('admin_post_nopriv_spanishnova_donation_request', 'spanishnova_handle_donation_request');

function spanishnova_render_donations_content() {
    $file = get_template_directory() . '/content/wordpress-pages/donations.html';
    if (post_password_required() || !is_readable($file)) { the_content(); return; }
    $status = isset($_GET['sn_donation_status']) && is_string($_GET['sn_donation_status']) ? sanitize_key(wp_unslash($_GET['sn_donation_status'])) : '';
    ?>
    <div id="sn-donate-layout">
      <?php readfile($file); // Trusted theme fragment. ?>
      <section class="sn-donate-card sn-donate-card--form" id="sn-donate-form" aria-labelledby="sn-donate-form-heading">
        <h2 id="sn-donate-form-heading">Donation request</h2>
        <?php if ($status === 'sent') : ?>
          <p role="status">Thank you! We received your request and will email you payment instructions. No payment has been taken.</p>
          <a href="<?php echo esc_url(get_permalink()); ?>#sn-donate-form">Send another request</a>
        <?php else : ?>
          <p>Choose an amount and enter your email. We'll send you payment instructions.</p>
          <?php if ($status === 'error') : ?><p role="alert">Your request could not be sent. Please check the details and try again.</p><?php endif; ?>
          <form class="sn-donate-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <input type="hidden" name="action" value="spanishnova_donation_request">
            <input type="hidden" name="sn_donation_page" value="<?php echo esc_attr(get_the_ID()); ?>">
            <?php wp_nonce_field('spanishnova_contact', 'nonce', false); ?>
            <div class="sn-contact-hp" aria-hidden="true"><label for="sn-donation-website">Website</label><input id="sn-donation-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <label for="sn-donation-amount">Amount (USD)</label>
            <input id="sn-donation-amount" type="number" name="sn_donation_amount" min="1" max="99999.99" step="0.01" inputmode="decimal" placeholder="5.00" required>
            <label for="sn-donation-email">Your email</label>
            <input id="sn-donation-email" name="email" type="email" autocomplete="email" maxlength="254" required>
            <button class="sn-donate-button" type="submit">Request payment details</button>
          </form>
          <p class="sn-donate-note">No payment is charged when you submit this form.</p>
        <?php endif; ?>
      </section>
    </div>
    <?php
}
