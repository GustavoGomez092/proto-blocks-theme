<?php
/**
 * Proto-theme functions.
 *
 * This is the PARENT theme: updates replace this whole folder. Site work belongs
 * in a child theme (starter: child-theme/ in the repository).
 *
 * Path rule: PHP includes load from the template (parent) directory. Assets go
 * through get_theme_file_path()/_uri(), so a child overrides one by shipping a
 * file at the same relative path.
 */

require_once get_template_directory() . '/inc/proto-required-plugins.php';
require_once get_template_directory() . '/inc/proto-taxi.php';
require_once get_template_directory() . '/inc/proto-gravity-forms.php'; // Gravity Forms scripts survive Taxi swaps. Inert unless GF is active.
require_once get_template_directory() . '/inc/proto-yoast-jsonld.php'; // Inert unless Yoast SEO is active.
require_once get_template_directory() . '/inc/proto-curtain.php';
require_once get_template_directory() . '/inc/proto-reveal.php';
require_once get_template_directory() . '/inc/proto-layout.php';     // Keeps Lenis and ScrollTrigger in step with the document.
require_once get_template_directory() . '/inc/proto-updater.php';    // Theme updates from GitHub releases.

add_action('after_setup_theme', function () {
    // Navigation is managed via the block-editor Navigation block in the Site
    // Editor (not classic register_nav_menus locations, which a block theme's
    // header ignores).
    add_editor_style('style.css');
});

// Proto-Blocks inserter category. Priority 5: a child's functions.php runs before
// this file, so at the same priority these defaults would beat the child's values.
add_filter('proto_blocks_category_slug', fn() => 'proto', 5);
add_filter('proto_blocks_category_title', fn() => __('Proto Blocks', 'proto-theme'), 5);

// SVG favicon (theme-owned, survives Customizer changes).
add_action('wp_head', function () {
    $path = get_theme_file_path('assets/img/favicon.svg');
    if (!file_exists($path)) { return; }
    printf(
        '<link rel="icon" type="image/svg+xml" href="%s?v=%s">' . "\n",
        esc_url(get_theme_file_uri('assets/img/favicon.svg')),
        esc_attr(filemtime($path))
    );
}, 1);

// Theme stylesheet for front end AND the block-editor canvas iframe.
add_action('enqueue_block_assets', function () {
    $style = get_template_directory() . '/style.css';
    wp_enqueue_style('proto-theme', get_template_directory_uri() . '/style.css', [], file_exists($style) ? filemtime($style) : false);

    // The child's style.css loads after it, so children never enqueue it themselves.
    $child = get_stylesheet_directory() . '/style.css';
    if (is_child_theme() && file_exists($child)) {
        wp_enqueue_style('proto-theme-child', get_stylesheet_uri(), ['proto-theme'], filemtime($child));
    }
});

// Builder-canvas editor CSS (inside the iframe) — admin only.
add_action('enqueue_block_assets', function () {
    if (!is_admin()) { return; }
    $css = get_theme_file_path('assets/editor/builder-canvas.css');
    if (!file_exists($css)) { return; }
    wp_enqueue_style('proto-builder-canvas', get_theme_file_uri('assets/editor/builder-canvas.css'), [], filemtime($css));
});

// Builder-canvas editor JS (outer chrome — sidebar Page Title panel).
add_action('enqueue_block_editor_assets', function () {
    $js = get_theme_file_path('assets/editor/builder-canvas.js');
    if (!file_exists($js)) { return; }
    wp_enqueue_script(
        'proto-builder-canvas',
        get_theme_file_uri('assets/editor/builder-canvas.js'),
        ['wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n'],
        filemtime($js),
        true
    );
});

// Front-end animation libraries (self-hosted; expose window globals).
add_action('wp_enqueue_scripts', function () {
    $libs = [
        'gsap'           => ['file' => 'gsap.min.js',          'version' => '3.15.0', 'deps' => []],
        'split-text'     => ['file' => 'SplitText.min.js',     'version' => '3.15.0', 'deps' => ['proto-gsap']],
        'scroll-trigger' => ['file' => 'ScrollTrigger.min.js', 'version' => '3.15.0', 'deps' => ['proto-gsap']],
        'lottie'         => ['file' => 'lottie_light.min.js',  'version' => '5.13.0', 'deps' => []],
        'lenis'          => ['file' => 'lenis.min.js',         'version' => '1.1.13', 'deps' => []],
        'taxi-e'         => ['file' => 'e.umd.js',      'version' => '2.5.0',  'deps' => []],
        'taxi'           => ['file' => 'taxi.umd.js',   'version' => '1.9.1',  'deps' => ['proto-taxi-e']],
        'init'           => ['file' => 'proto-init.js',        'version' => '1.0.0',  'deps' => ['proto-lenis']],
        'intro'          => ['file' => 'proto-intro.js',       'version' => '1.0.0',  'deps' => ['proto-init', 'proto-lottie']],
        'taxi-init'      => ['file' => 'proto-taxi.js', 'version' => '1.0.0',  'deps' => ['proto-taxi', 'proto-init']],
    ];
    if (!proto_taxi_is_enabled()) {
        unset($libs['taxi-e'], $libs['taxi'], $libs['taxi-init']);
    }
    if (!proto_intro_is_enabled()) {
        unset($libs['intro']);
    }
    $enqueued = [];
    foreach ($libs as $handle => $lib) {
        $path = get_theme_file_path('scripts/' . $lib['file']);
        if (!file_exists($path)) { continue; }
        wp_enqueue_script('proto-' . $handle, get_theme_file_uri('scripts/' . $lib['file']), $lib['deps'], $lib['version'] . '.' . filemtime($path), true);
        $enqueued[$handle] = true;
    }
    // Unwrap the @unseenco/e default export so window.E is the emitter directly.
    // Gated on the handle actually being enqueued: attaching inline script to a
    // handle that was skipped (file missing, or Taxi disabled) is a silent no-op
    // that would leave window.E wrapped and proto-taxi.js's E.on() throwing.
    if (!empty($enqueued['taxi-e'])) {
        wp_add_inline_script('proto-taxi-e', "if(window.E&&window.E.__esModule&&window.E.default){window.E=window.E.default}");
    }
});

// Once-per-session intro overlay. Turn it off from a child theme with
// add_filter('proto_intro_enabled', '__return_false').
function proto_intro_is_enabled(): bool
{
    return (bool) apply_filters('proto_intro_enabled', true);
}

add_action('wp_head', function () {
    if (is_admin() || !proto_intro_is_enabled()) { return; }
    ?>
    <script>(function(){try{if(sessionStorage.getItem('protoIntroShown')==='true'){document.documentElement.classList.add('proto-intro-skip');}}catch(e){}})();</script>
    <noscript><style>.proto-intro{display:none !important;}</style></noscript>
    <?php
}, 1);

add_action('wp_body_open', function () {
    if (is_admin() || !proto_intro_is_enabled()) { return; }
    $path = get_theme_file_path('assets/lottie/intro.json');
    $url  = get_theme_file_uri('assets/lottie/intro.json');
    $attr = file_exists($path) ? ' data-lottie-url="' . esc_url($url) . '"' : '';
    ?>
    <div class="proto-intro"<?php echo $attr; ?> aria-hidden="true" role="presentation">
        <div class="proto-intro__lottie"></div>
    </div>
    <?php
});
