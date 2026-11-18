import subprocess
cases={'/.local/backups/original.sqlite':403,'/wp-config.php':403,'/wp-config-local.php':403,'/wp-content/database/.ht.sqlite':403,'/tests/review.php':403,'/wp-includes/js/dist/vendor/react.min.js':200,'/wp-includes/js/dist/vendor/moment.min.js':200,'/wp-content/plugins/editorial-reviewer/assets/editor.js':200}
for path,expected in cases.items():
 code='$_SERVER["REQUEST_URI"]=$argv[1]; ob_start(); require "scripts/dev-router.php"; ob_end_clean(); echo http_response_code() ?: 200;'
 result=subprocess.check_output(['php','-r',code,path],text=True)
 assert result==str(expected),(path,result,expected)
 print('PASS',path,expected)
