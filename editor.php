<?php
/** Article editor and options.
 *
 * @package MindspPDFBlog
 */

defined( 'ABSPATH' ) || exit;
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'mindsp_pdf' === get_current_screen()->post_type ) {
			wp_enqueue_media();
			mspdb_assets( true );
		}
	}
);
add_action(
	'add_meta_boxes_mindsp_pdf',
	function () {
		add_meta_box( 'mspdb_editor', __( 'Publication', 'mindsp-pdf-blog' ), 'mspdb_box', 'mindsp_pdf', 'normal', 'high' );
	}
);

/**
 * Render the publication fields.
 *
 * @param WP_Post $post Article being edited.
 */
function mspdb_box( $post ) {
	$id = $post->ID;
	wp_nonce_field( 'mspdb_save_' . $id, 'mspdb_nonce' );
	$pdf   = absint( mspdb_meta( $id, 'pdf' ) );
	$cover = absint( mspdb_meta( $id, 'cover' ) );
	?>
<div class="mspdb-edit" data-nonce="<?php echo esc_attr( wp_create_nonce( 'media-form' ) ); ?>" data-id="<?php echo absint( $id ); ?>">
<div>
<p><button type="button" class="button button-primary" data-select="pdf"><?php esc_html_e( 'Choose or upload PDF', 'mindsp-pdf-blog' ); ?></button>
<strong data-name><?php echo esc_html( $pdf ? get_the_title( $pdf ) : '' ); ?></strong></p>
	<?php foreach ( array( 'pdf', 'cover', 'pages' ) as $field ) : ?>
<input type="hidden" name="mspdb_<?php echo esc_attr( $field ); ?>" value="<?php echo absint( mspdb_meta( $id, $field ) ); ?>">
<?php endforeach; ?>
<p><label><?php esc_html_e( 'Byline', 'mindsp-pdf-blog' ); ?><input type="text" class="widefat" name="mspdb_byline" value="<?php echo esc_attr( mspdb_meta( $id, 'byline' ) ); ?>"></label></p>
<label><?php esc_html_e( 'Summary', 'mindsp-pdf-blog' ); ?><textarea rows="5" class="widefat" name="excerpt"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea></label>
<p><?php esc_html_e( 'Media URLs stay public even for private, password-protected or scheduled articles. Use public material only.', 'mindsp-pdf-blog' ); ?></p>
	<?php if ( 'draft' === $post->post_status && ! mspdb_valid( $pdf ) ) : ?>
<p role="alert"><?php esc_html_e( 'Select a valid local PDF before publishing.', 'mindsp-pdf-blog' ); ?></p>
<?php endif; ?>
</div><div>
<img alt="<?php esc_attr_e( 'Cover preview', 'mindsp-pdf-blog' ); ?>" 
	<?php
	if ( $cover ) :
		?>
	src="<?php echo esc_url( wp_get_attachment_image_url( $cover, 'medium' ) ); ?>"
		<?php
else :
	?>
	hidden<?php endif; ?>>
<p role="status" data-loading="<?php esc_attr_e( 'Preparing cover…', 'mindsp-pdf-blog' ); ?>" data-error="<?php esc_attr_e( 'Use a custom cover or keep the default.', 'mindsp-pdf-blog' ); ?>"></p>
<button type="button" class="button" data-select="image"><?php esc_html_e( 'Custom cover', 'mindsp-pdf-blog' ); ?></button>
<button type="button" class="button-link" data-reset><?php esc_html_e( 'Use default', 'mindsp-pdf-blog' ); ?></button>
</div></div>
	<?php
}

/**
 * Validate the request and return sanitized publication fields.
 *
 * @param int $id Article ID.
 * @return array
 */
function mspdb_form( $id ) {
	if ( ! ( isset( $_POST['mspdb_nonce'] ) && is_string( $_POST['mspdb_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mspdb_nonce'] ) ), 'mspdb_save_' . $id ) && current_user_can( 'edit_post', $id ) && current_user_can( 'upload_files' ) ) ) {
		return array();
	}
	foreach ( array( 'mspdb_pdf', 'mspdb_cover', 'mspdb_pages', 'mspdb_byline' ) as $name ) {
		if ( isset( $_POST[ $name ] ) && ! is_scalar( $_POST[ $name ] ) ) {
			return array();
		}
	}
	return array(
		'pdf'    => absint( $_POST['mspdb_pdf'] ?? 0 ),
		'cover'  => absint( $_POST['mspdb_cover'] ?? 0 ),
		'pages'  => absint( $_POST['mspdb_pages'] ?? 0 ),
		'byline' => sanitize_text_field( wp_unslash( $_POST['mspdb_byline'] ?? '' ) ),
	);
}

/**
 * Resolve the attached PDF after checking ownership.
 *
 * @param int $id Article ID.
 * @return int
 */
function mspdb_selected( $id ) {
	$old    = absint( mspdb_meta( $id, 'pdf' ) );
	$fields = mspdb_form( $id );
	if ( ! $fields ) {
		return $old;
	}
	$new = $fields['pdf'];
	return $new === $old || current_user_can( 'edit_post', $new ) ? $new : 0;
}
add_filter(
	'wp_insert_post_data',
	function ( $data, $args ) {
		if ( 'mindsp_pdf' === $data['post_type'] && in_array( $data['post_status'], array( 'publish', 'private', 'future', 'pending' ), true ) && ! mspdb_valid( mspdb_selected( absint( $args['ID'] ?? 0 ) ) ) ) {
			$data['post_status'] = 'draft';
		}
		return $data;
	},
	10,
	2
);
add_action(
	'save_post_mindsp_pdf',
	function ( $id ) {
		$fields = mspdb_form( $id );
		if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! $fields ) {
			return;
		}
		$pdf   = mspdb_selected( $id );
		$cover = $fields['cover'];
		if ( $cover && ( ! wp_attachment_is_image( $cover ) || ( ! current_user_can( 'edit_post', $cover ) && absint( mspdb_meta( $id, 'cover' ) ) !== $cover ) ) ) {
			$cover = 0;
		}
		update_post_meta( $id, '_mspdb_pdf', mspdb_valid( $pdf ) ? $pdf : 0 );
		update_post_meta( $id, '_mspdb_cover', $cover );
		update_post_meta( $id, '_mspdb_pages', $fields['pages'] );
		update_post_meta( $id, '_mspdb_byline', $fields['byline'] );
	}
);

/**
 * Describe the opt-in settings.
 *
 * @return array
 */
function mspdb_fields() {
	return array(
		'share'   => __( 'Show links to share public articles on X and Facebook', 'mindsp-pdf-blog' ),
		'hide'    => __( 'Hide the download button (the file is still accessible)', 'mindsp-pdf-blog' ),
		'bots'    => __( 'Request that GPTBot, ClaudeBot and Google-Extended avoid journal paths', 'mindsp-pdf-blog' ),
		'noindex' => __( 'Request noindex on individual articles', 'mindsp-pdf-blog' ),
		'remove'  => __( 'Delete all PDF articles, categories and tags on uninstall. Keep media.', 'mindsp-pdf-blog' ),
	);
}
add_action(
	'admin_init',
	function () {
		register_setting(
			'mspdb',
			'mspdb_options',
			array(
				'sanitize_callback' => function ( $input ) {
					return array_map( 'absint', array_intersect_key( (array) $input, mspdb_fields() ) );
				},
			)
		);
	}
);
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=mindsp_pdf',
			'PDF Blog',
			__( 'Settings', 'mindsp-pdf-blog' ),
			'manage_options',
			'mspdb-options',
			function () {
				if ( ! current_user_can( 'manage_options' ) ) {
					return;
				}
				?>
<div class="wrap"><h1>Mindsp PDF Blog</h1>
	<a href="<?php echo esc_url( get_post_type_archive_link( 'mindsp_pdf' ) ); ?>"><?php esc_html_e( 'View journal', 'mindsp-pdf-blog' ); ?></a>
<form method="post" action="options.php">
				<?php settings_fields( 'mspdb' ); foreach ( mspdb_fields() as $key => $label ) : ?>
	<p><label><input type="checkbox" name="mspdb_options[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( mspdb_opt( $key ) ); ?>> <?php echo esc_html( $label ); ?></label></p>
		<?php endforeach; ?>
	<p><?php esc_html_e( 'Crawler requests are voluntary. Requires pretty permalinks and virtual robots.txt. Existing specific groups are skipped. PDF files, other paths and search visibility may be unaffected.', 'mindsp-pdf-blog' ); ?></p>
				<?php mspdb_home_settings(); ?>
				<?php submit_button(); ?></form>
</div>
				<?php
			}
		);
	}
);
