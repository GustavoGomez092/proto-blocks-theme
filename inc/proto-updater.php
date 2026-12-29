<?php
/**
 * Theme updates from GitHub releases.
 *
 * Offers stable vX.Y.Z releases of proto-blocks-theme through WordPress's
 * native theme-update flow (Dashboard > Updates, Appearance > Themes, the
 * per-theme auto-update toggle, `wp theme update`). Same approach as the
 * Proto-Blocks plugin's GitHubUpdater: public repo, no token, no library.
 *
 * How it plugs in: style.css declares `Update URI: https://github.com/...`,
 * so core skips wordpress.org for this theme and asks the
 * `update_themes_github.com` filter instead.
 *
 * An update REPLACES the theme folder, so updates are only offered when doing
 * that is safe (proto_updater_state()): a child theme holds the site's work,
 * and the folder is neither a git checkout nor a renamed/forked copy.
 *
 * Every download is checked against the sha256 digest GitHub publishes for the
 * release asset. A release without a digest is never offered.
 */

defined('ABSPATH') || exit;

const PROTO_UPDATER_REPO      = 'GustavoGomez092/proto-blocks-theme';
const PROTO_UPDATER_TRANSIENT = 'proto_theme_github_release';

// Folder the release zip unpacks to. Double quotes are deliberate: the site
// builder's fork script rewrites every single-quoted occurrence of the text
// domain to the fork's slug, and this must keep naming the original theme.
const PROTO_UPDATER_SLUG = "proto-theme";

/**
 * Whether this install may be updated in place.
 *
 * @return string 'ok', or why not: 'fork', 'git', 'no-child', 'disabled'.
 */
function proto_updater_state(): string
{
    $dir = get_template_directory();

    // A copy that was renamed or made by the site builder is the site's own code.
    $header = get_file_data($dir . '/style.css', ['fork' => 'Proto Fork']);
    if (basename($dir) !== PROTO_UPDATER_SLUG || $header['fork'] !== '') {
        return 'fork';
    }
    if (file_exists($dir . '/.git')) {
        return 'git';
    }
    // Without a child theme, blocks, tokens and edits live in this very folder.
    if (!is_child_theme()) {
        return 'no-child';
    }

    return apply_filters('proto_theme_updates_enabled', true) ? 'ok' : 'disabled';
}

/**
 * The version a release-asset URL points at, or '' if it is not a package we
 * are willing to install. Accepted shape, nothing else:
 *   https://github.com/<repo>/releases/download/v<ver>/proto-theme-<ver>.zip
 */
function proto_updater_package_version(string $url): string
{
    $pattern = '#^https://github\.com/' . preg_quote(PROTO_UPDATER_REPO, '#')
        . '/releases/download/v(\d+\.\d+\.\d+)/' . preg_quote(PROTO_UPDATER_SLUG, '#') . '-(\d+\.\d+\.\d+)\.zip$#D';

    return preg_match($pattern, $url, $m) && $m[1] === $m[2] ? $m[1] : '';
}

/**
 * Pick the highest stable, verifiable release out of a /releases payload.
 *
 * @param array<int,mixed> $releases
 * @return array{version:string,package:string,sha256:string,url:string,body:string}|null
 */
function proto_updater_pick_release(array $releases): ?array
{
    $best = null;

    foreach ($releases as $release) {
        if (!is_array($release) || !empty($release['draft']) || !empty($release['prerelease'])) {
            continue;
        }
        foreach ((array) ($release['assets'] ?? []) as $asset) {
            $package = is_array($asset) ? (string) ($asset['browser_download_url'] ?? '') : '';
            $version = proto_updater_package_version($package);
            if ($version === '' || ($release['tag_name'] ?? '') !== 'v' . $version) {
                continue;
            }
            if (!preg_match('/^sha256:([a-f0-9]{64})$/iD', (string) ($asset['digest'] ?? ''), $m)) {
                continue;
            }
            if ($best === null || version_compare($version, $best['version'], '>')) {
                $best = [
                    'version' => $version,
                    'package' => $package,
                    'sha256'  => strtolower($m[1]),
                    'url'     => (string) ($release['html_url'] ?? ''),
                    'body'    => (string) ($release['body'] ?? ''),
                ];
            }
        }
    }

    return $best;
}

/**
 * Newest release, cached 12 h (1 h after a failed lookup).
 *
 * "Check again" on Dashboard > Updates bypasses the cache, at most once a minute.
 */
function proto_updater_release(): ?array
{
    $cached = get_transient(PROTO_UPDATER_TRANSIENT);
    if (is_array($cached) && array_key_exists('release', $cached)) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- core's "Check again" link has no nonce; worst case is one GET a minute.
        $forced = !empty($_GET['force-check']) && current_user_can('update_themes');
        if (!$forced || time() - (int) ($cached['fetched'] ?? 0) < MINUTE_IN_SECONDS) {
            return $cached['release'];
        }
    }

    $response = wp_remote_get('https://api.github.com/repos/' . PROTO_UPDATER_REPO . '/releases?per_page=30', [
        'timeout' => 8,
        'headers' => [
            'Accept'               => 'application/vnd.github+json',
            'User-Agent'           => 'proto-theme-updater',
            'X-GitHub-Api-Version' => '2022-11-28',
        ],
    ]);
    $data = !is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200
        ? json_decode((string) wp_remote_retrieve_body($response), true)
        : null;
    $release = is_array($data) ? proto_updater_pick_release($data) : null;

    set_transient(
        PROTO_UPDATER_TRANSIENT,
        ['release' => $release, 'fetched' => time()],
        $release === null ? HOUR_IN_SECONDS : 12 * HOUR_IN_SECONDS
    );

    return $release;
}

/**
 * Answer core's "is there an update for this theme?". Core compares versions
 * itself and files the answer under "update available" or "up to date"; the
 * latter is what makes the auto-update toggle appear.
 *
 * @param array|false $update
 * @param array       $theme_data Theme headers, read from disk.
 * @param string      $stylesheet Theme folder.
 * @return array|false
 */
add_filter('update_themes_github.com', function ($update, $theme_data, $stylesheet) {
    if ($stylesheet !== get_template() || proto_updater_state() !== 'ok') {
        return $update;
    }
    $release = proto_updater_release();
    if ($release === null) {
        return $update;
    }

    return [
        'theme'       => $stylesheet,
        'version'     => $release['version'],
        'new_version' => $release['version'],
        'package'     => $release['package'],
        // Core shows this URL in an iframe, which github.com refuses.
        'url'         => admin_url('admin-post.php?action=proto_theme_release_notes'),
    ];
}, 10, 3);

/**
 * Download and verify the package before WordPress unpacks it.
 *
 * @param false|string|WP_Error $reply
 * @return false|string|WP_Error Path to the verified file, or an error.
 */
add_filter('upgrader_pre_download', function ($reply, $package, $upgrader = null, $hook_extra = []) {
    if ($reply !== false || !is_array($hook_extra)
        || ($hook_extra['theme'] ?? '') !== get_template()
        || in_array(proto_updater_state(), ['fork', 'disabled'], true)
    ) {
        return $reply;
    }

    // The folder may have become unsafe to replace since the update was offered.
    if (proto_updater_state() !== 'ok') {
        return new WP_Error('proto_theme_unsafe', __('Proto-theme was not updated: this copy is a git checkout or is in use without a child theme, and updating would delete its contents.', 'proto-theme'));
    }

    $release = proto_updater_release();
    if ($release === null || $package !== $release['package']) {
        return new WP_Error('proto_theme_unknown_release', __('Proto-theme was not updated: the package does not match the latest GitHub release. Check for updates again.', 'proto-theme'));
    }

    if (!function_exists('download_url')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $file = download_url($package, 300);
    if (is_wp_error($file)) {
        return $file;
    }
    $actual = hash_file('sha256', $file);
    if (!is_string($actual) || !hash_equals($release['sha256'], $actual)) {
        wp_delete_file($file);
        return new WP_Error('proto_theme_bad_checksum', __('Proto-theme was not updated: the download does not match the sha256 checksum GitHub publishes for it.', 'proto-theme'));
    }

    return $file;
}, 10, 4);

// Release notes for the "View version details" modal.
add_action('admin_post_proto_theme_release_notes', function () {
    if (!current_user_can('update_themes')) {
        wp_die(esc_html__('You are not allowed to update themes.', 'proto-theme'), '', ['response' => 403]);
    }
    $release = proto_updater_release();
    if ($release === null) {
        wp_die(esc_html__('Release notes are not available right now.', 'proto-theme'));
    }
    wp_die(
        sprintf(
            '<h1>Proto-theme %1$s</h1><pre style="white-space:pre-wrap;font:inherit">%2$s</pre><p><a href="%3$s" target="_blank" rel="noopener">%4$s</a></p>',
            esc_html($release['version']),
            esc_html($release['body']),
            esc_url($release['url']),
            esc_html__('View on GitHub', 'proto-theme')
        ),
        esc_html('Proto-theme ' . $release['version']),
        ['response' => 200]
    );
});

// Say why no updates arrive when the theme runs without a child.
add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen || !in_array($screen->id, ['themes', 'update-core'], true)
        || !current_user_can('update_themes') || proto_updater_state() !== 'no-child'
    ) {
        return;
    }
    printf(
        '<div class="notice notice-warning"><p>%s</p></div>',
        esc_html__('Proto-theme is active without a child theme, so its updates are turned off: an update would delete any blocks, tokens or edits made in this folder. Activate a child theme to receive updates.', 'proto-theme')
    );
});
