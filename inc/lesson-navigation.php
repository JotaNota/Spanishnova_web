<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/level-route-curriculum.php';
/**
 * Small, public-content indexes shared by the menu, catalog and curriculum.
 * Versioned transient keys prevent a concurrent rebuild from restoring invalid data.
 */
function sn_public_index_invalidate() {
    update_option('sn_public_index_generation', wp_generate_uuid4(), false);
}
add_action('clean_post_cache', static function($id, $post) {
    if ($post instanceof WP_Post && in_array($post->post_type, spanishnova_lesson_types(), true)) sn_public_index_invalidate();
}, 10, 2);
add_action('clean_term_cache', static function($ids, $taxonomy) {
    if (!$taxonomy || in_array($taxonomy, ['grammar_tax','topic_tax','level_tax'], true)) sn_public_index_invalidate();
}, 10, 2);
add_action('set_object_terms', static function($id, $terms, $tt_ids, $taxonomy) {
    if (in_array($taxonomy, ['grammar_tax','topic_tax','level_tax'], true)) sn_public_index_invalidate();
}, 10, 4);
add_action('deleted_term_relationships', static function($id, $tt_ids, $taxonomy) {
    if (in_array($taxonomy, ['grammar_tax','topic_tax','level_tax'], true)) sn_public_index_invalidate();
}, 10, 3);

function sn_public_index_cached($name, $version, $build) {
    static $request_cache = [];
    $key = 'sn_pub_' . md5(get_option('sn_public_index_generation', '0') . ':' . $name . ':' . $version);
    $request_key = get_current_blog_id() . ':' . $key;
    if (array_key_exists($request_key, $request_cache)) return $request_cache[$request_key];
    $value = get_transient($key);
    if ($value === false) {
        $value = $build();
        if ($value === null) return [];
        set_transient($key, $value, HOUR_IN_SECONDS);
    }
    return $request_cache[$request_key] = $value;
}

/** Read compact published rows, not WP_Post bodies or metadata. */
function sn_public_lesson_rows() {
    return sn_public_index_cached('lessons', 'v1', static function() {
        global $wpdb;
        $types = spanishnova_lesson_types();
        if (!$types) return [];
        $placeholders = implode(',', array_fill(0, count($types), '%s'));
        $sql = "SELECT ID, post_type, post_name, post_title FROM {$wpdb->posts}
                WHERE post_status = 'publish' AND post_password = ''
                AND post_type IN ($placeholders) ORDER BY post_date DESC, ID DESC";
        return $wpdb->get_results($wpdb->prepare($sql, $types), ARRAY_A);
    });
}

/** For each public post type, find direct terms and all of their ancestors. */
function sn_public_term_ids($taxonomy, $types) {
    if (!in_array($taxonomy, ['grammar_tax','topic_tax','level_tax'], true)) return [];
    $map = sn_public_index_cached('terms:' . $taxonomy, 'v1', static function() use ($taxonomy) {
        global $wpdb;
        $lesson_types = spanishnova_lesson_types();
        if (!$lesson_types) return [];
        $placeholders = implode(',', array_fill(0, count($lesson_types), '%s'));
        $sql = "SELECT DISTINCT p.post_type, tt.term_id FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
                INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                WHERE p.post_status = 'publish' AND p.post_password = ''
                AND p.post_type IN ($placeholders) AND tt.taxonomy = %s";
        $rows = $wpdb->get_results($wpdb->prepare($sql, array_merge($lesson_types, [$taxonomy])), ARRAY_A);
        if ($rows === null) return null;
        $parents = get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>false,'fields'=>'id=>parent']);
        if (is_wp_error($parents)) return null;
        $result = [];
        foreach ($rows as $row) {
            $type = $row['post_type'];
            $id = (int)$row['term_id'];
            while ($id && empty($result[$type][$id])) {
                $result[$type][$id] = true;
                $id = (int)($parents[$id] ?? 0);
            }
        }
        return $result;
    });
    $found = [];
    foreach ((array)$types as $type) $found += $map[$type] ?? [];
    return array_map('intval', array_keys($found));
}

function sn_curriculum_version() {
    $paths = [
        __DIR__.'/lesson-navigation.php',
        __DIR__.'/level-route-curriculum.php',
        get_template_directory().'/docs/content-system/route-plan/route-inventory.csv',
        get_template_directory().'/docs/content-system/roadmaps/vocabulary-roadmap.csv',
    ];
    $versions = [];
    foreach ($paths as $path) $versions[] = is_file($path) ? filemtime($path) . ':' . filesize($path) : 'missing';
    return implode('|', $versions);
}
function sn_curriculum_index() {
    return sn_public_index_cached('curriculum', sn_curriculum_version(), static function() {
    $index=[];$slugs=[];$titles=[];
    $types=['grammar'=>'grammar','vocabulary'=>'vocabulary','practice'=>'practice','reading'=>'readings','readings'=>'readings','conversation'=>'conversations','conversations'=>'conversations','podcast'=>'conversations','resource'=>'resource','resources'=>'resource'];
    foreach (sn_public_lesson_rows() as $post) {
        $slugs[$post['post_type'].':'.$post['post_name']]=(int)$post['ID'];
        $titles[$post['post_type'].':'.sanitize_title($post['post_title'])][]=(int)$post['ID'];
    }
    foreach(spanishnova_level_curriculum() as $level=>$modules) {
        $index[$level]=[];
        foreach($modules as $module) foreach($module['units'] as $unit_index=>$unit) foreach($unit['lessons'] as $entry) {
            $type=$types[strtolower(trim($entry['type']))]??'';$slug=trim($entry['slug']??'');$id=0;
            if($type&&$slug!=='') $id=$slugs[$type.':'.$slug]??0;
            elseif($type&&empty($entry['linked_vocabulary'])) {
                $key=$type.':'.sanitize_title($entry['title']);
                $id=$slugs[$key]??(count($titles[$key]??[])===1?$titles[$key][0]:0);
            }
            if($id)$index[$level][]=['id'=>$id,'module'=>$module['number'],'module_label'=>$module['label'],
                'unit'=>$unit['title'],'unit_number'=>$unit_index+1];
        }
    }
    return $index;
    });
}
function sn_lesson_route($id) {
    static $memo = [];
    $id=(int)$id;
    $key = get_current_blog_id() . ':' . get_option('sn_public_index_generation', '0') . ':' . $id;
    if (isset($memo[$key])) return $memo[$key];$levels=wp_get_object_terms($id,'level_tax',['fields'=>'slugs']);if(is_wp_error($levels))$levels=[];
    $routes=sn_curriculum_index();
    foreach(array_intersect_key($routes,array_flip($levels))+$routes as $level=>$rows) foreach($rows as $i=>$row) if($row['id']===$id) {
        $prev=0;$next=0;$related=[];
        for($j=$i-1;$j>=0;$j--)if($rows[$j]['id']!==$id){$prev=$rows[$j]['id'];break;}
        for($j=$i+1;$j<count($rows);$j++)if($rows[$j]['id']!==$id){$next=$rows[$j]['id'];break;}
        foreach($rows as $peer)if($peer['module']===$row['module']&&$peer['unit']===$row['unit']&&$peer['id']!==$id)$related[]=$peer['id'];
        return $memo[$key] = ['previous'=>$prev,'next'=>$next,'related'=>array_values(array_unique($related)),
            'level'=>$level,'module'=>$row['module'],'module_label'=>$row['module_label'],
            'unit'=>$row['unit'],'unit_number'=>$row['unit_number'],
            'next_level'=>$next ? '' : spanishnova_next_level_slug($level)];
    }
    $args=['post_type'=>get_post_type($id),'post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC'];
    if($levels)$args['tax_query']=[['taxonomy'=>'level_tax','field'=>'slug','terms'=>$levels]];
    $ids=array_map('intval',get_posts($args));$i=array_search($id,$ids,true);
    return $memo[$key] = ['previous'=>$i!==false&&$i>0?$ids[$i-1]:0,'next'=>$i!==false?($ids[$i+1]??0):0,'related'=>[]];
}
/**
 * A practice is an explicit curriculum assignment, never a topic or unit guess.
 * An editor can override the assignment (including selecting no practice).
 */
function sn_valid_lesson_practice($post) {
    return $post instanceof WP_Post && $post->post_type === 'practice'
        && $post->post_status === 'publish' && $post->post_password === '' ? $post : null;
}
function sn_curriculum_practice($grammar_id) {
    static $links = null;
    if ($links === null) {
        $links = [];
        $path = get_template_directory() . '/docs/content-system/route-plan/grammar-practice-links.csv';
        if (is_readable($path) && ($handle = fopen($path, 'r'))) {
            fgetcsv($handle, 0, ',', '"', '');
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($row) === 2 && $row[0] !== '' && $row[1] !== '') $links[$row[0]] = $row[1];
            }
            fclose($handle);
        }
    }
    $slug = $links[get_post_field('post_name', $grammar_id)] ?? '';
    return $slug !== '' ? sn_valid_lesson_practice(get_page_by_path($slug, OBJECT, 'practice')) : null;
}
function sn_assigned_lesson_practice($grammar_id) {
    if (get_post_type($grammar_id) !== 'grammar') return null;
    if (metadata_exists('post', $grammar_id, '_sn_lesson_practice_id')) {
        $practice_id = absint(get_post_meta($grammar_id, '_sn_lesson_practice_id', true));
        return $practice_id ? sn_valid_lesson_practice(get_post($practice_id)) : null;
    }
    return sn_curriculum_practice($grammar_id);
}

function sn_render_lesson_navigation($id) {
    $route=sn_lesson_route($id);
    $next_level = !empty($route['next_level']) ? (spanishnova_learning_level_links()[$route['next_level']] ?? null) : null;
    if(!$route['previous']&&!$route['next']&&!$next_level)return;
    echo '<nav class="sn-lesson-navigation" aria-label="Continue learning">';
    if($route['previous'])echo '<a rel="prev" href="'.esc_url(get_permalink($route['previous'])).'"><small>← Previous lesson</small><strong>'.esc_html(get_the_title($route['previous'])).'</strong></a>';
    if($route['next'])echo '<a rel="next" href="'.esc_url(get_permalink($route['next'])).'"><small>Next lesson →</small><strong>'.esc_html(get_the_title($route['next'])).'</strong></a>';
    elseif($next_level)echo '<a rel="next" class="sn-next-level-link" href="'.esc_url($next_level['url']).'"><small>Next level →</small><strong>'.esc_html($next_level['label']).'</strong></a>';
    echo '</nav>';
}
function sn_lesson_audio_url($id){return esc_url_raw(get_post_meta($id,'_spanishnova_audio_url',true)?:get_post_meta($id,'_sn_lesson_audio_url',true),['http','https']);}
function sn_render_lesson_audio($id){if(post_password_required($id))return;$audio=sn_lesson_audio_url($id);if($audio)echo '<section class="sn-lesson-audio"><h2>Listen</h2><audio controls preload="none" src="'.esc_url($audio).'"><a href="'.esc_url($audio).'">Open audio</a></audio></section>';}

