<?php
/**
 * SpanishNova homepage. Featured special: tag one published item with home-special.
 * Without a special, the banner cycles through recent posts (up to five).
 */
get_header();

$sn_home_types = ['grammar','vocabulary','readings','conversations','practice','resource'];
$sn_special_query = new WP_Query([
  'post_type' => $sn_home_types,
  'post_status' => 'publish',
  'posts_per_page' => 1,
  'ignore_sticky_posts' => true,
  'tag' => 'home-special',
  'orderby' => 'modified',
  'order' => 'DESC',
]);
$sn_has_special = $sn_special_query->have_posts();
$sn_featured_posts = [];
if ($sn_has_special) {
  while ($sn_special_query->have_posts()) {
    $sn_special_query->the_post();
    $sn_featured_posts[] = get_post();
  }
}
wp_reset_postdata();

if (!$sn_featured_posts) {
  // Prefer posts with WordPress featured images for the carousel.
  $sn_featured_query = new WP_Query([
    'post_type' => $sn_home_types,
    'post_status' => 'publish',
    'posts_per_page' => 5,
    'ignore_sticky_posts' => true,
    'meta_query' => [['key' => '_thumbnail_id', 'compare' => 'EXISTS']],
    'orderby' => 'date',
    'order' => 'DESC',
  ]);
  if ($sn_featured_query->have_posts()) {
    while ($sn_featured_query->have_posts()) {
      $sn_featured_query->the_post();
      $sn_featured_posts[] = get_post();
    }
  }
  wp_reset_postdata();
}
if (!$sn_featured_posts) {
  $sn_fallback_query = new WP_Query([
    'post_type' => $sn_home_types,
    'post_status' => 'publish',
    'posts_per_page' => 5,
    'ignore_sticky_posts' => true,
    'orderby' => 'date',
    'order' => 'DESC',
  ]);
  if ($sn_fallback_query->have_posts()) {
    while ($sn_fallback_query->have_posts()) {
      $sn_fallback_query->the_post();
      $sn_featured_posts[] = get_post();
    }
  }
  wp_reset_postdata();
}

require_once get_template_directory() . '/inc/lesson-description.php';
// Banner copy only: the lesson keeps its own title everywhere else.
$sn_feature_title = static function ($id) {
  $title = sn_study_plain_title($id);
  $short = preg_replace('~^[^\p{L}\p{N}¿¡"“«(]+~u', '', $title);
  $short = preg_replace('~\s*[–—|-]\s*Spanish (?:practice|grammar|vocabulary|reading|conversation|lesson)s?\s*$~iu', '', (string) $short);
  return trim((string) $short) ?: $title;
};
$sn_feature_texts = [
  'grammar' => 'Learn how it works with clear examples.',
  'vocabulary' => 'Learn useful words for everyday situations.',
  'readings' => 'Read a text in Spanish and build your vocabulary.',
  'conversations' => 'Follow a conversation in everyday Spanish.',
  'practice' => 'Put your Spanish into practice with short exercises.',
  'resource' => 'Use this material in class or on your own.',
];

$sn_levels = spanishnova_learning_levels();
$sn_skills = [
  ['Grammar','Structure','Verbs, tenses and sentence structures','Preterite, subjunctive, ser vs estar','grammar'],
  ['Vocabulary','Words','Words for everyday situations','Travel, food, the weather','vocabulary'],
  ['Readings','Reading','Texts and reading comprehension','Short stories, news, dialogues','readings'],
  ['Conversations','Speaking','Learn to communicate in context','At a restaurant, meeting people','conversations'],
  ['Practice','Exercises',"Exercises to apply what you've learned",'Quizzes, matching, fill in the blanks','practice'],
  ['Resources','Teachers','Worksheets and teaching materials','Printable PDFs, lesson plans','resource'],
];
?>
<main class="sn-home">
  <h1>Learn Spanish with SpanishNova</h1>
  <p class="sn-home-free">All lessons are free.</p>
  <section class="sn-home-feature" aria-label="Featured Spanish lessons" data-sn-carousel>
    <?php if ($sn_featured_posts) : ?>
      <?php foreach ($sn_featured_posts as $index => $sn_post) : ?>
        <?php
          $sn_id = $sn_post->ID;
          // The lesson's own description; the generic line is only for lessons without one.
          $sn_text = spanishnova_lesson_description($sn_post) ?: ($sn_feature_texts[$sn_post->post_type] ?? 'Explore this lesson and practice your Spanish.');
          $sn_image = get_the_post_thumbnail($sn_id, 'large', [
            'loading' => $index === 0 ? 'eager' : 'lazy',
            'alt' => '',
          ]);
        ?>
        <article class="sn-home-feature-slide" data-sn-slide <?php echo $index ? 'hidden' : ''; ?>>
          <div class="sn-home-feature-copy">
            <p class="sn-home-kicker"><?php echo $sn_has_special ? 'Featured special' : 'Featured lesson'; ?></p>
            <h2><?php echo esc_html($sn_feature_title($sn_id)); ?></h2>
            <p class="sn-home-feature-desc"><?php echo esc_html($sn_text); ?></p>
            <a class="sn-home-feature-link" href="<?php echo esc_url(get_permalink($sn_id)); ?>">Explore <?php echo $sn_has_special ? 'special' : 'lesson'; ?> <span aria-hidden="true">→</span></a>
          </div>
          <div class="sn-home-feature-media<?php echo $sn_image ? '' : ' sn-home-feature-media--empty'; ?>">
            <?php echo $sn_image ? wp_kses_post($sn_image) : ''; ?>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$sn_has_special && count($sn_featured_posts) > 1) : ?>
        <div class="sn-home-feature-controls" hidden aria-label="Featured lesson carousel controls">
          <button type="button" data-sn-prev aria-label="Previous featured lesson">‹</button>
          <span class="sn-home-feature-count" data-sn-count aria-live="off">1 / <?php echo esc_html(count($sn_featured_posts)); ?></span>
          <button type="button" data-sn-next aria-label="Next featured lesson">›</button>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <div class="sn-home-feature-slide">
        <div class="sn-home-feature-copy">
          <p class="sn-home-kicker">SpanishNova</p>
          <h2>Explore Spanish at your own pace.</h2>
          <p class="sn-home-feature-desc">Browse grammar, vocabulary, readings and practice materials.</p>
          <a class="sn-home-feature-link" href="<?php echo esc_url(home_url('/grammar/')); ?>">Explore grammar →</a>
        </div>
        <div class="sn-home-feature-media sn-home-feature-media--empty"></div>
      </div>
    <?php endif; ?>
  </section>

  <?php
    require_once get_template_directory() . '/inc/level-route-curriculum.php';
    $sn_curricula = spanishnova_level_curriculum();
  ?>
  <section class="sn-home-section" aria-labelledby="sn-level-heading">
    <h2 id="sn-level-heading">Learn by level</h2>
    <div class="sn-home-section-intro" style="display:flex;flex-direction:column;align-items:flex-start;gap:8px;margin-bottom:16px">
      <strong>Not sure about your level?</strong>
      <a class="sn-home-feature-link" href="<?php echo esc_url(spanishnova_tool('level-test')); ?>">Take the placement test →</a>
    </div>
    <div class="sn-home-levels">
      <?php foreach ($sn_levels as $sn_slug => $sn_level) : ?>
        <?php
          $sn_code = $sn_level['code'];
          $sn_name = $sn_level['name'];
          $sn_term = get_term_by('slug', $sn_slug, 'level_tax');
          $sn_url = $sn_term && !is_wp_error($sn_term) ? get_term_link($sn_term) : null;
          $sn_level_available = false;
          if ($sn_url && !is_wp_error($sn_url) && !empty($sn_curricula[$sn_slug])) {
            $sn_level_available = true;
          } elseif ($sn_url && !is_wp_error($sn_url)) {
            // Fallback for levels without a CSV curriculum.
            $sn_check = new WP_Query([
              'post_type' => 'grammar',
              'post_status' => 'publish',
              'posts_per_page' => 1,
              'fields' => 'ids',
              'tax_query' => [['taxonomy' => 'level_tax','field' => 'term_id','terms' => $sn_term->term_id]],
              'meta_query' => [['key'=>'level_roadmap_source','value'=>'levels-roadmap-current']],
            ]);
            $sn_level_available = $sn_check->have_posts();
            wp_reset_postdata();
          }
        ?>
        <?php if ($sn_level_available) : ?>
          <a class="sn-home-level" href="<?php echo esc_url($sn_url); ?>">
            <span class="sn-home-level-code"><?php echo esc_html($sn_code); ?></span>
            <span class="sn-home-level-name"><?php echo esc_html($sn_name); ?></span>
            <span class="sn-home-level-state">Browse route →</span>
          </a>
        <?php else : ?>
          <div class="sn-home-level sn-home-level--unavailable" aria-label="<?php echo esc_attr($sn_code . ' ' . $sn_name . ', coming soon'); ?>">
            <span class="sn-home-level-code"><?php echo esc_html($sn_code); ?></span>
            <span class="sn-home-level-name"><?php echo esc_html($sn_name); ?></span>
            <span class="sn-home-level-state">Coming soon</span>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="sn-home-section" aria-labelledby="sn-skills-heading">
    <h2 id="sn-skills-heading">Or go straight to a skill</h2>
    <div class="sn-home-skill-grid">
      <?php foreach ($sn_skills as $sn_skill) : ?>
        <?php [$sn_title,$sn_tag,$sn_desc,$sn_example,$sn_type] = $sn_skill; ?>
        <a class="sn-home-skill" data-content-type="<?php echo esc_attr($sn_type); ?>" href="<?php echo esc_url(get_post_type_archive_link($sn_type) ?: home_url('/' . ($sn_type === 'resource' ? 'resources' : $sn_type) . '/')); ?>">
          <h3><?php echo esc_html($sn_title); ?></h3>
          <p><?php echo esc_html($sn_desc); ?></p>
          <span class="sn-home-skill-example">e.g. <?php echo esc_html($sn_example); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="sn-home-class-cta" aria-label="Spanish classes">
    <div>
      <p class="sn-home-kicker">Spanish classes</p>
      <h2>Ready to speak Spanish?</h2>
      <p>Practice with a Spanish teacher.</p>
    </div>
    <a href="<?php echo esc_url(spanishnova_classes_url()); ?>">Explore classes →</a>
  </section>
</main>
<script>
(function () {
  var carousel = document.querySelector('[data-sn-carousel]');
  if (!carousel) return;
  var slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-sn-slide]'));
  var previous = carousel.querySelector('[data-sn-prev]');
  var next = carousel.querySelector('[data-sn-next]');
  var counter = carousel.querySelector('[data-sn-count]');
  if (!previous || !next || slides.length < 2) return;
  var active = 0;
  function show(index){active=(index+slides.length)%slides.length;slides.forEach(function(slide,i){slide.hidden=i!==active;});counter.textContent=(active+1)+' / '+slides.length;}
  previous.parentElement.hidden=false;
  previous.addEventListener('click',function(){show(active-1);});next.addEventListener('click',function(){show(active+1);});show(0);
})();
</script>
<?php get_footer(); ?>
