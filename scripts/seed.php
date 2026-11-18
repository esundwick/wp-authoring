<?php
if (!defined('WP_CLI')) exit;
if(get_option('editorial_playground_sample'))return;
$content=<<<'HTML'
<!-- wp:paragraph -->
<p>Across our city, neighbors are turning overlooked patches of land into gardens. These spaces offer fresh food, a reason to spend time outside, and a place to meet.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Small spaces, bigger possibilities</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Community gardens significantly improve well-being and reduce household food costs. Even a few raised beds can change a neighborhood.</p>
<!-- /wp:paragraph -->
<!-- wp:group {"style":{"color":{"background":"#eef3ff"},"spacing":{"padding":{"top":"20px","bottom":"20px","left":"20px","right":"20px"}}}} -->
<div class="wp-block-group has-background" style="background-color:#eef3ff;padding-top:20px;padding-right:20px;padding-bottom:20px;padding-left:20px"><!-- wp:paragraph -->
<p><strong>Get more stories like this.</strong> Subscribe to our weekly newsletter for local ideas and inspiration.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:paragraph -->
<p>Getting started takes planning. You need permission to use the land, a dependable water source, and neighbors willing to share the work. The first growing season is often more about learning than harvests.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Start with the soil</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Before planting, test the soil and learn about the site's previous uses. The <a href="https://www.epa.gov/">EPA</a> offers environmental information that can help guide your research.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Talk with your local extension office about suitable crops, soil testing, and safe growing practices. Decide together how plots will be assigned and how the harvest will be shared.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>A good garden begins with a conversation. Invite a few neighbors, walk the space together, and decide on one small thing you can grow this season.</p>
<!-- /wp:paragraph -->
HTML;
$id=wp_insert_post(['post_title'=>'How a community garden takes root','post_content'=>$content,'post_status'=>'draft','post_author'=>get_user_by('login','editorial-admin')->ID]);
if(is_wp_error($id)||!$id)WP_CLI::error('Could not create sample draft.');
update_option('editorial_playground_sample',$id);WP_CLI::success('Created sample draft '.$id);
