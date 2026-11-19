<?php
require dirname(__DIR__).'/wp-load.php';
require __DIR__.'/provider-fixture.php';
function verify($ok,$message){if(!$ok){fwrite(STDERR,"FAIL $message\n");exit(1);}echo "PASS $message\n";}
wp_set_current_user(get_user_by('login','editorial-admin')->ID);
$id=get_option('editorial_playground_sample');$before=get_post($id);
foreach(['normal'=>200,'invalid'=>502,'empty'=>200,'error'=>502,'incomplete'=>502,'object'=>502,'rate_limit'=>429,'timeout'=>504] as $mode=>$status){
 $GLOBALS['editorial_test_mode']=$mode;
 $r=new WP_REST_Request('POST','/editorial-reviewer/v1/review');$r->set_header('X-WP-Nonce',wp_create_nonce('wp_rest'));$r->set_body_params(['post_id'=>$id,'title'=>'Unsaved title','content'=>'<!-- wp:paragraph --><p>UNSAVED CONTENT MARKER</p><!-- /wp:paragraph -->']);
 $result=rest_do_request($r);verify($result->get_status()===$status,"$mode response status ".$result->get_status());
 if($mode==='normal'){verify($GLOBALS['editorial_test_url']==='https://openrouter.ai/api/v1/chat/completions','OpenRouter endpoint');verify($GLOBALS['editorial_test_auth_ok'],'registry authentication bound');
 $payload=$GLOBALS['editorial_test_payload'];verify($payload['model']==='openrouter/free'&&!isset($payload['models']),'only free router, no fallback list');verify($payload['provider']['require_parameters']===true,'require compatible provider');verify($payload['response_format']['type']==='json_schema'&&$payload['response_format']['json_schema']['strict']===true&&$payload['response_format']['json_schema']['name']==='editorial_review'&&$payload['response_format']['json_schema']['schema']['required']===['findings'],'strict schema wrapper');verify(count($result->get_data()['findings'])===2,'AI SDK response becomes findings');verify(str_contains(wp_json_encode($GLOBALS['editorial_test_payload']),'UNSAVED CONTENT MARKER'),'unsaved snapshot reaches provider');}
 if($mode==='timeout')verify(str_contains($result->get_data()['message'],'timed out')&&!str_contains($result->get_data()['message'],'Connectors'),'timeout gives specific guidance without suggesting a bad key');
 if($mode==='rate_limit')verify(str_contains($result->get_data()['message'],'rate limit'),'rate limit is identified separately');
 if($mode==='empty')verify($result->get_data()['findings']===[],'empty review remains success');
}
verify($GLOBALS['editorial_test_calls']===8,'no automatic retries');
verify(get_post($id)->post_content===$before->post_content && get_post_status($id)==='draft','provider reviews do not mutate draft');
echo "Controlled provider tests passed; no live AI requests made.\n";
