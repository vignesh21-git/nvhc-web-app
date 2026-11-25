/* NVHC navigation: disclosure dropdowns, mobile menu, header search, alert dismissal.
 * Progressive enhancement: without JS everything is rendered as plain, reachable links. */
( function () {
	'use strict';
	var nav = document.getElementById( 'nvhc-site-nav' );
	var menuBtn = document.querySelector( '.nvhc-menu-toggle' );
	var closeBtn = document.querySelector( '.nvhc-nav__close' );
	var desktop = window.matchMedia( '(min-width: 64em)' );

	function setSub( btn, open ) {
		var sub = document.getElementById( btn.getAttribute( 'aria-controls' ) );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( sub ) { sub.classList.toggle( 'is-open', open ); }
	}
	function closeAllSubs( except ) {
		document.querySelectorAll( '.nvhc-nav__toggle[aria-expanded="true"]' ).forEach( function ( b ) {
			if ( b !== except ) { setSub( b, false ); }
		} );
	}
	document.querySelectorAll( '.nvhc-nav__toggle' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var open = btn.getAttribute( 'aria-expanded' ) !== 'true';
			if ( desktop.matches ) { closeAllSubs( btn ); }
			setSub( btn, open );
		} );
	} );

	function setMenu( open ) {
		if ( ! nav || ! menuBtn ) { return; }
		nav.classList.toggle( 'is-open', open );
		menuBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		document.body.classList.toggle( 'nvhc-menu-open', open );
		if ( open ) {
			var first = nav.querySelector( 'button, a' );
			if ( first ) { first.focus(); }
		} else {
			menuBtn.focus();
		}
	}
	if ( menuBtn ) { menuBtn.addEventListener( 'click', function () { setMenu( menuBtn.getAttribute( 'aria-expanded' ) !== 'true' ); } ); }
	if ( closeBtn ) { closeBtn.addEventListener( 'click', function () { setMenu( false ); } ); }

	// Keep keyboard focus inside the open mobile menu.
	if ( nav ) {
		nav.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Tab' || ! nav.classList.contains( 'is-open' ) ) { return; }
			var f = Array.prototype.filter.call( nav.querySelectorAll( 'a, button' ), function ( el ) { return el.offsetParent !== null; } );
			if ( ! f.length ) { return; }
			if ( e.shiftKey && document.activeElement === f[ 0 ] ) { e.preventDefault(); f[ f.length - 1 ].focus(); }
			else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) { e.preventDefault(); f[ 0 ].focus(); }
		} );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) { return; }
		// Precedence: open sub-menu → mobile menu → header search.
		var openSub = document.querySelector( '.nvhc-nav__toggle[aria-expanded="true"]' );
		if ( openSub ) { setSub( openSub, false ); openSub.focus(); return; }
		if ( nav && nav.classList.contains( 'is-open' ) ) { setMenu( false ); return; }
		var sb = document.querySelector( '.nvhc-search-toggle[aria-expanded="true"]' );
		if ( sb ) { sb.click(); sb.focus(); }
	} );
	// Close desktop dropdowns when clicking outside.
	document.addEventListener( 'click', function ( e ) {
		if ( desktop.matches && ! e.target.closest( '.nvhc-nav' ) ) { closeAllSubs(); }
	} );
	desktop.addEventListener( 'change', function () { if ( nav && nav.classList.contains( 'is-open' ) ) { setMenu( false ); } closeAllSubs(); } );

	// Finder filters: on phones show results first (panel collapsed; its summary shows "Filters (n applied)"
	// and active chips sit above the results). On desktop the panel is always open. Without JS it stays open.
	document.querySelectorAll( 'details.nvhc-filters' ).forEach( function ( d ) {
		var sync = function () { d.open = desktop.matches; };
		sync();
		desktop.addEventListener( 'change', sync );
	} );

	// Header search toggle (mobile).
	var sBtn = document.querySelector( '.nvhc-search-toggle' );
	var sBox = document.getElementById( 'nvhc-header-search' );
	if ( sBtn && sBox ) {
		sBtn.addEventListener( 'click', function () {
			var open = sBtn.getAttribute( 'aria-expanded' ) !== 'true';
			sBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			sBox.classList.toggle( 'is-open', open );
			if ( open ) { var i = sBox.querySelector( 'input' ); if ( i ) { i.focus(); } }
		} );
	}

	// Alert dismissal (session only; critical alerts are not dismissible).
	document.querySelectorAll( '.nvhc-alert[data-dismissible]' ).forEach( function ( a ) {
		var key = 'nvhc-alert-' + a.getAttribute( 'data-alert-id' );
		try { if ( sessionStorage.getItem( key ) ) { a.hidden = true; return; } } catch ( err ) {}
		var b = a.querySelector( '.nvhc-alert__dismiss' );
		if ( ! b ) { return; }
		b.hidden = false;
		b.addEventListener( 'click', function () {
			a.hidden = true;
			try { sessionStorage.setItem( key, '1' ); } catch ( err ) {}
			var main = document.getElementById( 'content' ); if ( main ) { main.setAttribute( 'tabindex', '-1' ); main.focus(); }
		} );
	} );
}() );
