<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if (spanishnova_active_tool() === 'newsletter') : ?>
    <script>(function(){var match=location.hash.match(/^#sn_token=([A-Za-z0-9]{48})$/);if(match){window.snNewsletterToken=match[1];history.replaceState(null,'',location.pathname+location.search);}})();</script>
  <?php endif; ?>
  <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
$sn_home_link = function ($path = '/') {
  return esc_url(home_url($path));
};

// The shared index includes only terms with public content, plus their ancestors.
$sn_menu_terms = function ($post_type, $taxonomy, $parent = 0) {
  $ids = sn_public_term_ids($taxonomy, [$post_type]);
  if (!$ids) return [];
  $terms = get_terms([
    'taxonomy' => $taxonomy,
    'parent' => $parent,
    'include' => $ids,
    'hide_empty' => false,
    'orderby' => 'name',
    'order' => 'ASC',
  ]);
  if (is_wp_error($terms)) return [];

  // Grammar follows the learning taxonomy order rather than the English alphabet.
  // Rank only existing terms returned by the public index; do not add empty links.
  if ($post_type === 'grammar' && $taxonomy === 'grammar_tax') {
    $order = array_flip([
      'tenses', 'verbs', 'moods', 'parts-of-speech', 'sentence-structure',
      'present', 'past', 'preterite', 'imperfect', 'future', 'conditional',
      'progressive', 'perfect-tenses',
      'ser', 'estar', 'tener', 'ir', 'haber', 'gustar-type-verbs',
      'reflexive-verbs', 'irregular-verbs',
      'indicative', 'subjunctive', 'imperative',
      'articles', 'nouns', 'adjectives', 'pronouns', 'adverbs', 'prepositions', 'conjunctions',
      'questions', 'negation', 'comparisons', 'word-order', 'direct-and-indirect-speech',
    ]);
    usort($terms, static function ($a, $b) use ($order) {
      $rank = ($order[$a->slug] ?? PHP_INT_MAX) <=> ($order[$b->slug] ?? PHP_INT_MAX);
      return $rank ?: strnatcasecmp($a->name, $b->name) ?: strcmp($a->slug, $b->slug);
    });
  }

  return $terms;
};

$sn_archive_url = function ($post_type, $taxonomy = '', $term = null) {
  $base = get_post_type_archive_link($post_type) ?: home_url('/' . $post_type . '/');
  if (!$term) return esc_url($base);

  // Grammar archive uses custom parent/subtopic filters.
  if ($post_type === 'grammar' && $taxonomy === 'grammar_tax') {
    $ancestors = get_ancestors($term->term_id, 'grammar_tax', 'taxonomy');
    if ($ancestors) {
      $root = get_term(end($ancestors), 'grammar_tax');
      return esc_url(add_query_arg([
        'sn_category' => $root->slug,
        'sn_subtopic' => $term->slug,
      ], $base));
    }
    return esc_url(add_query_arg('sn_category', $term->slug, $base));
  }

  // Avoid WP treating archive links as taxonomy archives across CPTs.
  $param = $post_type === 'practice' ? 'sn_practice_category' : 'sn_topic';
  return esc_url(add_query_arg($param, $term->slug, $base));
};

$sn_render_taxonomy_menu = function ($post_type, $taxonomy, $nested = false) use ($sn_menu_terms, $sn_archive_url) {
  $roots = $sn_menu_terms($post_type, $taxonomy, 0);
  foreach ($roots as $root) {
    $children = $nested ? $sn_menu_terms($post_type, $taxonomy, $root->term_id) : [];
    if ($children) {
      echo '<li class="menu-item has-submenu">';
      echo '<a href="' . $sn_archive_url($post_type, $taxonomy, $root) . '">' . esc_html($root->name) . '</a>';
      echo '<ul class="submenu">';
      foreach ($children as $child) {
        echo '<li><a href="' . $sn_archive_url($post_type, $taxonomy, $child) . '">' . esc_html($child->name) . '</a></li>';
      }
      echo '</ul></li>';
    } else {
      echo '<li><a href="' . $sn_archive_url($post_type, $taxonomy, $root) . '">' . esc_html($root->name) . '</a></li>';
    }
  }
};
?>

<header class="top-header">
  <div class="top-inner">
    <a class="brand" href="<?php echo $sn_home_link('/'); ?>">
      <img
        class="brand-logo"
        src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/Logo_spanishnova-4-jul-2025.png'); ?>"
        alt="<?php echo esc_attr(get_bloginfo('name')); ?>"
      >
      <span><?php bloginfo('name'); ?></span>
    </a>

    <button class="sn-nav-toggle" type="button" aria-expanded="false" aria-controls="sn-primary-navigation" hidden>Menu</button>
    <nav class="center-nav" id="sn-primary-navigation" aria-label="Primary navigation">
      <ul class="sn-main-menu">
        <?php $sn_level_menu = spanishnova_learning_level_links(); ?>
        <?php if ($sn_level_menu) : ?>
          <li class="menu-item has-submenu">
            <a href="<?php echo $sn_home_link('/#sn-level-heading'); ?>">Levels</a>
            <button type="button" class="sn-submenu-toggle" aria-expanded="false" aria-controls="sn-menu-levels" aria-label="Learning levels" hidden><span aria-hidden="true">⌄</span></button>
            <ul class="submenu" id="sn-menu-levels">
              <?php foreach ($sn_level_menu as $sn_level) : ?>
                <li><a href="<?php echo esc_url($sn_level['url']); ?>"><?php echo esc_html($sn_level['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
        <?php endif; ?>
        <?php foreach ([
          'grammar' => ['Grammar', 'grammar_tax', true],
          'vocabulary' => ['Vocabulary', 'topic_tax', false],
          'readings' => ['Readings', 'topic_tax', false],
          'conversations' => ['Conversations', 'topic_tax', false],
          'practice' => ['Practice', 'grammar_tax', true],
        ] as $sn_type => $sn_config) : ?>
          <li class="menu-item has-submenu">
            <a href="<?php echo $sn_archive_url($sn_type); ?>"><?php echo esc_html($sn_config[0]); ?></a>
            <button type="button" class="sn-submenu-toggle" aria-expanded="false" aria-controls="sn-menu-<?php echo esc_attr($sn_type); ?>" aria-label="<?php echo esc_attr('Topics in ' . $sn_config[0]); ?>" hidden><span aria-hidden="true">⌄</span></button>
            <ul class="submenu" id="sn-menu-<?php echo esc_attr($sn_type); ?>">
              <li><a href="<?php echo $sn_archive_url($sn_type); ?>">All <?php echo esc_html(strtolower($sn_config[0])); ?></a></li>
              <?php $sn_render_taxonomy_menu($sn_type, $sn_config[1], $sn_config[2]); ?>
            </ul>
          </li>
        <?php endforeach; ?>
        <li class="menu-item"><a href="<?php echo esc_url(spanishnova_classes_url()); ?>">Private classes</a></li>
      </ul>
    </nav>
    <div class="header-search-item">
          <form class="header-search-form" role="search" method="get" action="<?php echo $sn_home_link('/'); ?>" onsubmit="if (!this.s.value.trim()) { window.location.href='<?php echo $sn_home_link('/explore/'); ?>'; return false; }">
            <label class="screen-reader-text" for="header-search-field">Search SpanishNova</label>
            <input
              id="header-search-field"
              type="search"
              name="s"
              placeholder="Search lessons..."
              value="<?php echo esc_attr(get_search_query()); ?>"
            >
            <button type="submit" aria-label="Search">⌕</button>
          </form>
    </div>

    <div class="top-actions">
      <a class="sn-donate-action" href="<?php echo $sn_home_link('/donations/'); ?>"><span aria-hidden="true">♥</span> Donate</a>
      <a href="<?php echo esc_url(spanishnova_tool('my-study')); ?>">My study</a>
      <?php if (sn_study_accounts_enabled() && !is_user_logged_in()) : ?>
        <a class="sn-primary-action" href="<?php echo esc_url(sn_account_url()); ?>">Sign in</a>
      <?php elseif (sn_study_accounts_enabled()) : ?>
        <?php $sn_user_name = wp_get_current_user()->display_name; ?>
        <details class="sn-user-menu" data-sn-user-menu>
          <summary aria-label="<?php echo esc_attr('Account: ' . $sn_user_name); ?>"><?php echo esc_html(mb_strtoupper(mb_substr($sn_user_name, 0, 1))); ?></summary>
          <div>
            <span><?php echo esc_html($sn_user_name); ?></span>
            <a href="<?php echo esc_url(spanishnova_tool('my-study')); ?>">My study</a>
            <a href="<?php echo esc_url(spanishnova_tool('profile')); ?>">Profile</a>
            <a href="<?php echo esc_url(wp_logout_url(spanishnova_tool('my-study'))); ?>">Sign out</a>
          </div>
        </details>
      <?php endif; ?>
    </div>
  </div>
</header>



