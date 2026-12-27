<?php
/**
 * Plugin Name: TrustBio Demo Setup
 * Description: Builds the Northwind Health sample publication for the public TrustBio demo. Tools → Build the TrustBio demo. Delete this plugin afterwards.
 * Version:     1.0.0
 * Author:      RayEtun
 * License:     GPL-2.0-or-later
 * Requires Plugins: trustbio
 *
 * Zip this file together with seed.php (both at the zip's top level) and
 * upload it to the demo site. It uses the same seed as the Live Preview
 * blueprint, with TRUSTBIO_DEMO_PUBLIC so visitors get public links instead
 * of wp-admin ones.
 *
 * @package TrustBio
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'TRUSTBIO_DEMO_PUBLIC' ) ) {
	define( 'TRUSTBIO_DEMO_PUBLIC', true );
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'Build the TrustBio demo', 'Build the TrustBio demo', 'manage_options', 'trustbio-demo-setup', 'trustbio_demo_setup_page' );
	}
);

/**
 * The Tools screen: one button, then the result.
 */
function trustbio_demo_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Build the TrustBio demo</h1>';

	if ( isset( $_POST['trustbio_demo_build'] ) && check_admin_referer( 'trustbio_demo_build' ) ) {
		require_once __DIR__ . '/seed.php';
		if ( ! empty( $_POST['trustbio_demo_again'] ) ) {
			delete_option( 'trustbio_demo_seeded' );
		}
		trustbio_demo_seed();
		$error = get_option( 'trustbio_demo_error' );
		if ( $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		} elseif ( get_option( 'trustbio_demo_seeded' ) ) {
			echo '<div class="notice notice-success"><p>Done. <a href="' . esc_url( home_url( '/' ) ) . '">View the site</a>. You can delete this plugin now.</p></div>';
		}
	}

	echo '<p>Adds six fictional authors and reviewers, six articles, four author boxes and two review bars, and sets the front page. Running it again skips anything that already exists.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'trustbio_demo_build' );
	echo '<p><label><input type="checkbox" name="trustbio_demo_again" value="1"> Run again even if the demo was built before</label></p>';
	submit_button( 'Build the demo', 'primary', 'trustbio_demo_build' );
	echo '</form></div>';
}
