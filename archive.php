<?php
// Vocabulary, Readings and Conversations share the Explore navigator.
if (is_post_type_archive(['vocabulary', 'readings', 'conversations'])) {
  include get_template_directory() . '/page-explore.php';
  return;
}
?>
<?php get_header(); ?>
<main>
  <section class="panel">
    <h1><?php post_type_archive_title(); ?></h1>
    <?php if (have_posts()) : ?>
      <div class="activity-list">
      <?php while (have_posts()) : the_post(); ?>
        <a class="activity-row" href="<?php the_permalink(); ?>">
          <span class="label"><?php echo esc_html(get_post_type()); ?></span>
          <div><h3><?php the_title(); ?></h3><p><?php echo esc_html(get_the_excerpt()); ?></p></div>
          <span class="arrow">→</span>
        </a>
      <?php endwhile; ?>
      </div>
      <?php the_posts_pagination(); ?>
    <?php else : ?>
      <p>No content yet. <a href="<?php echo esc_url(home_url('/')); ?>">Explore other lessons →</a></p>
    <?php endif; ?>
  </section>
</main>
<?php get_footer(); ?>
