<?php
require dirname(__DIR__).'/wp-load.php';
require __DIR__.'/provider-fixture.php';
require_once WP_PLUGIN_DIR.'/editorial-reviewer/includes/openrouter-model.php';
function budget_check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "PASS $label\n";}
$model=editorial_reviewer_create_model();
$options=new \WordPress\AiClient\Providers\Http\DTO\RequestOptions();
$options->setTimeout(45);$options->setConnectTimeout(10);$model->setRequestOptions($options);
$method=new ReflectionMethod($model,'createRequest');
function budget_request($method,$model){return $method->invoke($model,\WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum::POST(),'chat/completions',[],[]);}
ini_set('max_execution_time','30');
$_SERVER['REQUEST_TIME_FLOAT']=microtime(true)-3;
$request=budget_request($method,$model);
budget_check($request->getOptions()->getTimeout()<=22 && $request->getOptions()->getTimeout()>20,'HTTP timeout leaves five seconds inside remaining PHP budget');
budget_check($options->getTimeout()===45.0,'caller request options remain unchanged');
$_SERVER['REQUEST_TIME_FLOAT']=microtime(true)-20;
$request=budget_request($method,$model);
budget_check($request->getOptions()->getConnectTimeout()<5,'connect timeout fits reduced total budget');
$_SERVER['REQUEST_TIME_FLOAT']=microtime(true)-26;
$rejected=false;try{budget_request($method,$model);}catch(RuntimeException $e){$rejected=true;}
budget_check($rejected,'exhausted budget fails before issuing HTTP');
ini_set('max_execution_time','0');
$request=budget_request($method,$model);
budget_check($request->getOptions()->getTimeout()===45.0,'unlimited PHP retains configured HTTP timeout');
echo "Request budget tests passed; no live requests.\n";
