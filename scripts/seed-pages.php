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

// ---- Spanish (demo, automated-quality; RFP 16). Phrase map for Elementor layouts and menu labels. ----
// Longest phrases win (strtr), so whole sentences are matched before shorter fragments.
$es_phrases = array(
	// Home
	'Community health care since 1977'                       => 'Atención médica comunitaria desde 1977',
	'Health care for you and your family, <em>close to home.</em>' => 'Atención médica para usted y su familia, <em>cerca de casa.</em>',
	'Nevada Health Centers offers family medicine, dental care, behavioral health and pharmacy services across Nevada.' => 'Nevada Health Centers ofrece medicina familiar, atención dental, salud mental y servicios de farmacia en todo Nevada.',
	'Find care near you'                                     => 'Encuentre atención cerca de usted',
	'Our services'                                           => 'Nuestros servicios',
	'Ready to make an appointment?'                          => '¿Listo para hacer una cita?',
	'Insurance and paying for care'                          => 'Seguro y pago de la atención',
	'>We accept<'                                            => '>Aceptamos<',
	'Medicaid, Medicare, Nevada Check Up and most private insurance.' => 'Medicaid, Medicare, Nevada Check Up y la mayoría de los seguros privados.',
	'>Insurance &amp; Payment<'                              => '>Seguro y pagos<',
	'Uninsured or underinsured?'                             => '¿No tiene seguro o su seguro es limitado?',
	'Nevada Health Centers offers a sliding-fee discount program.' => 'Nevada Health Centers ofrece un programa de descuento según ingresos.',
	'Learn about the Sliding-Fee Discount'                   => 'Información sobre el descuento según ingresos',
	'Caring for Nevada since 1977'                           => 'Cuidando de Nevada desde 1977',
	'Nevada Health Centers is a nonprofit Federally Qualified Health Center with health centers, mobile programs and WIC offices across the state.' => 'Nevada Health Centers es un Centro de Salud Calificado Federalmente, sin fines de lucro, con centros de salud, programas móviles y oficinas de WIC en todo el estado.',
	'</strong> health centers</li>'                          => '</strong> centros de salud</li>',
	'</strong> mobile programs</li>'                         => '</strong> programas móviles</li>',
	'</strong> WIC offices</li>'                             => '</strong> oficinas de WIC</li>',
	'</strong> serving Nevada since</li>'                    => '</strong> sirviendo a Nevada desde</li>',
	'See our mobile programs'                                => 'Vea nuestros programas móviles',
	'Support care for every Nevadan'                         => 'Apoye la atención para todos los habitantes de Nevada',
	'Nevada Health Centers is a nonprofit community health center. Your gift supports our work.' => 'Nevada Health Centers es un centro de salud comunitario sin fines de lucro. Su donación apoya nuestro trabajo.',
	'>Donate<'                                               => '>Donar<',
	// Insurance & Payment
	'Information about insurance and paying for your care at Nevada Health Centers.' => 'Información sobre seguros y el pago de su atención en Nevada Health Centers.',
	'Insurance we accept'                                    => 'Seguros que aceptamos',
	'Nevada Health Centers accepts Medicaid, Medicare, Nevada Check Up and most private insurance.' => 'Nevada Health Centers acepta Medicaid, Medicare, Nevada Check Up y la mayoría de los seguros privados.',
	'Not sure if your plan is accepted? Call us at'          => '¿No sabe si aceptamos su plan? Llámenos al',
	' before your visit.'                                    => ' antes de su visita.',
	'Sliding-fee discount program'                           => 'Programa de descuento según ingresos',
	'If you are uninsured or underinsured, you may be able to pay less through the sliding-fee discount program.' => 'Si no tiene seguro o su seguro es limitado, es posible que pague menos con el programa de descuento según ingresos.',
	'Demonstration note:'                                    => 'Nota de demostración:',
	' detailed payment, billing and eligibility information will be added from NVHC-approved content.' => ' la información detallada sobre pagos, facturación y requisitos se agregará a partir de contenido aprobado por NVHC.',
	// About
	'About Nevada Health Centers'                            => 'Acerca de Nevada Health Centers',
	'A nonprofit Federally Qualified Health Center serving Nevada since 1977.' => 'Un Centro de Salud Calificado Federalmente, sin fines de lucro, al servicio de Nevada desde 1977.',
	'Who we are'                                             => 'Quiénes somos',
	'Nevada Health Centers operates 20 health centers, 5 mobile programs and 7 WIC offices. Services include family medicine, dentistry, behavioral health and pharmacy.' => 'Nevada Health Centers opera 20 centros de salud, 5 programas móviles y 7 oficinas de WIC. Los servicios incluyen medicina familiar, odontología, salud mental y farmacia.',
	'We accept Medicaid, Medicare, Nevada Check Up and most private insurance, and offer a sliding-fee discount program.' => 'Aceptamos Medicaid, Medicare, Nevada Check Up y la mayoría de los seguros privados, y ofrecemos un programa de descuento según ingresos.',
	'Mobile programs'                                        => 'Programas móviles',
	'Our mobile programs are the Ronald McDonald Care Mobile, the Mammovan, the Nevada Children’s Health Project, the Mobile Medical Unit and the Mobile Dental Unit.' => 'Nuestros programas móviles son Ronald McDonald Care Mobile, Mammovan, Nevada Children’s Health Project, Mobile Medical Unit y Mobile Dental Unit.',
	// Donate
	'Support Nevada Health Centers'                          => 'Apoye a Nevada Health Centers',
	'Nevada Health Centers is a nonprofit community health center. Your gift supports care for patients and families across Nevada.' => 'Nevada Health Centers es un centro de salud comunitario sin fines de lucro. Su donación apoya la atención de pacientes y familias en todo Nevada.',
	'Ways to give'                                           => 'Formas de donar',
	'Questions about giving? Call'                           => '¿Preguntas sobre donaciones? Llame al',
);
$es_labels = array(
	'Find a Location' => 'Buscar una ubicación', 'Find a Provider' => 'Buscar un proveedor', 'Services' => 'Servicios', 'All services' => 'Todos los servicios',
	'Family Medicine' => 'Medicina familiar', 'Dental' => 'Dental', 'Behavioral Health' => 'Salud mental', 'Pharmacy' => 'Farmacia',
	'Patients & Visitors' => 'Pacientes y visitantes', 'Request an Appointment' => 'Pedir una cita', 'Patient Portal' => 'Portal del paciente',
	'Insurance & Payment' => 'Seguro y pagos', 'Sliding-Fee Discount' => 'Descuento según ingresos', 'About NVHC' => 'Acerca de NVHC',
	'Contact Us' => 'Contáctenos', 'Donate' => 'Donar', 'Mobile Programs' => 'Programas móviles', 'WIC Offices' => 'Oficinas de WIC',
	'Careers' => 'Empleos', 'Accessibility Statement' => 'Declaración de accesibilidad', 'Home' => 'Inicio',
);
// Same JSON escaping as the stored layout, so phrases match inside _elementor_data.
$es_json_map = array();
foreach ( $es_phrases as $en_text => $es_text ) {
	$es_json_map[ substr( wp_json_encode( $en_text ), 1, -1 ) ] = substr( wp_json_encode( $es_text ), 1, -1 );
}

/** Create/update a page. $es: optional Spanish version (title, excerpt, content). */
$page = function ( $slug, $title, $content = '', $parent = 0, $elementor = null, $excerpt = '', $es = array() ) use ( $es_json_map, $es_labels ) {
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
	$es += array( 'title' => $es_labels[ $title ] ?? '', 'excerpt' => '', 'content' => '' );
	foreach ( array( 'title', 'excerpt', 'content' ) as $f ) {
		'' === $es[ $f ] ? delete_post_meta( $id, '_nvhc_es_' . $f ) : update_post_meta( $id, '_nvhc_es_' . $f, wp_slash( $es[ $f ] ) );
	}
	delete_post_meta( $id, '_nvhc_es_elementor_data' );
	if ( $elementor ) {
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $id, '_wp_page_template', 'default' );
		$json = wp_json_encode( $elementor );
		update_post_meta( $id, '_elementor_data', wp_slash( $json ) );
		update_post_meta( $id, '_nvhc_es_elementor_data', wp_slash( strtr( $json, $es_json_map ) ) ); // Same element IDs: shares the page CSS.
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
$page( 'sliding-fee-discount', 'Sliding-Fee Discount Program', '<p>Nevada Health Centers offers a sliding-fee discount program for patients who qualify.</p><h2>How to find out if you qualify</h2><p>Call us at [nvhc_main_phone] and ask about the sliding-fee discount program.</p><div class="nvhc-notice"><strong>Demonstration note:</strong> eligibility rules and required documents will be added from NVHC-approved content. They are not shown here so that no policy is misstated.</div>', $ins, null, 'Help paying for care if you are uninsured or underinsured.', array( 'title' => 'Programa de descuento según ingresos', 'excerpt' => 'Ayuda para pagar la atención si no tiene seguro o su seguro es limitado.', 'content' => '<p>Nevada Health Centers ofrece un programa de descuento según ingresos para los pacientes que califican.</p><h2>Cómo saber si califica</h2><p>Llámenos al [nvhc_main_phone] y pregunte por el programa de descuento según ingresos.</p><div class="nvhc-notice"><strong>Nota de demostración:</strong> los requisitos y documentos necesarios se agregarán a partir de contenido aprobado por NVHC. No se muestran aquí para no describir mal ninguna política.</div>' ) );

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
$page( 'request-an-appointment', 'Request an Appointment', '[nvhc_appointment_options]<h2>Before your visit</h2><p>Have these ready when you call:</p><ul class="nvhc-checklist"><li>Your insurance card, if you have one</li><li>A photo ID</li><li>Any questions you want to ask</li></ul><p>No insurance? Ask about our <a href="/insurance-payment/sliding-fee-discount/">sliding-fee discount program</a>.</p>', 0, null, 'Call your health center to make an appointment. Appointments are not booked through this website.', array( 'excerpt' => 'Llame a su centro de salud para hacer una cita. Las citas no se reservan a través de este sitio web.', 'content' => '[nvhc_appointment_options]<h2>Antes de su visita</h2><p>Tenga esto a mano cuando llame:</p><ul class="nvhc-checklist"><li>Su tarjeta de seguro, si tiene una</li><li>Una identificación con foto</li><li>Las preguntas que quiera hacer</li></ul><p>¿No tiene seguro? Pregunte por nuestro <a href="/insurance-payment/sliding-fee-discount/">programa de descuento según ingresos</a>.</p>' ) );
$page( 'contact-us', 'Contact Us', '<div class="nvhc-contact-layout"><div><h2>Send us a message</h2><p>For general questions, feedback, giving and media enquiries. For appointments or medical questions, please call.</p>[nvhc_contact_form]</div><aside class="nvhc-aside" aria-label="Other ways to reach us"><h2>Call us</h2><p>Appointments: [nvhc_main_phone]</p><p><a href="/locations/">Find a location</a> for the address of each health center.</p><h2>Medical emergency?</h2><p>Call 911. This form is not monitored for urgent requests.</p><h2>How we handle this form</h2><ul><li>We ask only for your name, email, a topic and your message.</li><li>Messages that look like they contain health or identity details are stopped before they are sent.</li><li>Where messages are delivered and how long they are kept will be agreed with NVHC before launch.</li></ul><div class="nvhc-notice"><strong>Demonstration note:</strong> in this demo, messages are checked but not sent or stored.</div></aside></div>', 0, null, 'How to reach Nevada Health Centers.', array( 'excerpt' => 'Cómo comunicarse con Nevada Health Centers.', 'content' => '<div class="nvhc-contact-layout"><div><h2>Envíenos un mensaje</h2><p>Para preguntas generales, comentarios, donaciones y consultas de prensa. Para citas o preguntas médicas, llámenos.</p>[nvhc_contact_form]</div><aside class="nvhc-aside" aria-label="Otras formas de comunicarse"><h2>Llámenos</h2><p>Citas: [nvhc_main_phone]</p><p><a href="/locations/">Busque una ubicación</a> para ver la dirección de cada centro de salud.</p><h2>¿Emergencia médica?</h2><p>Llame al 911. Este formulario no se revisa para solicitudes urgentes.</p><h2>Cómo tratamos este formulario</h2><ul><li>Solo pedimos su nombre, correo electrónico, un tema y su mensaje.</li><li>Los mensajes que parecen incluir datos de salud o de identidad se detienen antes de enviarse.</li><li>Dónde se entregan los mensajes y cuánto tiempo se guardan se acordará con NVHC antes del lanzamiento.</li></ul><div class="nvhc-notice"><strong>Nota de demostración:</strong> en esta demostración, los mensajes se revisan pero no se envían ni se guardan.</div></aside></div>' ) );
$page( 'patient-portal', 'Patient Portal', '<p class="nvhc-lead">Existing patients will use MyChart to sign in to their health record.</p><div class="nvhc-notice"><strong>Demonstration placeholder:</strong> on the live site, every Patient Portal link opens NVHC\'s official MyChart sign-in page in a new window. NVHC staff set that address in <em>Settings → NVHC settings</em>; no code change is needed. This website does not handle patient records.</div><p>To make an appointment now, call [nvhc_main_phone].</p>', 0, null, 'Sign in to MyChart to manage your care.', array( 'excerpt' => 'Inicie sesión en MyChart para gestionar su atención.', 'content' => '<p class="nvhc-lead">Los pacientes actuales usarán MyChart para entrar a su expediente de salud.</p><div class="nvhc-notice"><strong>Marcador de demostración:</strong> en el sitio real, cada enlace al Portal del paciente abre la página oficial de MyChart de NVHC en una ventana nueva. El personal de NVHC configura esa dirección en <em>Ajustes → NVHC settings</em>; no hace falta cambiar el código. Este sitio web no maneja expedientes de pacientes.</div><p>Para hacer una cita ahora, llame al [nvhc_main_phone].</p>' ) );
$page( 'careers', 'Careers', '<p class="nvhc-lead">Join the team caring for communities across Nevada.</p><div class="nvhc-notice"><strong>Demonstration placeholder:</strong> on the live site, the Careers link opens NVHC\'s job listings on its recruiting system. NVHC staff set that address in <em>Settings → NVHC settings</em>.</div>', 0, null, 'Work at Nevada Health Centers.', array( 'excerpt' => 'Trabaje en Nevada Health Centers.', 'content' => '<p class="nvhc-lead">Únase al equipo que cuida de las comunidades de todo Nevada.</p><div class="nvhc-notice"><strong>Marcador de demostración:</strong> en el sitio real, el enlace de Empleos abre las ofertas de trabajo de NVHC en su sistema de reclutamiento. El personal de NVHC configura esa dirección en <em>Ajustes → NVHC settings</em>.</div>' ) );
$page( 'accessibility-statement', 'Accessibility Statement', '<p>We want this website to be usable by everyone. This demonstration site is being built to meet the Web Content Accessibility Guidelines (WCAG) 2.1 Level AA, applying WCAG 2.2 practices where feasible.</p><p>Accessibility is tested with automated tools and by hand (keyboard and screen reader). We do not rely on an accessibility overlay.</p><p>If something on this site is hard to use, please call [nvhc_main_phone] and tell us.</p><div class="nvhc-notice"><strong>Demonstration note:</strong> this statement is provisional. A formal accessibility report will be produced before launch.</div>', 0, null, '', array( 'content' => '<p>Queremos que todas las personas puedan usar este sitio web. Este sitio de demostración se está creando para cumplir las Pautas de Accesibilidad para el Contenido Web (WCAG) 2.1, nivel AA, y aplica prácticas de WCAG 2.2 cuando es posible.</p><p>La accesibilidad se prueba con herramientas automáticas y a mano (teclado y lector de pantalla). No dependemos de un complemento de accesibilidad superpuesto.</p><p>Si algo de este sitio es difícil de usar, llame al [nvhc_main_phone] y díganos.</p><div class="nvhc-notice"><strong>Nota de demostración:</strong> esta declaración es provisional. Antes del lanzamiento se preparará un informe formal de accesibilidad.</div>' ) );
$page( 'espanol', 'Información en español', '<div lang="es"><p class="nvhc-lead">Puede ver este sitio en español: use el enlace «Español» en la parte superior de cualquier página.</p><h2>Qué está traducido</h2><ul><li>Menús, botones, buscadores de proveedores y ubicaciones, y formularios.</li><li>Páginas principales: inicio, servicios, citas, seguros y pagos, contacto, accesibilidad.</li><li>Especialidades, idiomas y tipos de ubicación.</li></ul><h2>Qué sigue en inglés</h2><ul><li>Los nombres de los centros de salud y de los programas móviles, las direcciones y los nombres de los proveedores.</li><li>Los documentos PDF y los sitios externos (por ejemplo, MyChart).</li></ul><p>Esta traducción es automática y forma parte de la demostración. Antes del lanzamiento, el contenido importante será revisado por personas que hablan español.</p><h2>Citas</h2><p>Llame al [nvhc_main_phone].</p></div><div class="nvhc-notice" lang="en"><strong>Demonstration note:</strong> the production translation tool (D-T2) is still to be chosen. This demo uses translation files and Spanish fields that staff can edit, and discloses what is not translated (RFP 16).</div>', 0, null, '', array( 'title' => 'Información en español' ) );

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
$menu = function ( $name, $location, array $items ) use ( $es_labels ) {
	$m = wp_get_nav_menu_object( $name );
	if ( $m ) {
		wp_delete_nav_menu( $m->term_id );
	}
	$mid = wp_create_nav_menu( $name );
	foreach ( $items as $it ) {
		$parent = wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
		if ( isset( $es_labels[ $it[0] ] ) ) {
			update_post_meta( $parent, '_nvhc_es_title', $es_labels[ $it[0] ] );
		}
		foreach ( $it[2] ?? array() as $child ) {
			$cid = wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $child[0], 'menu-item-url' => $child[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-parent-id' => $parent ) );
			if ( isset( $es_labels[ $child[0] ] ) ) {
				update_post_meta( $cid, '_nvhc_es_title', $es_labels[ $child[0] ] );
			}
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

// ---- Spanish for imported records (terms, services, fictional provider bio). Falls back to English when missing. ----
$es_terms = array(
	'nvhc_specialty'     => array( 'Clinical Pharmacy' => 'Farmacia clínica', 'Family Medicine' => 'Medicina familiar', 'General Dentistry' => 'Odontología general', 'Licensed Clinical Social Work' => 'Trabajo social clínico', 'Marriage and Family Therapy' => 'Terapia matrimonial y familiar', 'Pediatrics' => 'Pediatría' ),
	'nvhc_language'      => array( 'English' => 'Inglés', 'Spanish' => 'Español' ),
	'nvhc_population'    => array( 'Adults' => 'Adultos', 'Children' => 'Niños', 'Teens' => 'Adolescentes' ),
	'nvhc_location_type' => array( 'Health Center' => 'Centro de salud', 'Mobile Program' => 'Programa móvil', 'WIC Office' => 'Oficina de WIC' ),
);
foreach ( $es_terms as $tax => $names ) {
	foreach ( $names as $en_name => $es_name ) {
		$term = get_term_by( 'name', $en_name, $tax );
		if ( $term ) {
			update_term_meta( $term->term_id, '_nvhc_es_name', $es_name );
		}
	}
}
$es_services = array(
	'family-medicine'   => array( 'Medicina familiar', 'Atención primaria para pacientes de todas las edades, desde chequeos hasta atención continua.', 'Niños, adultos y familias.' ),
	'dental'            => array( 'Dental', 'Atención dental para mantener sanos sus dientes y encías.', 'Niños y adultos.' ),
	'behavioral-health' => array( 'Salud mental', 'Apoyo para la salud mental y emocional.', 'Niños, adolescentes y adultos.' ),
	'pharmacy'          => array( 'Farmacia', 'Servicios de farmacia para pacientes de NVHC.', 'Pacientes de NVHC.' ),
);
foreach ( $es_services as $slug => $es ) {
	$svc = get_page_by_path( $slug, OBJECT, 'nvhc_service' );
	if ( ! $svc ) {
		continue;
	}
	update_post_meta( $svc->ID, '_nvhc_es_title', $es[0] );
	update_post_meta( $svc->ID, '_nvhc_es_excerpt', $es[1] );
	update_post_meta( $svc->ID, '_nvhc_audience_es', $es[2] );
	if ( 'Demonstration copy pending NVHC content review.' === get_post_meta( $svc->ID, '_nvhc_expect', true ) ) {
		update_post_meta( $svc->ID, '_nvhc_expect_es', 'Texto de demostración pendiente de revisión de contenido por NVHC.' );
	}
}
$demo_bio = 'Fictional profile created to demonstrate the provider directory. This is not a real NVHC provider.';
foreach ( get_posts( array( 'post_type' => 'nvhc_provider', 'post_status' => 'any', 'numberposts' => -1 ) ) as $prov ) {
	if ( trim( wp_strip_all_tags( $prov->post_content ) ) === $demo_bio ) {
		update_post_meta( $prov->ID, '_nvhc_es_content', 'Perfil ficticio creado para demostrar el directorio de proveedores. No es un proveedor real de NVHC.' );
	}
}

// ---- Site timezone: Nevada is on Pacific time ("Open now", hours, alert dates). ----
update_option( 'timezone_string', 'America/Los_Angeles' );

// ---- SAMPLE location details (demonstration only; every value is labelled on screen). ----
// NVHC's website publishes no hours or access details, so three locations get clearly labelled
// sample values to show the hours table, "Open now" and the accessibility section (RFP 12).
// Real values come from NVHC (D-T7); remove with: delete _nvhc_hours/_nvhc_hours_note/_nvhc_access_info.
$sample_note    = 'Sample hours — demonstration only';
$sample_note_es = 'Horario de ejemplo — solo para demostración';
$sample_access    = 'Sample text — demonstration only. Free parking next to the building, including accessible spaces. Step-free entrance, elevator and accessible restrooms. Tell us when you call if you need an interpreter or other help.';
$sample_access_es = 'Texto de ejemplo — solo para demostración. Estacionamiento gratuito junto al edificio, con espacios accesibles. Entrada sin escalones, ascensor y baños accesibles. Si necesita un intérprete u otra ayuda, díganos cuando llame.';
$sample_hours = array(
	'loc-elko'            => array( 'mon' => array( array( '08:00', '17:00' ) ), 'tue' => array( array( '08:00', '17:00' ) ), 'wed' => array( array( '08:00', '17:00' ) ), 'thu' => array( array( '08:00', '17:00' ) ), 'fri' => array( array( '08:00', '17:00' ) ), 'sat' => array(), 'sun' => array() ),
	'loc-henderson'       => array( 'mon' => array( array( '07:30', '18:00' ) ), 'tue' => array( array( '07:30', '18:00' ) ), 'wed' => array( array( '07:30', '18:00' ) ), 'thu' => array( array( '07:30', '18:00' ) ), 'fri' => array( array( '08:00', '12:00' ) ), 'sat' => array(), 'sun' => array() ),
	'loc-north-las-vegas' => array( 'mon' => array( array( '08:00', '17:00' ) ), 'tue' => array( array( '08:00', '17:00' ) ), 'wed' => array( array( '08:00', '17:00' ) ), 'thu' => array( array( '08:00', '17:00' ) ), 'fri' => array( array( '08:00', '17:00' ) ), 'sat' => array( array( '09:00', '13:00' ) ), 'sun' => array() ),
);
foreach ( $sample_hours as $ext => $h ) {
	$loc = nvhc_core_find_by_external_id( 'nvhc_location', $ext );
	if ( ! $loc ) {
		continue;
	}
	update_post_meta( $loc, '_nvhc_hours', wp_slash( wp_json_encode( $h ) ) );
	update_post_meta( $loc, '_nvhc_hours_note', $sample_note );
	update_post_meta( $loc, '_nvhc_hours_note_es', $sample_note_es );
	update_post_meta( $loc, '_nvhc_access_info', $sample_access );
	update_post_meta( $loc, '_nvhc_access_info_es', $sample_access_es );
}

// ---- SAMPLE site alert (demonstration; RFP 12 closure notices). One record, matched by title. ----
$alert_title = 'Sample notice (demonstration): this is how closures and weather alerts appear. Staff set the message, importance and dates — no developer needed.';
$alert       = get_posts( array( 'post_type' => 'nvhc_alert', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_nvhc_sample_alert', 'meta_value' => '1' ) );
$alert_id    = wp_insert_post( array( 'ID' => $alert ? $alert[0]->ID : 0, 'post_type' => 'nvhc_alert', 'post_status' => 'publish', 'post_title' => $alert_title ), true );
if ( ! is_wp_error( $alert_id ) ) {
	update_post_meta( $alert_id, '_nvhc_sample_alert', '1' );
	update_post_meta( $alert_id, '_nvhc_demo_data', '1' );
	update_post_meta( $alert_id, '_nvhc_severity', 'info' );
	update_post_meta( $alert_id, '_nvhc_alert_start', wp_date( 'Y-m-d' ) );
	update_post_meta( $alert_id, '_nvhc_alert_end', '' );
	delete_post_meta( $alert_id, '_nvhc_alert_link' ); // Links must be absolute https URLs; the sample needs none.
	update_post_meta( $alert_id, '_nvhc_es_title', 'Aviso de ejemplo (demostración): así se muestran los cierres y las alertas por mal tiempo. El personal define el mensaje, la importancia y las fechas, sin ayuda de un desarrollador.' );
}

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
