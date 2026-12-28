<?php
if (!defined('ABSPATH')) exit;

function spanishnova_lesson_types() {
    return ['grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resource'];
}
function spanishnova_tool($tool, $args = []) {
    return add_query_arg(array_merge(['sn_tool' => $tool], $args), home_url('/'));
}
function spanishnova_active_tool() {
    $raw = $_GET['sn_tool'] ?? '';
    $tool = is_string($raw) ? sanitize_key(wp_unslash($raw)) : '';
    if (!in_array($tool, ['level-test', 'my-study', 'account', 'profile', 'newsletter'], true)) return '';

    // The public tools live at the site's home URL only. Never mask another route or a 404.
    $request = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
        ? wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH) : null;
    $home = wp_parse_url(home_url('/'), PHP_URL_PATH);
    if (!is_string($request) || !is_string($home) ||
        untrailingslashit($request) !== untrailingslashit($home) ||
        is_404() || !is_front_page()) return '';

    return $tool;
}
add_filter('redirect_canonical', function ($redirect) {
    return spanishnova_active_tool() ? false : $redirect;
});
add_filter('template_include', function ($template) {
    if (!spanishnova_active_tool()) return $template;
    if (spanishnova_active_tool() === 'newsletter') nocache_headers();
    return get_template_directory() . '/page-study-tools.php';
});
add_filter('pre_get_document_title', function ($title) {
    $titles = ['level-test'=>'Free Spanish level test', 'my-study'=>'My study', 'account'=>'Your account', 'profile'=>'Profile', 'newsletter'=>'SpanishNova newsletter'];
    $tool = spanishnova_active_tool();
    return $tool ? $titles[$tool] . ' | ' . get_bloginfo('name') : $title;
});
add_action('wp_enqueue_scripts', function () {
    $base = get_template_directory();
    $uri = get_template_directory_uri();
    wp_enqueue_style('spanishnova-engagement', $uri . '/assets/css/engagement.css', ['spanishnova-main','spanishnova-footer'], filemtime($base . '/assets/css/engagement.css'));
    wp_enqueue_script('spanishnova-engagement', $uri . '/assets/js/engagement.js', [], filemtime($base . '/assets/js/engagement.js'), true);
    if (spanishnova_active_tool() === 'level-test') {
        wp_enqueue_style('spanishnova-level-test', $uri . '/assets/css/level-test.css', ['spanishnova-engagement'], filemtime($base . '/assets/css/level-test.css'));
        wp_enqueue_script('spanishnova-level-test', $uri . '/assets/js/level-test.js', [], filemtime($base . '/assets/js/level-test.js'), true);
    }
    if (is_singular(spanishnova_lesson_types()) && get_option('thread_comments')) wp_enqueue_script('comment-reply');
});

// Keep imported lesson headings concise without overwriting their stored content.
add_filter('the_content', function ($content) {
    if (!is_singular(spanishnova_lesson_types()) || !in_the_loop() || !is_main_query()) return $content;
    return preg_replace_callback('~(<h([2-6])\\b[^>]*>)(.*?)(</h\\2>)~is', function ($match) {
        // Change heading text only, preserving inline markup and attributes.
        $parts = preg_split('~(<[^>]+>)~', $match[3], -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) $parts[$index] = preg_replace('~[ \\t]+in[ \\t]+context\\b~i', '', $part);
        }
        return $match[1] . implode('', $parts) . $match[4];
    }, $content);
}, 20);

function spanishnova_related_lessons($post_id, $limit = 3, $exclude = []) {
    $types = spanishnova_lesson_types();
    // Grammar has a dedicated, explicitly assigned practice link.
    if (get_post_type($post_id) === 'grammar') $types = array_values(array_diff($types, ['practice']));
    $taxonomies = ['topic_tax','grammar_tax'];
    $shared = ['relation'=>'OR'];
    foreach ($taxonomies as $taxonomy) {
        $ids = wp_get_object_terms($post_id, $taxonomy, ['fields'=>'ids']);
        if (!is_wp_error($ids) && $ids) $shared[] = ['taxonomy'=>$taxonomy,'field'=>'term_id','terms'=>$ids];
    }
    $levels = wp_get_object_terms($post_id, 'level_tax', ['fields'=>'ids']);
    $level = !is_wp_error($levels) && $levels ? ['taxonomy'=>'level_tax','field'=>'term_id','terms'=>$levels] : null;
    $args = ['post_type'=>$types,'post_status'=>'publish','has_password'=>false,'posts_per_page'=>$limit,'post__not_in'=>array_merge([$post_id], $exclude),'no_found_rows'=>true,'orderby'=>'date','order'=>'DESC'];
    $filters = [];
    if (count($shared)>1 && $level) $filters[] = ['relation'=>'AND', $shared, $level];
    if (count($shared)>1) $filters[] = $shared;
    if ($level) $filters[] = [$level];
    $results = [];
    foreach(sn_lesson_route($post_id)['related'] as $id) {
        if(in_array($id,$exclude,true))continue;
        $candidate=get_post($id);if($candidate && in_array($candidate->post_type, $types, true))$results[]=$candidate;
        if(count($results)>=$limit)return $results;
    }
    foreach ($filters as $tax_query) {
        $remaining = $limit - count($results);
        if (!$remaining) break;
        $query = $args;
        $query['posts_per_page'] = $remaining;
        $query['post__not_in'] = array_merge($args['post__not_in'], wp_list_pluck($results,'ID'));
        $query['tax_query'] = $tax_query;
        $results = array_merge($results, get_posts($query));
    }
    return $results;
}
function spanishnova_render_lesson_engagement($related = true) {
    $post_id = get_the_ID();
    if (!$post_id || !in_array(get_post_type($post_id), spanishnova_lesson_types(), true) || get_post_status($post_id) !== 'publish') return;
    include get_template_directory() . '/template-parts/lesson-engagement.php';
}

/** Enable moderated questions for published lessons. Individual lessons can opt out through post meta. */
add_filter('comments_open', function ($open, $id) {
    if (in_array(get_post_type($id), spanishnova_lesson_types(), true) && get_post_status($id) === 'publish') {
        return !post_password_required($id) && !get_post_meta($id, '_sn_comments_disabled', true);
    }
    return $open;
}, 10, 2);
add_filter('pre_comment_approved', function ($approved, $data) {
    if (is_wp_error($approved) || in_array($approved, ['spam','trash'], true)) return $approved;
    return in_array(get_post_type($data['comment_post_ID'] ?? 0), spanishnova_lesson_types(), true) ? 0 : $approved;
}, 10, 2);

// Preserve existing content and repair only the known placeholder in imported pages.
add_filter('the_content', function ($content) {
    if (is_page('contact')) {
        $content = str_replace('<span class="sn-contact-address">info@spanishnova.com</span>', '<a class="sn-contact-address" href="mailto:info@spanishnova.com">info@spanishnova.com</a>', $content);
        $content = str_replace('Copy this address into your email service to contact SpanishNova.', 'Email us or use the contact form.', $content);
    }
    if (is_page(['donations','donate'])) {
        $content = str_replace('href="REPLACE_WITH_SPANISHNOVA_BUY_ME_A_COFFEE_URL" target="_blank" rel="noopener noreferrer">Support SpanishNova', 'href="' . esc_url(home_url('/contact/')) . '">Ask how to support SpanishNova', $content);
    }
    return $content;
}, 12);
function spanishnova_public_rate_limit($action, $seconds = 60) {
    $ip = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '';
    $key = 'sn_rl_' . substr(hash_hmac('sha256', $action . '|' . $ip, wp_salt('nonce')), 0, 40);
    if (get_transient($key)) return false;
    set_transient($key, 1, $seconds);
    return true;
}
function spanishnova_form_value($name) {
    return isset($_POST[$name]) && is_string($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
}
function spanishnova_handle_report() {
    $id = absint(spanishnova_form_value('lesson_id'));
    $post = get_post($id);
    if (!$post || $post->post_status !== 'publish' || !in_array($post->post_type, spanishnova_lesson_types(), true)) {
        wp_safe_redirect(home_url('/')); exit;
    }
    $detail = sanitize_textarea_field(spanishnova_form_value('detail'));
    $status = 'error';
    if (wp_verify_nonce(spanishnova_form_value('sn_report_nonce'), 'sn_report_' . $id) && !spanishnova_form_value('website')
        && $detail && strlen($detail) <= 3000 && spanishnova_public_rate_limit('report')) {
        $sent = wp_mail('info@spanishnova.com', 'SpanishNova lesson report', get_the_title($id) . "\n" . get_permalink($id) . "\n\n" . $detail);
        if ($sent) $status = 'sent';
    }
    wp_safe_redirect(add_query_arg('sn_report', $status, get_permalink($id)) . '#sn-report'); exit;
}
add_action('admin_post_sn_report', 'spanishnova_handle_report');
add_action('admin_post_nopriv_sn_report', 'spanishnova_handle_report');

add_action('add_meta_boxes', function () {
    foreach (spanishnova_lesson_types() as $type) {
        add_meta_box('sn_lesson_comments', 'SpanishNova comments', function ($post) {
            wp_nonce_field('sn_lesson_comments_' . $post->ID, 'sn_comments_nonce');
            echo '<label><input type="checkbox" name="sn_comments_disabled" value="1" ' . checked((bool)get_post_meta($post->ID,'_sn_comments_disabled',true),true,false) . '> Disable public questions for this lesson</label>';
        }, $type, 'side');
    }
});
add_action('save_post', function ($id) {
    if (!isset($_POST['sn_comments_nonce']) || !is_string($_POST['sn_comments_nonce'])
        || !wp_verify_nonce(wp_unslash($_POST['sn_comments_nonce']), 'sn_lesson_comments_' . $id)
        || !current_user_can('edit_post',$id) || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if (isset($_POST['sn_comments_disabled'])) update_post_meta($id,'_sn_comments_disabled',1);
    else delete_post_meta($id,'_sn_comments_disabled');
});
