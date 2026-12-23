<?php
/** Standalone journal.
 *
 * @package MindspPDFBlog
 */

defined( 'ABSPATH' ) || exit;
if ( wp_is_block_theme() ) {
	ob_start();
	block_template_part( 'header' );
	$mspdb_header = ob_get_clean();
	ob_start();
	block_template_part( 'footer' );
	$mspdb_footer = ob_get_clean();
	?><!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?>><?php wp_body_open(); ?><div class="wp-site-blocks">
	<?php
	echo $mspdb_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered WordPress template part.
} else {
	get_header();
}
?>
<main id="main" class="mspdb-main">
<?php if ( mspdb_journal() ) { ?>
<h1><?php echo esc_html( is_tax() ? single_term_title( '', false ) : __( 'Journal', 'mindsp-pdf-blog' ) ); ?></h1>
	<?php
	echo mspdb_library( array(), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered and escaped by mspdb_library.
} elseif ( have_posts() ) {
	the_post();
	mspdb_single( get_the_ID() );
}
?>
</main>
<?php
if ( wp_is_block_theme() ) {
	echo $mspdb_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered WordPress template part.
	?>
	</div><?php wp_footer(); ?></body></html>
	<?php
} else {
	get_footer();
}
