<?php
/**
 * 404: top tasks + search.
 *
 * @package nvhc
 */

get_header();
?>
<main id="main">
	<?php nvhc_page_header( __( 'We can’t find that page', 'nvhc' ), __( 'The page may have moved. These links can help you get where you need to go.', 'nvhc' ) ); ?>
	<div class="nvhc-container nvhc-main">
		<div style="max-width:40rem;margin-bottom:var(--nvhc-space-5)"><?php nvhc_search_form( 'nvhc-search-404' ); ?></div>
		<?php echo do_shortcode( '[nvhc_task_tiles]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
</main>
<?php
get_footer();
