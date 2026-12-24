<?php
get_header();
global $wp_query;
$type_labels = [
  'grammar' => 'Grammar', 'vocabulary' => 'Vocabulary', 'readings' => 'Readings',
  'conversations' => 'Conversations', 'practice' => 'Practice', 'resource' => 'Resources',
];
$raw_type = $_GET['sn_type'] ?? '';
$type = is_string($raw_type) ? sanitize_key(wp_unslash($raw_type)) : '';
$raw_level = $_GET['sn_level'] ?? '';
$level = is_string($raw_level) ? sanitize_title(wp_unslash($raw_level)) : '';
$levels = get_terms(['taxonomy' => 'level_tax', 'hide_empty' => true]);
if (is_wp_error($levels)) $levels = [];
$level_order = array_flip(['starter', 'beginner', 'intermediate', 'upper-intermediate', 'advanced', 'proficiency']);
usort($levels, static function ($a, $b) use ($level_order) {
  return (($level_order[$a->slug] ?? PHP_INT_MAX) <=> ($level_order[$b->slug] ?? PHP_INT_MAX))
    ?: strcasecmp($a->name, $b->name);
});
?>
<main>
  <section class="panel grammar-explore-panel">
    <h1>Search results</h1>
    <form class="grammar-catalog-filters" method="get" action="<?php echo esc_url(home_url('/')); ?>" role="search">
      <div class="grammar-filter-field">
        <label for="sn-global-search">Search lessons</label>
        <input type="search" id="sn-global-search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" required>
      </div>
      <div class="grammar-filter-field">
        <label for="sn-global-type">Lesson type</label>
        <select id="sn-global-type" name="sn_type">
          <option value="">All types</option>
          <?php foreach ($type_labels as $slug => $label) : ?>
            <option value="<?php echo esc_attr($slug); ?>" <?php selected($type, $slug); ?>><?php echo esc_html($label); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grammar-filter-field">
        <label for="sn-global-level">Level</label>
        <select id="sn-global-level" name="sn_level">
          <option value="">All levels</option>
          <?php foreach ($levels as $term) : ?>
            <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($level, $term->slug); ?>><?php echo esc_html($term->name); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="grammar-fallback-submit">Search</button>
    </form>
    <p><?php echo esc_html(sprintf(_n('%s result', '%s results', $wp_query->found_posts, 'spanishnova'), number_format_i18n($wp_query->found_posts))); ?></p>
    <?php if (have_posts()) : ?>
      <div class="explore-results">
        <?php while (have_posts()) : the_post();
          $terms = get_the_terms(get_the_ID(), 'level_tax');
          $level_label = $terms && !is_wp_error($terms) ? implode(', ', wp_list_pluck($terms, 'name')) : '';
        ?>
          <a class="explore-result explore-result--<?php echo esc_attr(get_post_type()); ?>" href="<?php the_permalink(); ?>">
            <div class="explore-result-meta">
              <span class="explore-result-type"><?php echo esc_html($type_labels[get_post_type()] ?? get_post_type()); ?></span>
              <?php if ($level_label) : ?><span class="explore-result-level"><?php echo esc_html($level_label); ?></span><?php endif; ?>
            </div>
            <h2 class="explore-result-title"><?php the_title(); ?></h2>
            <p class="explore-result-description"><?php echo esc_html(wp_trim_words(spanishnova_get_card_excerpt(get_the_ID()), 22)); ?></p>
            <span class="explore-result-arrow" aria-hidden="true">→</span>
          </a>
        <?php endwhile; ?>
      </div>
      <?php if ($wp_query->max_num_pages > 1) : ?>
        <?php the_posts_pagination([
          'mid_size' => 1, 'prev_text' => '← Previous', 'next_text' => 'Next →',
          'screen_reader_text' => 'Search result pages',
        ]); ?>
      <?php endif; ?>
    <?php else : ?>
      <p class="empty-state">No lessons match your search. Try another keyword or filter.</p>
    <?php endif; ?>
  </section>
</main>
<?php get_footer(); ?>
