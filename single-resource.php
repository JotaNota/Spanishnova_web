<?php get_header(); ?>
<main class="sn-single-page sn-page" data-content-type="resource">
  <?php while (have_posts()) : the_post(); ?>
    <?php spanishnova_render_lesson_header(get_the_ID(), 'Resources', get_post_type_archive_link('resource') ?: home_url('/resources/')); ?>
    <div class="sn-post-content">
<?php sn_render_lesson_audio(get_the_ID()); ?><?php the_content(); ?></div>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>
<?php get_footer(); ?>
