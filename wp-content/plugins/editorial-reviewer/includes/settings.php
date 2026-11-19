<?php
if (!defined('ABSPATH')) exit;
function editorial_reviewer_default_guidance(){return "Starter guidance — replace with your team's policy.\nLinks: Look for claims that would benefit from an authoritative source, and useful opportunities to help readers explore related coverage. Consider relevance and descriptive anchor text, not an arbitrary link count. Do not invent URLs.\nNewsletter callouts: Consider whether the reader has received enough value before being asked to subscribe, whether the offer fits the article, and whether placement interrupts the narrative. Suggest specific locations, without claiming measured conversion gains.";}
function editorial_reviewer_sanitize_guidance($value){
 if(!is_string($value)||strlen($value)>20480){add_settings_error('editorial_reviewer_guidance','too_long','Guidance must be plain text of at most 20 KB.');return get_option('editorial_reviewer_guidance',editorial_reviewer_default_guidance());}
 return sanitize_textarea_field($value);
}
add_action('admin_init',function(){register_setting('editorial_reviewer','editorial_reviewer_guidance',['type'=>'string','sanitize_callback'=>'editorial_reviewer_sanitize_guidance','default'=>editorial_reviewer_default_guidance()]);});
add_action('admin_menu',function(){add_options_page('Editorial Review','Editorial Review','manage_options','editorial-reviewer',function(){
 if(!current_user_can('manage_options'))return;
 ?><div class="wrap"><h1>Editorial Review</h1><p>Set the guidance reviewers use. The starter examples are suggestions to refine with your team.</p><form action="options.php" method="post"><?php settings_fields('editorial_reviewer'); ?><label for="editorial-guidance"><h2>Editorial guidance</h2></label><textarea id="editorial-guidance" name="editorial_reviewer_guidance" rows="14" class="large-text"><?php echo esc_textarea(get_option('editorial_reviewer_guidance',editorial_reviewer_default_guidance())); ?></textarea><p>Maximum 20 KB. Guidance and the current draft are sent to your configured provider only when an editor requests a review.</p><?php submit_button(); ?></form><p>This playground uses OpenRouter’s free model router, with no paid fallback. Configure OpenRouter under <a href="<?php echo esc_url(admin_url('options-connectors.php')); ?>">Settings → Connectors</a>.</p></div><?php
});});
