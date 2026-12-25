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
        <h2 id="sn-donate-form-heading">Donate with PayPal</h2>
        <p>Choose your donation amount on PayPal.</p>
        <a class="sn-donate-button" href="https://www.paypal.com/donate/?hosted_button_id=UXNAM9H875R5Y">Donate with PayPal</a>
      </section>
      <section class="sn-donate-card" aria-labelledby="sn-binance-heading">
        <h2 id="sn-binance-heading">Binance Pay</h2>
        <p>Send USDT through Binance Pay using the recipient email below. This is not a blockchain wallet address.</p>
        <input id="sn-binance-email" type="email" value="dzespina@gmail.com" readonly aria-label="Binance Pay recipient email">
        <button type="button" class="sn-donate-button" onclick="navigator.clipboard.writeText(document.getElementById('sn-binance-email').value).then(() => { this.textContent = 'Copied'; }).catch(() => { document.getElementById('sn-binance-email').select(); })">Copy email</button>
      </section>
      <section class="sn-donate-card" aria-labelledby="sn-bank-heading">
        <h2 id="sn-bank-heading">Bank transfer</h2>
        <p>Request bank details for a USD transfer.</p>
        <a class="sn-donate-button" href="mailto:info@spanishnova.com?subject=Donation%20-%20Bank%20transfer">Request bank details</a>
      </section>
    </div>
    <?php
}
