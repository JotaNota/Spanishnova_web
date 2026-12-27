<?php
if(!defined('ABSPATH'))exit;
/** Account synchronization is dormant by default; existing metadata is not removed. */
function sn_study_accounts_enabled(){
    if (defined('SPANISHNOVA_STUDY_ACCOUNTS')) return SPANISHNOVA_STUDY_ACCOUNTS === true;
    return (bool) get_option('spanishnova_study_accounts_enabled', false);
}
/** Manual registration and social registration must use the least privileged role. */
function sn_study_registration_open(){
    return sn_study_accounts_enabled() && (bool) get_option('users_can_register') && get_option('default_role') === 'subscriber';
}
add_action('admin_init',function(){
    register_setting('general','spanishnova_study_accounts_enabled',[
        'type'=>'boolean','default'=>false,'sanitize_callback'=>'rest_sanitize_boolean'
    ]);
    add_settings_field('spanishnova_study_accounts_enabled','SpanishNova study accounts',function(){
        echo '<input type="hidden" name="spanishnova_study_accounts_enabled" value="0">';
        echo '<label><input type="checkbox" name="spanishnova_study_accounts_enabled" value="1" '.checked((bool)get_option('spanishnova_study_accounts_enabled'),true,false).'> Enable account progress synchronization</label>';
        echo '<p class="description">For new accounts, enable Membership and set the default user role to Subscriber. Configure Nextend Social Login for Google registration.</p>';
        if(defined('SPANISHNOVA_STUDY_ACCOUNTS'))echo '<p class="description">The wp-config.php constant overrides this setting.</p>';
    },'general');
});
/** Account payloads must not be cached or shared between signed-in users. */
add_action('template_redirect',function(){
    if(sn_study_accounts_enabled() && (is_user_logged_in() || in_array(spanishnova_active_tool(),['my-study','account'],true))){
        if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
        nocache_headers();
    }
},0);
add_filter('login_redirect',function($redirect,$requested,$user){
    if(sn_study_accounts_enabled() && !$requested && $user instanceof WP_User && in_array('subscriber',(array)$user->roles,true) && !user_can($user,'edit_posts')){
        return spanishnova_tool('my-study');
    }
    return $redirect;
},10,3);
/** JSON title payloads are plain text, not HTML entities from the_title filters. */
function sn_study_plain_title($post){
    return html_entity_decode(wp_strip_all_tags(get_the_title($post)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
function sn_account_study($uid){
    $raw=get_user_meta($uid,'_sn_study_v1',true);$items=[];
    foreach(is_array($raw)?$raw:[] as $id=>$record){
        $id=absint($id);$post=get_post($id);
        if(!$post||$post->post_status!=='publish'||$post->post_password||!in_array($post->post_type,spanishnova_lesson_types(),true)||!is_array($record))continue;
        $items[$id]=['title'=>sn_study_plain_title($id),'type'=>$post->post_type,'url'=>get_permalink($id),'saved'=>!empty($record['saved']),'completed'=>!empty($record['completed']),'visited'=>(int)($record['visited']??0)];
    }
    return ['lessons'=>(object)$items];
}
add_action('wp_enqueue_scripts',function(){
    if(sn_study_accounts_enabled()&&is_user_logged_in())wp_localize_script('spanishnova-engagement','snStudyAccount',['endpoint'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('sn_study_update'),'initial'=>sn_account_study(get_current_user_id())]);
},20);
add_action('wp_ajax_sn_study_update',function(){
    if(!sn_study_accounts_enabled())wp_send_json_error(['message'=>'Account study is unavailable.'],403);
    if(!is_user_logged_in()||!check_ajax_referer('sn_study_update','nonce',false))wp_send_json_error(['message'=>'Sign in again.'],403);
    $uid=get_current_user_id();$kind=sanitize_key(spanishnova_form_value('kind'));$raw=get_user_meta($uid,'_sn_study_v1',true);$state=is_array($raw)?$raw:[];
    if($kind==='clear')$state=[];
    elseif($kind==='clear_history'){
        foreach($state as $id=>$record){
            if(!is_array($record)||(empty($record['saved'])&&empty($record['completed'])))unset($state[$id]);
            else unset($state[$id]['visited']);
        }
    }
    elseif($kind==='import'){
        // Lessons kept in this browser before signing in. Only adds; never unmarks account data.
        $items=json_decode(spanishnova_form_value('items'),true);
        if(!is_array($items))wp_send_json_error(['message'=>'Invalid data.'],400);
        $items=array_slice($items,0,500,true);
        _prime_post_caches(array_filter(array_map('absint',array_keys($items))),false,false);
        foreach($items as $id=>$item){
            $id=absint($id);$post=$id?get_post($id):null;
            if(!is_array($item)||(empty($item['saved'])&&empty($item['completed']))||!$post||$post->post_status!=='publish'||$post->post_password||!in_array($post->post_type,spanishnova_lesson_types(),true))continue;
            $record=is_array($state[$id]??null)?$state[$id]:[];
            foreach(['saved','completed'] as $field)if(!empty($item[$field]))$record[$field]=true;
            $visited=is_numeric($item['visited']??null)?(int)$item['visited']:0;
            $visited=max((int)($record['visited']??0),min($visited,(int)round(microtime(true)*1000)));
            if($visited>0)$record['visited']=$visited;
            $state[$id]=$record;
        }
    }
    else{
        $id=absint(spanishnova_form_value('id'));$post=get_post($id);
        if(!$post||$post->post_status!=='publish'||$post->post_password||!in_array($post->post_type,spanishnova_lesson_types(),true)||!in_array($kind,['visit','saved','completed'],true))wp_send_json_error(['message'=>'Lesson unavailable.'],400);
        $record=is_array($state[$id]??null)?$state[$id]:[];
        if($kind==='visit')$record['visited']=(int)round(microtime(true)*1000);else $record[$kind]=spanishnova_form_value('value')==='1';
        $state[$id]=$record;
        uasort($state,static function($a,$b){return ($b['visited']??0)<=>($a['visited']??0);});
        $recent=0;foreach($state as $key=>$entry)if(empty($entry['saved'])&&empty($entry['completed'])&&++$recent>100)unset($state[$key]);
    }
    $ok=update_user_meta($uid,'_sn_study_v1',$state);
    if(!$ok&&get_user_meta($uid,'_sn_study_v1',true)!==$state)wp_send_json_error(['message'=>'Unable to save data.'],500);
    wp_send_json_success(sn_account_study($uid));
});
add_action('admin_init',function(){
    if(function_exists('wp_add_privacy_policy_content')){
        $message='Study activity is stored in your browser. My study can clear recent visits without deleting saved and completed lessons. Saved and completed lessons can be removed from their lists. A public lesson directory checks which lessons are still available; it does not receive your study history.';
        if(sn_study_accounts_enabled())$message.=' Signed-in study activity is stored in account metadata.';
        wp_add_privacy_policy_content('SpanishNova Study',$message);
    }
});

/** Public read-only directory. No request parameters or visitor history are needed. */
function sn_public_lesson_directory(){
    $build=static function(){
        $lessons=[];
        $posts=get_posts([
            'post_type'=>spanishnova_lesson_types(),
            'post_status'=>'publish',
            'has_password'=>false,
            'numberposts'=>-1,
            'orderby'=>'ID',
            'order'=>'ASC',
            'update_post_meta_cache'=>false,
            'update_post_term_cache'=>false
        ]);
        foreach($posts as $post){
            if($post->post_status!=='publish'||$post->post_password!=='')continue;
            $url=get_permalink($post);
            if($url)$lessons[$post->ID]=['title'=>sn_study_plain_title($post),'type'=>$post->post_type,'url'=>esc_url_raw($url)];
        }
        return $lessons;
    };
    // Share the public-content generation used by menu/catalog; bound freshness at 15 minutes.
    $version='v4:'.floor(time()/(15*MINUTE_IN_SECONDS)).':'.get_option('permalink_structure').':'.home_url('/');
    $lessons=function_exists('sn_public_index_cached')?sn_public_index_cached('study-directory',$version,$build):$build();
    return rest_ensure_response(['lessons'=>(object)$lessons]);
}
add_action('rest_api_init',function(){
    register_rest_route('spanishnova/v1','/lesson-directory',[
        'methods'=>WP_REST_Server::READABLE,
        'callback'=>'sn_public_lesson_directory',
        'permission_callback'=>'__return_true'
    ]);
});
add_action('wp_enqueue_scripts',function(){
    wp_localize_script('spanishnova-engagement','snLessonDirectory',['endpoint'=>rest_url('spanishnova/v1/lesson-directory')]);
},20);
