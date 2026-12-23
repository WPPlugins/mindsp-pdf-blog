<?php
/** Journal templates.
 *
 * @package MindspPDFBlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detect a journal archive.
 *
 * @return bool
 */
function mspdb_journal() {
	return is_post_type_archive( 'mindsp_pdf' ) || is_tax( array( 'mspdb_cat', 'mspdb_tag' ) );
}
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular( 'mindsp_pdf' ) ) {
			mspdb_assets();
		} elseif ( mspdb_journal() || ( is_singular() && has_shortcode( mspdb_legacy_content( (string) get_post_field( 'post_content', get_queried_object_id() ) ), 'mspdb_blog' ) ) ) {
					wp_enqueue_style( 'mspdb', MSPDB_URL . 'journal.css', array(), '1.0.6' );
		}
	}
);
add_filter(
	'template_include',
	function ( $path ) {
		return ! is_embed() && ( mspdb_journal() || is_singular( 'mindsp_pdf' ) ) ? __DIR__ . '/template.php' : $path;
	}
);
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && ( $query->is_post_type_archive( 'mindsp_pdf' ) || $query->is_tax( array( 'mspdb_cat', 'mspdb_tag' ) ) ) ) {
			$query->set( 'post_status', 'publish' );
			$query->set( 'post_type', 'mindsp_pdf' );
			$query->set( 'posts_per_page', 12 );
			$query->set(
				'orderby',
				array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				)
			);
		}
	}
);

/**
 * Resolve the public byline.
 *
 * @param int $id Article ID.
 * @return string
 */
function mspdb_author( $id ) {
	$byline = mspdb_meta( $id, 'byline' );
	return $byline ? $byline : get_the_author_meta( 'display_name', get_post_field( 'post_author', $id ) );
}

/**
 * Read the public summary, respecting password protection.
 *
 * @param int $id Article ID.
 * @return string
 */
function mspdb_summary( $id ) {
	return post_password_required( $id ) ? '' : wp_strip_all_tags( get_post_field( 'post_excerpt', $id ) );
}

/**
 * Retrieve a decorative cover for a link labelled with the article title.
 *
 * @param int    $id   Article ID.
 * @param string $size WordPress image size.
 * @return string
 */
function mspdb_cover_image( $id, $size ) {
	if ( post_password_required( $id ) ) {
		return '';
	}
	$image = wp_get_attachment_image( absint( mspdb_meta( $id, 'cover' ) ), $size, false, array( 'alt' => '' ) );
	return apply_filters( 'mspdb_cover_image', $image, $id );
}

/**
 * Render a collection without changing the main loop.
 *
 * @param WP_Query $query Collection query.
 * @param string   $layout Card layout.
 * @param int      $cols Maximum columns.
 */
function mspdb_cards( $query, $layout, $cols ) {
	?>
<div class="mspdb-cards mspdb-<?php echo esc_attr( $layout ); ?>" style="--cols:<?php echo absint( $cols ); ?>">
	<?php
	if ( ! $query->posts ) {
		esc_html_e( 'No articles yet.', 'mindsp-pdf-blog' );
	}
	foreach ( $query->posts as $item ) :
		$id      = $item->ID;
		$title   = get_the_title( $id );
		$url     = get_permalink( $id );
		$locked  = post_password_required( $id );
		$picture = mspdb_cover_image( $id, 'large' );
		$cats    = get_the_terms( $id, 'mspdb_cat' );
		$pages   = $locked ? 0 : absint( mspdb_meta( $id, 'pages' ) );
		?>
<article class="mspdb-card">
<a href="<?php echo esc_url( $url ); ?>" class="mspdb-face" tabindex="-1" aria-hidden="true">
		<?php
		if ( $picture ) {
			echo wp_kses_post( $picture );
		} else {
			?>
<span><?php echo esc_html( $cats && ! is_wp_error( $cats ) ? $cats[0]->name : __( 'Journal', 'mindsp-pdf-blog' ) ); ?> — <?php echo esc_html( str_pad( (string) $id, 3, '0', STR_PAD_LEFT ) ); ?></span>
<i></i><b><?php echo esc_html( $title ); ?></b><span><?php echo esc_html( mspdb_author( $id ) ); ?></span>
			<?php } ?>
</a>
<div><h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h3>
<small>
		<?php
		echo esc_html( get_the_date( 'Y.m.d', $id ) );
		if ( $pages ) {
			echo ' · ' . esc_html( sprintf( /* translators: %d: PDF page count. */ _n( '%d page', '%d pages', $pages, 'mindsp-pdf-blog' ), $pages ) );
		}
		?>
</small>
		<?php
		if ( mspdb_summary( $id ) ) :
			?>
			<p><?php echo esc_html( wp_trim_words( mspdb_summary( $id ), 28 ) ); ?></p><?php endif; ?>
<a class="mspdb-read" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Read article', 'mindsp-pdf-blog' ); ?></a></div>
</article>
<?php endforeach; ?></div>
	<?php
}

/**
 * Build an archive or a shortcode collection.
 *
 * @param array|string $atts Shortcode attributes.
 * @param bool         $archive Use the main archive query.
 * @return string
 */
function mspdb_library( $atts = array(), $archive = false ) {
	static $index = 0;
	++$index;
	$view = 'mspdb_view' . $index;
	$key  = 'mspdb_page' . $index;
	$args = shortcode_atts(
		array(
			'layout'   => 'grid',
			'columns'  => 2,
			'limit'    => 12,
			'category' => '',
		),
		$atts,
		'mspdb_blog'
	);
	// Public, bookmarkable navigation. This reads published material and never changes state.
	$choice  = filter_input( INPUT_GET, $view, FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR );
	$layout  = 'list' === ( is_string( $choice ) ? sanitize_key( $choice ) : $args['layout'] ) ? 'list' : 'grid';
	$page    = $archive ? absint( get_query_var( 'paged' ) ) : absint( filter_input( INPUT_GET, $key, FILTER_VALIDATE_INT ) );
	$page    = max( 1, min( 100000, $page ) );
	$options = array(
		'post_type'      => 'mindsp_pdf',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, min( 48, absint( $args['limit'] ) ) ),
		'paged'          => $page,
		'orderby'        => array(
			'date' => 'DESC',
			'ID'   => 'DESC',
		),
	);
	if ( $args['category'] ) {
		$options['mspdb_cat'] = sanitize_title( $args['category'] );
	}
	$query = $archive ? $GLOBALS['wp_query'] : new WP_Query( $options );
	ob_start();
	if ( ! wp_style_is( 'mspdb', 'done' ) ) {
		wp_enqueue_style( 'mspdb', MSPDB_URL . 'journal.css', array(), '1.0.6' );
		wp_print_styles( 'mspdb' );
	}
	?>
<section class="mspdb">
<nav class="mspdb-nav">
	<?php if ( $archive ) : ?>
<a href="<?php echo esc_url( get_post_type_archive_link( 'mindsp_pdf' ) ); ?>"><?php esc_html_e( 'All articles', 'mindsp-pdf-blog' ); ?></a>
		<?php
		$cats = get_terms( array( 'taxonomy' => 'mspdb_cat' ) ); if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $cat ) {
				?>
<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
				<?php
			}
		} endif;
	?>
<span></span>
	<?php
	foreach ( array(
		'grid' => __( 'Grid', 'mindsp-pdf-blog' ),
		'list' => __( 'List', 'mindsp-pdf-blog' ),
	) as $mode => $label ) :
		?>
<a 
		<?php
		if ( $mode === $layout ) {
			echo 'aria-current="true"';
		}
		?>
href="<?php echo esc_url( add_query_arg( $view, $mode ) ); ?>"><?php echo esc_html( $label ); ?></a>
<?php endforeach; ?></nav>
	<?php
	mspdb_cards( $query, $layout, max( 1, min( 4, absint( $args['columns'] ) ) ) );
	$links = array(
		'current' => $page,
		'total'   => $query->max_num_pages,
		'type'    => 'list',
	);
	if ( ! $archive ) {
		$links['base'] = str_replace( '99999999', '%#%', esc_url_raw( add_query_arg( $key, 99999999 ) ) );
	}
	echo wp_kses_post( (string) paginate_links( $links ) );
	?>
	</section>
	<?php
	return ob_get_clean();
}
/**
 * Upgrade old tags when rendering posts or widgets, without taking a generic
 * shortcode name from another plugin. Leave escaped examples unchanged.
 *
 * @param string $content WordPress content.
 * @return string
 */
function mspdb_legacy_content( $content ) {
	if ( ! is_string( $content ) || ! str_contains( $content, 'pdf_blog' ) || shortcode_exists( 'pdf_blog' ) ) {
		return $content;
	}
	return preg_replace( '~(?<!\[)\[(/?)pdf_blog(?=[\s/\]])~', '[$1mspdb_blog', $content );
}
add_filter( 'the_content', 'mspdb_legacy_content', 8 );
add_filter( 'widget_text_content', 'mspdb_legacy_content', 8 );
add_filter( 'widget_block_content', 'mspdb_legacy_content', 8 );
add_shortcode(
	'mspdb_blog',
	static function ( $atts ) {
		return mspdb_library( $atts );
	}
);

/**
 * Render the current publication.
 *
 * @param int $id Article ID.
 */
function mspdb_single( $id ) {
	?>
<article class="mspdb"><h1><?php echo esc_html( get_the_title( $id ) ); ?></h1>
	<?php
	if ( post_password_required( $id ) ) {
		echo get_the_password_form( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core form.
		echo '</article>';
		return;
	}
	?>
<small><?php echo esc_html( mspdb_author( $id ) . ' · ' . get_the_date( 'Y.m.d', $id ) ); ?></small>
<p><?php echo esc_html( mspdb_summary( $id ) ); ?></p>
	<?php
	$pdf = absint( mspdb_meta( $id, 'pdf' ) );
	if ( has_action( 'mspdb_custom_reader' ) ) {
		do_action( 'mspdb_custom_reader', $id );
	} elseif ( mspdb_valid( $pdf ) ) {
		$url = wp_get_attachment_url( $pdf );
		?>
<section class="mspdb-reader" data-url="<?php echo esc_url( $url ); ?>" data-error="<?php esc_attr_e( 'Unable to display PDF.', 'mindsp-pdf-blog' ); ?>">
<div class="mspdb-tools">
		<?php
		foreach ( array(
			'prev' => array( '‹', __( 'Previous page', 'mindsp-pdf-blog' ) ),
			'next' => array( '›', __( 'Next page', 'mindsp-pdf-blog' ) ),
			'out'  => array( '−', __( 'Zoom out', 'mindsp-pdf-blog' ) ),
			'in'   => array( '+', __( 'Zoom in', 'mindsp-pdf-blog' ) ),
			'full' => array( '⛶', __( 'Full screen', 'mindsp-pdf-blog' ) ),
		) as $key => $tool ) :
			?>
<button type="button" data-act="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $tool[1] ); ?>"><?php echo esc_html( $tool[0] ); ?></button>
											<?php
											if ( 'prev' === $key ) :
												?>
												<output>…</output>
												<?php
endif;
			endforeach;
		?>
		<?php
		if ( ! mspdb_opt( 'hide' ) ) :
			?>
			<a href="<?php echo esc_url( $url ); ?>" download><?php esc_html_e( 'Download', 'mindsp-pdf-blog' ); ?></a><?php endif; ?>
</div>
<div class="mspdb-scroll" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'PDF pages', 'mindsp-pdf-blog' ); ?>"></div>
</section>
<p><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open original PDF in a new tab', 'mindsp-pdf-blog' ); ?></a></p>
			<?php
	} else {
		esc_html_e( 'PDF unavailable.', 'mindsp-pdf-blog' );
	}
	if ( 'publish' === get_post_status( $id ) ) {
		if ( mspdb_opt( 'share' ) && ! get_post_field( 'post_password', $id ) ) {
			$link = rawurlencode( get_permalink( $id ) );
			?>
<nav class="mspdb-nav"><?php esc_html_e( 'Share', 'mindsp-pdf-blog' ); ?>
<a rel="noopener noreferrer nofollow" target="_blank" href="<?php echo esc_url( 'https://twitter.com/intent/tweet?url=' . $link ); ?>">X</a>
<a rel="noopener noreferrer nofollow" target="_blank" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . $link ); ?>">Facebook</a></nav>
			<?php
		}
		$terms = wp_get_post_terms( $id, 'mspdb_cat', array( 'fields' => 'slugs' ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$related        = new WP_Query(
				array(
					'post_type'      => 'mindsp_pdf',
					'post_status'    => 'publish',

					'mspdb_cat'      => implode( ',', $terms ),
					'posts_per_page' => 4,
					'no_found_rows'  => true,
				)
			);
			$related->posts = array_slice(
				array_filter(
					$related->posts,
					static function ( $entry ) use ( $id ) {
						return $entry->ID !== $id;
					}
				),
				0,
				3
			);
			if ( $related->posts ) {
				?>
<h2><?php esc_html_e( 'Related articles', 'mindsp-pdf-blog' ); ?></h2>
					<?php
					mspdb_cards( $related, 'grid', 3 );
			}
		}
	}
	?>
	</article>
	<?php
}


/**
 * Check if this article requests noindex.
 *
 * @return bool
 */
function mspdb_noindex() {
	return is_singular( 'mindsp_pdf' ) && mspdb_opt( 'noindex' );
}
add_filter(
	'wp_robots',
	function ( $rules ) {
		if ( mspdb_noindex() ) {
			unset( $rules['index'] );
			$rules['noindex'] = true;
		}
		return $rules;
	}
);
foreach ( array( 'wpseo_robots_array', 'rank_math/frontend/robots' ) as $mspdb_hook ) {
	add_filter(
		$mspdb_hook,
		function ( $rules ) {
			if ( mspdb_noindex() && is_array( $rules ) ) {
				$rules['index'] = 'noindex';
			}
			return $rules;
		}
	);
}
add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'mindsp_pdf' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || ! apply_filters( 'mspdb_description', true ) ) {
			return;
		}
		$summary = mspdb_summary( get_queried_object_id() );
		if ( $summary ) {
			echo '<meta name="description" content="' . esc_attr( $summary ) . '">' . "\n";
		}
	}
);
add_filter(
	'robots_txt',
	function ( $text, $visible ) {
		if ( ! $visible || ! mspdb_opt( 'bots' ) || ! get_option( 'permalink_structure' ) ) {
			return $text;
		}
		$path = wp_parse_url( get_post_type_archive_link( 'mindsp_pdf' ), PHP_URL_PATH );
		if ( ! $path || '/' === $path || str_contains( $path, "\n" ) ) {
			return $text;
		}
		$copy   = '';
		$active = false;
		$rules  = false;
		foreach ( preg_split( '/\R/', $text ) as $row ) {
			$row = trim( explode( '#', $row )[0] );
			if ( preg_match( '/^user-agent\s*:\s*(.+)$/i', $row, $m ) ) {
				if ( $rules ) {
					$active = false;
					$rules  = false;
				}
				$active = $active || '*' === trim( $m[1] );
			} elseif ( '' !== $row ) {
				$rules = true;
				if ( $active && preg_match( '/^(allow|disallow|crawl-delay)\s*:/i', $row ) ) {
					$copy .= $row . "\n";
				}
			}
		}
		foreach ( array( 'GPTBot', 'ClaudeBot', 'Google-Extended' ) as $agent ) {
			if ( ! preg_match( '/^\h*user-agent\h*:\h*' . preg_quote( $agent, '/' ) . '\h*(?:#.*)?\r?$/im', $text ) ) {
				$text .= "\nUser-agent: " . $agent . "\n" . $copy . 'Disallow: ' . trailingslashit( $path ) . "\n";
			}
		}
		return $text;
	},
	99,
	2
);

// Keep a custom Yoast description, otherwise use the article summary.
add_filter(
	'wpseo_metadesc',
	static function ( $description ) {
		if ( is_singular( 'mindsp_pdf' ) && ! $description ) {
			return mspdb_summary( get_queried_object_id() );
		}
		return $description;
	}
);
