<?php
/**
 * Primary navigation: disclosure-button pattern (click to open, Esc to close).
 * Parent items with children render as <button>; without JS, sub-menus are shown as plain lists.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Walker for the primary menu. */
class NVHC_Nav_Walker extends Walker_Nav_Menu {

	/** Counter for unique sub-menu IDs. */
	private static $count = 0;

	/** Current sub-menu id. */
	private $sub_id = '';

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu" id="' . esc_attr( $this->sub_id ) . '">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes      = empty( $item->classes ) ? array() : (array) $item->classes;
		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$li_classes   = array_intersect( $classes, array( 'menu-item-has-children', 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent' ) );
		$output      .= '<li class="' . esc_attr( implode( ' ', $li_classes ) ) . '">';
		$title        = apply_filters( 'the_title', $item->title, $item->ID );
		if ( $has_children && 0 === $depth ) {
			self::$count++;
			$this->sub_id = 'nvhc-sub-' . self::$count;
			$output      .= sprintf( '<button type="button" class="nvhc-nav__toggle" aria-expanded="false" aria-controls="%s">%s</button>', esc_attr( $this->sub_id ), esc_html( $title ) );
			return;
		}
		$current  = in_array( 'current-menu-item', $classes, true ) ? ' aria-current="page"' : '';
		$external = ! empty( $item->target ) && '_blank' === $item->target;
		$output  .= sprintf(
			'<a href="%s"%s%s>%s%s</a>',
			esc_url( $item->url ),
			$current,
			$external ? ' target="_blank" rel="noopener"' : '',
			esc_html( $title ),
			$external ? '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new window)', 'nvhc' ) . '</span><span aria-hidden="true"> ↗</span>' : ''
		);
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}

/** Render the primary menu. */
function nvhc_primary_menu() {
	if ( ! has_nav_menu( 'nvhc-primary' ) ) {
		return;
	}
	wp_nav_menu(
		array(
			'theme_location' => 'nvhc-primary',
			'container'      => false,
			'menu_class'     => 'nvhc-nav__list',
			'menu_id'        => 'nvhc-primary-list',
			'walker'         => new NVHC_Nav_Walker(),
			'depth'          => 2,
			'fallback_cb'    => false,
		)
	);
}

/** Simple list menu (footer, legal). */
function nvhc_list_menu( $location ) {
	if ( ! has_nav_menu( $location ) ) {
		return;
	}
	wp_nav_menu(
		array(
			'theme_location' => $location,
			'container'      => false,
			'depth'          => 1,
			'fallback_cb'    => false,
		)
	);
}
