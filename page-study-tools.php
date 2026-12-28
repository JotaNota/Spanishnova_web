<?php
if (!defined('ABSPATH')) exit;
$tool = spanishnova_active_tool();
if ($tool === 'newsletter') {
    nocache_headers();
    header('Referrer-Policy: no-referrer');
}
get_header();
?>
<main class="sn-tools-page">
  <section class="sn-tools-panel">
    <?php if ($tool === 'level-test') : ?>
      <h1>Free Spanish level test</h1>
      <p>Choose, write, put words in order and find mistakes. The test adapts to your answers and tells you which level and module to start with.</p>
      <p class="sn-study-note">It covers written grammar and reading. It is a guide, not an official certificate.</p>
      <div class="sn-level-test" data-sn-level-test tabindex="-1"></div>
      <noscript><p>Enable JavaScript to take the test.</p></noscript>
      <script type="application/json" data-sn-level-test-data><?php echo wp_json_encode(spanishnova_level_test_data(), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
    <?php elseif ($tool === 'account') : ?>
      <?php sn_render_account_page(); ?>
    <?php elseif ($tool === 'profile') : ?>
      <?php sn_render_profile_page(); ?>
    <?php elseif ($tool === 'my-study') : ?>
      <h1>My study</h1>
      <?php $signed_in = sn_study_accounts_enabled() && is_user_logged_in(); ?>
      <?php
      $study_status = is_string($_GET['status'] ?? null) ? sanitize_key(wp_unslash($_GET['status'])) : '';
      if ($signed_in && in_array($study_status, ['welcome', 'welcome-confirm'], true)) : ?>
        <p class="sn-account-message" role="status">Your account is ready.<?php if ($study_status === 'welcome-confirm') echo ' To receive the free lessons, press the button in the email we sent you.'; ?></p>
      <?php endif; ?>
      <?php if ($signed_in) : ?>
        <div class="sn-study-import" data-sn-import hidden>
          <p data-sn-import-text></p>
          <button type="button" data-sn-import-button>Add to my account</button>
        </div>
      <?php elseif (sn_study_accounts_enabled()) : ?>
        <div class="sn-study-auth">
          <p class="sn-study-note">Sign in or create an account to keep your progress on any device.</p>
          <a class="sn-study-auth-button" href="<?php echo esc_url(sn_account_url()); ?>">Sign in or register</a>
        </div>
      <?php endif; ?>
      <div data-sn-study class="sn-study-dashboard">
        <p data-sn-study-status role="status"></p>
        <p data-sn-study-link-status role="status"></p>
        <div class="sn-study-resume" data-sn-resume hidden><h2>Continue learning</h2><a data-sn-resume-link></a><small class="sn-resume-place" data-sn-resume-place></small></div>
        <?php $study_levels = sn_study_levels(); ?>
        <div class="sn-study-tabs" role="tablist" aria-label="My study">
          <?php if ($study_levels) : ?><button type="button" role="tab" id="sn-tab-levels" aria-controls="sn-panel-levels" aria-selected="true">Levels</button><?php endif; ?>
          <button type="button" role="tab" id="sn-tab-saved" aria-controls="sn-panel-saved" aria-selected="<?php echo $study_levels ? 'false' : 'true'; ?>">Saved <span data-sn-count="saved"></span></button>
          <button type="button" role="tab" id="sn-tab-completed" aria-controls="sn-panel-completed" aria-selected="false">Completed <span data-sn-count="completed"></span></button>
        </div>
        <?php if ($study_levels) : ?><div class="sn-study-panel" role="tabpanel" id="sn-panel-levels" aria-labelledby="sn-tab-levels"><?php sn_render_study_levels($study_levels); ?></div><?php endif; ?>
        <div class="sn-study-panel sn-study-card" role="tabpanel" id="sn-panel-saved" aria-labelledby="sn-tab-saved"<?php if ($study_levels) echo ' hidden'; ?>><?php sn_render_study_list_tools('saved'); ?><div data-sn-list="saved"></div></div>
        <div class="sn-study-panel sn-study-card" role="tabpanel" id="sn-panel-completed" aria-labelledby="sn-tab-completed" hidden><?php sn_render_study_list_tools('completed'); ?><div data-sn-list="completed"></div></div>
        <div class="sn-study-footer">
          <?php if ($signed_in) : ?>
            <span><?php echo esc_html(wp_get_current_user()->display_name); ?></span>
            <a href="<?php echo esc_url(wp_logout_url(spanishnova_tool('my-study'))); ?>">Sign out</a>
          <?php endif; ?>
        </div>
      </div>
      <noscript><p>Enable JavaScript to view your study data.</p></noscript>
    <?php else : ?>
      <h1>SpanishNova newsletter</h1>
      <?php
      $mode = isset($_GET['mode']) && is_string($_GET['mode']) ? sanitize_key(wp_unslash($_GET['mode'])) : '';
      $id = isset($_GET['id']) && is_scalar($_GET['id']) ? absint($_GET['id']) : 0;
      $status = isset($_GET['status']) && is_string($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
      $messages = [
        'check-email'=>'Check your email for a confirmation link if your address is not already subscribed.',
        'confirmed'=>'Your subscription is confirmed.',
        'unsubscribed'=>'You have been unsubscribed.',
        'invalid'=>'This link is invalid or has expired. Request a new subscription link below.',
        'error'=>'We could not process your request. Try again later or contact SpanishNova.',
      ];
      if (isset($messages[$status])) : ?><p role="status"><?php echo esc_html($messages[$status]); ?></p><?php endif;
      if ($id && in_array($mode,['confirm','unsubscribe'],true)) : ?>
        <p><?php echo $mode==='confirm' ? 'Confirm that you want to receive SpanishNova updates.' : 'Confirm that you want to unsubscribe from SpanishNova updates.'; ?></p>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
          <input type="hidden" name="action" value="sn_newsletter_token">
          <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
          <input type="hidden" name="mode" value="<?php echo esc_attr($mode); ?>">
          <label data-sn-token-label>Confirmation code (from the link in your email)<input name="token" data-sn-token required autocomplete="off" minlength="48" maxlength="48" pattern="[A-Za-z0-9]{48}"></label>
          <?php wp_nonce_field('sn_newsletter_' . $id . '_' . $mode, 'sn_token_nonce'); ?>
          <button type="submit"><?php echo $mode==='confirm' ? 'Confirm subscription' : 'Unsubscribe'; ?></button>
        </form>
      <?php else : ?>
        <?php if ($mode) : ?><p>This link is invalid or has expired.</p><?php endif; ?>
        <p>Receive new lessons and learning resources by email.</p>
        <?php spanishnova_newsletter_form(); ?>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</main>
<?php get_footer(); ?>
