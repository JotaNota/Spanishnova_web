<?php
if (!defined('ABSPATH') || post_password_required()) return;
?>
<section class="sn-lesson-comments" id="comments">
  <h2>Questions and comments</h2>
  <?php if (have_comments()) : ?>
    <ol class="sn-comment-list">
      <?php wp_list_comments(['style'=>'ol','short_ping'=>true,'avatar_size'=>0]); ?>
    </ol>
    <?php the_comments_pagination(); ?>
  <?php endif; ?>
  <?php if (comments_open()) : ?>
    <?php comment_form([
      'title_reply'=>'Leave a comment',
      'logged_in_as'=>'',
      'label_submit'=>'Post comment',
      'comment_notes_before'=>'<p>Comments are reviewed before publication. Your email address is not displayed.</p>',
      'comment_field'=>'<p class="comment-form-comment"><label for="comment">Comment</label><textarea id="comment" name="comment" rows="5" maxlength="3000" required></textarea></p>',
    ]); ?>
  <?php else : ?><p>Comments are closed for this lesson.</p><?php endif; ?>
</section>
