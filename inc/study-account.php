<?php
if(!defined('ABSPATH'))exit;
function sn_account_study($uid){
    $raw=get_user_meta($uid,'_sn_study_v1',true);$items=[];
    foreach(is_array($raw)?$raw:[] as $id=>$record){
        $id=absint($id);$post=get_post($id);
        if(!$post||$post->post_status!=='publish'||$post->post_password||!in_array($post->post_type,spanishnova_lesson_types(),true)||!is_array($record))continue;
        $items[$id]=['title'=>get_the_title($id),'url'=>get_permalink($id),'saved'=>!empty($record['saved']),'completed'=>!empty($record['completed']),'visited'=>(int)($record['visited']??0)];
    }
    return ['lessons'=>(object)$items];
}
add_action('wp_enqueue_scripts',function(){
    if(is_user_logged_in())wp_localize_script('spanishnova-engagement','snStudyAccount',['endpoint'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('sn_study_update'),'initial'=>sn_account_study(get_current_user_id())]);
},20);
add_action('wp_ajax_sn_study_update',function(){
    if(!is_user_logged_in()||!check_ajax_referer('sn_study_update','nonce',false))wp_send_json_error(['message'=>'Sign in again.'],403);
    $uid=get_current_user_id();$kind=sanitize_key(spanishnova_form_value('kind'));$raw=get_user_meta($uid,'_sn_study_v1',true);$state=is_array($raw)?$raw:[];
    if($kind==='clear')$state=[];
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
add_action('admin_init',function(){if(function_exists('wp_add_privacy_policy_content'))wp_add_privacy_policy_content('SpanishNova Study','Guests store lesson activity in their browser. Signed-in users store saved lessons, completion and recent visits in account metadata. Study data can be cleared from My study.');});
