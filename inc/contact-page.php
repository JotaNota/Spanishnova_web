<?php
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function () {
    if (is_page('contact')) nocache_headers();
});
function spanishnova_handle_contact_page() {
    $result = spanishnova_contact_result();
    wp_safe_redirect(add_query_arg('sn_contact_status', $result['status'] === 200 ? 'sent' : 'error', home_url('/contact/')), 303);
    exit;
}
add_action('admin_post_spanishnova_contact_page', 'spanishnova_handle_contact_page');
add_action('admin_post_nopriv_spanishnova_contact_page', 'spanishnova_handle_contact_page');

function spanishnova_render_contact_content() {
    $file = get_template_directory() . '/content/wordpress-pages/contact.html';
    if (post_password_required() || !is_readable($file)) { the_content(); return; }
    $status = isset($_GET['sn_contact_status']) && is_string($_GET['sn_contact_status']) ? sanitize_key(wp_unslash($_GET['sn_contact_status'])) : '';
    ?>
    <div id="sn-contact-layout">
      <section class="sn-inquiry-section" aria-label="Contact form">
        <?php if ($status === 'sent') : ?>
          <p role="status">Message sent. Thank you!</p>
          <a href="<?php echo esc_url(home_url('/contact/')); ?>">Send another message</a>
        <?php else : ?>
          <?php if ($status === 'error') : ?><p role="alert">Your message could not be sent. Please try again.</p><?php endif; ?>
          <form class="sn-inquiry-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="spanishnova_contact_page">
            <?php wp_nonce_field('spanishnova_contact', 'nonce', false); ?>
            <div class="sn-contact-hp" aria-hidden="true"><label for="sn-page-contact-website">Website</label><input type="text" id="sn-page-contact-website" name="website" tabindex="-1" autocomplete="off"></div>
            <label for="sn-page-contact-name">Name</label>
            <input id="sn-page-contact-name" type="text" name="name" autocomplete="name" maxlength="120" required>
            <label for="sn-page-contact-email">Email</label>
            <input id="sn-page-contact-email" type="email" name="email" autocomplete="email" maxlength="254" required>
            <label for="sn-page-contact-message">Message</label>
            <textarea id="sn-page-contact-message" name="message" rows="5" maxlength="3000" required><?php if (isset($_GET['inquiry']) && $_GET['inquiry'] === 'bank-transfer') echo esc_textarea('Hello, I would like to request the bank details to make a donation in USD.'); ?></textarea>
            <button type="submit">Send message</button>
          </form>
        <?php endif; ?>
      </section>
      <?php
      // Trusted theme fragment; resolve the actual published Classes page.
      $html = file_get_contents($file);
      if (is_string($html)) echo str_replace('href="/classes/"', 'href="' . esc_url(spanishnova_classes_url()) . '"', $html);
      ?>
    </div>
    <?php
}
