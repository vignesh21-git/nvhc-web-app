/**
 * NVHC motion: scroll reveal, hero depth, smart sticky header (desktop), count-up figures.
 * Progressive enhancement only. Nothing is hidden unless this script runs AND the visitor has not
 * asked for reduced motion; content already on screen at load is never animated; keyboard focus
 * inside an unrevealed block reveals it at once. Only transform/opacity animate (no layout shift).
 */
( function () {
	'use strict';
	var root = document.documentElement;
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	if ( reduce.matches || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}
	root.classList.add( 'nvhc-motion' );

	/* ---------- 1. Scroll reveal (staggered within each group) ---------- */
	var groups = [
		'.nvhc-el-section:not(.nvhc-hero) > .e-con-inner > .elementor-element',
		'.nvhc-main .nvhc-grid > li',
		'.nvhc-options > li',
		'.nvhc-linklist > li',
		'.nvhc-facts > li',
		'.nvhc-detail > div > .nvhc-block',
		'.nvhc-map',
		'.nvhc-glance > li', '.nvhc-steps > li', '.nvhc-svc-others > li',
		'.nvhc-prose--wide > h2, .nvhc-prose--wide > .nvhc-checklist',
		'.nvhc-donate-band__inner, .nvhc-footer__cols > *'
	];
	var fold = window.innerHeight;
	var targets = [];
	groups.forEach( function ( sel ) {
		document.querySelectorAll( sel ).forEach( function ( el ) {
			if ( el.hasAttribute( 'data-reveal' ) || el.getBoundingClientRect().top < fold * 0.92 ) {
				return; // Already visible at load: never hide what the visitor can see.
			}
			var i = 0;
			for ( var s = el.previousElementSibling; s && i < 6; s = s.previousElementSibling ) {
				if ( s.hasAttribute( 'data-reveal' ) ) { i++; }
			}
			el.setAttribute( 'data-reveal', '' );
			el.style.setProperty( '--nvhc-stagger', ( i * 45 ) + 'ms' );
			targets.push( el );
		} );
	} );
	function show( el ) {
		if ( el.classList.contains( 'is-in' ) ) { return; }
		el.classList.add( 'is-in' );
		if ( el.matches( '.nvhc-map' ) ) { pins( el ); }
		el.querySelectorAll( '[data-count]' ).forEach( count );
	}
	var io = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( e ) {
			if ( e.isIntersecting ) { show( e.target ); io.unobserve( e.target ); }
		} );
	}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 } );
	targets.forEach( function ( el ) { io.observe( el ); } );
	// Keyboard (or find-in-page) reaching hidden content reveals it immediately.
	document.addEventListener( 'focusin', function ( e ) {
		var el = e.target.closest && e.target.closest( '[data-reveal]:not(.is-in)' );
		if ( el ) { show( el ); }
	} );
	// Safety net: printing, or anything left unrevealed after load settles, shows in full.
	window.addEventListener( 'beforeprint', function () { targets.forEach( show ); } );

	/* ---------- 2. Map pins pop in, one after another ---------- */
	function pins( map ) {
		map.querySelectorAll( '.nvhc-pin' ).forEach( function ( p, n ) {
			p.style.setProperty( '--nvhc-pin-delay', Math.min( n * 30, 600 ) + 'ms' );
		} );
		map.classList.add( 'pins-in' );
	}
	document.querySelectorAll( '.nvhc-map:not([data-reveal])' ).forEach( pins );

	/* ---------- 3. Count up small figures (e.g. 20 health centers) ---------- */
	document.querySelectorAll( '.nvhc-fact strong' ).forEach( function ( el ) {
		var n = parseInt( el.textContent, 10 );
		if ( n > 0 && n < 100 ) { el.setAttribute( 'data-count', n ); }
	} );
	function count( el ) {
		var end = parseInt( el.getAttribute( 'data-count' ), 10 ), t0 = null;
		el.removeAttribute( 'data-count' );
		function step( t ) {
			t0 = t0 || t;
			var k = Math.min( 1, ( t - t0 ) / 900 );
			el.textContent = String( Math.round( end * ( 1 - Math.pow( 1 - k, 3 ) ) ) );
			if ( k < 1 ) { requestAnimationFrame( step ); }
		}
		requestAnimationFrame( step );
	}
	document.querySelectorAll( '[data-count]' ).forEach( function ( el ) {
		if ( ! el.closest( '[data-reveal]' ) ) { el.removeAttribute( 'data-count' ); } // Already on screen: leave the real number.
	} );

	/* ---------- 4. Hero depth: layers drift at different speeds while the hero is on screen ---------- */
	var hero = document.querySelector( '.nvhc-hero-art__svg' );
	var layers = hero ? hero.querySelectorAll( '.nvhc-depth' ) : [];
	var ticking = false, heroVisible = true;
	function depth() {
		ticking = false;
		var y = Math.min( window.scrollY, 600 );
		layers.forEach( function ( g ) {
			g.style.transform = 'translate3d(0,' + ( y * parseFloat( g.getAttribute( 'data-depth' ) ) ).toFixed( 1 ) + 'px,0)';
		} );
	}
	if ( layers.length ) {
		new IntersectionObserver( function ( e ) { heroVisible = e[ 0 ].isIntersecting; } ).observe( hero );
	}

	/* ---------- 5. Smart sticky header (desktop): hides on scroll down, returns on scroll up ---------- */
	var header = document.getElementById( 'masthead' );
	var desktop = window.matchMedia( '(min-width: 64em)' );
	var lastY = window.scrollY, hidden = false;
	function setHidden( h ) {
		if ( h === hidden ) { return; }
		hidden = h;
		header.classList.toggle( 'is-tucked', h );
	}
	function headerOnScroll() {
		var y = window.scrollY;
		header.classList.toggle( 'is-stuck', y > 8 );
		if ( ! desktop.matches || header.contains( document.activeElement ) || document.querySelector( '.nvhc-nav__toggle[aria-expanded="true"]' ) ) {
			setHidden( false );
		} else if ( Math.abs( y - lastY ) > 6 ) {
			setHidden( y > lastY && y > header.offsetHeight * 2 );
		}
		lastY = y;
	}
	if ( header ) {
		root.classList.add( 'nvhc-sticky-header' );
		header.addEventListener( 'focusin', function () { setHidden( false ); } );
		var setPad = function () { root.style.setProperty( '--nvhc-header-h', header.offsetHeight + 'px' ); };
		setPad();
		window.addEventListener( 'resize', setPad, { passive: true } );
	}

	/* ---------- 6. Smooth scroll for in-page anchor links (skip links stay instant) ---------- */
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[href^="#"]' );
		if ( ! a || e.defaultPrevented || a.matches( '.skip-link, .nvhc-skip, .screen-reader-text' ) ) { return; }
		var id = decodeURIComponent( a.getAttribute( 'href' ).slice( 1 ) );
		var target = id && document.getElementById( id );
		if ( ! target ) { return; }
		e.preventDefault();
		target.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		if ( ! target.matches( 'a, button, input, select, textarea, [tabindex]' ) ) { target.setAttribute( 'tabindex', '-1' ); }
		target.focus( { preventScroll: true } );
		history.pushState( null, '', '#' + id );
	} );

	window.addEventListener( 'scroll', function () {
		if ( header ) { headerOnScroll(); }
		if ( layers.length && heroVisible && ! ticking ) { ticking = true; requestAnimationFrame( depth ); }
	}, { passive: true } );
	reduce.addEventListener( 'change', function ( e ) {
		if ( e.matches ) { root.classList.remove( 'nvhc-motion' ); targets.forEach( show ); }
	} );
}() );
