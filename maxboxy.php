<?php
/**
 * MaxBoxy
 *
 * @category Conversion
 * @package  MaxBoxy
 * @author   MaxPressy <webmaster@maxpressy.com>
 * @license  GPL v2 or later
 * @link     maxpressy.com
 * 
 * @wordpress-plugin
 * Plugin Name:         MaxBoxy
 * Description:         Make Conversion Boxes, Popups, Floats and Inject Any Content in a WorsPress way!
 * Plugin URI:          https://maxpressy.com/maxboxy/wordpress-floating-content-box-plugin-injection/
 * Version:             1.2.3
 * Requires at least:   6.7
 * Requires PHP:        8.0
 *
 * Author:              MaxPressy
 * Author URI:          https://maxpressy.com
 * License:             GPL v2 or later
 * License URI:         https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:         maxboxy
 * Domain Path:         /languages
 */

if (! defined('ABSPATH') ) {
    exit;
}

// Plugin data (getting plugin version, name, etc.)
if (! function_exists('get_plugin_data')) {
    include_once ABSPATH .'wp-admin/includes/plugin.php';
}
$plugin_data = get_plugin_data(__FILE__, true, false);

// Define constants.
define('MAXBOXY', ($plugin_data && $plugin_data['Name']) ? $plugin_data['Name'] : 'MaxBoxy');
define('MAXBOXY_VERSION', ($plugin_data && $plugin_data['Version']) ? $plugin_data['Version'] : '1.0.0');

/**
 * Include other PHP files with functions and features of the plugin.
 */
require_once 'admin/admin-init.php';
require_once 'classes/init.php';
require_once 'classes/options.php';
require_once 'classes/admin-columns.php';
require_once 'classes/track.php';
require_once 'inc/patterns.php';
require_once 'inc/abilities.php';
