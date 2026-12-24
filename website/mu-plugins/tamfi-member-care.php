<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/** Plugin Name: TAMFI Member Care
 * Description: Private contacts and previewed, reversible member bulk changes. Version: 1.0.0
 */
if (!defined('ABSPATH')) exit;
final class TAMFI_Member_Care {
    const PAGE='tamfi-member-bulk-edit';
    const CAP='mos_manage_institutions';
    const LIMIT=100;
    public static function boot() {
        add_action('admin_menu', [__CLASS__,'menu'],30);
        add_action('admin_init',[__CLASS__,'csrf_gate']);
        add_filter('get_post_metadata',[__CLASS__,'public_meta'],20,5);
        add_filter('the_content',[__CLASS__,'public_content'],99);
        add_filter('get_the_excerpt',[__CLASS__,'public_excerpt'],99,2);
        add_filter('bulk_actions-edit-mos_institution',[__CLASS__,'list_action']);
        add_filter('handle_bulk_actions-edit-mos_institution',[__CLASS__,'list_handle'],10,3);
    }
    public static function csrf_gate(){
        if(($_SERVER['REQUEST_METHOD']??'')==='POST'&&($_GET['page']??'')===self::PAGE){
            if(!current_user_can(self::CAP))wp_die('Access denied.','Access denied',['response'=>403]);
            check_admin_referer('tamfi_member_bulk');
        }
    }
    public static function public_view() {
        if (is_admin()) return false;
        return is_singular('mos_institution') || is_feed() || is_search() || is_archive();
    }
    public static function public_meta($value,$id,$key,$single,$type) {
        if ($value!==null || get_post_type($id)!=='mos_institution' || !self::public_view()) return $value;
        if ($key==='_mos_public_contacts' || preg_match('/^_mos_(ceo_|compliance_)/',$key)) return $single?'':[];
        if (in_array($key,['_mos_main_email','_mos_main_phone'],true)) {
            // Read raw rows to avoid recursively filtering the private values.
            global $wpdb;
            $rows=$wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key IN ('_mos_main_email','_mos_main_phone','_mos_ceo_email','_mos_ceo_phone','_mos_compliance_email','_mos_compliance_phone')",$id),ARRAY_A);
            $raw=[];foreach($rows as $r)$raw[$r['meta_key']]=$r['meta_value'];
            $main=$raw[$key]??'';
            foreach ($raw as $k=>$private) {
                if (!preg_match('/^_mos_(ceo_|compliance_)/',$k) || !$private) continue;
                if ($key==='_mos_main_email' && str_ends_with($k,'email') && strtolower(trim($main))===strtolower(trim($private))) return $single?'':[];
                if ($key==='_mos_main_phone' && str_ends_with($k,'phone')) {
                    preg_match_all('/(?:\+?255|0)[\s().-]*[67](?:[\s().-]*\d){8}/',$main,$a);
                    preg_match_all('/(?:\+?255|0)[\s().-]*[67](?:[\s().-]*\d){8}/',$private,$b);
                    foreach($a[0] as $one) foreach($b[0] as $two) if(substr(preg_replace('/\D/','',$one),-9)===substr(preg_replace('/\D/','',$two),-9))return $single?'':[];
                }
            }
        }
        return $value;
    }
    public static function public_content($content) {
        if (!is_admin() && get_post_type()==='mos_institution') return '<p>'.esc_html(get_post_meta(get_the_ID(),'_mos_about',true)).'</p>';
        return $content;
    }
    public static function public_excerpt($text,$post) {
        return !is_admin() && $post && $post->post_type==='mos_institution' ? wp_strip_all_tags(get_post_meta($post->ID,'_mos_about',true)) : $text;
    }
    public static function menu() {add_submenu_page('memberos','Safe member bulk edit','Safe bulk edit',self::CAP,self::PAGE,[__CLASS__,'page']);}
    public static function list_action($actions){if(current_user_can(self::CAP))$actions['tamfi_safe_bulk']='Safe bulk edit (preview first)';return $actions;}
    public static function list_handle($url,$action,$ids){if($action!=='tamfi_safe_bulk')return $url;try{self::authorise();$ids=self::ids($ids);}catch(Throwable $e){set_transient('tamfi_bulk_error_'.get_current_user_id(),$e->getMessage(),60);return admin_url('admin.php?page='.self::PAGE);}set_transient('tamfi_bulk_selection_'.get_current_user_id(),$ids,600);return admin_url('admin.php?page='.self::PAGE.'&selected=1');}
    public static function authorise(){if(!current_user_can(self::CAP))throw new RuntimeException('You do not have permission to bulk edit member records.');}
    public static function fields(){return [
        '_mos_status'=>['label'=>'Membership status','values'=>MOS_Helpers::statuses()],
        '_mos_hq_region'=>['label'=>'HQ region','values'=>array_combine(MOS_Helpers::regions(),MOS_Helpers::regions())],
        '_mos_public_listing'=>['label'=>'Public directory listing','values'=>['0'=>'Hidden','1'=>'Listed (published records only)']],
        '_mos_contacts_authorized'=>['label'=>'Legacy public contact block','values'=>['0'=>'Hide; retain private contact records']]
    ];}
    public static function ids($raw){
        if(!is_array($raw)||!$raw||count($raw)>self::LIMIT)throw new RuntimeException('Select between 1 and 100 member records.');
        $ids=[];foreach($raw as $v){if(!is_scalar($v)||!ctype_digit((string)$v)||(int)$v<1)throw new RuntimeException('Invalid member selection.');$ids[]=(int)$v;}
        $ids=array_values(array_unique($ids));sort($ids);return $ids;
    }
    public static function changes($raw){
        if(!is_array($raw))throw new RuntimeException('Invalid changes.');$out=[];$fields=self::fields();
        foreach($raw as $key=>$val){
            if(!isset($fields[$key])||!is_scalar($val))throw new RuntimeException('A protected or invalid field was requested.');
            $val=(string)$val;if($val==='__keep__')continue;
            if(!array_key_exists($val,$fields[$key]['values']))throw new RuntimeException('Choose an available value for '.$fields[$key]['label'].'.');$out[$key]=$val;
        }
        if(!$out)throw new RuntimeException('Choose at least one change; other fields remain unchanged.');return $out;
    }
    public static function snapshot($id,$keys){
        $p=get_post($id);
        if(!$p||$p->post_type!=='mos_institution'||in_array($p->post_status,['trash','auto-draft'],true)||!current_user_can('edit_post',$id))throw new RuntimeException('A selected record is unavailable or not editable. Refresh your selection.');
        $row=['id'=>$id,'title'=>$p->post_title,'post_status'=>$p->post_status,'values'=>[]];
        foreach($keys as $key){$values=get_post_meta($id,$key,false);if(count($values)>1)throw new RuntimeException('A selected record has duplicate field entries. Ask AppsValle to review it before bulk editing.');$row['values'][$key]=$values;}
        return $row;
    }
    public static function preview($raw_ids,$raw_changes){
        self::authorise();$ids=self::ids($raw_ids);$changes=self::changes($raw_changes);$rows=[];$changed=false;
        foreach($ids as $id){$row=self::snapshot($id,array_keys($changes));
            if(($changes['_mos_public_listing']??'')==='1'&&$row['post_status']!=='publish')throw new RuntimeException('Only already-published records can be listed. Drafts must be reviewed individually.');
            foreach($changes as $key=>$new)if(($row['values'][$key][0]??null)!==$new)$changed=true;$rows[]=$row;
        }
        if(!$changed)throw new RuntimeException('No changes needed: the selected records already have those values.');
        $token=bin2hex(random_bytes(16));$preview=['owner'=>get_current_user_id(),'created'=>time(),'changes'=>$changes,'rows'=>$rows];
        if(!set_transient('tamfi_bulk_preview_'.$token,$preview,600))throw new RuntimeException('Could not save the preview. No records were changed.');
        return ['token'=>$token,'preview'=>$preview];
    }
    private static function transaction_tables(){
        global $wpdb;$tables=[$wpdb->posts,$wpdb->postmeta,$wpdb->options,$wpdb->prefix.'mos_audit_log'];
        foreach($tables as $table){$engine=$wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$table));if(strtolower((string)$engine)!=='innodb')throw new RuntimeException('Safe bulk editing needs transactional tables. No changes made; ask AppsValle.');}
    }
    private static function lock_rows($rows){
        global $wpdb;$ids=array_column($rows,'id');$in=implode(',',array_map('intval',$ids));
        if($wpdb->get_results("SELECT ID FROM {$wpdb->posts} WHERE ID IN ($in) ORDER BY ID FOR UPDATE")===null||$wpdb->last_error)throw new RuntimeException('Could not lock the selected records.');
        $wpdb->get_results("SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id IN ($in) ORDER BY post_id,meta_id FOR UPDATE");if($wpdb->last_error)throw new RuntimeException('Could not lock the selected fields.');
        foreach($ids as $id)clean_post_cache($id);
    }
    public static function apply($token){
        self::authorise();if(!preg_match('/^[a-f0-9]{32}$/',(string)$token))throw new RuntimeException('Invalid preview.');
        $data=get_transient('tamfi_bulk_preview_'.$token);
        if(!$data||$data['owner']!==get_current_user_id()||$data['created']<time()-600)throw new RuntimeException('This preview expired or belongs to another user. Preview again.');
        // Revalidate the exact server-side preview; never accept changed field values from the confirmation form.
        self::changes($data['changes']);self::ids(array_column($data['rows'],'id'));self::transaction_tables();
        global $wpdb;$lock='tamfi_bulk_lock_'.$token;if(!add_option($lock,time(),'','no'))throw new RuntimeException('This preview has already been submitted. Do not resubmit it.');
        $history='tamfi_bulk_history_'.$token;$started=false;
        try {
            if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('Could not start a safe update.');$started=true;self::lock_rows($data['rows']);
            foreach($data['rows'] as $row)if(self::snapshot($row['id'],array_keys($data['changes']))!==$row)throw new RuntimeException('A selected record changed after the preview. Nothing was applied. Refresh and preview again.');
            $saved=$data;$saved['applied_at']=time();$saved['after']=[];$saved['state']='applied';
            foreach($data['rows'] as $row){foreach($data['changes'] as $key=>$new){if(($row['values'][$key][0]??null)===$new)continue;
                    if(update_post_meta($row['id'],$key,$new)===false)throw new RuntimeException('A field could not be saved. Nothing was applied.');
                }$saved['after'][]=self::snapshot($row['id'],array_keys($data['changes']));}
            if($wpdb->insert($wpdb->options,['option_name'=>$history,'option_value'=>maybe_serialize($saved),'autoload'=>'no'],['%s','%s','%s'])!==1)throw new RuntimeException('The private before/after record could not be saved. Nothing was applied.');
            if(class_exists('MOS_Audit')){MOS_Audit::log('member_bulk_applied',null,['batch'=>$token,'count'=>count($data['rows']),'fields'=>array_keys($data['changes'])]);if($wpdb->last_error)throw new RuntimeException('Audit logging failed. Nothing was applied.');}
            if($wpdb->query('COMMIT')===false)throw new RuntimeException('The transaction could not commit.');$started=false;
            delete_transient('tamfi_bulk_preview_'.$token);wp_cache_delete('notoptions','options');foreach($data['rows'] as $row)clean_post_cache($row['id']);return $saved;
        } catch(Throwable $e) {if($started)$wpdb->query('ROLLBACK');foreach($data['rows'] as $row)clean_post_cache($row['id']);wp_cache_delete($history,'options');wp_cache_delete('notoptions','options');delete_option($lock);throw $e;}
    }
    public static function undo($token){
        self::authorise();if(!preg_match('/^[a-f0-9]{32}$/',(string)$token))throw new RuntimeException('Invalid batch.');
        global $wpdb;self::transaction_tables();$name='tamfi_bulk_history_'.$token;$started=false;
        try {
            if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('Could not start a safe undo.');$started=true;
            $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s FOR UPDATE",$name));$data=maybe_unserialize($raw);
            if(!is_array($data)||($data['state']??'')!=='applied'||($data['owner']!==get_current_user_id()&&!current_user_can('manage_options')))throw new RuntimeException('This batch cannot be undone by this account.');
            self::changes($data['changes']);self::lock_rows($data['rows']);
            foreach($data['after'] as $row)if(self::snapshot($row['id'],array_keys($data['changes']))!==$row)throw new RuntimeException('A record changed since this batch. Undo stopped to protect newer work; ask AppsValle.');
            foreach($data['rows'] as $row)foreach($row['values'] as $key=>$old){
                if($old){$current=get_post_meta($row['id'],$key,true);if($current!==$old[0]&&update_post_meta($row['id'],$key,$old[0])===false)throw new RuntimeException('Could not restore a field.');}
                else {delete_post_meta($row['id'],$key);if(metadata_exists('post',$row['id'],$key))throw new RuntimeException('Could not restore an empty field.');}
            }
            $data['state']='undone';$data['undone_at']=time();$data['undone_by']=get_current_user_id();
            if($wpdb->update($wpdb->options,['option_value'=>maybe_serialize($data)],['option_name'=>$name],['%s'],['%s'])!==1)throw new RuntimeException('Could not record the undo.');
            if(class_exists('MOS_Audit')){MOS_Audit::log('member_bulk_undone',null,['batch'=>$token]);if($wpdb->last_error)throw new RuntimeException('Could not log the undo.');}
            if($wpdb->query('COMMIT')===false)throw new RuntimeException('Undo could not commit.');$started=false;wp_cache_delete($name,'options');foreach($data['rows'] as $row)clean_post_cache($row['id']);return count($data['rows']);
        }catch(Throwable $e){if($started)$wpdb->query('ROLLBACK');if(isset($data['rows']))foreach($data['rows'] as $row)clean_post_cache($row['id']);wp_cache_delete($name,'options');throw $e;}
    }
    private static function display_value($key,$values){$v=$values[0]??null;return $v===null?'Not set':(self::fields()[$key]['values'][$v]??$v);}
    public static function page(){
        if(!current_user_can(self::CAP))wp_die('You do not have permission to bulk edit members.','Access denied',['response'=>403]);
        if(!class_exists('MOS_Helpers')){echo '<div class="wrap"><h1>MemberOS is required</h1></div>';return;}
        $notice='';$error=(string)get_transient('tamfi_bulk_error_'.get_current_user_id());delete_transient('tamfi_bulk_error_'.get_current_user_id());$preview=null;
        try{self::authorise();if($_SERVER['REQUEST_METHOD']==='POST'){
            check_admin_referer('tamfi_member_bulk');$action=sanitize_key($_POST['bulk_step']??'');
            if($action==='preview')$preview=self::preview(wp_unslash($_POST['member_ids']??[]),wp_unslash($_POST['changes']??[]));
            elseif($action==='apply'){if(empty($_POST['confirm']))throw new RuntimeException('Tick the confirmation after reviewing the preview.');$saved=self::apply(sanitize_text_field(wp_unslash($_POST['token']??'')));$notice='Changes applied to '.count($saved['rows']).' selected records. Private contacts, accounts, finances, articles and dates were not edited.';}
            elseif($action==='undo'){if(empty($_POST['confirm_undo']))throw new RuntimeException('Tick the undo confirmation.');$n=self::undo(sanitize_text_field(wp_unslash($_POST['token']??'')));$notice='Batch undone for '.$n.' records.';}
            else throw new RuntimeException('Invalid action.');
        }}catch(Throwable $e){$error=$e->getMessage();}
        echo '<div class="wrap"><h1>Safe member bulk edit</h1><p>Preview first. Change only selected members, up to 100 at a time. No record deletion or automatic email.</p><p>Leader names, phones and emails remain private. This tool does not edit contacts, accounts, fees, balances, source IDs, article text or dates.</p>';
        if($notice)echo '<div class="notice notice-success"><p>'.esc_html($notice).'</p></div>';if($error)echo '<div class="notice notice-error"><p>'.esc_html($error).'</p></div>';
        if($preview){$data=$preview['preview'];echo '<h2>Review changes before applying</h2><p>Nothing has changed yet. Preview expires after 10 minutes. A record edited by someone else will stop the entire batch.</p><div style="overflow-x:auto"><table class="widefat striped"><thead><tr><th>Institution</th><th>Field</th><th>Current value</th><th>Proposed value</th></tr></thead><tbody>';
            foreach($data['rows'] as $row)foreach($data['changes'] as $key=>$new)echo '<tr><td>'.esc_html($row['title']).'</td><td>'.esc_html(self::fields()[$key]['label']).'</td><td>'.esc_html(self::display_value($key,$row['values'][$key])).'</td><td>'.esc_html(self::display_value($key,[$new])).'</td></tr>';
            echo '</tbody></table></div><form method="post">';wp_nonce_field('tamfi_member_bulk');echo '<input type="hidden" name="bulk_step" value="apply"><input type="hidden" name="token" value="'.esc_attr($preview['token']).'"><p><label><input type="checkbox" name="confirm" value="1" required> I have reviewed and approve these exact status and visibility changes for the selected members.</label></p>';submit_button('Apply reviewed changes');echo '</form><p><a href="'.esc_url(admin_url('admin.php?page='.self::PAGE)).'">Cancel and return</a></p>';
        }else self::selection();
        self::history();echo '</div>';
    }
    private static function selection(){
        $search=sanitize_text_field(wp_unslash($_GET['s']??''));$page=max(1,absint($_GET['paged']??1));$selected=[];
        if(!empty($_GET['selected'])){$selected=(array)get_transient('tamfi_bulk_selection_'.get_current_user_id());}
        $args=['post_type'=>'mos_institution','post_status'=>['publish','draft','pending','private','future'],'posts_per_page'=>25,'paged'=>$page,'orderby'=>'title','order'=>'ASC','s'=>$search];
        if($selected){$args['post__in']=array_map('absint',array_slice($selected,0,self::LIMIT));$args['posts_per_page']=self::LIMIT;$args['paged']=1;}
        $q=new WP_Query($args);
        echo '<form method="get"><input type="hidden" name="page" value="'.esc_attr(self::PAGE).'"><label for="tamfi-search">Find members</label> <input id="tamfi-search" name="s" value="'.esc_attr($search).'"> ';submit_button('Search','secondary','',false);echo '</form><p>'.esc_html((string)$q->found_posts).' matching records. Selection applies only to the checked rows below.</p><form method="post">';wp_nonce_field('tamfi_member_bulk');echo '<input type="hidden" name="bulk_step" value="preview"><div style="overflow-x:auto"><table class="widefat striped"><thead><tr><th>Select</th><th>Institution</th><th>Membership status</th><th>HQ region</th><th>Directory</th></tr></thead><tbody>';
        foreach($q->posts as $p){if(!current_user_can('edit_post',$p->ID))continue;echo '<tr><td><input type="checkbox" name="member_ids[]" value="'.(int)$p->ID.'" aria-label="Select '.esc_attr($p->post_title).'"'.($selected?' checked':'').'></td><td>'.esc_html($p->post_title).'<br><small>'.esc_html($p->post_status).'</small></td><td>'.esc_html(self::display_value('_mos_status',get_post_meta($p->ID,'_mos_status',false))).'</td><td>'.esc_html(get_post_meta($p->ID,'_mos_hq_region',true)).'</td><td>'.esc_html((string)get_post_meta($p->ID,'_mos_public_listing',true)==='1'?'Listed':'Hidden').'</td></tr>';}
        echo '</tbody></table></div><p><button type="button" class="button" onclick="document.querySelectorAll(\'input[name=&quot;member_ids[]&quot;]\').forEach(function(e){e.checked=true;});">Select displayed rows</button> <button type="button" class="button" onclick="document.querySelectorAll(\'input[name=&quot;member_ids[]&quot;]\').forEach(function(e){e.checked=false;});">Clear selection</button></p><h2>Choose changes</h2><p>Leave every other field as No change. Listing does not publish drafts; status changes can affect member access.</p>';
        foreach(self::fields() as $key=>$f){echo '<p><label for="'.esc_attr($key).'"><strong>'.esc_html($f['label']).'</strong></label><br><select id="'.esc_attr($key).'" name="changes['.esc_attr($key).']"><option value="__keep__">No change</option>';foreach($f['values'] as $v=>$label)echo '<option value="'.esc_attr((string)$v).'">'.esc_html($label).'</option>';echo '</select></p>';}
        submit_button('Preview selected changes');echo '</form>';
        if(!$selected&&$q->max_num_pages>1)echo '<p>'.wp_kses_post(paginate_links(['base'=>add_query_arg(['page'=>self::PAGE,'s'=>$search,'paged'=>'%#%'],admin_url('admin.php')),'current'=>$page,'total'=>$q->max_num_pages])).'</p>';
    }
    private static function history(){
        global $wpdb;$names=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 20",$wpdb->esc_like('tamfi_bulk_history_').'%'));
        echo '<h2>Recent batches and safe undo</h2><p>Undo restores this batch only if none of its edited fields has changed since. Older work is never overwritten.</p>';
        if(!$names){echo '<p>No bulk changes have been applied.</p>';return;}
        foreach($names as $name){$b=get_option($name);if(!is_array($b)||($b['owner']!==get_current_user_id()&&!current_user_can('manage_options')))continue;$token=substr($name,strlen('tamfi_bulk_history_'));echo '<details><summary>'.esc_html(wp_date('j M Y, H:i',$b['applied_at']).' — '.count($b['rows']).' records — '.$b['state']).'</summary><ul>';foreach($b['rows'] as $row)echo '<li>'.esc_html($row['title']).'</li>';echo '</ul>';
            if($b['state']==='applied'){echo '<form method="post">';wp_nonce_field('tamfi_member_bulk');echo '<input type="hidden" name="bulk_step" value="undo"><input type="hidden" name="token" value="'.esc_attr($token).'"><p><label><input type="checkbox" name="confirm_undo" value="1" required> Undo this batch after checking the listed institutions.</label></p>';submit_button('Undo this batch','secondary');echo '</form>';}echo '</details>';
        }
    }
}
TAMFI_Member_Care::boot();
