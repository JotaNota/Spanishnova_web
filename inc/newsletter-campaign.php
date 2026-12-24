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
