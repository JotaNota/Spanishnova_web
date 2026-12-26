<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Lesson details shared by SpanishNova learning content types.
 * Keys are theme-owned; existing fields from external plugins are not migrated.
 */
function spanishnova_lesson_details_fields() {
    return [
        'duration' => ['label' => 'Duration', 'placeholder' => '10 min', 'type' => 'text'],
        'video_url' => ['label' => 'Video URL', 'placeholder' => 'https://youtube.com/', 'type' => 'url'],
        'pdf_url' => ['label' => 'PDF URL', 'placeholder' => 'https://', 'type' => 'url'],
        'audio_url' => ['label' => 'Audio URL', 'placeholder' => 'https://', 'type' => 'url'],
        'slides_url' => ['label' => 'Slides URL', 'placeholder' => 'https://', 'type' => 'url'],
    ];
}

function spanishnova_add_lesson_details_metabox($post_type) {
    $types = ['grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resource'];
    if (!in_array($post_type, $types, true)) return;

    // Avoid a second "Lesson details" box when it was registered elsewhere.
    global $wp_meta_boxes;
    foreach (['normal', 'side', 'advanced'] as $context) {
        foreach (($wp_meta_boxes[$post_type][$context] ?? []) as $boxes) {
            foreach ((array) $boxes as $box) {
                if (is_array($box) && isset($box['title']) &&
                    strtolower(wp_strip_all_tags($box['title'])) === 'lesson details') {
                    return;
                }
            }
        }
    }

    add_meta_box('spanishnova-lesson-details', 'Lesson details',
        'spanishnova_render_lesson_details_metabox', $post_type, 'normal', 'default');
}
add_action('add_meta_boxes', 'spanishnova_add_lesson_details_metabox', 99);

function spanishnova_render_lesson_details_metabox($post) {
    wp_nonce_field('spanishnova_save_lesson_details', 'spanishnova_lesson_details_nonce');
    echo '<p>Complete only the fields that this lesson uses. Empty fields do not appear on the lesson page.</p>';
    foreach (spanishnova_lesson_details_fields() as $field => $config) {
        $key = '_spanishnova_' . $field;
        $value = get_post_meta($post->ID, $key, true);
        echo '<p style="display:grid;grid-template-columns:180px minmax(0,1fr);gap:12px;align-items:center">';
        echo '<label for="' . esc_attr($key) . '">' . esc_html($config['label']) . '</label>';
        echo '<input class="widefat" id="' . esc_attr($key) . '" name="' . esc_attr($key) .
             '" type="' . esc_attr($config['type']) . '" value="' . esc_attr($value) .
             '" placeholder="' . esc_attr($config['placeholder']) . '"></p>';
    }
}

function spanishnova_save_lesson_details($post_id, $post, $update) {
    if (!isset($_POST['spanishnova_lesson_details_nonce'])) return;
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['spanishnova_lesson_details_nonce'])), 'spanishnova_save_lesson_details')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    foreach (spanishnova_lesson_details_fields() as $field => $config) {
        $key = '_spanishnova_' . $field;
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) continue;
        $raw = wp_unslash($_POST[$key]);
        $value = $config['type'] === 'url' ? esc_url_raw($raw) : sanitize_text_field($raw);
        if ($value === '') delete_post_meta($post_id, $key);
        else update_post_meta($post_id, $key, $value);
    }
}
add_action('save_post', 'spanishnova_save_lesson_details', 10, 3);

/** Navigation and lesson metadata are distinct: the level is not a breadcrumb. */
function spanishnova_render_lesson_header($post_id, $category_label, $category_url, $breadcrumb_terms = [], $duration = '') {
    $route = sn_lesson_route($post_id);
    $definitions = spanishnova_learning_levels();
    $routes = spanishnova_learning_level_links();
    $level_links = [];
    $route_url = '';
    if (!empty($route['level']) && isset($definitions[$route['level']])) {
        $level = $definitions[$route['level']];
        $route_url = $routes[$route['level']]['url'] ?? '';
        $level_links[] = $level + ['url'=>$route_url];
    } else {
        // Published lessons outside a route retain the level taxonomy; never invent a module or unit.
        $levels = get_the_terms($post_id, 'level_tax');
        $levels = (!is_wp_error($levels) && $levels) ? $levels : [];
        foreach ($levels as $term) {
            $link = get_term_link($term);
            if (is_wp_error($link)) continue;
            $level_links[] = ($definitions[$term->slug] ?? ['code'=>'', 'name'=>$term->name]) + ['url'=>$link];
        }
        usort($level_links, static function($a, $b) {
            return strcmp($a['code'] ?: 'Z', $b['code'] ?: 'Z');
        });
    }
    ?>
    <header class="sn-lesson-header">
      <nav class="sn-breadcrumb" aria-label="Lesson category">
        <ol class="sn-breadcrumb-list">
          <li><a class="sn-breadcrumb-category" href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($category_label); ?></a></li>
          <?php foreach ($breadcrumb_terms as $term) : ?>
            <?php $term_url = get_term_link($term); ?>
            <?php if (!is_wp_error($term_url)) : ?>
              <li><span class="sn-breadcrumb-separator" aria-hidden="true">›</span><a href="<?php echo esc_url($term_url); ?>"><?php echo esc_html($term->name); ?></a></li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ol>
      </nav>
      <h1 class="sn-post-title"><?php echo esc_html(get_the_title($post_id)); ?></h1>
      <?php if ($level_links || $duration) : ?>
        <div class="sn-lesson-meta">
          <?php foreach ($level_links as $level) : ?>
            <?php if ($level['url']) : ?><a class="sn-lesson-level" href="<?php echo esc_url($level['url']); ?>"><?php else : ?><span class="sn-lesson-level"><?php endif; ?>
              <?php if ($level['code']) : ?><strong><?php echo esc_html($level['code']); ?></strong><span aria-hidden="true">·</span><?php endif; ?>
              <span><?php echo esc_html($level['name']); ?></span>
            <?php if ($level['url']) : ?></a><?php else : ?></span><?php endif; ?>
          <?php endforeach; ?>
          <?php if ($duration) : ?><span class="sn-lesson-duration"><?php echo esc_html($duration); ?></span><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($route['module']) && !empty($route['unit_number'])) : ?>
        <div class="sn-lesson-route-context" aria-label="Lesson in learning route">
          <?php $module_label = 'Module ' . $route['module'] . ' · ' . $route['module_label']; ?>
          <?php $unit_label = 'Unit ' . $route['unit_number'] . ' · ' . $route['unit']; ?>
          <?php if ($route_url) : ?>
            <a href="<?php echo esc_url($route_url . '#sn-module-' . $route['module']); ?>"><?php echo esc_html($module_label); ?></a>
            <a href="<?php echo esc_url($route_url . '#sn-module-' . $route['module'] . '-unit-' . $route['unit_number']); ?>"><?php echo esc_html($unit_label); ?></a>
          <?php else : ?>
            <span><?php echo esc_html($module_label); ?></span>
            <span><?php echo esc_html($unit_label); ?></span>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </header>
    <?php
}
