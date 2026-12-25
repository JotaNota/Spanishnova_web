<?php
if(!defined('ABSPATH'))exit;
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=sn_subscriber','Newsletter campaign','Send newsletter','manage_options','sn-campaign','sn_campaign_screen');});
function sn_campaign_screen(){
    if(!current_user_can('manage_options'))return;
    $current=get_option('sn_campaign_current',[]);
    echo '<div class="wrap"><h1>Send newsletter</h1>';
    if($current){
        echo '<p>Campaign: '.esc_html($current['subject']).' — sent: '.absint($current['sent']).', failed: '.absint($current['failed']).', pending: '.count($current['queue']).'.</p>';
        if($current['queue']){
            echo '<p>'.nl2br(esc_html($current['body'])).'</p><p>Send the next batch when ready. Attempted addresses are not retried automatically.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            wp_nonce_field('sn_campaign_batch');echo '<input type="hidden" name="action" value="sn_campaign_batch"><button class="button button-primary">Send next 20 emails</button></form></div>';return;
        }
    }
    $count=wp_count_posts('sn_subscriber');
    echo '<p>Confirmed subscribers: '.absint($count->publish??0).'. Prepare a message, then send in batches. Each message includes an unsubscribe link.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('sn_campaign_prepare');echo '<input type="hidden" name="action" value="sn_campaign_prepare"><p><label for="sn-subject">Subject</label><br><input id="sn-subject" name="subject" class="regular-text" required maxlength="150"></p><p><label for="sn-body">Message (plain text, links allowed)</label><br><textarea id="sn-body" name="body" class="large-text" rows="8" required maxlength="10000"></textarea></p><button class="button button-primary">Prepare campaign</button></form></div>';
}
function sn_campaign_return(){wp_safe_redirect(admin_url('edit.php?post_type=sn_subscriber&page=sn-campaign'));exit;}
add_action('admin_post_sn_campaign_prepare',function(){
    if(!current_user_can('manage_options'))wp_die('Forbidden','',['response'=>403]);
    check_admin_referer('sn_campaign_prepare');$current=get_option('sn_campaign_current',[]);if(!empty($current['queue']))sn_campaign_return();
    $subject=sanitize_text_field(spanishnova_form_value('subject'));$body=sanitize_textarea_field(spanishnova_form_value('body'));
    if(!$subject||!$body||strlen($subject)>300||strlen($body)>20000)wp_die('Invalid message.');
    $ids=get_posts(['post_type'=>'sn_subscriber','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'ID','order'=>'ASC']);
    update_option('sn_campaign_current',['subject'=>$subject,'body'=>$body,'queue'=>array_map('intval',$ids),'sent'=>0,'failed'=>0],false);sn_campaign_return();
});
add_action('admin_post_sn_campaign_batch',function(){
    if(!current_user_can('manage_options'))wp_die('Forbidden','',['response'=>403]);
    check_admin_referer('sn_campaign_batch');
    if(!add_option('sn_campaign_lock',time(),'','no')){if(time()-(int)get_option('sn_campaign_lock')<600)sn_campaign_return();delete_option('sn_campaign_lock');if(!add_option('sn_campaign_lock',time(),'','no'))sn_campaign_return();}
    try{$campaign=get_option('sn_campaign_current',[]);
      for($i=0;$i<20&&!empty($campaign['queue']);$i++){
        $id=array_shift($campaign['queue']);update_option('sn_campaign_current',$campaign,false);
        $subscriber=get_post($id);$hash=get_post_meta($id,'_sn_token_hash',true);
        if(!$subscriber||$subscriber->post_type!=='sn_subscriber'||$subscriber->post_status!=='publish'||!$hash||!is_email($subscriber->post_title))continue;
        $token=substr(hash_hmac('sha256','unsubscribe:'.$id.':'.$hash,wp_salt('auth')),0,48);
        $link=spanishnova_newsletter_link($id,'unsubscribe',$token);
        $ok=wp_mail($subscriber->post_title,$campaign['subject'],$campaign['body']."\n\nUnsubscribe: ".$link);$campaign[$ok?'sent':'failed']++;update_option('sn_campaign_current',$campaign,false);
      }
    }finally{delete_option('sn_campaign_lock');}sn_campaign_return();
});

/** Weekly reading digest: opt-in scheduling and test delivery. */
function sn_weekly_readings(){
    return get_posts(['post_type'=>'readings','post_status'=>'publish','numberposts'=>-1,'orderby'=>'date','order'=>'DESC']);
}
function sn_weekly_template($ids,$unsubscribe=''){
    $posts=array_filter(array_map('get_post',$ids));
    if(!$posts)return '';
    $main=array_shift($posts);
    $url=esc_url(get_permalink($main));
    $source=strip_shortcodes($main->post_excerpt?:$main->post_content);
    $source=preg_replace('/<!--.*?-->/s','',$source);
    $paragraphs=[];
    if(preg_match_all('/<p(?:\s[^>]*)?>(.*?)<\/p>/is',$source,$matches)){
        foreach($matches[1] as $p){$plain=trim(wp_strip_all_tags($p));if($plain!=='')$paragraphs[]=$plain;}
    }else{
        $paragraphs=preg_split('/\R\s*\R/',trim(wp_strip_all_tags($source)));
    }
    $excerpt='';$remaining=70;
    foreach(array_slice($paragraphs,0,3) as $p){
        $p=trim($p);if(!$p||$remaining<=0)continue;
        $words=preg_split('/\s+/u',$p,-1,PREG_SPLIT_NO_EMPTY);
        $limit=min(35,$remaining);
        $excerpt.='<p style="line-height:1.65;margin:0 0 16px">'.esc_html(wp_trim_words($p,$limit,'…')).'</p>';
        $remaining-=min(count($words),$limit);
    }
    $html='<div style="background:#f5f1eb;padding:24px;font-family:Arial,sans-serif;color:#30251f"><div style="max-width:560px;margin:auto;background:white;padding:24px"><div style="background:#241d17;color:white;padding:20px;font-size:24px">SpanishNova<br><span style="font-size:14px">Weekly Read</span></div><h1 style="font-size:24px">'.esc_html(get_the_title($main)).'</h1>'.$excerpt.'<p><a style="color:#a34d25" href="'.$url.'">Continue reading &rarr;</a></p>';
    if($posts){$html.='<hr><h3>More to explore</h3>';foreach($posts as $p)$html.='<p><a style="color:#a34d25" href="'.esc_url(get_permalink($p)).'">'.esc_html(get_the_title($p)).'</a></p>';}
    return $html.'<hr><p style="font-size:12px"><a href="'.esc_url(home_url('/')).'">SpanishNova</a>'.($unsubscribe?' · <a href="'.esc_url($unsubscribe).'">Unsubscribe</a>':' · Test email').'</p></div></div>';
}
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=sn_subscriber','Weekly Read','Weekly Read','manage_options','sn-weekly','sn_weekly_screen');});
function sn_weekly_screen(){
    if(!current_user_can('manage_options'))return;
    $ids=get_option('sn_weekly_ids',[]);$enabled=get_option('sn_weekly_enabled',false);
    echo '<div class="wrap"><h1>SpanishNova Weekly Read</h1><p>Wednesday, 10:00 Buenos Aires. Choose three published readings.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('sn_weekly_save');echo '<input type="hidden" name="action" value="sn_weekly_save">';
    $posts=sn_weekly_readings();
    for($i=0;$i<3;$i++){echo '<p><label>'.($i?'Recommended reading':'Main reading').' <select name="ids[]"><option value="">Select reading</option>';foreach($posts as $p)echo '<option value="'.$p->ID.'" '.selected($ids[$i]??0,$p->ID,false).'>'.esc_html(get_the_title($p)).'</option>';echo '</select></label></p>';}
    echo '<p><label><input type="checkbox" name="enabled" value="1" '.checked($enabled,true,false).'> Enable Wednesday delivery</label></p><p><label>Test email <input type="email" name="test_email" value="'.esc_attr(wp_get_current_user()->user_email).'"></label></p><button class="button button-primary" name="mode" value="save">Save / Preview</button> <button class="button" name="mode" value="test">Send test email</button></form>';
    if(isset($_GET['test']))echo '<p>'.($_GET['test']==='sent'?'Test accepted by mail system.':'Test failed.').'</p>';
    echo sn_weekly_template($ids).'</div>';
}
add_action('admin_post_sn_weekly_save',function(){
    if(!current_user_can('manage_options'))wp_die('Forbidden');check_admin_referer('sn_weekly_save');
    $allowed=array_map(function($p){return $p->ID;},sn_weekly_readings());
    $ids=array_values(array_unique(array_intersect(array_map('absint',(array)($_POST['ids']??[])),$allowed)));
    update_option('sn_weekly_ids',$ids);update_option('sn_weekly_enabled',!empty($_POST['enabled']));
    $url=admin_url('edit.php?post_type=sn_subscriber&page=sn-weekly');
    if(($_POST['mode']??'')==='test'){
        $email=sanitize_email(wp_unslash($_POST['test_email']??''));
        $ok=$ids&&is_email($email)&&wp_mail($email,'[TEST] SpanishNova Weekly Read: '.get_the_title($ids[0]),sn_weekly_template($ids),['Content-Type: text/html; charset=UTF-8']);
        $url=add_query_arg('test',$ok?'sent':'failed',$url);
    }
    wp_safe_redirect($url);exit;
});
add_action('init',function(){
    if(!wp_next_scheduled('sn_weekly_tick'))wp_schedule_event(time()+60,'hourly','sn_weekly_tick');
});
add_action('sn_weekly_tick',function(){
    if(!get_option('sn_weekly_enabled'))return;
    $now=new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires'));
    if($now->format('N')!=='3'||(int)$now->format('G')<10)return;
    $week=$now->format('o-W');$history=get_option('sn_weekly_history',[]);
    if(isset($history[$week]))return;
    $ids=get_option('sn_weekly_ids',[]);$used=array_column($history,'main');
    if(!$ids||in_array($ids[0],$used)){
        $available=array_values(array_filter(sn_weekly_readings(),function($p)use($used){return !in_array($p->ID,$used);}));
        $ids=array_map(function($p){return $p->ID;},array_slice($available,0,3));
    }
    if(!$ids||!add_option('sn_weekly_lock_'.$week,1,'',false))return;
    $history[$week]=['main'=>$ids[0],'sent'=>0,'failed'=>0];update_option('sn_weekly_history',$history,false);
    foreach(get_posts(['post_type'=>'sn_subscriber','post_status'=>'publish','numberposts'=>-1]) as $p){
        $hash=get_post_meta($p->ID,'_sn_token_hash',true);if(!$hash||!is_email($p->post_title))continue;
        $token=substr(hash_hmac('sha256','unsubscribe:'.$p->ID.':'.$hash,wp_salt('auth')),0,48);
        $ok=wp_mail($p->post_title,'SpanishNova Weekly Read: '.get_the_title($ids[0]),sn_weekly_template($ids,spanishnova_newsletter_link($p->ID,'unsubscribe',$token)),['Content-Type: text/html; charset=UTF-8']);
        $history[$week][$ok?'sent':'failed']++;update_option('sn_weekly_history',$history,false);
    }
});

/** Weekly reading digest: opt-in scheduling and test delivery. */
function sn_grammar_weekly_readings(){
    return get_posts(['post_type'=>'grammar','post_status'=>'publish','numberposts'=>-1,'orderby'=>'date','order'=>'DESC']);
}
function sn_grammar_weekly_template($ids,$unsubscribe=''){
    $posts=array_filter(array_map('get_post',$ids));
    if(!$posts)return '';
    $main=array_shift($posts);
    $url=esc_url(get_permalink($main));
    $source=strip_shortcodes($main->post_excerpt?:$main->post_content);
    $source=preg_replace('/<!--.*?-->/s','',$source);
    $paragraphs=[];
    if(preg_match_all('/<p(?:\s[^>]*)?>(.*?)<\/p>/is',$source,$matches)){
        foreach($matches[1] as $p){$plain=trim(wp_strip_all_tags($p));if($plain!=='')$paragraphs[]=$plain;}
    }else{
        $paragraphs=preg_split('/\R\s*\R/',trim(wp_strip_all_tags($source)));
    }
    $excerpt='';$remaining=70;
    foreach(array_slice($paragraphs,0,3) as $p){
        $p=trim($p);if(!$p||$remaining<=0)continue;
        $words=preg_split('/\s+/u',$p,-1,PREG_SPLIT_NO_EMPTY);
        $limit=min(35,$remaining);
        $excerpt.='<p style="line-height:1.65;margin:0 0 16px">'.esc_html(wp_trim_words($p,$limit,'…')).'</p>';
        $remaining-=min(count($words),$limit);
    }
    $html='<div style="background:#f5f1eb;padding:24px;font-family:Arial,sans-serif;color:#30251f"><div style="max-width:560px;margin:auto;background:white;padding:24px"><div style="background:#241d17;color:white;padding:20px;font-size:24px">SpanishNova<br><span style="font-size:14px">Weekly Grammar</span></div><h1 style="font-size:24px">'.esc_html(get_the_title($main)).'</h1>'.$excerpt.'<p><a style="color:#a34d25" href="'.$url.'">Continue learning &rarr;</a></p>';
    if($posts){$html.='<hr><h3>More to explore</h3>';foreach($posts as $p)$html.='<p><a style="color:#a34d25" href="'.esc_url(get_permalink($p)).'">'.esc_html(get_the_title($p)).'</a></p>';}
    return $html.'<hr><p style="font-size:12px"><a href="'.esc_url(home_url('/')).'">SpanishNova</a>'.($unsubscribe?' · <a href="'.esc_url($unsubscribe).'">Unsubscribe</a>':' · Test email').'</p></div></div>';
}
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=sn_subscriber','Weekly Grammar','Weekly Grammar','manage_options','sn-grammar-weekly','sn_grammar_weekly_screen');});
function sn_grammar_weekly_screen(){
    if(!current_user_can('manage_options'))return;
    $ids=get_option('sn_grammar_weekly_ids',[]);$enabled=get_option('sn_grammar_weekly_enabled',false);
    echo '<div class="wrap"><h1>SpanishNova Weekly Grammar</h1><p>Monday, 10:00 Buenos Aires. Choose three published grammar lessons.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('sn_grammar_weekly_save');echo '<input type="hidden" name="action" value="sn_grammar_weekly_save">';
    $posts=sn_grammar_weekly_readings();
    for($i=0;$i<3;$i++){echo '<p><label>'.($i?'Recommended lesson':'Main lesson').' <select name="ids[]"><option value="">Select lesson</option>';foreach($posts as $p)echo '<option value="'.$p->ID.'" '.selected($ids[$i]??0,$p->ID,false).'>'.esc_html(get_the_title($p)).'</option>';echo '</select></label></p>';}
    echo '<p><label><input type="checkbox" name="enabled" value="1" '.checked($enabled,true,false).'> Enable Monday delivery</label></p><p><label>Test email <input type="email" name="test_email" value="'.esc_attr(wp_get_current_user()->user_email).'"></label></p><button class="button button-primary" name="mode" value="save">Save / Preview</button> <button class="button" name="mode" value="test">Send test email</button></form>';
    if(isset($_GET['test']))echo '<p>'.($_GET['test']==='sent'?'Test accepted by mail system.':'Test failed.').'</p>';
    echo sn_grammar_weekly_template($ids).'</div>';
}
add_action('admin_post_sn_grammar_weekly_save',function(){
    if(!current_user_can('manage_options'))wp_die('Forbidden');check_admin_referer('sn_grammar_weekly_save');
    $allowed=array_map(function($p){return $p->ID;},sn_grammar_weekly_readings());
    $ids=array_values(array_unique(array_intersect(array_map('absint',(array)($_POST['ids']??[])),$allowed)));
    update_option('sn_grammar_weekly_ids',$ids);update_option('sn_grammar_weekly_enabled',!empty($_POST['enabled']));
    $url=admin_url('edit.php?post_type=sn_subscriber&page=sn-grammar-weekly');
    if(($_POST['mode']??'')==='test'){
        $email=sanitize_email(wp_unslash($_POST['test_email']??''));
        $ok=$ids&&is_email($email)&&wp_mail($email,'[TEST] SpanishNova Weekly Grammar: '.get_the_title($ids[0]),sn_grammar_weekly_template($ids),['Content-Type: text/html; charset=UTF-8']);
        $url=add_query_arg('test',$ok?'sent':'failed',$url);
    }
    wp_safe_redirect($url);exit;
});
add_action('init',function(){
    if(!wp_next_scheduled('sn_grammar_weekly_tick'))wp_schedule_event(time()+60,'hourly','sn_grammar_weekly_tick');
});
add_action('sn_grammar_weekly_tick',function(){
    if(!get_option('sn_grammar_weekly_enabled'))return;
    $now=new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires'));
    if($now->format('N')!=='1'||(int)$now->format('G')<10)return;
    $week=$now->format('o-W');$history=get_option('sn_grammar_weekly_history',[]);
    if(isset($history[$week]))return;
    $ids=get_option('sn_grammar_weekly_ids',[]);$used=array_column($history,'main');
    if(!$ids||in_array($ids[0],$used)){
        $available=array_values(array_filter(sn_grammar_weekly_readings(),function($p)use($used){return !in_array($p->ID,$used);}));
        $ids=array_map(function($p){return $p->ID;},array_slice($available,0,3));
    }
    if(!$ids||!add_option('sn_grammar_weekly_lock_'.$week,1,'',false))return;
    $history[$week]=['main'=>$ids[0],'sent'=>0,'failed'=>0];update_option('sn_grammar_weekly_history',$history,false);
    foreach(get_posts(['post_type'=>'sn_subscriber','post_status'=>'publish','numberposts'=>-1]) as $p){
        $hash=get_post_meta($p->ID,'_sn_token_hash',true);if(!$hash||!is_email($p->post_title))continue;
        $token=substr(hash_hmac('sha256','unsubscribe:'.$p->ID.':'.$hash,wp_salt('auth')),0,48);
        $ok=wp_mail($p->post_title,'SpanishNova Weekly Grammar: '.get_the_title($ids[0]),sn_grammar_weekly_template($ids,spanishnova_newsletter_link($p->ID,'unsubscribe',$token)),['Content-Type: text/html; charset=UTF-8']);
        $history[$week][$ok?'sent':'failed']++;update_option('sn_grammar_weekly_history',$history,false);
    }
});
