<?php
/**
 * Seed demo pages, menus and settings. Idempotent (matches by slug).
 * Run: tools/wp --path=wordpress eval-file scripts/seed-pages.php
 *
 * Content rules: facts only from the RFP (NVHC_Website_Requirements_FatElephant.pdf) or the
 * verified NVHC public website. No testimonials, hours, insurance policies or legal claims invented.
 * Elementor pages use CLASSIC widgets only (heading, text-editor, shortcode, button).
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}

// ---- Settings (main phone verified from https://www.nevadahealthcenters.org/ header, 2026-11-25) ----
$opts               = get_option( 'nvhc_core_settings', array() );
$opts['main_phone'] = '800.787.2568';
foreach ( array( 'mychart_url', 'careers_url', 'donate_url' ) as $k ) {
	$opts[ $k ] = $opts[ $k ] ?? ''; // Unverified: stay empty (links hidden).
}
update_option( 'nvhc_core_settings', $opts );

$eid = function () {
	return substr( md5( uniqid( '', true ) ), 0, 7 );
};
$w   = function ( $type, $settings ) use ( $eid ) {
	return array( 'id' => $eid(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => array() );
};
$h   = fn( $text, $tag = 'h2' ) => $w( 'heading', array( 'title' => $text, 'header_size' => $tag ) );
$t   = fn( $html ) => $w( 'text-editor', array( 'editor' => $html ) );
$sc  = fn( $code ) => $w( 'shortcode', array( 'shortcode' => $code ) );
$scc = fn( $code, $class ) => $w( 'shortcode', array( 'shortcode' => $code, '_css_classes' => $class ) ); // shortcode widget with a CSS class hook
$sec = function ( $classes, array $widgets ) use ( $eid ) {
	return array( 'id' => $eid(), 'elType' => 'container', 'settings' => array( 'content_width' => 'boxed', 'css_classes' => 'nvhc-el-section ' . $classes, 'flex_direction' => 'column' ), 'elements' => $widgets );
};

/** Create/update a page. */
$page = function ( $slug, $title, $content = '', $parent = 0, $elementor = null, $excerpt = '' ) {
	$existing = get_page_by_path( $parent ? get_post_field( 'post_name', $parent ) . '/' . $slug : $slug );
	$data     = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_parent' => $parent, 'post_content' => $content, 'post_excerpt' => $excerpt );
	if ( $existing ) {
		$data['ID'] = $existing->ID;
	}
	$id = wp_insert_post( wp_slash( $data ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_nvhc_demo_data', '1' );
	if ( $elementor ) {
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $id, '_wp_page_template', 'default' );
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elementor ) ) );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	WP_CLI::log( "page {$slug}: {$id}" );
	return $id;
};

$facts = '<ul class="nvhc-facts"><li class="nvhc-fact"><strong>20</strong> health centers</li><li class="nvhc-fact"><strong>5</strong> mobile programs</li><li class="nvhc-fact"><strong>7</strong> WIC offices</li><li class="nvhc-fact"><strong>1977</strong> serving Nevada since</li></ul>';

// ---- Home (DS §7 order) ----
$home = $page(
	'home',
	'Home',
	'',
	0,
	array(
		$sec( 'nvhc-hero', array( $t( '<p class="nvhc-eyebrow nvhc-eyebrow--on-dark">Community health care since 1977</p>' ), $h( 'Health care for you and your family, <em>close to home.</em>', 'h1' ), $t( '<p class="nvhc-lead">Nevada Health Centers offers family medicine, dental care, behavioral health and pharmacy services across Nevada.</p>' ), $scc( '[nvhc_hero_art]', 'nvhc-hero-art' ), $scc( '[nvhc_task_tiles]', 'nvhc-hero-actions' ) ) ),
		$sec( '', array( $h( 'Find care near you' ), $sc( '[nvhc_quick_find]' ) ) ),
		$sec( 'nvhc-bg-stone', array( $h( 'Our services' ), $sc( '[nvhc_services]' ) ) ),
		$sec( 'nvhc-bg-green nvhc-split', array( $h( 'Ready to make an appointment?' ), $sc( '[nvhc_appointment_options layout="compact"]' ) ) ),
		$sec( 'nvhc-split', array( $h( 'Insurance and paying for care' ), $t( '<div class="nvhc-options" style="list-style:none"><div class="nvhc-option"><h3>We accept</h3><p>Medicaid, Medicare, Nevada Check Up and most private insurance.</p><p><a href="/insurance-payment/">Insurance &amp; Payment</a></p></div><div class="nvhc-option"><h3>Uninsured or underinsured?</h3><p>Nevada Health Centers offers a sliding-fee discount program.</p><p><a href="/insurance-payment/sliding-fee-discount/">Learn about the Sliding-Fee Discount</a></p></div></div>' ) ) ),
		$sec( 'nvhc-bg-sand nvhc-split', array( $h( 'Caring for Nevada since 1977' ), $t( '<p>Nevada Health Centers is a nonprofit Federally Qualified Health Center with health centers, mobile programs and WIC offices across the state.</p>' . $facts . '<p><a href="/locations/?type%5B%5D=mobile-program">See our mobile programs</a></p>' ) ) ),
		$sec( 'nvhc-bg-brown nvhc-split', array( $h( 'Support care for every Nevadan' ), $t( '<p>Nevada Health Centers is a nonprofit community health center. Your gift supports our work.</p>' ), $t( '<p><a class="nvhc-btn nvhc-btn--donate-solid" href="/donate/">Donate</a></p>' ) ) ),
		$sec( '', array( $sc( '[nvhc_latest_news count="3"]' ) ) ),
	)
);

// ---- Insurance & Payment (Elementor) + Sliding-Fee child (plain) ----
$ins = $page(
	'insurance-payment',
	'Insurance & Payment',
	'',
	0,
	array(
		$sec( 'nvhc-bg-sand', array( $h( 'Insurance & Payment', 'h1' ), $t( '<p class="nvhc-lead">Information about insurance and paying for your care at Nevada Health Centers.</p>' ) ) ),
		$sec( 'nvhc-split', array( $h( 'Insurance we accept' ), $t( '<p>Nevada Health Centers accepts Medicaid, Medicare, Nevada Check Up and most private insurance.</p><p>Not sure if your plan is accepted? Call us at [nvhc_main_phone] before your visit.</p>' ) ) ),
		$sec( 'nvhc-bg-green nvhc-split', array( $h( 'Sliding-fee discount program' ), $t( '<p>If you are uninsured or underinsured, you may be able to pay less through the sliding-fee discount program.</p><p><a href="/insurance-payment/sliding-fee-discount/">Learn about the Sliding-Fee Discount</a></p>' ) ) ),
		$sec( '', array( $t( '<div class="nvhc-notice"><strong>Demonstration note:</strong> detailed payment, billing and eligibility information will be added from NVHC-approved content.</div>' ) ) ),
	)
);
$page( 'sliding-fee-discount', 'Sliding-Fee Discount Program', '<p>Nevada Health Centers offers a sliding-fee discount program for patients who qualify.</p><h2>How to find out if you qualify</h2><p>Call us at [nvhc_main_phone] and ask about the sliding-fee discount program.</p><div class="nvhc-notice"><strong>Demonstration note:</strong> eligibility rules and required documents will be added from NVHC-approved content. They are not shown here so that no policy is misstated.</div>', $ins, null, 'Help paying for care if you are uninsured or underinsured.' );

// ---- About (Elementor) ----
$page(
	'about',
	'About NVHC',
	'',
	0,
	array(
		$sec( 'nvhc-bg-sand', array( $h( 'About Nevada Health Centers', 'h1' ), $t( '<p class="nvhc-lead">A nonprofit Federally Qualified Health Center serving Nevada since 1977.</p>' ) ) ),
		$sec( 'nvhc-split', array( $h( 'Who we are' ), $t( '<p>Nevada Health Centers operates 20 health centers, 5 mobile programs and 7 WIC offices. Services include family medicine, dentistry, behavioral health and pharmacy.</p><p>We accept Medicaid, Medicare, Nevada Check Up and most private insurance, and offer a sliding-fee discount program.</p>' . $facts ) ) ),
		$sec( 'nvhc-bg-stone nvhc-split', array( $h( 'Mobile programs' ), $t( '<p>Our mobile programs are the Ronald McDonald Care Mobile, the Mammovan, the Nevada Children’s Health Project, the Mobile Medical Unit and the Mobile Dental Unit.</p>' ) ) ),
	)
);

// ---- Donate (Elementor) ----
$page(
	'donate',
	'Donate',
	'',
	0,
	array(
		$sec( 'nvhc-bg-brown', array( $h( 'Support Nevada Health Centers', 'h1' ), $t( '<p class="nvhc-lead">Nevada Health Centers is a nonprofit community health center. Your gift supports care for patients and families across Nevada.</p>' ) ) ),
		$sec( 'nvhc-split', array( $h( 'Ways to give' ), $sc( '[nvhc_donate_link]' ), $t( '<p>Questions about giving? Call [nvhc_main_phone].</p>' ) ) ),
	)
);

// ---- Plain pages ----
$page( 'request-an-appointment', 'Request an Appointment', '[nvhc_appointment_options]<h2>Before your visit</h2><p>Have these ready when you call:</p><ul class="nvhc-checklist"><li>Your insurance card, if you have one</li><li>A photo ID</li><li>Any questions you want to ask</li></ul><p>No insurance? Ask about our <a href="/insurance-payment/sliding-fee-discount/">sliding-fee discount program</a>.</p>', 0, null, 'Call your health center to make an appointment. Appointments are not booked through this website.' );
$page( 'contact-us', 'Contact Us', '<div class="nvhc-contact-layout"><div><h2>Send us a message</h2><p>For general questions, feedback, giving and media enquiries. For appointments or medical questions, please call.</p>[nvhc_contact_form]</div><aside class="nvhc-aside" aria-label="Other ways to reach us"><h2>Call us</h2><p>Appointments: [nvhc_main_phone]</p><p><a href="/locations/">Find a location</a> for the address of each health center.</p><h2>Medical emergency?</h2><p>Call 911. This form is not monitored for urgent requests.</p><h2>How we handle this form</h2><ul><li>We ask only for your name, email, a topic and your message.</li><li>Messages that look like they contain health or identity details are stopped before they are sent.</li><li>Where messages are delivered and how long they are kept will be agreed with NVHC before launch.</li></ul><div class="nvhc-notice"><strong>Demonstration note:</strong> in this demo, messages are checked but not sent or stored.</div></aside></div>', 0, null, 'How to reach Nevada Health Centers.' );
$page( 'patient-portal', 'Patient Portal', '<p class="nvhc-lead">Existing patients will use MyChart to sign in to their health record.</p><div class="nvhc-notice"><strong>Demonstration placeholder:</strong> on the live site, every Patient Portal link opens NVHC\'s official MyChart sign-in page in a new window. NVHC staff set that address in <em>Settings → NVHC settings</em>; no code change is needed. This website does not handle patient records.</div><p>To make an appointment now, call [nvhc_main_phone].</p>', 0, null, 'Sign in to MyChart to manage your care.' );
$page( 'careers', 'Careers', '<p class="nvhc-lead">Join the team caring for communities across Nevada.</p><div class="nvhc-notice"><strong>Demonstration placeholder:</strong> on the live site, the Careers link opens NVHC\'s job listings on its recruiting system. NVHC staff set that address in <em>Settings → NVHC settings</em>.</div>', 0, null, 'Work at Nevada Health Centers.' );
$page( 'accessibility-statement', 'Accessibility Statement', '<p>We want this website to be usable by everyone. This demonstration site is being built to meet the Web Content Accessibility Guidelines (WCAG) 2.1 Level AA, applying WCAG 2.2 practices where feasible.</p><p>Accessibility is tested with automated tools and by hand (keyboard and screen reader). We do not rely on an accessibility overlay.</p><p>If something on this site is hard to use, please call [nvhc_main_phone] and tell us.</p><div class="nvhc-notice"><strong>Demonstration note:</strong> this statement is provisional. A formal accessibility report will be produced before launch.</div>' );
$page( 'espanol', 'Información en español', '<div lang="es"><p class="nvhc-lead">Estamos preparando la versión en español de este sitio web.</p><p>Esta es una demostración. La traducción completa del sitio todavía no está disponible.</p><h2>Citas</h2><p>Llame al [nvhc_main_phone].</p><p><a href="/locations/">Buscar una ubicación</a> (página en inglés)</p></div><div class="nvhc-notice" lang="en"><strong>Demonstration note:</strong> the Spanish translation approach (D-T2) is not decided yet. This page is an honest entry point and needs human review before publication.</div>' );

// ---- Elementor kit global colours + typography: Design System V3 "Sierra Editorial" (provisional) ----
$kit = (int) get_option( 'elementor_active_kit' );
if ( $kit ) {
	$ks                  = get_post_meta( $kit, '_elementor_page_settings', true );
	$ks                  = is_array( $ks ) ? $ks : array();
	$ks['system_colors'] = array(
		array( '_id' => 'primary', 'title' => 'Primary (Forest 700, V3 provisional)', 'color' => '#1F4F40' ),
		array( '_id' => 'secondary', 'title' => 'Secondary (Forest 800)', 'color' => '#173E33' ),
		array( '_id' => 'text', 'title' => 'Text', 'color' => '#22282A' ),
		array( '_id' => 'accent', 'title' => 'Accent (Clay 700, donate)', 'color' => '#8E3B2A' ),
	);
	$ks['custom_colors'] = array(
		array( '_id' => 'nvhcink', 'title' => 'Ink (Forest 950)', 'color' => '#0E1F1A' ),
		array( '_id' => 'nvhclinen', 'title' => 'Stone', 'color' => '#F1ECE2' ),
		array( '_id' => 'nvhcmist', 'title' => 'Ivory (site background)', 'color' => '#FAF7F0' ),
		array( '_id' => 'nvhcgold', 'title' => 'Champagne 500 (rules/decor only)', 'color' => '#B89B5E' ),
		array( '_id' => 'nvhcpine950', 'title' => 'Forest 950', 'color' => '#0E1F1A' ),
	);
	update_post_meta( $kit, '_elementor_page_settings', $ks );
}

// ---- Front page ----
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );

// ---- Menus ----
$menu = function ( $name, $location, array $items ) {
	$m = wp_get_nav_menu_object( $name );
	if ( $m ) {
		wp_delete_nav_menu( $m->term_id );
	}
	$mid = wp_create_nav_menu( $name );
	foreach ( $items as $it ) {
		$parent = wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
		foreach ( $it[2] ?? array() as $child ) {
			wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $child[0], 'menu-item-url' => $child[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-parent-id' => $parent ) );
		}
	}
	$locs              = get_theme_mod( 'nav_menu_locations', array() );
	$locs[ $location ] = $mid;
	set_theme_mod( 'nav_menu_locations', $locs );
};
$u   = fn( $path ) => $path; // Relative: works with any forwarded host/port.
$svc = array( array( 'All services', $u( '/services/' ) ), array( 'Family Medicine', $u( '/services/family-medicine/' ) ), array( 'Dental', $u( '/services/dental/' ) ), array( 'Behavioral Health', $u( '/services/behavioral-health/' ) ), array( 'Pharmacy', $u( '/services/pharmacy/' ) ) );
$pat = array( array( 'Request an Appointment', $u( '/request-an-appointment/' ) ), array( 'Patient Portal', $u( '/patient-portal/' ) ), array( 'Insurance & Payment', $u( '/insurance-payment/' ) ), array( 'Sliding-Fee Discount', $u( '/insurance-payment/sliding-fee-discount/' ) ), array( 'Pharmacy', $u( '/services/pharmacy/' ) ) );
$abt = array( array( 'About NVHC', $u( '/about/' ) ), array( 'Contact Us', $u( '/contact-us/' ) ), array( 'Donate', $u( '/donate/' ) ) );
$menu( 'NVHC Primary', 'nvhc-primary', array( array( 'Find a Location', $u( '/locations/' ) ), array( 'Find a Provider', $u( '/providers/' ) ), array( 'Services', '#', $svc ), array( 'Patients & Visitors', '#', $pat ), array( 'About NVHC', '#', $abt ) ) );
$menu( 'NVHC Footer Find Care', 'nvhc-footer-1', array( array( 'Find a Location', $u( '/locations/' ) ), array( 'Find a Provider', $u( '/providers/' ) ), array( 'Services', $u( '/services/' ) ), array( 'Mobile Programs', $u( '/locations/?type%5B%5D=mobile-program' ) ), array( 'WIC Offices', $u( '/locations/?type%5B%5D=wic-office' ) ) ) );
$menu( 'NVHC Footer Patients', 'nvhc-footer-2', $pat );
$menu( 'NVHC Footer About', 'nvhc-footer-3', array( array( 'About NVHC', $u( '/about/' ) ), array( 'Contact Us', $u( '/contact-us/' ) ) ) );
$menu( 'NVHC Footer Get Involved', 'nvhc-footer-4', array( array( 'Donate', $u( '/donate/' ) ), array( 'Careers', $u( '/careers/' ) ), array( 'Contact Us', $u( '/contact-us/' ) ) ) );
$menu( 'NVHC Legal', 'nvhc-legal', array( array( 'Accessibility Statement', $u( '/accessibility-statement/' ) ) ) );

// Regenerate Elementor CSS. clear_cache() alone leaves stale "file exists" metadata, so pages
// link to a missing post-N.css and Elementor containers render unstyled (found in visual QA).
\Elementor\Plugin::$instance->files_manager->clear_cache();
foreach ( array( 'home', 'about', 'donate', 'insurance-payment' ) as $slug ) {
	$p = get_page_by_path( $slug );
	if ( $p ) {
		\Elementor\Core\Files\CSS\Post::create( $p->ID )->update();
	}
}
WP_CLI::success( 'Pages, menus and settings seeded; Elementor CSS regenerated.' );
