<?php get_header(); ?>

<main class="sn-single-page sn-conversations-page" data-content-type="conversations">
  <?php while (have_posts()) : the_post(); ?>
    <?php
      $conversations_url = get_post_type_archive_link('conversations');
      $conversations_url = $conversations_url ? $conversations_url : home_url('/conversations/');

    ?>
        <?php spanishnova_render_lesson_header(get_the_ID(), 'Conversations', $conversations_url); ?>
        <div class="sn-post-content">
<?php sn_render_lesson_audio(get_the_ID()); ?>
          <?php the_content(); ?>
        </div>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>

<?php get_footer(); ?>
