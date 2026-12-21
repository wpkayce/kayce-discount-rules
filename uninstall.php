<?php
/**
 * Remove plugin data on uninstall.
 *
 * Order line meta (_kayce_dr_*) is kept: it is part of the order record.
 *
 * @package KayceDiscountRules
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'kayce_dr_rules' );
delete_option( 'kayce_dr_settings' );
delete_option( 'kayce_dr_review_dismissed' );
delete_option( 'kayce_dr_installed' );
delete_option( 'kayce_dr_welcome' );
delete_transient( 'kayce_dr_stats' );
