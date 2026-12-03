<?php
/**
 * Plugin Name: GameNews Core
 * Description: Content model for GameNews: game details on articles (release date, window, platforms, date history, trailer, Steam pages), the Apps section, the Steam updates feed and site redirects. Keep it active whatever theme is used.
 * Version: 0.1.0
 * Requires PHP: 8.0
 * Author: GameNews
 * Text Domain: gamenews-core
 */

if (!defined('ABSPATH')) {
	exit;
}

define('GN_CORE_VERSION', '0.1.0');
define('GN_CORE_DIR', __DIR__);

require_once GN_CORE_DIR . '/inc/content.php';
require_once GN_CORE_DIR . '/inc/admin.php';
require_once GN_CORE_DIR . '/inc/steam-news.php';
require_once GN_CORE_DIR . '/inc/steam-listing.php';
require_once GN_CORE_DIR . '/inc/site.php';

register_activation_hook(__FILE__, function () {
	gn_register_content_types();
	flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');
