<?php
/** Explicit opt-in cleanup of current site only.
 *
 * @package MindspPDFBlog
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
if ( empty( get_option( 'mspdb_options', array() )['remove'] ) ) {
	return;
}
register_post_type( 'mindsp_pdf' );
foreach ( array( 'mspdb_cat', 'mspdb_tag' ) as $mspdb_tax ) {
	register_taxonomy( $mspdb_tax, 'mindsp_pdf' );
}
$mspdb_ids = get_posts(
	array(
		'post_type'   => 'mindsp_pdf',
		'post_status' => array_keys( get_post_stati() ),
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $mspdb_ids as $mspdb_id ) {
	wp_delete_post( $mspdb_id, true );
}
foreach ( array( 'mspdb_cat', 'mspdb_tag' ) as $mspdb_tax ) {
	$mspdb_terms = get_terms(
		array(
			'taxonomy'   => $mspdb_tax,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	if ( ! is_wp_error( $mspdb_terms ) ) {
		foreach ( $mspdb_terms as $mspdb_tid ) {
			wp_delete_term( $mspdb_tid, $mspdb_tax );
		}
	}
}
delete_option( 'mspdb_options' );
delete_option( 'mspdb_home_options' );
