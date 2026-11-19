<?php
require dirname(__DIR__) . '/wp-load.php';
function check($ok,$label){ if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);} echo "PASS: $label\n"; }
check(function_exists('editorial_reviewer_validate_findings'),'review plugin is loaded');
$valid=['findings'=>[['category'=>'Links','passage'=>'A claim','explanation'=>'Needs evidence','suggestion'=>'Link the original research.']]];
check(editorial_reviewer_validate_findings($valid)===$valid,'valid findings survive validation');
foreach ([null,[],['findings'=>'bad'],['findings'=>[[]]],['findings'=>array_fill(0,21,$valid['findings'][0])],['findings'=>[array_merge($valid['findings'][0],['passage'=>str_repeat('x',4001)])]]] as $bad) check(is_wp_error(editorial_reviewer_validate_findings($bad)),'invalid findings rejected');
check(editorial_reviewer_validate_findings(['findings'=>[]])===['findings'=>[]],'empty review is valid');
$admin=get_user_by('login','editorial-admin'); wp_set_current_user($admin->ID);
$id=wp_insert_post(['post_title'=>'Test draft','post_content'=>'Original content','post_status'=>'draft','post_author'=>$admin->ID]);
function request_review($id,$content='Draft') { $r=new WP_REST_Request('POST','/editorial-reviewer/v1/review'); $r->set_header('X-WP-Nonce',wp_create_nonce('wp_rest')); $r->set_body_params(['post_id'=>$id,'title'=>'Title','content'=>$content]);return rest_do_request($r); }
check(request_review($id,str_repeat('a',102401))->get_status()===400,'oversized draft rejected');
$old=get_option('editorial_reviewer_guidance');update_option('editorial_reviewer_guidance',str_repeat('x',20481));check(request_review($id)->get_status()===400,'oversized guidance rejected');if($old===false)delete_option('editorial_reviewer_guidance');else update_option('editorial_reviewer_guidance',$old);
wp_set_current_user(0); check(request_review($id)->get_status()===403,'anonymous denied');
$uid=wp_insert_user(['user_login'=>'review-test-'.uniqid(),'user_pass'=>wp_generate_password(),'role'=>'contributor']);wp_set_current_user($uid); check(request_review($id)->get_status()===403,'other author draft denied');
wp_set_current_user($admin->ID);$attachment=wp_insert_post(['post_type'=>'attachment','post_title'=>'unsupported']);check(request_review($attachment)->get_status()===400,'unsupported post type rejected');
check(get_post($id)->post_content==='Original content' && get_post_status($id)==='draft','review never mutates draft');
wp_delete_post($id,true);wp_delete_post($attachment,true);require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($uid);
echo "All review tests passed.\n";
