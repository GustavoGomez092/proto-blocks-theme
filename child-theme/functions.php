<?php
/**
 * Site functions. Runs BEFORE the parent's functions.php.
 *
 * Do not enqueue style.css here: the parent loads its own stylesheet and then
 * this theme's, on the front end and in the editor.
 */

defined('ABSPATH') || exit;

// Proto-Blocks inserter category for this site's blocks.
add_filter('proto_blocks_category_slug', fn() => 'proto');
add_filter('proto_blocks_category_title', fn() => __('Proto Blocks', 'proto-theme-child'));

// Common switches (the parent's README lists every filter):
// add_filter('proto_intro_enabled', '__return_false');   // no intro overlay
// add_filter('proto_taxi_enabled', '__return_false');    // no page transitions
// add_filter('proto_curtain_enabled', '__return_false'); // no transition curtain
