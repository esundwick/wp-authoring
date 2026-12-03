# Internal Guides

Activate **Internal Guides** under Plugins. Open **Internal Guides** in the WordPress menu to browse and search the guide library.

Administrators can choose **Add Guide**, write a title and content using the standard block editor, and click **Save**. The guide is immediately available in the library. **Manage Guides** provides editing and Trash/Restore. Guides have no featured image, comments, categories, scheduling controls or draft publishing workflow.

Use **Users → Edit User → Role → Editor** to assign the existing WordPress Editor role. Editors retain their built-in WordPress permissions, including creating, publishing and editing Posts, and gain read-only access to Internal Guides. Other built-in Editor permissions are retained. Administrators manage guides. Author, Contributor and Subscriber do not gain guide access. No existing users are reassigned and no permanent user accounts are created by the plugin.

Guides are read inside WordPress administration. There is no public guide page or archive; guides are excluded from public search, feeds and sitemaps. The guide REST collection and individual items require the guide read capability, while mutations use separate guide editing capabilities. Existing Post permissions do not grant guide editing rights.

WordPress auto-drafts and autosaves remain as recovery records. Opening the editor and autosaving do not make a guide available. Explicit saves normalize the guide to `publish`, WordPress's saved/available status; that status does not make this nonpublic post type publicly readable. The editor hides publishing controls and uses a transient unsaved status edit to reuse WordPress's native Save button, without changing the user's publishing preferences for ordinary Posts.

Media inserted into guides follows the site's existing upload permissions and URL access rules. This plugin restricts the guide content, not direct access to media files.

Local verification (with this plugin active):

```sh
php -d error_reporting=22527 tests/internal-guides.php
php -d error_reporting=22527 tests/internal-guides-autosave.php
node tests/internal-guides-editor.cjs
# Requires the local server at 127.0.0.1:8080:
python3 tests/internal-guides-http.py
```

Integration tests create and remove temporary fixtures. The HTTP test verifies anonymous public pages and API surfaces. No AI requests are used.
