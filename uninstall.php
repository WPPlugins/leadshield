<?php
/**
 * Removes LeadShield's settings when the plugin is deleted.
 *
 * Deactivating leaves everything intact; only an explicit delete clears these.
 * The LeadShield account itself is untouched — this only removes local options.
 *
 * @package LeadShield
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$leadshield_options = array(
	'leadshield_api_key',
	'leadshield_show_badge',
	'leadshield_form_selector',
	'leadshield_block_suspicious',
	'leadshield_exit_rescue',
	'leadshield_server_check',
);

foreach ( $leadshield_options as $leadshield_option ) {
	delete_option( $leadshield_option );
}
delete_transient( 'leadshield_pass_key' );
delete_transient( 'leadshield_pass_key_fetched' );

// Multisite: clear the same options on every site in the network.
if ( is_multisite() ) {
	$leadshield_sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $leadshield_sites as $leadshield_site_id ) {
		switch_to_blog( $leadshield_site_id );
		foreach ( $leadshield_options as $leadshield_option ) {
			delete_option( $leadshield_option );
		}
		restore_current_blog();
	}
}
