<?php
/**
 * Plugin Name: Mindsp PDF Blog
 * Description: Publish PDFs as journal articles with covers and a local reader.
 * Author: Mindsp
 * Copyright: 2026 Mindsp
 * Version: 1.0.6
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * License: GPL-3.0-or-later
 * Text Domain: mindsp-pdf-blog
 *
 * @package MindspPDFBlog
 */

defined( 'ABSPATH' ) || exit;
define( 'MSPDB_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register the journal and its independent taxonomies.
 */
function mspdb_init() {
	register_post_type(
		'mindsp_pdf',
		array(
			'label'       => __( 'PDF Blog', 'mindsp-pdf-blog' ),
			'labels'      => array(
				'singular_name' => __( 'PDF article', 'mindsp-pdf-blog' ),
				'add_new_item'  => __( 'Add PDF article', 'mindsp-pdf-blog' ),
				'edit_item'     => __( 'Edit PDF article', 'mindsp-pdf-blog' ),
			),
			'public'      => true,
			'menu_icon'   => 'dashicons-book-alt',
			'supports'    => array( 'title', 'author' ),
			'has_archive' => true,
			'rewrite'     => array(
				'slug'       => 'pdf-journal',
				'with_front' => false,
			),
		)
	);
	foreach ( array(
		'mspdb_cat' => __( 'PDF categories', 'mindsp-pdf-blog' ),
		'mspdb_tag' => __( 'PDF tags', 'mindsp-pdf-blog' ),
	) as $key => $label ) {
		register_taxonomy(
			$key,
			'mindsp_pdf',
			array(
				'label'             => $label,
				'hierarchical'      => 'mspdb_cat' === $key,
				'show_admin_column' => true,
				'public'            => true,
				'rewrite'           => array(
					'slug'       => str_replace( '_', '-', $key ),
					'with_front' => false,
				),
			)
		);
	}
}
add_action( 'init', 'mspdb_init' );
register_activation_hook(
	__FILE__,
	function () {
		mspdb_init();
		flush_rewrite_rules( false );
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		unregister_post_type( 'mindsp_pdf' );
		unregister_taxonomy( 'mspdb_cat' );
		unregister_taxonomy( 'mspdb_tag' );
		flush_rewrite_rules( false );
	}
);

/**
 * Check a journal setting.
 *
 * @param string $key Setting name.
 * @return bool
 */
function mspdb_opt( $key ) {
	return ! empty( get_option( 'mspdb_options', array() )[ $key ] );
}

/**
 * Read a private article field.
 *
 * @param int    $id Article ID.
 * @param string $key Field suffix.
 * @return mixed
 */
function mspdb_meta( $id, $key ) {
	return get_post_meta( $id, '_mspdb_' . $key, true );
}

/**
 * Check a local attachment without reading the entire file.
 *
 * @param int $id Attachment ID.
 * @return bool
 */
function mspdb_valid( $id ) {
	if ( ! $id || 'attachment' !== get_post_type( $id ) || 'application/pdf' !== get_post_mime_type( $id ) || 'inherit' !== get_post( $id )->post_status ) {
		return false;
	}
	$path = get_attached_file( $id, true );
	$base = realpath( wp_get_upload_dir()['basedir'] );
	$file = $path ? realpath( $path ) : false;
	if ( ! $base || ! $file || ! str_starts_with( $file, $base . DIRECTORY_SEPARATOR ) || 'pdf' !== strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) || ! is_file( $file ) || ! is_readable( $file ) || filesize( $file ) < 12 ) {
		return false;
	}
	if ( function_exists( 'finfo_open' ) && 'application/pdf' !== ( new finfo( FILEINFO_MIME_TYPE ) )->file( $file ) ) {
		return false;
	}
	try {
		$stream = new SplFileObject( $file, 'rb' );
		if ( '%PDF-' !== $stream->fread( 5 ) ) {
			return false;
		}
		$stream->fseek( max( 0, $stream->getSize() - 2048 ) );
		return str_contains( (string) $stream->fread( 2048 ), '%%EOF' );
	} catch ( RuntimeException $failure ) {
		return false;
	}
}

/**
 * Enqueue the reader or editor.
 *
 * @param bool $admin Whether to load editor dependencies.
 */
function mspdb_assets( $admin = false ) {
	wp_enqueue_style( 'mspdb', MSPDB_URL . 'journal.css', array(), '1.0.6' );
	wp_enqueue_script( 'mspdb', MSPDB_URL . 'journal.js', $admin ? array( 'jquery' ) : array(), '1.0.6', true );
}
require_once __DIR__ . '/editor.php';
require_once __DIR__ . '/public.php';
require_once __DIR__ . '/home.php';
