<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if (!defined('ABSPATH') || !defined('WP_CLI') || !WP_CLI) throw new RuntimeException('Run this through WP-CLI on a fresh local demo.');
$host=strtolower((string)wp_parse_url(home_url(),PHP_URL_HOST));
if(wp_get_environment_type()!=='local'||!($host==='localhost'||$host==='127.0.0.1'||preg_match('/\.(test|localhost)$/',$host))||!current_user_can('manage_options')||!class_exists('MOS_Helpers'))throw new RuntimeException('A local demo hostname, administrator and active MemberOS are required.');
$existing=get_posts(['post_type'=>'mos_institution','post_status'=>'any','numberposts'=>-1]);
foreach($existing as $p)if(get_post_meta($p->ID,'_appsvalle_demo',true)!=='1')throw new RuntimeException('Refusing a dataset containing non-demo members.');
$rows=json_decode(file_get_contents(__DIR__.'/members.json'),true,512,JSON_THROW_ON_ERROR);
foreach($rows as $row){
 $found=get_posts(['post_type'=>'mos_institution','post_status'=>'any','numberposts'=>1,'meta_key'=>'_appsvalle_demo_id','meta_value'=>$row['id']]);
 $p=['post_type'=>'mos_institution','post_title'=>$row['name'],'post_status'=>$row['public']?'publish':'draft','post_content'=>'Fictional demonstration institution.'];if($found)$p['ID']=$found[0]->ID;
 $id=wp_insert_post($p,true);if(is_wp_error($id))throw new RuntimeException($id->get_error_message());
 foreach(['_appsvalle_demo'=>'1','_appsvalle_demo_id'=>$row['id'],'_mos_source_id'=>$row['id'],'_mos_reg_no'=>$row['id'],'_mos_status'=>$row['status'],'_mos_hq_region'=>$row['region'],'_mos_public_listing'=>$row['public']?'1':'0','_mos_ceo_name'=>$row['leader'],'_mos_ceo_email'=>$row['email'],'_mos_ceo_phone'=>'','_mos_about'=>'Fictional demonstration record. No real customer details.','_mos_public_contacts'=>'PRIVATE DEMO CONTACT: '.$row['email'],'_mos_contacts_authorized'=>'1'] as $k=>$v)update_post_meta($id,$k,$v);
}
$settings=['hero_pill'=>'Fictional local demonstration','hero_line1'=>'Supporting','hero_line2'=>'our members','hero_line3'=>'together.','hero_lede'=>'An AppsValle source-code demonstration using invented institutions and no real customer records.','stat1_n'=>'3','stat1_l'=>'Fictional records','stat2_n'=>'2','stat2_l'=>'Listed demo members','stat3_n'=>'1','stat3_l'=>'Private draft','contact_phone1'=>'','contact_phone2'=>'','contact_email'=>'secretariat@example.invalid','ceo_name'=>'Demo Director','ceo_initials'=>'DD','mission_p1'=>'This disposable demo shows membership administration without customer data.','mission_p2'=>'Only fictional examples are included.','mission_p3'=>'No regulatory status or organisational endorsement is claimed by this demo.','hv_pull'=>'Fictional data. Real software workflows.','hv_pull_attr'=>'AppsValle demonstration','hv_stamp'=>'DEMO<br>ONLY','popup_news_enabled'=>0,'popup_anno_enabled'=>0,'yt_channel'=>'','yt_video_ids'=>''];
foreach($settings as $k=>$v)set_theme_mod('avtamfi_'.$k,$v);
$article=get_posts(['post_type'=>'post','post_status'=>'any','numberposts'=>1,'meta_key'=>'_appsvalle_demo_id','meta_value'=>'DEMO-ARTICLE-001']);
$story=['post_type'=>'post','post_status'=>'publish','post_title'=>'DEMO ONLY — Keeping member information private','post_content'=>'<p>This fictional example illustrates a membership website built by AppsValle. No real institution, leader, account or contribution is represented.</p><p>Staff should review changes before applying them, keep personal contacts in private records, and publish only approved public information.</p>'];if($article)$story['ID']=$article[0]->ID;
$story_id=wp_insert_post($story,true);if(is_wp_error($story_id))throw new RuntimeException($story_id->get_error_message());update_post_meta($story_id,'_appsvalle_demo_id','DEMO-ARTICLE-001');
WP_CLI::success('Three fictional members and one sample article prepared; no accounts, mail or payments created.');
