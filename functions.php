<?php

/**
 * KaMA theme functions and definitions.
 *
 * Include PHP files, nothing else.
 *
 * All the functions, hooks, filters, and other configurations should be in their distinct
 * files under the /inc/ directory.
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

/**
 * Vendor autoloads
 */
require_once __DIR__ . "/vendor/autoload.php";

/**
 * Core configuration
 */
require_once "inc/_config/timber.php";
require_once "inc/_config/setup-theme.php";
require_once "inc/_config/setup-editor.php";
require_once "inc/_config/register-assets.php";
require_once "inc/_config/register-menus.php";
require_once "inc/_config/setup-search.php";
require_once "inc/_config/wp-cleanup.php";
require_once "inc/_config/register-pll-strings.php";
require_once "inc/_config/register-breadcrumbs.php";

/**
 * Custom post-types and taxonomies
 */
require_once "inc/post-types/cpt-registry.php";
foreach (glob(__DIR__ . "/inc/post-types/register-*.php") as $file) require_once $file;

/**
 * Options pages
 */
require_once "inc/options/framework.php";
require_once "inc/options/register-options-pages.php";
require_once "inc/options/helpers.php";

/**
 * Admin panel related imports
 */
require_once "inc/admin/attachments.php";
require_once "inc/admin/admin-login.php";

/**
 * Blocks and block specific imports
 */
require_once "inc/_config/register-blocks.php";
require_once "inc/blocks/calendar.php";

/**
 * Classes
 */
require_once "inc/class/class-disclosure-nav-menu.php";

/**
 * Helper functionality
 */
require_once "inc/helpers/override-core-styles.php";
require_once "inc/helpers/theme-hooks.php";
require_once "inc/helpers/cache-headers.php";