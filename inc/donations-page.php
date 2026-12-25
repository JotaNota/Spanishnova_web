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
        <svg class="sn-payment-icon" viewBox="0 0 32 32" width="36" height="36" aria-hidden="true" fill="#003087"><path d="M9 3h12c6 0 8 4 7 9-1 6-5 9-11 9h-4l-2 8H5L9 3zm5 6-1 6h5c3 0 4-2 4-4 0-1-1-2-3-2z"/><path fill="#009cde" d="M15 17h5c5 0 8-2 10-5 1 7-3 12-9 12h-3l-1 6h-5z"/></svg><h2 id="sn-donate-form-heading">PayPal</h2>
        <p>Choose your donation amount on PayPal.</p>
        <a class="sn-donate-button" href="https://www.paypal.com/donate/?hosted_button_id=UXNAM9H875R5Y">Donate with PayPal</a>
      </section>
      <section class="sn-donate-card" aria-labelledby="sn-binance-heading">
        <svg class="sn-payment-icon" viewBox="0 0 32 32" width="36" height="36" aria-hidden="true" fill="#d4a000"><path d="m16 2 7 7-3 3-4-4-4 4-3-3zm0 28-7-7 3-3 4 4 4-4 3 3zM2 16l4-4 4 4-4 4zm20 0 4-4 4 4-4 4zm-10 0 4-4 4 4-4 4z"/></svg><h2 id="sn-binance-heading">Binance Pay</h2>
        <p>Donate in USDT using your Binance account.</p>
        <button type="button" class="sn-donate-button" onclick="document.getElementById('sn-binance-dialog').showModal()">Donate with Binance</button>
        <dialog id="sn-binance-dialog" aria-labelledby="sn-binance-dialog-title">
          <h2 id="sn-binance-dialog-title">Donate with Binance Pay</h2>
          <p>Open Binance Pay, choose Send, enter the recipient email and select USDT. This is not a blockchain wallet address.</p>
          <label for="sn-binance-email">Recipient email</label>
          <input id="sn-binance-email" type="email" value="dzespina@gmail.com" readonly>
          <button type="button" class="sn-donate-button" onclick="const field=document.getElementById('sn-binance-email');field.select();if(navigator.clipboard){navigator.clipboard.writeText(field.value).then(()=>{this.textContent='Copied';}).catch(()=>{});}">Copy email</button>
          <button type="button" class="sn-donate-close" onclick="this.closest('dialog').close()">Close</button>
        </dialog>
      </section>
      <section class="sn-donate-card" aria-labelledby="sn-bank-heading">
        <svg class="sn-payment-icon" viewBox="0 0 32 32" width="36" height="36" aria-hidden="true" fill="#514a44"><path d="M2 11 16 3l14 8v3H2zm3 5h4v10H5zm9 0h4v10h-4zm9 0h4v10h-4zM2 28h28v3H2z"/></svg><h2 id="sn-bank-heading">Bank transfer</h2>
        <p>Request bank details for a USD transfer.</p>
        <a class="sn-donate-button" href="<?php echo esc_url(add_query_arg('inquiry', 'bank-transfer', home_url('/contact/'))); ?>">Request bank details</a>
      </section>
    </div>
    <?php
}
