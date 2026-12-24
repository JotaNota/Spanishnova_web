<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/level-route-curriculum.php';
function sn_curriculum_index() {
    static $index=null;
    if ($index!==null) return $index;
    $index=[];$slugs=[];$titles=[];
    $types=['grammar'=>'grammar','vocabulary'=>'vocabulary','practice'=>'practice','reading'=>'readings','readings'=>'readings','conversation'=>'conversations','conversations'=>'conversations','podcast'=>'conversations','resource'=>'resource','resources'=>'resource'];
    foreach (get_posts(['post_type'=>spanishnova_lesson_types(),'post_status'=>'publish','has_password'=>false,'numberposts'=>-1]) as $post) {
        $slugs[$post->post_type.':'.$post->post_name]=(int)$post->ID;
        $titles[$post->post_type.':'.sanitize_title($post->post_title)][]=(int)$post->ID;
    }
    foreach(spanishnova_level_curriculum() as $level=>$modules) {
        $index[$level]=[];
        foreach($modules as $module) foreach($module['units'] as $unit) foreach($unit['lessons'] as $entry) {
            $type=$types[strtolower(trim($entry['type']))]??'';$slug=trim($entry['slug']??'');$id=0;
            if($type&&$slug!=='') $id=$slugs[$type.':'.$slug]??0;
            elseif($type&&empty($entry['linked_vocabulary'])) {
                $key=$type.':'.sanitize_title($entry['title']);
                $id=$slugs[$key]??(count($titles[$key]??[])===1?$titles[$key][0]:0);
            }
            if($id)$index[$level][]=['id'=>$id,'module'=>$module['number'],'unit'=>$unit['title']];
        }
    }
    return $index;
}
function sn_lesson_route($id) {
    $id=(int)$id;$levels=wp_get_object_terms($id,'level_tax',['fields'=>'slugs']);if(is_wp_error($levels))$levels=[];
    $routes=sn_curriculum_index();
    foreach(array_intersect_key($routes,array_flip($levels))+$routes as $rows) foreach($rows as $i=>$row) if($row['id']===$id) {
        $prev=0;$next=0;$related=[];
        for($j=$i-1;$j>=0;$j--)if($rows[$j]['id']!==$id){$prev=$rows[$j]['id'];break;}
        for($j=$i+1;$j<count($rows);$j++)if($rows[$j]['id']!==$id){$next=$rows[$j]['id'];break;}
        foreach($rows as $peer)if($peer['module']===$row['module']&&$peer['unit']===$row['unit']&&$peer['id']!==$id)$related[]=$peer['id'];
        return ['previous'=>$prev,'next'=>$next,'related'=>array_values(array_unique($related))];
    }
    $args=['post_type'=>get_post_type($id),'post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC'];
    if($levels)$args['tax_query']=[['taxonomy'=>'level_tax','field'=>'slug','terms'=>$levels]];
    $ids=array_map('intval',get_posts($args));$i=array_search($id,$ids,true);
    return ['previous'=>$i!==false&&$i>0?$ids[$i-1]:0,'next'=>$i!==false?($ids[$i+1]??0):0,'related'=>[]];
}
function sn_render_lesson_navigation($id) {
    $route=sn_lesson_route($id);
    if(!$route['previous']&&!$route['next'])return;
    echo '<nav class="sn-lesson-navigation" aria-label="Continue learning">';
    if($route['previous'])echo '<a rel="prev" href="'.esc_url(get_permalink($route['previous'])).'"><small>← Previous lesson</small><strong>'.esc_html(get_the_title($route['previous'])).'</strong></a>';
    if($route['next'])echo '<a rel="next" href="'.esc_url(get_permalink($route['next'])).'"><small>Next lesson →</small><strong>'.esc_html(get_the_title($route['next'])).'</strong></a>';
    echo '</nav>';
}
function sn_lesson_audio_url($id){return esc_url_raw(get_post_meta($id,'_spanishnova_audio_url',true)?:get_post_meta($id,'_sn_lesson_audio_url',true),['http','https']);}
function sn_render_lesson_audio($id){if(post_password_required($id))return;$audio=sn_lesson_audio_url($id);if($audio)echo '<section class="sn-lesson-audio"><h2>Listen</h2><audio controls preload="none" src="'.esc_url($audio).'"><a href="'.esc_url($audio).'">Open audio</a></audio></section>';}
