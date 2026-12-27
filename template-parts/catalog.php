<?php
if(!defined('ABSPATH'))exit;
$labels=['grammar'=>'Grammar','vocabulary'=>'Vocabulary','readings'=>'Readings','conversations'=>'Conversations','practice'=>'Practice','resource'=>'Resources'];
$fixed=isset($sn_catalog_type)&&isset($labels[$sn_catalog_type])?$sn_catalog_type:'';
$global_search=!empty($sn_catalog_search);
$reading_archive=$fixed==='readings';
$read=static function($key){return isset($_GET[$key])&&is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):'';};
$type=$fixed?:sanitize_key($read('sn_type')?:$read('type'));if(!isset($labels[$type]))$type='';
$types=$type?[$type]:array_keys($labels);
$search_key=$global_search?'s':'sn_search';$keyword=$read($search_key);$level=sanitize_title($read('sn_level'));
$tax=in_array($type,['grammar','practice'],true)?'grammar_tax':'topic_tax';
$topic_key=$type==='grammar'?'sn_category':($type==='practice'?'sn_practice_category':'sn_topic');
$topic=sanitize_title($read($topic_key)?:$read('topic'));if($type==='grammar'&&$read('sn_subtopic'))$topic=sanitize_title($read('sn_subtopic'));
$base=$fixed?get_post_type_archive_link($fixed):($global_search?home_url('/'):home_url('/explore/'));
$args=['post_type'=>$types,'post_status'=>'publish','has_password'=>false];
$available=static function($taxonomy)use($types){
    $ids=sn_public_term_ids($taxonomy,$types);
    if(!$ids)return [];
    $terms=get_terms(['taxonomy'=>$taxonomy,'include'=>$ids,'hide_empty'=>false,'orderby'=>'name','order'=>'ASC']);
    if(is_wp_error($terms))return [];
    $out=[];foreach($terms as $term)$out[$term->slug]=$term;
    uasort($out,static function($a,$b){return strcasecmp($a->name,$b->name);});return $out;
};
$topics=$available($tax);$levels=$available('level_tax');
$order=array_flip(['starter','beginner','intermediate','upper-intermediate','advanced','proficiency']);
uasort($levels,static function($a,$b)use($order){return ($order[$a->slug]??99)<=>($order[$b->slug]??99);});
if(!isset($topics[$topic]))$topic='';if(!isset($levels[$level]))$level='';

$filters=['relation'=>'AND'];
if($level)$filters[]=['taxonomy'=>'level_tax','field'=>'slug','terms'=>$level];
if($topic)$filters[]=['taxonomy'=>$tax,'field'=>'slug','terms'=>$topic,'include_children'=>true];
if(count($filters)>1)$args['tax_query']=$filters;
$matches=null;
if($topic||$level){
    // Load only IDs for the search. Bodies and metadata are loaded for the visible page.
    $matches=array_fill_keys(get_posts($args+[
        'numberposts'=>-1,'fields'=>'ids','orderby'=>'none',
        'update_post_meta_cache'=>false,'update_post_term_cache'=>false,
    ]),true);
}
$rows=[];
foreach(sn_public_lesson_rows() as $row){
    if(in_array($row['post_type'],$types,true)&&($matches===null||isset($matches[$row['ID']])))$rows[]=$row;
}
$rank=[];foreach(sn_curriculum_index() as $slug=>$entries){if($level&&$slug!==$level)continue;foreach($entries as $entry)if(!isset($rank[$entry['id']]))$rank[$entry['id']]=count($rank);}
$relevance=[];
if($keyword!==''){
    $normalize=static function($value){
        $value=html_entity_decode(wp_strip_all_tags((string)$value),ENT_QUOTES,'UTF-8');
        $value=remove_accents($value);
        $value=function_exists('mb_strtolower')?mb_strtolower($value,'UTF-8'):strtolower($value);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',$value));
    };
    $needle=$normalize($keyword);
    $tokens=array_values(array_unique(array_filter(explode(' ',$needle),'strlen')));
    $contains=static function($hay,$word){return $word!==''&&strpos(' '.$hay.' ',' '.$word.' ')!==false;};
    $ids=array_map('intval',array_column($rows,'ID'));
    $candidates=$ids?get_posts(['post_type'=>$types,'post_status'=>'publish','has_password'=>false,'post__in'=>$ids,'numberposts'=>-1,'orderby'=>'none','update_post_meta_cache'=>false,'update_post_term_cache'=>true]):[];
    foreach($candidates as $p){
        $title=$normalize($p->post_title);$slug=$normalize($p->post_name);
        $terms=[];
        foreach(get_object_taxonomies($p->post_type) as $taxonomy){
            $found=get_the_terms($p->ID,$taxonomy);
            if($found&&!is_wp_error($found))foreach($found as $term)$terms[]=$term->name.' '.$term->slug;
        }
        $tags=$normalize(implode(' ',$terms));
        $body=$normalize($p->post_excerpt.' '.preg_replace('/<[^>]+>/',' ',$p->post_content));
        $score=0;$matched=true;
        foreach($tokens as $token){
            if($contains($title,$token))$score+=100;
            elseif($contains($slug,$token))$score+=65;
            elseif($contains($tags,$token))$score+=35;
            elseif($contains($body,$token))$score+=10;
            else{$matched=false;break;}
        }
        if(!$matched||!$tokens)continue;
        if($title===$needle)$score+=1000;
        elseif(strpos($title,$needle.' ')===0)$score+=400;
        elseif($contains($title,$needle))$score+=250;
        elseif($contains($slug,$needle))$score+=120;
        elseif($contains($tags,$needle))$score+=50;
        elseif($contains($body,$needle))$score+=15;
        $relevance[$p->ID]=$score;
    }
    $rows=array_values(array_filter($rows,static function($row)use($relevance){return isset($relevance[$row['ID']]);}));
}
usort($rows,static function($a,$b)use($rank,$relevance){return (($relevance[$b['ID']]??0)<=>($relevance[$a['ID']]??0))?:(($rank[$a['ID']]??PHP_INT_MAX)<=>($rank[$b['ID']]??PHP_INT_MAX))?:strcasecmp($a['post_title'],$b['post_title']);});
$total=count($rows);$pages=max(1,(int)ceil($total/12));
$requested=isset($_GET['sn_page'])?$read('sn_page'):(string)(get_query_var('paged')?:1);
$invalid_page=!preg_match('/^[0-9]+$/D',$requested)||(int)$requested<1||(int)$requested>$pages;
$page=$invalid_page?1:(int)$requested;
$params=[];
if($global_search||$keyword!=='')$params[$search_key]=$keyword;if(!$fixed&&$type)$params['sn_type']=$type;
if($topic){
    $params[$topic_key]=$topic;
    if($type==='grammar'){
        $ancestors=get_ancestors($topics[$topic]->term_id,'grammar_tax','taxonomy');
        if($ancestors){
            $root=get_term(end($ancestors),'grammar_tax');
            if($root&&!is_wp_error($root)){$params['sn_category']=$root->slug;$params['sn_subtopic']=$topic;}
        }
    }
}
if($level)$params['sn_level']=$level;
$GLOBALS['spanishnova_catalog_seo']=[
    'base'=>$base,'type'=>$type,'fixed'=>$fixed,'global_search'=>$global_search,
    'keyword'=>$keyword,'topic'=>$topic?$topics[$topic]:null,'topic_key'=>$topic_key,
    'level'=>$level,'page'=>$page,'pages'=>$pages,'total'=>$total,'invalid_page'=>$invalid_page,
];
$fragment=$read('sn_fragment')==='catalog';
if($invalid_page){
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    if($fragment){header('X-Robots-Tag: noindex');return;}
    $template=get_404_template();
    if($template){include $template;return;}
    get_header();
    echo '<main class="explore-page"><h1>Page not found</h1><p><a href="'.esc_url($base).'">Back to lessons</a></p></main>';
    get_footer();return;
}
$page_ids=array_map('intval',array_column(array_slice($rows,($page-1)*12,12),'ID'));
$posts=$page_ids?get_posts([
    'post_type'=>$types,'post_status'=>'publish','has_password'=>false,
    'numberposts'=>count($page_ids),'post__in'=>$page_ids,'orderby'=>'post__in',
]):[];
$heading=$fixed?$labels[$fixed]:($global_search?'Search results':'Explore lessons');
if(!$global_search&&$keyword===''&&$topic)$heading=$topics[$topic]->name.($type?' – '.$labels[$type]:'');
if($fragment){
    header('Content-Type: text/html; charset='.get_option('blog_charset'));
    header('X-Robots-Tag: noindex');
    nocache_headers();
}else{
    wp_enqueue_style('spanishnova-archives',get_template_directory_uri().'/assets/css/archives.css',['spanishnova-main'],filemtime(get_template_directory().'/assets/css/archives.css'));
    wp_enqueue_script('sn-catalog',get_template_directory_uri().'/assets/js/catalog.js',[],filemtime(get_template_directory().'/assets/js/catalog.js'),true);
    get_header();
}
?>
<main class="explore-page<?php echo $reading_archive ? ' sn-reading-library' : ''; ?>" data-sn-catalog><section class="panel grammar-explore-panel">
<h1 data-sn-catalog-heading><?php echo esc_html($heading); ?></h1>
<form class="grammar-catalog-filters sn-catalog-filters" data-sn-catalog-form method="get" action="<?php echo esc_url($base); ?>">
<div class="grammar-filter-field"><label for="sn-catalog-q"><?php echo $reading_archive ? 'Search readings' : 'Search lessons'; ?></label><input type="search" id="sn-catalog-q" name="<?php echo esc_attr($search_key); ?>" value="<?php echo esc_attr($keyword); ?>"></div>
<?php if(!$fixed): ?><div class="grammar-filter-field"><label for="sn-catalog-type">Category</label><select id="sn-catalog-type" name="sn_type"><option value="">All categories</option><?php foreach($labels as $slug=>$label): ?><option value="<?php echo esc_attr($slug); ?>" <?php selected($type,$slug); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="grammar-filter-field"><label for="sn-catalog-topic">Topic</label><select id="sn-catalog-topic" name="<?php echo esc_attr($topic_key); ?>"><option value="">All topics</option><?php foreach($topics as $term): ?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($topic,$term->slug); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></div>
<div class="grammar-filter-field"><label for="sn-catalog-level">Level</label><select id="sn-catalog-level" name="sn_level"><option value="">All levels</option><?php foreach($levels as $term): ?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($level,$term->slug); ?>><?php echo esc_html($reading_archive ? (spanishnova_level_label($term->slug) ?: $term->name) : $term->name); ?></option><?php endforeach; ?></select></div>
<div class="sn-catalog-controls"><a class="grammar-reset-button" href="<?php echo esc_url($global_search?home_url('/explore/'):$base); ?>">Reset</a><button class="grammar-fallback-submit" type="submit">Apply filters</button></div></form>
<div data-sn-catalog-results aria-live="polite" aria-busy="false">
<p class="sn-catalog-count"><?php echo esc_html(sprintf('%d %s',$total,$reading_archive ? ($total===1?'reading':'readings') : ($total===1?'lesson':'lessons'))); ?></p>
<div class="<?php echo $reading_archive ? 'sn-reading-grid' : 'explore-results'; ?>"><?php foreach($posts as $lesson):
    if($reading_archive){include get_template_directory().'/template-parts/reading-card.php';continue;}
    $terms=get_the_terms($lesson->ID,'level_tax');$level_label=$terms&&!is_wp_error($terms)?implode(', ',wp_list_pluck($terms,'name')):''; ?>
<a class="explore-result explore-result--<?php echo esc_attr($lesson->post_type); ?>" href="<?php echo esc_url(get_permalink($lesson)); ?>" data-sn-lesson-id="<?php echo esc_attr($lesson->ID); ?>">
<div class="explore-result-meta"><span class="explore-result-type"><?php echo esc_html($labels[$lesson->post_type]); ?></span><?php if($level_label): ?><span class="explore-result-level"><?php echo esc_html($level_label); ?></span><?php endif; ?><span data-sn-completion hidden></span></div>
<h2 class="explore-result-title"><?php echo esc_html(get_the_title($lesson)); ?></h2><p class="explore-result-description"><?php echo esc_html(wp_trim_words(spanishnova_get_card_excerpt($lesson->ID),22)); ?></p><span class="explore-result-arrow" aria-hidden="true">→</span></a>
<?php endforeach; ?></div>
<?php if(!$total): ?><p class="empty-state"><?php echo $reading_archive ? 'No matching readings.' : 'No matching lessons.'; ?> Try a different word or remove a filter. <a href="<?php echo esc_url($global_search?home_url('/explore/'):$base); ?>"><?php echo $reading_archive ? 'Clear filters and browse readings.' : 'Clear filters and browse lessons.'; ?></a></p><?php endif; ?>
<?php if($pages>1): ?><nav class="grammar-catalog-pagination" aria-label="Lesson pages"><?php if($page>1): ?><a rel="prev" class="grammar-page-control" href="<?php echo esc_url(add_query_arg(array_merge($params,['sn_page'=>$page-1]),$base)); ?>">← Previous</a><?php endif; ?><span class="grammar-page-count"><?php echo esc_html($page.' / '.$pages); ?></span><?php if($page<$pages): ?><a rel="next" class="grammar-page-control" href="<?php echo esc_url(add_query_arg(array_merge($params,['sn_page'=>$page+1]),$base)); ?>">Next →</a><?php endif; ?></nav><?php endif; ?>
</div></section></main><?php if(!$fragment)get_footer(); ?>

