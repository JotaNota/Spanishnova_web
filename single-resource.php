<?php get_header(); ?>
<main class="sn-single-page sn-page" data-content-type="resource">
  <?php while (have_posts()) : the_post(); ?>
    <nav class="sn-breadcrumb" aria-label="Breadcrumb"><a class="sn-breadcrumb-category" href="<?php echo esc_url(get_post_type_archive_link('resource') ?: home_url('/resources/')); ?>">Resources</a></nav>
    <h1 class="sn-post-title"><?php the_title(); ?></h1>
    <div class="sn-post-content">
<?php sn_render_lesson_audio(get_the_ID()); ?><?php the_content(); ?></div>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>
<?php get_footer(); ?>
