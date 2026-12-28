<?php
if (!defined('ABSPATH')) exit;

/** Private, administrator-only subscription list. No public REST or archive. */
add_action('init', function () {
    $caps = [];
    foreach (['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts'] as $cap) $caps[$cap] = 'manage_options';
    $caps['create_posts'] = 'do_not_allow';
    register_post_type('sn_subscriber', [
        'labels'=>['name'=>'Newsletter subscribers','singular_name'=>'Newsletter subscriber'],
        'public'=>false,'publicly_queryable'=>false,'show_ui'=>true,'show_in_rest'=>false,'exclude_from_search'=>true,
        'has_archive'=>false,'rewrite'=>false,'query_var'=>false,'supports'=>['title'],
        'capabilities'=>$caps,'map_meta_cap'=>false,
    ]);
});
function spanishnova_newsletter_form() {
    ?>
    <form class="sn-newsletter-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
      <input type="hidden" name="action" value="sn_subscribe">
      <?php wp_nonce_field('sn_subscribe', 'sn_subscribe_nonce'); ?>
      <div class="sn-engagement-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <label>Email address <input type="email" name="email" maxlength="254" autocomplete="email" required></label>
      <label class="sn-newsletter-consent"><input type="checkbox" name="consent" value="1" required> I agree to receive SpanishNova updates by email. I can unsubscribe at any time.</label>
      <button type="submit">Subscribe</button>
    </form>
    <?php
}
function spanishnova_newsletter_redirect($status) {
    wp_safe_redirect(spanishnova_tool('newsletter', ['status'=>$status])); exit;
}
function spanishnova_newsletter_link($id, $mode, $token) {
    return spanishnova_tool('newsletter', ['mode'=>$mode,'id'=>$id]) . '#sn_token=' . rawurlencode($token);
}
function spanishnova_subscribe() {
    if (!wp_verify_nonce(spanishnova_form_value('sn_subscribe_nonce'), 'sn_subscribe') || spanishnova_form_value('website')
        || spanishnova_form_value('consent') !== '1') spanishnova_newsletter_redirect('error');
    $email = strtolower(sanitize_email(spanishnova_form_value('email')));
    if (!is_email($email) || strlen($email)>254 || !spanishnova_public_rate_limit('newsletter')) spanishnova_newsletter_redirect('error');
    $key = hash_hmac('sha256', $email, wp_salt('auth'));
    // Prevent repeated requests for the same email from repeatedly sending mail.
    $rate_key = 'sn_nl_' . substr($key, 0, 40);
    if (get_transient($rate_key)) spanishnova_newsletter_redirect('check-email');
    set_transient($rate_key, 1, 300);
    // A unique option lock avoids simultaneous duplicate subscription records.
    $lock = 'sn_nl_lock_' . substr($key, 0, 40);
    if (!add_option($lock, time(), '', false)) {
        if ((int)get_option($lock) < time()-600) delete_option($lock);
        spanishnova_newsletter_redirect('check-email');
    }
    $found = get_posts(['post_type'=>'sn_subscriber','post_status'=>['pending','publish'],'posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_sn_email_key','meta_value'=>$key]);
    $id = $found ? (int)$found[0] : 0;
    // Keep existing confirmed subscribers and their unsubscribe token intact.
    if ($id && get_post_status($id)==='publish') {
        delete_option($lock); spanishnova_newsletter_redirect('check-email');
    }
    if (!$id) {
        $id = wp_insert_post(['post_type'=>'sn_subscriber','post_status'=>'pending','post_title'=>$email,'post_name'=>'subscriber-' . substr($key,0,32),'meta_input'=>['_sn_email_key'=>$key]], true);
        if (is_wp_error($id) || !$id) { delete_option($lock); spanishnova_newsletter_redirect('error'); }
    }
    $token = wp_generate_password(48, false, false);
    update_post_meta($id, '_sn_token_hash', hash('sha256', $token));
    update_post_meta($id, '_sn_token_expiry', time()+2*DAY_IN_SECONDS);
    $confirm = spanishnova_newsletter_link($id, 'confirm', $token);
    $unsubscribe = spanishnova_newsletter_link($id, 'unsubscribe', $token);
    $sent = wp_mail($email, 'Confirm your SpanishNova newsletter subscription',
        "Confirm your subscription to SpanishNova updates:\n" . $confirm . "\n\nThis link expires in 48 hours.\nCancel or unsubscribe at any time:\n" . $unsubscribe . "\n\nIf you did not request this, ignore this email.");
    delete_option($lock);
    spanishnova_newsletter_redirect($sent ? 'check-email' : 'error');
}
add_action('admin_post_sn_subscribe', 'spanishnova_subscribe');
add_action('admin_post_nopriv_sn_subscribe', 'spanishnova_subscribe');
/** Add an address its owner has already verified, such as a new account after its emailed link. */
function spanishnova_newsletter_add_confirmed($email) {
    $email = strtolower(sanitize_email($email));
    if (!is_email($email)) return false;
    $key = hash_hmac('sha256', $email, wp_salt('auth'));
    $found = get_posts(['post_type'=>'sn_subscriber','post_status'=>['pending','publish'],'posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_sn_email_key','meta_value'=>$key]);
    $id = $found ? (int)$found[0] : 0;
    if ($id && get_post_status($id)==='publish') return true;
    $id = $id ? wp_update_post(['ID'=>$id,'post_status'=>'publish'], true)
        : wp_insert_post(['post_type'=>'sn_subscriber','post_status'=>'publish','post_title'=>$email,'post_name'=>'subscriber-' . substr($key,0,32),'meta_input'=>['_sn_email_key'=>$key]], true);
    if (is_wp_error($id) || !$id) return false;
    // Campaigns build each unsubscribe link from this hash.
    if (!get_post_meta($id, '_sn_token_hash', true)) update_post_meta($id, '_sn_token_hash', hash('sha256', wp_generate_password(48, false, false)));
    update_post_meta($id, '_sn_confirmed_at', current_time('mysql', true));
    return true;
}
function spanishnova_newsletter_valid_token($id, $mode, $token) {
    if (!$id || !in_array($mode, ['confirm','unsubscribe'], true) || !preg_match('/^[a-zA-Z0-9]{48}$/D', $token)) return false;
    $post = get_post($id);
    if (!$post || $post->post_type !== 'sn_subscriber' || !in_array($post->post_status,['pending','publish'],true)) return false;
    $hash = get_post_meta($id, '_sn_token_hash', true);
    if (!$hash) return false;
    $campaign_token=substr(hash_hmac('sha256','unsubscribe:'.$id.':'.$hash,wp_salt('auth')),0,48);
    if(!hash_equals((string)$hash,hash('sha256',$token))&&!($mode==='unsubscribe'&&hash_equals($campaign_token,$token)))return false;
    if ($mode === 'confirm' && $post->post_status === 'pending' && (int)get_post_meta($id,'_sn_token_expiry',true) < time()) return false;
    return true;
}
function spanishnova_newsletter_token_action() {
    $id = absint(spanishnova_form_value('id'));
    $mode = sanitize_key(spanishnova_form_value('mode'));
    $token = spanishnova_form_value('token');
    if (!wp_verify_nonce(spanishnova_form_value('sn_token_nonce'), 'sn_newsletter_' . $id . '_' . $mode)
        || !spanishnova_newsletter_valid_token($id,$mode,$token)) spanishnova_newsletter_redirect('invalid');
    if ($mode === 'unsubscribe') {
        $removed = wp_delete_post($id, true);
        spanishnova_newsletter_redirect($removed ? 'unsubscribed' : 'error');
    }
    $updated = wp_update_post(['ID'=>$id,'post_status'=>'publish'], true);
    if (is_wp_error($updated) || !$updated) spanishnova_newsletter_redirect('error');
    update_post_meta($id, '_sn_confirmed_at', current_time('mysql', true));
    spanishnova_newsletter_redirect('confirmed');
}
add_action('admin_post_sn_newsletter_token', 'spanishnova_newsletter_token_action');
add_action('admin_post_nopriv_sn_newsletter_token', 'spanishnova_newsletter_token_action');
