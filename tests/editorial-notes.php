<?php
require dirname(__DIR__).'/wp-load.php';
require __DIR__.'/provider-fixture.php';
$ability=wp_get_ability('ai/editorial-notes');
$method=new ReflectionMethod($ability,'get_prompt_builder');
$builder=$method->invoke($ability,'Synthetic paragraph for editorial review.','core/paragraph');
if(is_wp_error($builder)){fwrite(STDERR,"FAIL Editorial Notes rejects connected free provider\n");exit(1);}
$result=$builder->generate_text_result();
if(is_wp_error($result)||($GLOBALS['editorial_test_payload']['model']??'')!=='openrouter/free'){fwrite(STDERR,"FAIL Editorial Notes did not use free router\n");exit(1);}
if(($GLOBALS['editorial_test_payload']['response_format']['json_schema']['schema']['properties']??[])===[])exit(1);
echo "PASS actual Editorial Notes builder supports structured output and uses free router.\n";
