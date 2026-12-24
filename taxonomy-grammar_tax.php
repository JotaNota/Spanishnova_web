<?php
$current_term = get_queried_object();

if ($current_term instanceof WP_Term && 'grammar_tax' === $current_term->taxonomy) {
  $args = ['sn_category' => $current_term->slug];
  $ancestors = get_ancestors($current_term->term_id, 'grammar_tax', 'taxonomy');
  if ($ancestors) {
    $root = get_term(end($ancestors), 'grammar_tax');
    if ($root && !is_wp_error($root)) $args = ['sn_category'=>$root->slug, 'sn_subtopic'=>$current_term->slug];
  }
  wp_safe_redirect(add_query_arg($args, get_post_type_archive_link('grammar') ?: home_url('/grammar/')), 301);
  exit;
}

get_header();
?>

<main>
  <section class="panel grammar-archive-panel">
    <h1>Grammar</h1>
    <p>No grammar term found.</p>
  </section>
</main>

<?php get_footer(); ?>
