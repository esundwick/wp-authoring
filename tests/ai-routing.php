<?php
require dirname(__DIR__).'/wp-load.php';
require __DIR__.'/provider-fixture.php';
function routing_check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "PASS $label\n";}
$names=['title_generation','excerpt_generation','slug_generation','meta_description','content_translation','content_resizing','summarization','content_classification','comment_analysis','editorial_notes','editorial_updates','type_ahead','revision_change_summary','block_container_label_generation','suggest_reply','image_prompt_generation','alt_text_generation'];
foreach($names as $name){
 $builder=wp_ai_client_prompt('Synthetic text')->using_system_instruction('Preserve this instruction.');
 $builder=apply_filters('wpai_'.$name.'_prompt_builder',$builder);
 routing_check($builder->is_supported_for_text_generation(),$name.' uses compatible text model');
 $result=$builder->generate_text_result();
 routing_check(!is_wp_error($result)&&$GLOBALS['editorial_test_payload']['model']==='openrouter/free',$name.' reaches free router');
 routing_check(!isset($GLOBALS['editorial_test_payload']['response_format']),$name.' preserves plain text output');
 routing_check(str_contains(wp_json_encode($GLOBALS['editorial_test_payload']['messages']),'Preserve this instruction.'),$name.' preserves system instruction');
}
$schema=['type'=>'object','properties'=>['title'=>['type'=>'string']],'required'=>['title'],'additionalProperties'=>false];
$builder=apply_filters('wpai_title_generation_prompt_builder',wp_ai_client_prompt('Title')->as_json_response($schema));
$result=$builder->generate_text_result();
routing_check(!is_wp_error($result)&&$GLOBALS['editorial_test_payload']['response_format']['json_schema']['schema']===$schema,'caller schema preserved');
$builder=apply_filters('wpai_title_generation_prompt_builder',wp_ai_client_prompt('Return JSON')->as_json_response());
$result=$builder->generate_text_result();
routing_check(!is_wp_error($result)&&$GLOBALS['editorial_test_payload']['response_format']['type']==='json_object','schema-free JSON supported');
$image='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jL1sAAAAASUVORK5CYII=';
$builder=apply_filters('wpai_alt_text_generation_prompt_builder',wp_ai_client_prompt('Describe image')->with_file($image));
routing_check($builder->is_supported_for_text_generation(),'vision input supported');
$result=$builder->generate_text_result();
routing_check(!is_wp_error($result)&&str_contains(wp_json_encode($GLOBALS['editorial_test_payload']['messages']),'image_url'),'image reaches free vision router');
$original=wp_ai_client_prompt('Generate an image');
routing_check(apply_filters('wpai_image_generation_prompt_builder',$original)===$original,'image output routing untouched');
routing_check(apply_filters('wpai_unknown_future_prompt_builder',$original)===$original,'unknown future tools are not silently rerouted');
// Exercise the installed tools' actual builders, including tools not enabled in UI.
$classes=[
 'Title_Generation\\Title_Generation'=>['title-generation',[]],
 'Excerpt_Generation\\Excerpt_Generation'=>['excerpt-generation',[]],
 'Slug_Generation\\Slug_Generation'=>['slug-generation',[3]],
 'Meta_Description\\Meta_Description'=>['meta-description',[]],
 'Content_Translation\\Content_Translation'=>['content-translation',['es']],
 'Content_Resizing\\Content_Resizing'=>['content-resizing',[]],
 'Summarization\\Summarization'=>['summarization',['short']],
 'Content_Classification\\Content_Classification'=>['content-classification',[]],
 'Comment_Moderation\\Comment_Analysis'=>['comment-analysis',[]],
 'Editorial_Notes\\Editorial_Notes'=>['editorial-notes',['core/paragraph']],
 'Editorial_Updates\\Editorial_Updates'=>['editorial-updates',[]],
 'Type_Ahead\\Type_Ahead'=>['type-ahead',[]],
 'Revision_Change_Summary\\Revision_Change_Summary'=>['revision-change-summary',[false]],
 'Block_Container_Label_Generation\\Block_Container_Label_Generation'=>['block-container-label-generation',[]],
 'Suggest_Reply\\Suggest_Reply'=>['suggest-reply',[]],
 'Image\\Generate_Image_Prompt'=>['image-prompt-generation',[]],
 'Image\\Alt_Text_Generation'=>['alt-text-generation',[$image]],
];
foreach($classes as $suffix=>[$slug,$extra]){
 $class='WordPress\\AI\\Abilities\\'.$suffix;
 $ability=new $class('ai/'.$slug,['label'=>'Test','description'=>'Test ability']);
 $method=new ReflectionMethod($ability,'get_prompt_builder');
 $builder=$method->invoke($ability,'Synthetic sample content.',...$extra);
 routing_check(!is_wp_error($builder),$slug.' actual builder supports free model');
 $result=$builder->generate_text_result();
 routing_check(!is_wp_error($result)&&$GLOBALS['editorial_test_payload']['model']==='openrouter/free',$slug.' actual builder routes free');
}
$GLOBALS['editorial_test_mode']='incomplete';
$builder=apply_filters('wpai_content_translation_prompt_builder',wp_ai_client_prompt('Translate this synthetic article.'));
routing_check(is_wp_error($builder->generate_text()),'truncated plain-text generations are errors, not replacement article text');
