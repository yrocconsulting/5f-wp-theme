<?php
/**
 * Plugin Name: 5F Ranch Booking
 * Description: Booking calendar for 5F Ranch hunts: open dates, spot limits, and online deposits through Stripe Checkout. Add the [fivef_booking] shortcode to a page.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: 5F Ranch
 * Text Domain: 5f-booking
 *
 * @package 5f-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FIVEF_BK_VERSION', '1.1.0' );
define( 'FIVEF_BK_DIR', __DIR__ );
define( 'FIVEF_BK_URL', plugin_dir_url( __FILE__ ) );

require_once FIVEF_BK_DIR . '/includes/config.php';
require_once FIVEF_BK_DIR . '/includes/data.php';
require_once FIVEF_BK_DIR . '/includes/stripe.php';
require_once FIVEF_BK_DIR . '/includes/emails.php';
require_once FIVEF_BK_DIR . '/includes/rest.php';
require_once FIVEF_BK_DIR . '/includes/shortcode.php';

if ( is_admin() ) {
	require_once FIVEF_BK_DIR . '/includes/admin.php';
}

/*
 * Contact Form 7 6.2+ needs PHP 8.3. While the website runs an older PHP, hide CF7 updates so
 * the "Update" button and auto-updates can't install a version that takes the site down.
 * Updates come back on their own once the site's PHP is 8.3 or newer.
 */
if ( PHP_VERSION_ID < 80300 ) {
	add_filter(
		'site_transient_update_plugins',
		static function ( $updates ) {
			if ( is_object( $updates ) && isset( $updates->response['contact-form-7/wp-contact-form-7.php'] ) ) {
				$plugin = $updates->response['contact-form-7/wp-contact-form-7.php'];
				if ( ! empty( $plugin->new_version ) && version_compare( $plugin->new_version, '6.2', '>=' ) ) {
					unset( $updates->response['contact-form-7/wp-contact-form-7.php'] );
				}
			}
			return $updates;
		}
	);
	add_filter(
		'auto_update_plugin',
		static function ( $update, $item ) {
			return ( isset( $item->slug ) && 'contact-form-7' === $item->slug ) ? false : $update;
		},
		20,
		2
	);
}
