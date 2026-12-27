<?php
if (!defined('ABSPATH')) exit;
// Editorial cards are used only by the dedicated Readings archive.
$reading_id = $lesson->ID;
$reading_title = get_the_title($lesson);
$reading_topics = get_the_terms($reading_id, 'topic_tax');
$reading_levels = get_the_terms($reading_id, 'level_tax');
$reading_topic_label = $reading_topics && !is_wp_error($reading_topics)
    ? implode(' · ', array_slice(wp_list_pluck($reading_topics, 'name'), 0, 2)) : '';
$reading_level_labels = [];
if ($reading_levels && !is_wp_error($reading_levels)) {
    foreach ($reading_levels as $reading_level) {
        $reading_level_labels[] = spanishnova_level_label($reading_level->slug) ?: $reading_level->name;
    }
}
$reading_excerpt = wp_trim_words(spanishnova_get_card_excerpt($reading_id), 28);
$reading_image = get_the_post_thumbnail($reading_id, 'medium_large', [
    'class' => 'sn-reading-card-image', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '',
]);
?>
<a class="sn-reading-card<?php echo $reading_image ? ' has-thumbnail' : ''; ?>" href="<?php echo esc_url(get_permalink($lesson)); ?>" data-sn-lesson-id="<?php echo esc_attr($reading_id); ?>">
  <div class="sn-reading-card-body">
    <div class="sn-reading-card-meta">
      <?php if ($reading_topic_label) : ?><span class="sn-reading-card-topic"><?php echo esc_html($reading_topic_label); ?></span><?php endif; ?>
      <?php if ($reading_level_labels) : ?><span class="sn-reading-card-level"><?php echo esc_html(implode(', ', $reading_level_labels)); ?></span><?php endif; ?>
      <span class="sn-reading-card-completion" data-sn-completion hidden></span>
    </div>
    <h2 class="sn-reading-card-title"><?php echo esc_html($reading_title); ?></h2>
    <?php if ($reading_excerpt !== '') : ?><p class="sn-reading-card-excerpt"><?php echo esc_html($reading_excerpt); ?></p><?php endif; ?>
    <span class="sn-reading-card-link">Read article <span aria-hidden="true">→</span></span>
  </div>
  <?php if ($reading_image) : ?><div class="sn-reading-card-media"><?php echo $reading_image; ?></div><?php endif; ?>
</a>
