<?php
/**
 * Remove local connector settings when the site owner uninstalls the plugin.
 *
 * @package VisiHero_Leads
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_unschedule_hook( 'vh_leads_retry' );
delete_option( 'vh_leads_settings' );
delete_option( 'vh_leads_status' );
