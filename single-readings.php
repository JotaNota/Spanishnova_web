<?php get_header(); ?>

<main class="sn-single-page sn-readings-page" data-content-type="readings">
  <?php while (have_posts()) : the_post(); ?>
    <?php
      $readings_url = get_post_type_archive_link('readings');
      $readings_url = $readings_url ? $readings_url : home_url('/readings/');

    ?>
        <?php spanishnova_render_lesson_header(get_the_ID(), 'Readings', $readings_url); ?>
        <article class="sn-post-content sn-reading-article">
<?php sn_render_lesson_audio(get_the_ID()); ?>
          <?php the_content(); ?>
        </article>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>

<?php get_footer(); ?>
