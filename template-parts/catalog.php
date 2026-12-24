<?php
if(!defined('ABSPATH'))exit;
$labels=['grammar'=>'Grammar','vocabulary'=>'Vocabulary','readings'=>'Readings','conversations'=>'Conversations','practice'=>'Practice','resource'=>'Resources'];
$fixed=isset($sn_catalog_type)&&isset($labels[$sn_catalog_type])?$sn_catalog_type:'';
$global_search=!empty($sn_catalog_search);
$read=static function($key){return isset($_GET[$key])&&is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):'';};
$type=$fixed?:sanitize_key($read('sn_type')?:$read('type'));if(!isset($labels[$type]))$type='';
$types=$type?[$type]:array_keys($labels);
$search_key=$global_search?'s':'sn_search';$keyword=$read($search_key);$level=sanitize_title($read('sn_level'));
$tax=in_array($type,['grammar','practice'],true)?'grammar_tax':'topic_tax';
$topic_key=$type==='grammar'?'sn_category':($type==='practice'?'sn_practice_category':'sn_topic');
$topic=sanitize_title($read($topic_key)?:$read('topic'));if($type==='grammar'&&$read('sn_subtopic'))$topic=sanitize_title($read('sn_subtopic'));
$base=$fixed?get_post_type_archive_link($fixed):($global_search?home_url('/'):home_url('/explore/'));
$args=['post_type'=>$types,'post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'orderby'=>'title','order'=>'ASC'];
$all=get_posts($args);$ids=wp_list_pluck($all,'ID');
$available=static function($taxonomy)use($ids){
    if(!$ids)return [];$terms=wp_get_object_terms($ids,$taxonomy);if(is_wp_error($terms))return [];$out=[];
    foreach($terms as $term){$out[$term->slug]=$term;foreach(get_ancestors($term->term_id,$taxonomy,'taxonomy') as $id){$parent=get_term($id,$taxonomy);if($parent&&!is_wp_error($parent))$out[$parent->slug]=$parent;}}
    uasort($out,static function($a,$b){return strcasecmp($a->name,$b->name);});return $out;
};
$topics=$available($tax);$levels=$available('level_tax');
$order=array_flip(['starter','beginner','intermediate','upper-intermediate','advanced','proficiency']);
uasort($levels,static function($a,$b)use($order){return ($order[$a->slug]??99)<=>($order[$b->slug]??99);});
if(!isset($topics[$topic]))$topic='';if(!isset($levels[$level]))$level='';
if($keyword!=='')$args['s']=$keyword;
$filters=['relation'=>'AND'];
if($level)$filters[]=['taxonomy'=>'level_tax','field'=>'slug','terms'=>$level];
if($topic)$filters[]=['taxonomy'=>$tax,'field'=>'slug','terms'=>$topic,'include_children'=>true];
if(count($filters)>1)$args['tax_query']=$filters;
$posts=($keyword!==''||$topic||$level)?get_posts($args):$all;
$rank=[];foreach(sn_curriculum_index() as $slug=>$rows){if($level&&$slug!==$level)continue;foreach($rows as $row)if(!isset($rank[$row['id']]))$rank[$row['id']]=count($rank);}
usort($posts,static function($a,$b)use($rank){return (($rank[$a->ID]??PHP_INT_MAX)<=>($rank[$b->ID]??PHP_INT_MAX))?:strcasecmp($a->post_title,$b->post_title);});
$total=count($posts);$pages=max(1,(int)ceil($total/12));$page=min($pages,max(1,absint($read('sn_page')?:get_query_var('paged'))));$params=[];
if($global_search||$keyword!=='')$params[$search_key]=$keyword;if(!$fixed&&$type)$params['sn_type']=$type;if($topic)$params[$topic_key]=$topic;if($level)$params['sn_level']=$level;
wp_enqueue_style('spanishnova-archives',get_template_directory_uri().'/assets/css/archives.css',['spanishnova-main'],filemtime(get_template_directory().'/assets/css/archives.css'));
wp_enqueue_script('sn-catalog',get_template_directory_uri().'/assets/js/catalog.js',[],filemtime(get_template_directory().'/assets/js/catalog.js'),true);
get_header();
?>
<main class="explore-page" data-sn-catalog><section class="panel grammar-explore-panel">
<h1><?php echo esc_html($fixed?$labels[$fixed]:($global_search?'Search results':'Explore lessons')); ?></h1>
<form class="grammar-catalog-filters sn-catalog-filters" data-sn-catalog-form method="get" action="<?php echo esc_url($base); ?>">
<div class="grammar-filter-field"><label for="sn-catalog-q">Search lessons</label><input type="search" id="sn-catalog-q" name="<?php echo esc_attr($search_key); ?>" value="<?php echo esc_attr($keyword); ?>"></div>
<?php if(!$fixed): ?><div class="grammar-filter-field"><label for="sn-catalog-type">Category</label><select id="sn-catalog-type" name="sn_type"><option value="">All categories</option><?php foreach($labels as $slug=>$label): ?><option value="<?php echo esc_attr($slug); ?>" <?php selected($type,$slug); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="grammar-filter-field"><label for="sn-catalog-topic">Topic</label><select id="sn-catalog-topic" name="<?php echo esc_attr($topic_key); ?>"><option value="">All topics</option><?php foreach($topics as $term): ?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($topic,$term->slug); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></div>
<div class="grammar-filter-field"><label for="sn-catalog-level">Level</label><select id="sn-catalog-level" name="sn_level"><option value="">All levels</option><?php foreach($levels as $term): ?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($level,$term->slug); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></div>
<div class="sn-catalog-controls"><a class="grammar-reset-button" href="<?php echo esc_url($global_search?home_url('/explore/'):$base); ?>">Reset</a><button class="grammar-fallback-submit" type="submit">Apply filters</button></div></form>
<div data-sn-catalog-results aria-live="polite" aria-busy="false">
<p class="sn-catalog-count"><?php echo esc_html(sprintf('%d %s',$total,$total===1?'lesson':'lessons')); ?></p>
<div class="explore-results"><?php foreach(array_slice($posts,($page-1)*12,12)as $lesson): $terms=get_the_terms($lesson->ID,'level_tax');$level_label=$terms&&!is_wp_error($terms)?implode(', ',wp_list_pluck($terms,'name')):''; ?>
<a class="explore-result explore-result--<?php echo esc_attr($lesson->post_type); ?>" href="<?php echo esc_url(get_permalink($lesson)); ?>" data-sn-lesson-id="<?php echo esc_attr($lesson->ID); ?>">
<div class="explore-result-meta"><span class="explore-result-type"><?php echo esc_html($labels[$lesson->post_type]); ?></span><?php if($level_label): ?><span class="explore-result-level"><?php echo esc_html($level_label); ?></span><?php endif; ?><span data-sn-completion hidden></span></div>
<h2 class="explore-result-title"><?php echo esc_html(get_the_title($lesson)); ?></h2><p class="explore-result-description"><?php echo esc_html(wp_trim_words(spanishnova_get_card_excerpt($lesson->ID),22)); ?></p><span class="explore-result-arrow" aria-hidden="true">→</span></a>
<?php endforeach; ?></div>
<?php if(!$total): ?><p class="empty-state">No matches. <a href="<?php echo esc_url($global_search?home_url('/explore/'):$base); ?>">Clear filters and browse lessons.</a></p><?php endif; ?>
<?php if($pages>1): ?><nav class="grammar-catalog-pagination" aria-label="Lesson pages"><?php if($page>1): ?><a rel="prev" class="grammar-page-control" href="<?php echo esc_url(add_query_arg(array_merge($params,['sn_page'=>$page-1]),$base)); ?>">← Previous</a><?php endif; ?><span class="grammar-page-count"><?php echo esc_html($page.' / '.$pages); ?></span><?php if($page<$pages): ?><a rel="next" class="grammar-page-control" href="<?php echo esc_url(add_query_arg(array_merge($params,['sn_page'=>$page+1]),$base)); ?>">Next →</a><?php endif; ?></nav><?php endif; ?>
</div></section></main><?php get_footer(); ?>
