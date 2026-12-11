<?php
// Test-only HTTP substitute. Never load this file on a real site.
if (!defined('ABSPATH')) exit;
function editorial_test_provider_setup(){
 \WordPress\AiClient\AiClient::defaultRegistry()->setProviderRequestAuthentication('openrouter',new \WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication('test-only-not-a-real-key'));
}
if(did_action('init'))editorial_test_provider_setup();else add_action('init','editorial_test_provider_setup',100);
add_filter('pre_option_openrouter_playground_routing',static function(){
 return $GLOBALS['editorial_test_routing']??[];
});
add_filter('pre_http_request',function($pre,$args,$url){
 if($url!=='https://openrouter.ai/api/v1/chat/completions')return new WP_Error('test_network_blocked','No network allowed during fixture tests.');
 {
  $GLOBALS['editorial_test_url']=$url;
  $GLOBALS['editorial_test_auth_ok']=($args['headers']['Authorization']??'')==='Bearer test-only-not-a-real-key';
  $GLOBALS['editorial_test_payload']=json_decode($args['body'],true);
  $GLOBALS['editorial_test_calls']=($GLOBALS['editorial_test_calls']??0)+1;
  if(($GLOBALS['editorial_test_mode']??'')==='rate_limit')return ['headers'=>['content-type'=>'application/json'],'body'=>'{"error":{"code":429,"message":"Rate limited"}}','response'=>['code'=>429,'message'=>'Too Many Requests'],'cookies'=>[]];
  if(($GLOBALS['editorial_test_mode']??'')==='timeout')return new WP_Error('http_request_failed','cURL error 28: Operation timed out after 25000 milliseconds');
  if(($GLOBALS['editorial_test_mode']??'')==='error')return new WP_Error('test_provider_error','Fixture failure');
  $findings=['findings'=>[['category'=>'Links (test fixture)','passage'=>'Community gardens significantly improve well-being','explanation'=>'This claim would benefit from supporting research.','suggestion'=>'Link to an original study supporting the specific claim.'],['category'=>'Newsletter (test fixture)','passage'=>'Get more stories like this.','explanation'=>'The callout appears before the practical advice.','suggestion'=>'Consider moving it after the soil section, once readers have received useful advice.']]];
  $text=match($GLOBALS['editorial_test_mode']??''){ 'invalid'=>'not JSON','object'=>'{"findings":{}}','incomplete'=>'{"findings":[]}','empty'=>'{"findings":[]}', default=>wp_json_encode($findings) };
  $body=['id'=>'gen_test','object'=>'chat.completion','created'=>0,'model'=>'test/free-model:free','choices'=>[['index'=>0,'message'=>['role'=>'assistant','content'=>$text],'finish_reason'=>($GLOBALS['editorial_test_mode']??'')==='incomplete'?'length':'stop']],'usage'=>['prompt_tokens'=>20,'completion_tokens'=>20,'total_tokens'=>40]];
 }
 return ['headers'=>['content-type'=>'application/json'],'body'=>wp_json_encode($body),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];
},10,3);
