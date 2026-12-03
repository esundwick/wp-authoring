"""Anonymous access checks against the running local playground server."""
from pathlib import Path
import subprocess
from urllib.request import urlopen
from urllib.error import HTTPError
from uuid import uuid4

ROOT = Path(__file__).resolve().parents[1]
WP = ['php', '-d', 'error_reporting=22527', '.local/tools/wp-cli.phar']
def wp(*args):
    return subprocess.check_output(WP + list(args), cwd=ROOT, text=True).strip()

secret = 'guide-access-fixture-' + uuid4().hex
post_id = wp('post', 'create', '--post_type=internal_guide', '--post_status=publish', '--post_title=' + secret, '--post_content=' + secret, '--porcelain')
try:
    for path in [
        '/?p=' + post_id, '/?page_id=' + post_id,
        '/?post_type=internal_guide&p=' + post_id,
        '/?post_type=internal_guide', '/?post_type=internal_guide&feed=rss2',
        '/?s=guide-access-fixture', '/?feed=rss2', '/wp-sitemap.xml',
        '/wp-sitemap-posts-internal_guide-1.xml',
        '/?rest_route=/wp/v2/internal-guides',
        '/?rest_route=/wp/v2/internal-guides/' + post_id,
        '/?rest_route=/wp/v2/search&search=guide-access-fixture',
        '/wp-admin/admin.php?page=internal-guides&guide=' + post_id,
    ]:
        try:
            with urlopen('http://127.0.0.1:8080' + path, timeout=10) as response:
                body = response.read().decode()
        except HTTPError as error:
            body = error.read().decode()
        assert secret not in body, 'Guide content leaked at ' + path
        print('PASS: no anonymous guide content at ' + path)
finally:
    wp('post', 'delete', post_id, '--force')
