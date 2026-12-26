<?php get_header(); ?>

<main class="sn-single-page sn-conversations-page" data-content-type="conversations">
  <?php while (have_posts()) : the_post(); ?>
    <?php
      $level_terms = get_the_terms(get_the_ID(), 'level_tax');

      $level_terms = (!is_wp_error($level_terms) && $level_terms) ? $level_terms : array();
      $conversations_url = get_post_type_archive_link('conversations');
      $conversations_url = $conversations_url ? $conversations_url : home_url('/conversations/');

    ?>
        <nav class="sn-breadcrumb" aria-label="Lesson navigation">
          <a class="sn-breadcrumb-category" href="<?php echo esc_url($conversations_url); ?>">Conversations</a>
          <?php foreach ($level_terms as $term) : ?>
            <?php $term_link = get_term_link($term); ?>
            <?php if (!is_wp_error($term_link)) : ?>
              <a class="sn-breadcrumb-level" href="<?php echo esc_url($term_link); ?>"><?php echo esc_html($term->name); ?></a>
            <?php endif; ?>
          <?php endforeach; ?>
        </nav>
        <h1 class="sn-post-title"><?php the_title(); ?></h1>
        <div class="sn-post-content">
<?php sn_render_lesson_audio(get_the_ID()); ?>
          <?php the_content(); ?>
        </div>
    <?php spanishnova_render_lesson_engagement(); ?>
  <?php endwhile; ?>
</main>

<?php get_footer(); ?>
