<?php get_header(); ?>

<main class="sn-single-page sn-vocabulary-page" data-content-type="vocabulary">
  <?php while (have_posts()) : the_post(); ?>
    <?php
      $vocabulary_url = get_post_type_archive_link('vocabulary');
      $vocabulary_url = $vocabulary_url ? $vocabulary_url : home_url('/vocabulary/');

    ?>
        <?php spanishnova_render_lesson_header(get_the_ID(), 'Vocabulary', $vocabulary_url); ?>
        <div class="sn-post-content">
<?php sn_render_lesson_audio(get_the_ID()); ?>
          <?php the_content(); ?>
        </div>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>

<?php get_footer(); ?>
