<?php
/**
 * Compact PDF selection for the homepage and shortcodes.
 *
 * @package MindspPDFBlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return site preferences without changing existing pages.
 *
 * @return array
 */
function mspdb_home_options() {
	$defaults = apply_filters(
		'mspdb_home_defaults',
		array(
			'limit'    => 3,
			'heading'  => '',
			'category' => '',
			'link'     => '',
			'slot'     => 0,
		)
	);
	return wp_parse_args( get_option( 'mspdb_home_options', array() ), $defaults );
}

/**
 * Validate the settings submitted through the Settings API.
 *
 * @param mixed $input Submitted settings.
 * @return array
 */
function mspdb_home_clean( $input ) {
	$values = array_filter( (array) $input, 'is_scalar' );
	return array(
		'limit'    => min( 4, max( 1, (int) ( $values['limit'] ?? 3 ) ) ),
		'heading'  => sanitize_text_field( $values['heading'] ?? '' ),
		'category' => sanitize_title( $values['category'] ?? '' ),
		'link'     => esc_url_raw( $values['link'] ?? '', array( 'http', 'https' ) ),
		'slot'     => empty( $values['slot'] ) ? 0 : 1,
	);
}

add_action(
	'admin_init',
	static function () {
		register_setting( 'mspdb', 'mspdb_home_options', array( 'sanitize_callback' => 'mspdb_home_clean' ) );
	}
);

/**
 * Display the homepage controls inside the PDF Blog settings form.
 */
function mspdb_home_settings() {
	$settings = mspdb_home_options();
	?>
	<h2><?php esc_html_e( 'Homepage selection', 'mindsp-pdf-blog' ); ?></h2>
	<p><?php esc_html_e( 'Paste this into a Shortcode block on your homepage.', 'mindsp-pdf-blog' ); ?> <code>[mspdb_home]</code></p>
	<table class="form-table" role="presentation">
	<tr><th scope="row"><label for="mspdb-home-heading"><?php esc_html_e( 'Heading', 'mindsp-pdf-blog' ); ?></label></th>
	<td><input id="mspdb-home-heading" class="regular-text" type="text" name="mspdb_home_options[heading]" value="<?php echo esc_attr( $settings['heading'] ); ?>" placeholder="<?php esc_attr_e( 'Latest articles', 'mindsp-pdf-blog' ); ?>"></td></tr>
	<tr><th scope="row"><label for="mspdb-home-limit"><?php esc_html_e( 'Number of articles', 'mindsp-pdf-blog' ); ?></label></th>
	<td><input id="mspdb-home-limit" class="small-text" type="number" name="mspdb_home_options[limit]" min="1" max="4" value="<?php echo absint( $settings['limit'] ); ?>"></td></tr>
	<tr><th scope="row"><label for="mspdb-home-cat"><?php esc_html_e( 'PDF category', 'mindsp-pdf-blog' ); ?></label></th>
	<td>
	<?php
	wp_dropdown_categories(
		array(
			'taxonomy'          => 'mspdb_cat',
			'option_none_value' => '',
			'show_option_none'  => __( 'All categories', 'mindsp-pdf-blog' ),
			'hide_empty'        => false,
			'orderby'           => 'name',
			'id'                => 'mspdb-home-cat',
			'name'              => 'mspdb_home_options[category]',
			'value_field'       => 'slug',
			'selected'          => $settings['category'],
		)
	);
	?>
	</td></tr>
	<tr><th scope="row"><label for="mspdb-home-link"><?php esc_html_e( 'Journal URL', 'mindsp-pdf-blog' ); ?></label></th>
	<td><input class="regular-text" id="mspdb-home-link" type="url" name="mspdb_home_options[link]" value="<?php echo esc_url( $settings['link'] ); ?>" placeholder="<?php echo esc_url( get_post_type_archive_link( 'mindsp_pdf' ) ); ?>">
	<p class="description"><?php esc_html_e( 'Leave blank to link to the category or the full journal.', 'mindsp-pdf-blog' ); ?></p></td></tr>
	<tr><th scope="row"><?php esc_html_e( 'HTML-only themes', 'mindsp-pdf-blog' ); ?></th>
	<td><label><input type="checkbox" name="mspdb_home_options[slot]" value="1" <?php checked( 1, $settings['slot'] ); ?>> <?php esc_html_e( 'Enable the homepage HTML placeholder', 'mindsp-pdf-blog' ); ?></label>
	<p class="description"><?php esc_html_e( 'If your theme does not run shortcodes, enable this option and paste this HTML on the front page. Requires JavaScript.', 'mindsp-pdf-blog' ); ?></p>
	<code>&lt;div id="mspdb-home-slot"&gt;&lt;/div&gt;</code></td></tr>
	</table>
	<?php
}

/**
 * Load only the small selection stylesheet.
 */
function mspdb_home_style() {
	wp_enqueue_style( 'mspdb-home', MSPDB_URL . 'home.css', array(), '1.0.6' );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_front_page() && ! is_paged() && mspdb_home_options()['slot'] ) {
			mspdb_home_style();
			wp_enqueue_script( 'mspdb-home', MSPDB_URL . 'home.js', array(), '1.0.6', true );
			add_action( 'wp_footer', 'mspdb_home_template', 5 );
		} elseif ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'mspdb_home' ) ) {
			mspdb_home_style();
		}
	}
);

/**
 * Provide a single inert fragment to themes which only accept HTML.
 */
function mspdb_home_template() {
	if ( did_action( 'mspdb_home_rendered' ) ) {
		return;
	}
	echo '<template id="mspdb-home-template">';
	mspdb_home_display( array() );
	echo '</template>';
}

/**
 * Output a curated or recent list, always restricted to public entries.
 *
 * @param array|string $atts Shortcode attributes.
 */
function mspdb_home_display( $atts ) {
	$defaults = mspdb_home_options();
	unset( $defaults['slot'] );
	$defaults['ids'] = '';
	$args            = shortcode_atts( $defaults, $atts, 'mspdb_home' );
	$data            = mspdb_home_clean( $args );
	$query           = array(
		'post_type'           => 'mindsp_pdf',
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => $data['limit'],
		'orderby'             => array(
			'date' => 'DESC',
			'ID'   => 'DESC',
		),
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	);
	$link            = get_post_type_archive_link( 'mindsp_pdf' );
	if ( ! empty( $args['category'] ) ) {
		$term = get_term_by( 'slug', $data['category'], 'mspdb_cat' );
		if ( ! $term ) {
			return;
		}
		$query['mspdb_cat'] = $term->slug;
		$category_link      = get_term_link( $term );
		if ( ! is_wp_error( $category_link ) ) {
			$link = $category_link;
		}
	}
	if ( '' !== $args['ids'] ) {
		if ( ! is_string( $args['ids'] ) || ! preg_match( '/^\s*[1-9]\d{0,17}(?:\s*,\s*[1-9]\d{0,17}){0,3}\s*$/D', $args['ids'] ) ) {
			return;
		}
		$query['post__in'] = wp_parse_id_list( $args['ids'] );
		$query['orderby']  = 'post__in';
	}
	$selection = new WP_Query( $query );
	if ( ! $selection->posts ) {
		return;
	}
	$heading = $data['heading'];
	if ( '' === $heading ) {
		$heading = $args['ids'] ? __( 'Selected reading', 'mindsp-pdf-blog' ) : __( 'Latest articles', 'mindsp-pdf-blog' );
	}
	$label = wp_unique_id( 'mspdb-home-title-' );
	if ( ! wp_style_is( 'mspdb-home', 'done' ) ) {
		mspdb_home_style();
		if ( did_action( 'wp_head' ) ) {
			wp_print_styles( 'mspdb-home' );
		}
	}
	?>
	<section class="mspdb-home" aria-labelledby="<?php echo esc_attr( $label ); ?>">
		<div class="mspdb-home-bar">
			<h2 id="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $heading ); ?></h2>
			<a href="<?php echo esc_url( $data['link'] ? $data['link'] : $link ); ?>"><?php esc_html_e( 'View all', 'mindsp-pdf-blog' ); ?> <span aria-hidden="true">→</span></a>
		</div>
		<div class="mspdb-home-items mspdb-home-count-<?php echo absint( count( $selection->posts ) ); ?>">
			<?php
			foreach ( $selection->posts as $item ) :
				$id      = $item->ID;
				$pages   = absint( mspdb_meta( $id, 'pages' ) );
				$title   = get_the_title( $id );
				$summary = apply_filters( 'mspdb_home_summary', mspdb_summary( $id ), $id );
				$picture = mspdb_cover_image( $id, 'medium' );
				?>
				<a class="mspdb-home-item" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
					<span class="mspdb-home-art" aria-hidden="true"><?php echo wp_kses_post( $picture ); ?></span>
					<span class="mspdb-home-copy">
						<span class="mspdb-home-meta">PDF
						<?php
						if ( $pages ) :
							?>
							&nbsp;·&nbsp; <?php echo esc_html( sprintf( /* translators: %d: PDF page count. */ _n( '%d page', '%d pages', $pages, 'mindsp-pdf-blog' ), $pages ) ); ?><?php endif; ?></span>
						<span class="mspdb-home-title"><?php echo esc_html( $title ? $title : __( 'PDF article', 'mindsp-pdf-blog' ) ); ?></span>
						<?php if ( $summary ) : ?>
							<span class="mspdb-home-summary"><?php echo esc_html( wp_html_excerpt( $summary, 240, '…' ) ); ?></span>
						<?php endif; ?>
						<span class="mspdb-home-read"><?php esc_html_e( 'Read article', 'mindsp-pdf-blog' ); ?> <span aria-hidden="true">→</span></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	do_action( 'mspdb_home_rendered' );
}
add_shortcode(
	'mspdb_home',
	static function ( $atts ) {
		ob_start();
		mspdb_home_display( $atts );
		return ob_get_clean();
	}
);
