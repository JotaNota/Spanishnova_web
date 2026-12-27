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
      <p>Answer 24 questions from basic to advanced written Spanish. Your result suggests a starting level; it does not certify CEFR proficiency or assess speaking and listening.</p>
      <form data-sn-level-test>
        <?php foreach (spanishnova_level_test_questions() as $level=>$questions) : ?>
          <fieldset class="sn-test-group" tabindex="-1" data-level="<?php echo esc_attr($level); ?>">
            <legend><?php echo esc_html($level); ?></legend>
            <?php foreach ($questions as $index=>$question) : ?>
              <fieldset class="sn-test-question" data-answer="<?php echo esc_attr($question[2]); ?>">
                <legend><?php echo esc_html($question[0]); ?></legend>
                <?php foreach ($question[1] as $number=>$option) : ?>
                  <label><input type="radio" name="<?php echo esc_attr($level.'_'.$index); ?>" value="<?php echo esc_attr($number); ?>" required> <?php echo esc_html($option); ?></label>
                <?php endforeach; ?>
              </fieldset>
            <?php endforeach; ?>
          </fieldset>
        <?php endforeach; ?>
        <div class="sn-test-nav" data-sn-test-nav hidden>
          <span data-sn-test-progress role="status"></span>
          <button type="button" data-sn-test-back hidden>Previous</button>
          <button type="button" data-sn-test-next>Continue</button>
          <button type="submit" data-sn-test-submit hidden>See my result</button>
        </div>
        <noscript><p>Enable JavaScript to calculate the result.</p></noscript>
        <section data-sn-test-result hidden tabindex="-1" aria-live="polite">
          <h2 data-sn-test-heading></h2>
          <p data-sn-test-score></p>
          <p data-sn-test-detail></p>
          <a data-sn-test-link href="<?php echo esc_url(home_url('/grammar/')); ?>">Browse recommended lessons →</a>
          <button type="reset">Try again</button>
        </section>
        <script type="application/json" data-sn-level-urls><?php echo wp_json_encode(spanishnova_level_test_urls(), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
      </form>
    <?php elseif ($tool === 'my-study') : ?>
      <h1>My study</h1>
      <?php $study_url = spanishnova_tool('my-study'); ?>
      <?php if (sn_study_accounts_enabled() && is_user_logged_in()) : ?>
        <div class="sn-study-auth">
          <p class="sn-study-note">Your study progress is saved to your account.</p>
          <a href="<?php echo esc_url(wp_logout_url($study_url)); ?>">Sign out</a>
        </div>
      <?php elseif (sn_study_accounts_enabled()) : ?>
        <p class="sn-study-note">Your guest progress stays in this browser. Sign in to save progress to your account across devices.</p>
        <div class="sn-study-auth">
          <?php if (sn_study_registration_open() && shortcode_exists('nextend_social_login')) : ?>
            <?php echo do_shortcode('[nextend_social_login provider="google" redirect="'.esc_url($study_url).'" customlabel="Continue with {{providerName}}"]'); ?>
          <?php endif; ?>
          <a class="sn-study-auth-button" href="<?php echo esc_url(wp_login_url($study_url)); ?>">Sign in with email</a>
          <?php if (sn_study_registration_open()) : ?>
            <a class="sn-study-auth-button" href="<?php echo esc_url(wp_registration_url()); ?>">Create account with email</a>
          <?php endif; ?>
        </div>
      <?php else : ?>
        <p class="sn-study-note">Your study data is stored in this browser.</p>
      <?php endif; ?>
      <div data-sn-study class="sn-study-dashboard">
        <p data-sn-study-status role="status"></p>
        <p data-sn-study-link-status role="status"></p>
        <div class="sn-study-resume" data-sn-resume hidden><h2>Continue learning</h2><a data-sn-resume-link></a></div>
        <div class="sn-study-grid">
          <section class="sn-study-card" aria-labelledby="sn-study-saved"><h2 id="sn-study-saved">Saved lessons <span data-sn-count="saved"></span></h2><ul data-sn-list="saved"></ul></section>
          <section class="sn-study-card" aria-labelledby="sn-study-completed"><h2 id="sn-study-completed">Completed lessons <span data-sn-count="completed"></span></h2><ul data-sn-list="completed"></ul></section>
        </div>
        <div class="sn-study-footer">
          <a class="sn-study-browse" href="<?php echo esc_url(home_url('/')); ?>">Browse SpanishNova →</a>
          <button type="button" data-sn-clear-history hidden>Clear history</button>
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
