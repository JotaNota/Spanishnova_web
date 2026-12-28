<?php
if (!defined('ABSPATH')) exit;
$url = get_permalink($post_id);
if (post_password_required($post_id)) return;
?>
<section class="sn-engagement sn-study-actions" aria-label="Lesson actions" data-sn-lesson data-id="<?php echo esc_attr($post_id); ?>" data-title="<?php echo esc_attr(get_the_title($post_id)); ?>" data-url="<?php echo esc_url($url); ?>">
  <div class="sn-engagement-actions" data-sn-js hidden>
    <button type="button" data-sn-action="saved" aria-pressed="false">Save</button>
    <button type="button" data-sn-action="completed" aria-pressed="false">Mark complete</button>
    <details class="sn-lesson-more"><summary>More</summary><div><button type="button" data-sn-share>Share</button><button type="button" data-sn-print>Print</button></div></details>
  </div>
  <p class="sn-engagement-status" data-sn-status role="status"></p>
</section>
<section class="sn-engagement sn-lesson-feedback" aria-label="Continue learning and feedback">
  <?php sn_render_lesson_navigation($post_id); ?>
  <?php if (sn_study_registration_open() && !is_user_logged_in()) : ?>
  <aside class="sn-lesson-donate sn-lesson-join" aria-label="Create a free account">
    <p><strong>Save your progress and get free lessons.</strong> Create your free account and continue on any device.</p>
    <a href="<?php echo esc_url(sn_account_url(['view' => 'create'])); ?>">Create free account</a>
  </aside>
  <?php else : ?>
  <aside class="sn-lesson-donate" aria-label="Support SpanishNova">
    <p><strong>Did this lesson help you?</strong> SpanishNova is free. Your support keeps it that way.</p>
    <a href="<?php echo esc_url(home_url('/donations/')); ?>"><span aria-hidden="true">♥</span> Donate</a>
  </aside>
  <?php endif; ?>
  <?php if ($related) : $route=sn_lesson_route($post_id); $suggestions=spanishnova_related_lessons($post_id,3,array_filter([$route['previous'],$route['next']])); ?>
    <?php if ($suggestions) : ?>
      <nav class="sn-engagement-related" aria-label="Related lessons">
        <h2>Explore more lessons</h2>
        <ul><?php foreach ($suggestions as $suggestion) : ?>
          <li><a href="<?php echo esc_url(get_permalink($suggestion)); ?>"><?php echo esc_html(get_the_title($suggestion)); ?> →</a></li>
        <?php endforeach; ?></ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
  <?php comments_template(); ?>
  <?php $report_status = $_GET['sn_report'] ?? ''; ?>
  <details class="sn-engagement-report" id="sn-report" <?php if (in_array($report_status, ['sent','error'], true)) echo 'open'; ?>>
    <summary>Report an error</summary>
    <?php if ($report_status === 'sent') : ?><p role="status">Your report was submitted. Thank you.</p>
    <?php elseif ($report_status === 'error') : ?><p role="status">Unable to send the report. Please try again or contact us.</p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="sn_report">
      <input type="hidden" name="lesson_id" value="<?php echo esc_attr($post_id); ?>">
      <?php wp_nonce_field('sn_report_' . $post_id, 'sn_report_nonce'); ?>
      <div class="sn-engagement-hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <label for="sn-report-detail">What needs correcting?</label>
      <textarea id="sn-report-detail" name="detail" required maxlength="3000" rows="4"></textarea>
      <button type="submit">Send report</button>
    </form>
  </details>
</section>
