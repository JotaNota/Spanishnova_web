<?php get_header(); ?>

<main class="sn-single-page sn-practice-page" data-content-type="practice">
  <?php while (have_posts()) : the_post(); ?>
    <?php
      $practice_url = get_post_type_archive_link('practice');
      $practice_url = $practice_url ? $practice_url : home_url('/practice/');
    ?>

    <?php spanishnova_render_lesson_header(get_the_ID(), 'Practice', $practice_url); ?>

    <div class="sn-post-content">
<?php sn_render_lesson_audio(get_the_ID()); ?>
      <?php the_content(); ?>
    </div>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>

<?php get_footer(); ?>
