<?php
/**
 * Release-picking and safety rules of inc/proto-updater.php, without WordPress.
 * Run: php tests/php/updater-test.php
 */

define('ABSPATH', __DIR__);
$GLOBALS['child'] = true;
$GLOBALS['dir']   = '';
function add_filter() {}
function add_action() {}
function apply_filters($hook, $value) { return $value; }
function get_template_directory() { return $GLOBALS['dir']; }
function is_child_theme() { return $GLOBALS['child']; }
function get_file_data($file, $headers) {
    preg_match('/^Proto Fork:\s*(.+)$/m', (string) file_get_contents($file), $m);
    return ['fork' => $m[1] ?? ''];
}
require dirname(__DIR__, 2) . '/inc/proto-updater.php';

$failed = 0;
function same($expected, $actual, string $name): void {
    global $failed;
    $ok = $expected === $actual;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . ($ok ? '' : ' - got ' . var_export($actual, true)) . "\n";
}
function release(string $ver, array $asset = [], array $extra = []): array {
    return $extra + ['tag_name' => "v$ver", 'html_url' => '', 'body' => '', 'assets' => [$asset + [
        'browser_download_url' => 'https://github.com/' . PROTO_UPDATER_REPO . "/releases/download/v$ver/proto-theme-$ver.zip",
        'digest'               => 'sha256:' . str_repeat('a', 64),
    ]]];
}
$pick = fn(array $r) => proto_updater_pick_release($r)['version'] ?? null;
$url  = fn(string $u) => ['browser_download_url' => $u];

same('1.10.0', $pick([release('1.9.0'), release('1.10.0'), release('1.2.0')]), 'highest version wins, not list order');
same('1.0.0', $pick([release('2.0.0', [], ['draft' => true]), release('3.0.0', [], ['prerelease' => true]), release('1.0.0')]), 'drafts and prereleases are skipped');
same(null, $pick([release('2.0.0', ['digest' => null])]), 'a release without a digest is skipped');
same(null, $pick([release('2.0.0', [], ['tag_name' => 'v1.0.0'])]), 'tag and file version must match');
same(null, $pick([release('2.0.0', $url('https://github.com/evil/proto-blocks-theme/releases/download/v2.0.0/proto-theme-2.0.0.zip'))]), 'other repositories are refused');
same(null, $pick([release('2.0.0', $url('http://github.com/' . PROTO_UPDATER_REPO . '/releases/download/v2.0.0/proto-theme-2.0.0.zip'))]), 'plain http is refused');
same(null, $pick([release('2.0.0', $url('https://github.com/' . PROTO_UPDATER_REPO . '/releases/download/child-theme/proto-theme-child.zip'))]), 'the child zip is never picked');
same(null, $pick(['junk', null]), 'junk payloads are tolerated');

$root = sys_get_temp_dir() . '/proto-updater-' . bin2hex(random_bytes(4));
$theme = function (string $name, string $css = '') use ($root) {
    @mkdir("$root/$name", 0777, true);
    file_put_contents("$root/$name/style.css", $css);
    $GLOBALS['dir'] = "$root/$name";
};
$theme('proto-theme');
same('ok', proto_updater_state(), 'parent with a child theme updates');
$GLOBALS['child'] = false;
same('no-child', proto_updater_state(), 'parent used directly does not update');
$GLOBALS['child'] = true;
mkdir("$root/proto-theme/.git");
same('git', proto_updater_state(), 'git checkout does not update');
$theme('acme');
same('fork', proto_updater_state(), 'renamed copy does not update');
rmdir("$root/proto-theme/.git");
$theme('proto-theme', "Proto Fork: proto-blocks-theme@1.6.2\n");
same('fork', proto_updater_state(), 'copy with the fork marker does not update');

foreach (['proto-theme', 'acme'] as $d) { unlink("$root/$d/style.css"); rmdir("$root/$d"); }
rmdir($root);
exit($failed ? 1 : 0);
