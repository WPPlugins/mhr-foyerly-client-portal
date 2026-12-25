/**
 * Foyerly app: team dashboard and client portal.
 * Plain JavaScript, no build step.
 *
 * Copyright (C) MhrTheme. Licensed under the GNU General Public License,
 * version 2 or later (see license.txt).
 */
( function () {
	'use strict';

	var root = document.getElementById( 'foyerly-root' );
	if ( ! root ) {
		return;
	}
	var cfg = {};
	try {
		cfg = JSON.parse( root.getAttribute( 'data-foyerly-config' ) || '{}' );
	} catch ( err ) {
		cfg = {};
	}

	/**
	 * Apply sizes that depend on data (progress bars, rings, chart segments).
	 * Markup carries data attributes; styles are set here, not in the markup.
	 *
	 * @param {Element} scope Element to scan.
	 */
	function applyDynamic( scope ) {
		var nodes = scope.querySelectorAll( '[data-pln-w], [data-pln-flex], [data-pln-size]' );
		var i, node, size;
		for ( i = 0; i < nodes.length; i++ ) {
			node = nodes[ i ];
			if ( node.hasAttribute( 'data-pln-w' ) ) {
				node.style.width = Number( node.getAttribute( 'data-pln-w' ) ) + '%';
				node.removeAttribute( 'data-pln-w' );
			}
			if ( node.hasAttribute( 'data-pln-flex' ) ) {
				node.style.flex = String( Number( node.getAttribute( 'data-pln-flex' ) ) );
				node.removeAttribute( 'data-pln-flex' );
			}
			if ( node.hasAttribute( 'data-pln-size' ) ) {
				size = Number( node.getAttribute( 'data-pln-size' ) );
				node.style.width = size + 'px';
				node.style.height = size + 'px';
				node.removeAttribute( 'data-pln-size' );
			}
		}
	}

	new MutationObserver( function () {
		applyDynamic( root );
	} ).observe( root, { childList: true, subtree: true } );

	/* ------------------------------------------------------------------ helpers */

	function t( key ) {
		var s = cfg.i18n && Object.prototype.hasOwnProperty.call( cfg.i18n, key ) ? cfg.i18n[ key ] : key;
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return s.replace( /%s/g, function () {
			return i < args.length ? args[ i++ ] : '';
		} );
	}

	function esc( v ) {
		return String( v === null || v === undefined ? '' : v )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#39;' );
	}

	var ICONS = {
		home: '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/>',
		grid: '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
		folder: '<path d="M3 7.5A1.5 1.5 0 0 1 4.5 6h4.2l2.2 2.2h8.6A1.5 1.5 0 0 1 21 9.7V17.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5z"/>',
		file: '<path d="M7 3h7l4 4v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v4h4"/>',
		chat: '<path d="M5 5h14a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-8l-4.5 3.5V16H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/>',
		check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		checkcircle: '<circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.8 2.8L16 9.8"/>',
		receipt: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
		users: '<circle cx="9" cy="8.5" r="3.2"/><path d="M3.5 19c.5-3 2.7-4.8 5.5-4.8s5 1.8 5.5 4.8"/><circle cx="17" cy="9.5" r="2.4"/><path d="M16.5 14.4c2.3.2 3.6 1.7 4 4.1"/>',
		gear: '<circle cx="12" cy="12" r="3"/><path d="M12 3v2.5M12 18.5V21M3 12h2.5M18.5 12H21M5.6 5.6l1.8 1.8M16.6 16.6l1.8 1.8M18.4 5.6l-1.8 1.8M7.4 16.6l-1.8 1.8"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		upload: '<path d="M12 16V5M7.5 9.5 12 5l4.5 4.5"/><path d="M4.5 16v2.5a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1V16"/>',
		download: '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4.5 16v2.5a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1V16"/>',
		clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.5l3.5 2"/>',
		arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
		back: '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		x: '<path d="M6 6l12 12M18 6 6 18"/>',
		trash: '<path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l.8 12a1 1 0 0 0 1 .9h7.4a1 1 0 0 0 1-.9L17.5 7"/>',
		pencil: '<path d="M5 19l1-4L16.5 4.5a1.8 1.8 0 0 1 2.5 0l.5.5a1.8 1.8 0 0 1 0 2.5L9 18z"/>',
		send: '<path d="M20 4 10 14M20 4l-6.5 16-3.5-6-6-3.5z"/>',
		activity: '<path d="M3 12h4l2.5-6 4 12 2.5-6H21"/>',
		search: '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/>',
		mail: '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4.5 7.5 7.5 6 7.5-6"/>',
		link: '<path d="M10 14a3.5 3.5 0 0 0 5 0l3-3a3.5 3.5 0 0 0-5-5l-1 1"/><path d="M14 10a3.5 3.5 0 0 0-5 0l-3 3a3.5 3.5 0 0 0 5 5l1-1"/>',
		calendar: '<rect x="4" y="5.5" width="16" height="14.5" rx="2"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
		flag: '<path d="M6 21V4M6 5h11l-2 3.5L17 12H6"/>',
		image: '<rect x="3.5" y="5" width="17" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m4 17 5-4.5 3.5 3 3-2.5 4.5 4"/>',
		lock: '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
		eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
		logout: '<path d="M10 4.5H6a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h4M14 8l4 4-4 4M18 12H9.5"/>',
		alert: '<path d="M12 4 3 19.5h18z"/><path d="M12 10v4M12 16.8v.2"/>',
		spark: '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/>',
		money: '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>'
	};

	function icon( name, cls ) {
		return '<svg class="pln-i ' + ( cls || '' ) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + ( ICONS[ name ] || '' ) + '</svg>';
	}

	function apiUrl( path ) {
		var base = cfg.rest;
		if ( base.indexOf( '?' ) !== -1 ) {
			path = path.replace( '?', '&' );
		}
		return base + path;
	}

	function api( method, path, body ) {
		var opts = { method: method, headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' };
		if ( body instanceof FormData ) {
			opts.body = body;
		} else if ( body ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( body );
		}
		return fetch( apiUrl( path ), opts ).then( function ( r ) {
			return r.json().then(
				function ( j ) {
					if ( ! r.ok ) {
						var e = new Error( ( j && j.message ) || t( 'Something went wrong. Please try again.' ) );
						e.data = j;
						throw e;
					}
					return j;
				},
				function () {
					if ( ! r.ok ) {
						throw new Error( t( 'Something went wrong. Please try again.' ) );
					}
					return {};
				}
			);
		} );
	}

	function dateObj( ymd ) {
		if ( ! ymd ) {
			return null;
		}
		var p = String( ymd ).split( '-' );
		return new Date( +p[ 0 ], +p[ 1 ] - 1, +p[ 2 ] );
	}

	function fmtDate( ymd ) {
		var d = dateObj( ymd );
		return d ? d.toLocaleDateString( undefined, { month: 'short', day: 'numeric', year: 'numeric' } ) : '';
	}

	function ago( ts ) {
		var diff = Math.round( ( ts * 1000 - Date.now() ) / 1000 );
		var abs = Math.abs( diff );
		var units = [ [ 'year', 31536000 ], [ 'month', 2592000 ], [ 'week', 604800 ], [ 'day', 86400 ], [ 'hour', 3600 ], [ 'minute', 60 ] ];
		if ( abs < 45 ) {
			return t( 'Just now' );
		}
		try {
			var rtf = new Intl.RelativeTimeFormat( document.documentElement.lang || undefined, { numeric: 'auto' } );
			for ( var i = 0; i < units.length; i++ ) {
				if ( abs >= units[ i ][ 1 ] ) {
					return rtf.format( Math.round( diff / units[ i ][ 1 ] ), units[ i ][ 0 ] );
				}
			}
			return rtf.format( Math.round( diff / 60 ), 'minute' );
		} catch ( e ) {
			return new Date( ts * 1000 ).toLocaleDateString();
		}
	}

	function clock( ts ) {
		return new Date( ts * 1000 ).toLocaleTimeString( undefined, { hour: 'numeric', minute: '2-digit' } );
	}

	function size( bytes ) {
		if ( bytes < 1024 ) {
			return bytes + ' B';
		}
		if ( bytes < 1048576 ) {
			return ( bytes / 1024 ).toFixed( 0 ) + ' KB';
		}
		return ( bytes / 1048576 ).toFixed( 1 ) + ' MB';
	}

	function initials( name ) {
		var parts = String( name || '?' ).trim().split( /\s+/ );
		return ( parts[ 0 ].charAt( 0 ) + ( parts.length > 1 ? parts[ parts.length - 1 ].charAt( 0 ) : '' ) ).toUpperCase();
	}

	function avatar( user, cls ) {
		user = user || { name: '?' };
		return '<span class="pln-avatar ' + ( cls || '' ) + '" title="' + esc( user.name ) + '"><span>' + esc( initials( user.name ) ) + '</span>' + ( user.avatar ? '<img src="' + esc( user.avatar ) + '" alt="" loading="lazy" onerror="this.remove()">' : '' ) + '</span>';
	}

	function badge( label, tone ) {
		return '<span class="pln-badge pln-tone-' + esc( tone ) + '">' + esc( label ) + '</span>';
	}

	var STATUS_TONE = { planning: 'slate', active: 'blue', review: 'violet', on_hold: 'amber', completed: 'green' };

	function statusBadge( p ) {
		return badge( p.status_label, STATUS_TONE[ p.status ] || 'slate' );
	}

	function ring( pct, sizePx ) {
		var r = 15.9155;
		return '<div class="pln-ring" data-pln-size="' + sizePx + '"><svg viewBox="0 0 36 36" aria-hidden="true"><circle class="pln-ring-bg" cx="18" cy="18" r="' + r + '"/><circle class="pln-ring-fg" cx="18" cy="18" r="' + r + '" stroke-dasharray="' + pct + ' 100"/></svg><span>' + pct + '%</span></div>';
	}

	function progressBar( pct ) {
		return '<div class="pln-bar" role="progressbar" aria-valuenow="' + pct + '" aria-valuemin="0" aria-valuemax="100"><span data-pln-w="' + pct + '"></span></div>';
	}

	function empty( ic, title, text, action ) {
		return '<div class="pln-empty"><div class="pln-empty-ic">' + icon( ic ) + '</div><h3>' + esc( title ) + '</h3>' + ( text ? '<p>' + esc( text ) + '</p>' : '' ) + ( action || '' ) + '</div>';
	}

	function skeleton( n ) {
		var out = '';
		for ( var i = 0; i < ( n || 3 ); i++ ) {
			out += '<div class="pln-skel"></div>';
		}
		return '<div class="pln-skels">' + out + '</div>';
	}

	function field( label, control, hint, cls ) {
		return '<label class="pln-field ' + ( cls || '' ) + '"><span class="pln-label">' + esc( label ) + '</span>' + control + ( hint ? '<span class="pln-hint">' + esc( hint ) + '</span>' : '' ) + '</label>';
	}

	function toggle( name, label, checked, hint ) {
		return '<label class="pln-switch"><input type="checkbox" name="' + esc( name ) + '"' + ( checked ? ' checked' : '' ) + '><span class="pln-switch-ui"></span><span class="pln-switch-text"><strong>' + esc( label ) + '</strong>' + ( hint ? '<em>' + esc( hint ) + '</em>' : '' ) + '</span></label>';
	}

	var isStaff = cfg.mode === 'staff';

	/* ------------------------------------------------------------------ toast + modal */

	var toastBox = document.createElement( 'div' );
	toastBox.className = 'pln-toasts';
	toastBox.setAttribute( 'aria-live', 'polite' );
	root.appendChild( toastBox );

	function toast( msg, type ) {
		var el = document.createElement( 'div' );
		el.className = 'pln-toast pln-toast-' + ( type || 'ok' );
		el.innerHTML = icon( type === 'err' ? 'alert' : 'checkcircle' ) + '<span>' + esc( msg ) + '</span>';
		toastBox.appendChild( el );
		setTimeout( function () {
			el.classList.add( 'out' );
			setTimeout( function () {
				el.remove();
			}, 300 );
		}, type === 'err' ? 5200 : 2800 );
	}

	var modalEl = null;
	var lastFocus = null;

	function closeModal() {
		if ( modalEl ) {
			modalEl.remove();
			modalEl = null;
			document.documentElement.classList.remove( 'pln-lock' );
			if ( lastFocus && lastFocus.focus ) {
				lastFocus.focus();
			}
		}
	}

	function openModal( title, body, opts ) {
		opts = opts || {};
		closeModal();
		lastFocus = document.activeElement;
		modalEl = document.createElement( 'div' );
		modalEl.className = 'pln-modal-wrap';
		modalEl.innerHTML = '<div class="pln-modal-back" data-act="modal-close"></div><div class="pln-modal ' + ( opts.size || '' ) + '" role="dialog" aria-modal="true" aria-label="' + esc( title ) + '"><header class="pln-modal-head"><h2>' + esc( title ) + '</h2><button type="button" class="pln-icon-btn" data-act="modal-close" aria-label="' + esc( t( 'Close' ) ) + '">' + icon( 'x' ) + '</button></header><div class="pln-modal-body">' + body + '</div></div>';
		root.appendChild( modalEl );
		document.documentElement.classList.add( 'pln-lock' );
		var first = modalEl.querySelector( 'input:not([type=hidden]), textarea, select, button.pln-btn' );
		if ( first ) {
			setTimeout( function () {
				if ( modalEl && ! modalEl.contains( document.activeElement ) ) {
					first.focus();
				}
			}, 30 );
		}
		return modalEl;
	}

	function confirmBox( title, text, okLabel, danger ) {
		return new Promise( function ( resolve ) {
			var m = openModal( title, '<p class="pln-modal-text">' + esc( text ) + '</p><div class="pln-modal-actions"><button type="button" class="pln-btn pln-btn-ghost" data-confirm="0">' + esc( t( 'Cancel' ) ) + '</button><button type="button" class="pln-btn ' + ( danger ? 'pln-btn-danger' : 'pln-btn-primary' ) + '" data-confirm="1">' + esc( okLabel ) + '</button></div>', { size: 'sm' } );
			m.addEventListener( 'click', function handler( e ) {
				var b = e.target.closest( '[data-confirm]' );
				if ( b ) {
					m.removeEventListener( 'click', handler );
					closeModal();
					resolve( b.getAttribute( 'data-confirm' ) === '1' );
				} else if ( e.target.closest( '[data-act="modal-close"]' ) ) {
					resolve( false );
				}
			} );
		} );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && modalEl ) {
			closeModal();
		}
	} );

	function busy( btn, on ) {
		if ( ! btn ) {
			return;
		}
		btn.disabled = on;
		btn.classList.toggle( 'is-busy', on );
	}

	function fail( err ) {
		toast( err && err.message ? err.message : t( 'Something went wrong. Please try again.' ), 'err' );
	}

	/* ------------------------------------------------------------------ state */

	var S = {
		home: null,
		dash: null,
		projects: null,
		clients: null,
		project: null,
		tab: 'overview',
		data: {},
		filter: { status: '', search: '' },
		poll: null
	};

	function parseHash() {
		var h = window.location.hash.replace( /^#\/?/, '' ).split( '/' );
		if ( h[ 0 ] === 'project' && /^\d+$/.test( h[ 1 ] || '' ) ) {
			return { name: 'project', id: parseInt( h[ 1 ], 10 ), tab: h[ 2 ] || 'overview' };
		}
		return { name: 'list' };
	}

	function go( hash ) {
		window.location.hash = hash;
	}

	/* ------------------------------------------------------------------ in-app navigation (admin) */

	function viewForUrl( url ) {
		var base = String( url ).split( '#' )[ 0 ];
		var found = '';
		Object.keys( cfg.pages || {} ).forEach( function ( k ) {
			if ( cfg.pages[ k ] === base ) {
				found = k;
			}
		} );
		return found;
	}

	function syncChrome() {
		var links = document.querySelectorAll( '.pln-nav-link' );
		Array.prototype.forEach.call( links, function ( a ) {
			a.classList.toggle( 'is-active', viewForUrl( a.getAttribute( 'href' ) ) === cfg.view );
		} );
		var menu = document.querySelectorAll( '#adminmenu .toplevel_page_foyerly .wp-submenu li' );
		Array.prototype.forEach.call( menu, function ( li ) {
			var a = li.querySelector( 'a' );
			var on = !! a && viewForUrl( a.href ) === cfg.view;
			li.classList.toggle( 'current', on );
			if ( a ) {
				a.classList.toggle( 'current', on );
				if ( on ) {
					a.setAttribute( 'aria-current', 'page' );
				} else {
					a.removeAttribute( 'aria-current' );
				}
			}
		} );
	}

	function navTo( url ) {
		var view = isStaff ? viewForUrl( url ) : '';
		if ( ! view || ! window.history || ! window.history.pushState ) {
			window.location.href = url;
			return;
		}
		cfg.view = view;
		window.history.pushState( { foyerly: view }, '', url );
		syncChrome();
		route();
	}

	/* ------------------------------------------------------------------ shell */

	var main;

	function brandMark() {
		if ( cfg.logo ) {
			return '<img class="pln-logo" src="' + esc( cfg.logo ) + '" alt="' + esc( cfg.brand ) + '">';
		}
		return '<span class="pln-mark">' + icon( 'spark' ) + '</span>';
	}

	function buildShell() {
		if ( isStaff ) {
			var nav = [
				[ 'dashboard', 'grid', t( 'Dashboard' ) ],
				[ 'projects', 'folder', t( 'Projects' ) ],
				[ 'clients', 'users', t( 'Clients' ) ],
				[ 'settings', 'gear', t( 'Settings' ) ]
			];
			var links = nav.map( function ( n ) {
				return '<a class="pln-nav-link' + ( cfg.view === n[ 0 ] ? ' is-active' : '' ) + '" href="' + esc( cfg.pages[ n[ 0 ] ] ) + '">' + icon( n[ 1 ] ) + '<span>' + esc( n[ 2 ] ) + '</span></a>';
			} ).join( '' );
			root.insertAdjacentHTML( 'afterbegin', '<header class="pln-top pln-top-admin"><div class="pln-brand">' + brandMark() + '<div><strong>Mhr Foyerly</strong><small>' + esc( t( 'Client portal' ) ) + '</small></div></div><nav class="pln-nav" aria-label="Mhr Foyerly">' + links + '</nav><a class="pln-btn pln-btn-ghost pln-btn-sm" href="' + esc( cfg.portalUrl ) + '" target="_blank" rel="noopener">' + icon( 'eye' ) + '<span>' + esc( t( 'View portal' ) ) + '</span></a></header><main id="pln-main" class="pln-main"></main>' );
		} else {
			root.insertAdjacentHTML( 'afterbegin', '<header class="pln-top"><a class="pln-brand" href="#/">' + brandMark() + '<div><strong>' + esc( cfg.brand ) + '</strong></div></a><div class="pln-user">' + avatar( cfg.user ) + '<div class="pln-user-text"><strong>' + esc( cfg.user.name ) + '</strong><a href="' + esc( cfg.logoutUrl ) + '">' + esc( t( 'Sign out' ) ) + '</a></div></div></header><main id="pln-main" class="pln-main"></main>' );
		}
		main = document.getElementById( 'pln-main' );
	}

	function pageHead( title, sub, actions ) {
		return '<div class="pln-pagehead"><div><h1>' + esc( title ) + '</h1>' + ( sub ? '<p>' + esc( sub ) + '</p>' : '' ) + '</div><div class="pln-pagehead-actions">' + ( actions || '' ) + '</div></div>';
	}

	/* ------------------------------------------------------------------ project cards */

	function projectCard( p ) {
		var due = p.due_date ? '<span class="pln-meta">' + icon( 'calendar' ) + esc( fmtDate( p.due_date ) ) + '</span>' : '';
		var attention = [];
		if ( ! isStaff && p.counts.open_client_tasks ) {
			attention.push( badge( t( '%s tasks for you', p.counts.open_client_tasks ), 'amber' ) );
		}
		return '<a class="pln-card pln-project" href="#/project/' + p.id + '"><div class="pln-project-top">' + statusBadge( p ) + due + '</div><h3>' + esc( p.title ) + '</h3>' + ( isStaff ? '<div class="pln-project-client">' + avatar( p.client, 'sm' ) + '<span>' + esc( p.client.name ) + '</span></div>' : '' ) + '<div class="pln-project-progress">' + progressBar( p.progress ) + '<span>' + p.progress + '%</span></div><div class="pln-project-foot"><span class="pln-meta">' + icon( 'file' ) + p.counts.files + '</span><span class="pln-meta">' + icon( 'checkcircle' ) + p.counts.open_tasks + '</span><span class="pln-meta">' + icon( 'chat' ) + p.counts.messages + '</span><span class="pln-flex1"></span>' + attention.join( '' ) + '</div></a>';
	}

	function activityList( items, showProject ) {
		if ( ! items || ! items.length ) {
			return empty( 'activity', t( 'No activity yet' ), t( 'Updates will appear here as work progresses.' ) );
		}
		var map = { message: 'chat', file: 'file', approval: 'checkcircle', task: 'check', milestone: 'flag', status: 'activity', project: 'folder' };
		return '<ul class="pln-timeline">' + items.map( function ( a ) {
			return '<li><span class="pln-tl-ic pln-tl-' + esc( a.type ) + '">' + icon( map[ a.type ] || 'activity' ) + '</span><div><p>' + esc( a.text ) + '</p><small>' + esc( a.user.name ) + ( showProject && a.project_title ? ' · ' + esc( a.project_title ) : '' ) + ' · ' + esc( ago( a.time ) ) + '</small></div></li>';
		} ).join( '' ) + '</ul>';
	}

	/* ------------------------------------------------------------------ client portal home */

	function renderPortalHome() {
		main.innerHTML = skeleton( 4 );
		api( 'GET', 'home' ).then( function ( d ) {
			S.home = d;
			var first = ( cfg.user.name || '' ).split( ' ' )[ 0 ];
			var html = '<section class="pln-hero"><div><span class="pln-eyebrow">' + esc( t( 'Your client portal' ) ) + '</span><h1>' + esc( t( 'Welcome back, %s', first ) ) + '</h1><p>' + esc( cfg.welcome ) + '</p></div><div class="pln-hero-stats">' +
				heroStat( d.summary.open_tasks, t( 'Tasks for you' ), 'checkcircle' ) +
				heroStat( d.projects.length, t( 'Projects' ), 'folder' ) + '</div></section>';

			html += '<div class="pln-cols"><section class="pln-col-main"><div class="pln-sec-head"><h2>' + esc( t( 'Your projects' ) ) + '</h2></div>';
			html += d.projects.length ? '<div class="pln-grid">' + d.projects.map( projectCard ).join( '' ) + '</div>' : empty( 'folder', t( 'No projects yet' ), t( 'When your team starts a project for you, it will appear here.' ) );
			html += '</section><aside class="pln-col-side"><div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'Recent activity' ) ) + '</h2></div>' + activityList( d.activity, true ) + '</div></aside></div>';
			main.innerHTML = html;
		} ).catch( function ( e ) {
			main.innerHTML = empty( 'alert', t( 'We could not load your portal' ), e.message );
		} );
	}

	function heroStat( n, label, ic ) {
		return '<div class="pln-hero-stat"><span>' + icon( ic ) + '</span><strong>' + n + '</strong><small>' + esc( label ) + '</small></div>';
	}

	/* ------------------------------------------------------------------ team dashboard */

	function renderDashboard() {
		main.innerHTML = skeleton( 4 );
		api( 'GET', 'dashboard' ).then( function ( d ) {
			var s = d.stats;
			var active = ( s.by_status.active || 0 ) + ( s.by_status.review || 0 );
			var html = '<section class="pln-hero pln-hero-staff"><div><span class="pln-eyebrow">' + esc( t( 'Overview' ) ) + '</span><h1>' + esc( t( 'Good to see you, %s', ( cfg.user.name || '' ).split( ' ' )[ 0 ] ) ) + '</h1><p>' + esc( t( 'Here is what is happening across your client work today.' ) ) + '</p></div><div class="pln-hero-actions"><button class="pln-btn pln-btn-light" data-act="new-project">' + icon( 'plus' ) + esc( t( 'New project' ) ) + '</button><button class="pln-btn pln-btn-outline-light" data-act="new-client">' + icon( 'users' ) + esc( t( 'Add client' ) ) + '</button></div></section>';
			html += '<div class="pln-stats">' +
				stat( 'folder', active, t( 'Active projects' ), t( '%s in total', s.projects ), 'blue' ) +
				stat( 'users', s.clients, t( 'Clients' ), '', 'violet' ) +
				stat( 'checkcircle', s.open_tasks, t( 'Open tasks' ), s.overdue_tasks ? t( '%s overdue', s.overdue_tasks ) : t( 'None overdue' ), s.overdue_tasks ? 'red' : 'green' ) +
				stat( 'flag', s.by_status.completed || 0, t( 'Completed' ), '', 'green' ) +
				'</div>';

			var segs = Object.keys( cfg.statuses ).map( function ( k ) {
				return { k: k, n: s.by_status[ k ] || 0 };
			} );
			var total = s.projects || 1;
			html += '<div class="pln-card pln-distribution"><div class="pln-sec-head"><h2>' + esc( t( 'Projects by status' ) ) + '</h2></div><div class="pln-stack">' + segs.map( function ( x ) {
				return x.n ? '<span class="pln-seg pln-tone-bg-' + STATUS_TONE[ x.k ] + '" data-pln-flex="' + x.n + '" title="' + esc( cfg.statuses[ x.k ] ) + ': ' + x.n + '"></span>' : '';
			} ).join( '' ) + ( s.projects ? '' : '<span class="pln-seg pln-seg-empty pln-tone-bg-slate" data-pln-flex="1"></span>' ) + '</div><div class="pln-legend">' + segs.map( function ( x ) {
				return '<span><i class="pln-tone-bg-' + STATUS_TONE[ x.k ] + '"></i>' + esc( cfg.statuses[ x.k ] ) + ' <b>' + x.n + '</b></span>';
			} ).join( '' ) + '</div></div>';
			total = null;

			if ( ! cfg.proHidden ) {
				html += proCard();
			}
			html += '<div class="pln-cols"><section class="pln-col-main"><div class="pln-sec-head"><h2>' + esc( t( 'Recently updated' ) ) + '</h2><a class="pln-link" href="' + esc( cfg.pages.projects ) + '">' + esc( t( 'All projects' ) ) + icon( 'arrow' ) + '</a></div>';
			html += d.projects.length ? '<div class="pln-grid">' + d.projects.map( function ( p ) {
				return projectCard( p ).replace( 'href="#/project/', 'href="' + esc( cfg.pages.projects ) + '#/project/' );
			} ).join( '' ) + '</div>' : empty( 'folder', t( 'Create your first project' ), t( 'Add a client, then start a project to share files and tasks with them.' ), '<button class="pln-btn pln-btn-primary" data-act="new-client">' + icon( 'plus' ) + esc( t( 'Add your first client' ) ) + '</button>' );
			html += '</section><aside class="pln-col-side"><div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'Latest activity' ) ) + '</h2></div>' + activityList( d.activity, true ) + '</div></aside></div>';
			main.innerHTML = html;
		} ).catch( function ( e ) {
			main.innerHTML = empty( 'alert', t( 'Could not load the dashboard' ), e.message );
		} );
	}

	function proCard() {
		var items = [ 'Invoices with payment links', 'File approvals', 'Client onboarding questions', 'Email notifications' ];
		return '<section class="pln-card pln-pro" id="pln-pro"><div class="pln-pro-main"><span class="pln-pro-badge">' + icon( 'spark' ) + esc( t( 'Pro version' ) ) + '</span><h2>' + esc( t( 'Get more from your client portal' ) ) + '</h2><p>' + esc( t( 'Upgrade to the Pro version to bill and approve work in the same place.' ) ) + '</p><ul>' + items.map( function ( x ) {
			return '<li>' + icon( 'check' ) + esc( t( x ) ) + '</li>';
		} ).join( '' ) + '</ul><div class="pln-pro-actions"><a class="pln-btn pln-btn-primary" href="' + esc( cfg.proUrl ) + '" target="_blank" rel="noopener noreferrer">' + esc( t( 'Get the Pro version' ) ) + '</a><a class="pln-btn pln-btn-ghost" href="' + esc( cfg.demoUrl ) + '" target="_blank" rel="noopener noreferrer">' + icon( 'eye' ) + esc( t( 'Live preview' ) ) + '</a></div></div><button type="button" class="pln-icon-btn pln-pro-close" data-act="hide-pro" aria-label="' + esc( t( 'Hide this card' ) ) + '" title="' + esc( t( 'Hide this card' ) ) + '">' + icon( 'x' ) + '</button></section>';
	}

	function stat( ic, value, label, sub, tone, small ) {
		return '<div class="pln-card pln-stat"><span class="pln-stat-ic pln-tone-' + tone + '">' + icon( ic ) + '</span><strong class="' + ( small ? 'is-small' : '' ) + '">' + esc( value ) + '</strong><span class="pln-stat-label">' + esc( label ) + '</span>' + ( sub ? '<small>' + esc( sub ) + '</small>' : '' ) + '</div>';
	}

	/* ------------------------------------------------------------------ projects list (team) */

	function renderProjectList() {
		var head = pageHead( t( 'Projects' ), t( 'Everything you are working on for your clients.' ), '<button class="pln-btn pln-btn-primary" data-act="new-project">' + icon( 'plus' ) + esc( t( 'New project' ) ) + '</button>' );
		var filters = '<div class="pln-toolbar"><div class="pln-search">' + icon( 'search' ) + '<input type="search" class="pln-input" placeholder="' + esc( t( 'Search projects…' ) ) + '" value="' + esc( S.filter.search ) + '" data-filter="search"></div><div class="pln-chips">' + [ [ '', t( 'All' ) ] ].concat( Object.keys( cfg.statuses ).map( function ( k ) {
			return [ k, cfg.statuses[ k ] ];
		} ) ).map( function ( c ) {
			return '<button type="button" class="pln-chip' + ( S.filter.status === c[ 0 ] ? ' is-active' : '' ) + '" data-act="filter-status" data-v="' + esc( c[ 0 ] ) + '">' + esc( c[ 1 ] ) + '</button>';
		} ).join( '' ) + '</div></div>';
		main.innerHTML = head + filters + '<div id="pln-plist">' + skeleton( 3 ) + '</div>';
		loadProjectList();
	}

	var searchTimer;
	function loadProjectList() {
		var q = 'projects?status=' + encodeURIComponent( S.filter.status ) + '&search=' + encodeURIComponent( S.filter.search );
		api( 'GET', q ).then( function ( list ) {
			S.projects = list;
			var box = document.getElementById( 'pln-plist' );
			if ( ! box ) {
				return;
			}
			box.innerHTML = list.length ? '<div class="pln-grid">' + list.map( projectCard ).join( '' ) + '</div>' : empty( 'folder', t( 'No projects found' ), S.filter.search || S.filter.status ? t( 'Try a different search or filter.' ) : t( 'Create a project to start sharing work with a client.' ), S.filter.search || S.filter.status ? '' : '<button class="pln-btn pln-btn-primary" data-act="new-project">' + icon( 'plus' ) + esc( t( 'New project' ) ) + '</button>' );
		} ).catch( fail );
	}

	/* ------------------------------------------------------------------ project workspace */

	var TABS = [
		[ 'overview', 'grid', 'Overview' ],
		[ 'files', 'file', 'Files' ],
		[ 'messages', 'chat', 'Messages' ],
		[ 'tasks', 'checkcircle', 'Tasks' ],
		[ 'activity', 'activity', 'Activity' ]
	];

	function renderProject( id, tab ) {
		stopPoll();
		if ( ! S.project || S.project.id !== id ) {
			main.innerHTML = skeleton( 4 );
			S.data = {};
			api( 'GET', 'projects/' + id ).then( function ( p ) {
				S.project = p;
				drawProject( tab );
			} ).catch( function ( e ) {
				main.innerHTML = empty( 'lock', t( 'Project not available' ), e.message, '<a class="pln-btn pln-btn-primary" href="#/">' + esc( t( 'Back to projects' ) ) + '</a>' );
			} );
		} else {
			drawProject( tab );
		}
	}

	function drawProject( tab ) {
		var p = S.project;
		S.tab = TABS.some( function ( x ) {
			return x[ 0 ] === tab;
		} ) ? tab : 'overview';

		var counts = {
			files: p.counts.files,
			messages: p.counts.messages,
			tasks: p.counts.open_tasks
		};

		var staffActions = isStaff ? '<div class="pln-head-actions"><select class="pln-select pln-select-sm" data-act="quick-status" aria-label="' + esc( t( 'Status' ) ) + '">' + Object.keys( cfg.statuses ).map( function ( k ) {
			return '<option value="' + k + '"' + ( p.status === k ? ' selected' : '' ) + '>' + esc( cfg.statuses[ k ] ) + '</option>';
		} ).join( '' ) + '</select><button class="pln-btn pln-btn-ghost pln-btn-sm" data-act="edit-project">' + icon( 'pencil' ) + esc( t( 'Edit' ) ) + '</button><button class="pln-btn pln-btn-ghost pln-btn-sm pln-danger-text" data-act="delete-project">' + icon( 'trash' ) + '</button></div>' : '';

		var html = '<a class="pln-back" href="#/">' + icon( 'back' ) + esc( isStaff ? t( 'All projects' ) : t( 'All projects' ) ) + '</a>' +
			'<section class="pln-card pln-phead"><div class="pln-phead-main"><div class="pln-phead-title">' + statusBadge( p ) + '<h1>' + esc( p.title ) + '</h1><div class="pln-phead-meta">' + ( isStaff ? '<span class="pln-meta">' + avatar( p.client, 'xs' ) + esc( p.client.name ) + '</span>' : '' ) + ( p.start_date ? '<span class="pln-meta">' + icon( 'calendar' ) + esc( fmtDate( p.start_date ) ) + ( p.due_date ? ' → ' + esc( fmtDate( p.due_date ) ) : '' ) + '</span>' : ( p.due_date ? '<span class="pln-meta">' + icon( 'calendar' ) + esc( t( 'Due %s', fmtDate( p.due_date ) ) ) + '</span>' : '' ) ) + '</div></div>' + staffActions + '</div><div class="pln-phead-progress">' + progressBar( p.progress ) + '<span>' + esc( t( '%s% complete', p.progress ) ) + '</span></div></section>' +
			'<nav class="pln-tabs" role="tablist">' + TABS.map( function ( x ) {
				return '<a role="tab" class="pln-tab' + ( S.tab === x[ 0 ] ? ' is-active' : '' ) + '" href="#/project/' + p.id + '/' + x[ 0 ] + '">' + icon( x[ 1 ] ) + '<span>' + esc( t( x[ 2 ] ) ) + '</span>' + ( counts[ x[ 0 ] ] ? '<b>' + counts[ x[ 0 ] ] + '</b>' : '' ) + '</a>';
			} ).join( '' ) + '</nav><div id="pln-tab" class="pln-tabpane">' + skeleton( 3 ) + '</div>';
		var oldTabs = main.querySelector( '.pln-tabs' );
		var keepScroll = oldTabs ? oldTabs.scrollLeft : 0;
		main.innerHTML = html;
		var newTabs = main.querySelector( '.pln-tabs' );
		if ( newTabs ) {
			newTabs.scrollLeft = keepScroll;
			var cur = newTabs.querySelector( '.is-active' );
			if ( cur ) {
				var l = cur.offsetLeft - 8, r = cur.offsetLeft + cur.offsetWidth + 8;
				if ( l < newTabs.scrollLeft ) {
					newTabs.scrollLeft = l;
				} else if ( r > newTabs.scrollLeft + newTabs.clientWidth ) {
					newTabs.scrollLeft = r - newTabs.clientWidth;
				}
			}
		}
		loadTab();
	}

	function refreshProject( redraw ) {
		return api( 'GET', 'projects/' + S.project.id ).then( function ( p ) {
			S.project = p;
			if ( redraw ) {
				drawProject( S.tab );
			}
			return p;
		} );
	}

	function loadTab() {
		var box = document.getElementById( 'pln-tab' );
		if ( ! box ) {
			return;
		}
		var id = S.project.id;
		var tab = S.tab;
		var done = function ( data ) {
			S.data[ tab ] = data;
			if ( S.tab === tab && S.project.id === id ) {
				paintTab();
			}
		};
		if ( tab === 'overview' ) {
			api( 'GET', 'projects/' + id + '/activity' ).then( done ).catch( function ( e ) {
				box.innerHTML = empty( 'alert', t( 'Could not load this section' ), e.message );
			} );
		} else {
			var path = { files: 'files', messages: 'messages', tasks: 'tasks', activity: 'activity' }[ tab ];
			api( 'GET', 'projects/' + id + '/' + path ).then( done ).catch( function ( e ) {
				box.innerHTML = empty( 'alert', t( 'Could not load this section' ), e.message );
			} );
		}
	}

	function paintTab() {
		var box = document.getElementById( 'pln-tab' );
		if ( ! box ) {
			return;
		}
		var fn = { overview: tabOverview, files: tabFiles, messages: tabMessages, tasks: tabTasks, activity: tabActivity }[ S.tab ];
		box.innerHTML = fn( S.data[ S.tab ] );
		if ( S.tab === 'messages' ) {
			var list = document.getElementById( 'pln-chat-list' );
			if ( list ) {
				list.scrollTop = list.scrollHeight;
			}
			startPoll();
		}
	}

	/* ---- overview */

	function tabOverview( activity ) {
		var p = S.project;
		var needs = [];
		if ( isStaff ? p.counts.open_tasks : p.counts.open_client_tasks ) {
			needs.push( [ 'checkcircle', isStaff ? ( 1 === +p.counts.open_tasks ? t( '1 open task' ) : t( '%s open tasks', p.counts.open_tasks ) ) : ( 1 === +p.counts.open_client_tasks ? t( '1 task is waiting for you' ) : t( '%s tasks are waiting for you', p.counts.open_client_tasks ) ), 'tasks' ] );
		}

		var ms = p.milestones.length ? '<ol class="pln-miles">' + p.milestones.map( function ( m ) {
			return '<li class="' + ( m.done ? 'is-done' : '' ) + '"><span class="pln-mile-dot">' + ( m.done ? icon( 'check' ) : '' ) + '</span><div><strong>' + esc( m.title ) + '</strong>' + ( m.due ? '<small>' + esc( fmtDate( m.due ) ) + '</small>' : '' ) + '</div>' + ( isStaff ? '<div class="pln-mile-actions"><button class="pln-icon-btn" data-act="ms-toggle" data-id="' + esc( m.id ) + '" title="' + esc( m.done ? t( 'Mark as not done' ) : t( 'Mark as done' ) ) + '">' + icon( m.done ? 'x' : 'check' ) + '</button><button class="pln-icon-btn" data-act="ms-del" data-id="' + esc( m.id ) + '" title="' + esc( t( 'Remove' ) ) + '">' + icon( 'trash' ) + '</button></div>' : '' ) + '</li>';
		} ).join( '' ) + '</ol>' : empty( 'flag', t( 'No milestones yet' ), isStaff ? t( 'Break the project into steps so your client can follow along.' ) : t( 'Your team will add the key steps here.' ) );

		var msAdd = isStaff ? '<form class="pln-inline-form" data-form="milestone"><input class="pln-input" name="title" placeholder="' + esc( t( 'Add a milestone, for example "Design approved"' ) ) + '" required><input class="pln-input pln-date" type="date" name="due" aria-label="' + esc( t( 'Due date' ) ) + '"><button class="pln-btn pln-btn-primary" type="submit">' + icon( 'plus' ) + esc( t( 'Add' ) ) + '</button></form>' : '';

		var left = '<div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'About this project' ) ) + '</h2></div><div class="pln-prose">' + ( p.description ? p.description : '<p class="pln-muted">' + esc( t( 'No description yet.' ) ) + '</p>' ) + '</div></div>' +
			'<div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'Milestones' ) ) + '</h2></div>' + ms + msAdd + '</div>';

		var right = '<div class="pln-card pln-center">' + ring( p.progress, 132 ) + '<h3 class="pln-ring-label">' + esc( p.status_label ) + '</h3><p class="pln-muted">' + esc( p.due_date ? t( 'Due %s', fmtDate( p.due_date ) ) : t( 'No due date set' ) ) + '</p></div>' +
			'<div class="pln-card"><div class="pln-sec-head"><h2>' + esc( isStaff ? t( 'Needs attention' ) : t( 'What is next for you' ) ) + '</h2></div>' + ( needs.length ? '<ul class="pln-needs">' + needs.map( function ( n ) {
				return '<li><a href="#/project/' + p.id + '/' + n[ 2 ] + '"><span>' + icon( n[ 0 ] ) + '</span>' + esc( n[ 1 ] ) + icon( 'arrow', 'pln-needs-arrow' ) + '</a></li>';
			} ).join( '' ) + '</ul>' : '<p class="pln-muted pln-allgood">' + icon( 'checkcircle' ) + esc( t( 'You are all caught up.' ) ) + '</p>' ) + '</div>' +
			'<div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'Recent activity' ) ) + '</h2></div>' + activityList( ( activity || [] ).slice( 0, 5 ), false ) + '</div>';

		return '<div class="pln-cols pln-cols-wide"><div class="pln-col-main">' + left + '</div><aside class="pln-col-side">' + right + '</aside></div>';
	}

	/* ---- files */

	function fileTile( f ) {
		var ext = ( f.name.split( '.' ).pop() || '' ).slice( 0, 4 ).toUpperCase();
		if ( f.image ) {
			return '<span class="pln-ftile pln-ftile-img"><img src="' + esc( f.url + '&view=1' ) + '" alt="" loading="lazy" onerror="this.parentNode.classList.remove(\'pln-ftile-img\');this.remove()"><b>' + esc( ext ) + '</b></span>';
		}
		return '<span class="pln-ftile"><b>' + esc( ext ) + '</b></span>';
	}

		function tabFiles( files ) {
		var canUpload = isStaff || cfg.allowUploads;
		var drop = canUpload ? '<div class="pln-drop" id="pln-drop" tabindex="0"><span class="pln-drop-ic">' + icon( 'upload' ) + '</span><div><strong>' + esc( t( 'Drop files here or click to upload' ) ) + '</strong><small>' + esc( t( 'Up to %s per file', cfg.maxMb + ' MB' ) ) + '</small></div>' + '<input type="file" id="pln-file-input" multiple hidden></div><div id="pln-uploads"></div>' : '';
		var list = files.length ? '<div class="pln-files">' + files.map( function ( f ) {
			var actions = '<a class="pln-icon-btn" href="' + esc( f.url ) + '" title="' + esc( t( 'Download' ) ) + '">' + icon( 'download' ) + '</a>';
			if ( isStaff || f.user.id === cfg.user.id ) {
				actions += '<button class="pln-icon-btn" data-act="file-del" data-id="' + f.id + '" title="' + esc( t( 'Delete' ) ) + '">' + icon( 'trash' ) + '</button>';
			}
			return '<article class="pln-file">' + fileTile( f ) + '<div class="pln-file-body"><h4>' + esc( f.name ) + '</h4><p>' + esc( size( f.size ) ) + ' · ' + esc( f.user.name ) + ' · ' + esc( ago( f.time ) ) + '</p>' + '</div><div class="pln-file-side"><div class="pln-file-actions">' + actions + '</div></div></article>';
		} ).join( '' ) + '</div>' : empty( 'file', t( 'No files yet' ), canUpload ? t( 'Upload documents, designs or anything you want to share.' ) : t( 'Files shared by your team will appear here.' ) );
		return drop + list;
	}

	/* ---- messages */

	function bubble( m ) {
		var mine = m.user.id === cfg.user.id;
		return '<div class="pln-msg' + ( mine ? ' is-mine' : '' ) + '" data-mid="' + m.id + '">' + ( mine ? '' : avatar( m.user, 'sm' ) ) + '<div class="pln-msg-body"><div class="pln-msg-meta"><strong>' + esc( m.user.name ) + '</strong>' + ( m.user.staff ? badge( t( 'Team' ), 'blue' ) : '' ) + '<small>' + esc( ago( m.time ) ) + ' · ' + esc( clock( m.time ) ) + '</small></div><div class="pln-msg-text">' + esc( m.body ).replace( /\n/g, '<br>' ) + '</div></div></div>';
	}

	function tabMessages( msgs ) {
		var canPost = isStaff || cfg.allowMessages;
		return '<div class="pln-card pln-chat"><div class="pln-chat-list" id="pln-chat-list">' + ( msgs.length ? msgs.map( bubble ).join( '' ) : empty( 'chat', t( 'No messages yet' ), canPost ? t( 'Start the conversation below.' ) : '' ) ) + '</div>' + ( canPost ? '<form class="pln-compose" data-form="message"><textarea class="pln-textarea" name="body" rows="1" maxlength="5000" placeholder="' + esc( t( 'Write a message…' ) ) + '" required></textarea><button class="pln-btn pln-btn-primary" type="submit" aria-label="' + esc( t( 'Send' ) ) + '">' + icon( 'send' ) + '<span>' + esc( t( 'Send' ) ) + '</span></button></form>' : '' ) + '</div>';
	}

	function startPoll() {
		stopPoll();
		S.poll = setInterval( function () {
			if ( document.hidden || S.tab !== 'messages' || ! S.project ) {
				return;
			}
			var list = S.data.messages || [];
			var last = list.length ? list[ list.length - 1 ].id : 0;
			api( 'GET', 'projects/' + S.project.id + '/messages?after=' + last ).then( function ( fresh ) {
				if ( fresh.length ) {
					appendMessages( fresh );
				}
			} ).catch( function () {} );
		}, 12000 );
	}

	function stopPoll() {
		if ( S.poll ) {
			clearInterval( S.poll );
			S.poll = null;
		}
	}

	function appendMessages( fresh ) {
		var list = document.getElementById( 'pln-chat-list' );
		if ( ! list ) {
			return;
		}
		var empties = list.querySelector( '.pln-empty' );
		if ( empties ) {
			empties.remove();
		}
		fresh.forEach( function ( m ) {
			if ( list.querySelector( '[data-mid="' + m.id + '"]' ) ) {
				return;
			}
			list.insertAdjacentHTML( 'beforeend', bubble( m ) );
			S.data.messages.push( m );
		} );
		list.scrollTop = list.scrollHeight;
	}

	/* ---- tasks */

	function taskRow( tk ) {
		var mine = ! isStaff && tk.assignee === 'client';
		var canToggle = isStaff || mine;
		var who = tk.assignee === 'client' ? ( isStaff ? S.project.client.name : t( 'You' ) ) : t( 'Team' );
		return '<li class="pln-task' + ( tk.status === 'done' ? ' is-done' : '' ) + '"><button class="pln-check-btn" data-act="task-toggle" data-id="' + tk.id + '" ' + ( canToggle ? '' : 'disabled' ) + ' aria-label="' + esc( tk.status === 'done' ? t( 'Mark as open' ) : t( 'Mark as done' ) ) + '">' + icon( 'check' ) + '</button><div class="pln-task-body"><strong>' + esc( tk.title ) + '</strong><div>' + badge( who, tk.assignee === 'client' ? 'amber' : 'blue' ) + ( tk.due_date ? '<span class="pln-meta' + ( tk.overdue ? ' is-late' : '' ) + '">' + icon( 'calendar' ) + esc( fmtDate( tk.due_date ) ) + ( tk.overdue ? ' · ' + esc( t( 'Overdue' ) ) : '' ) + '</span>' : '' ) + '</div></div>' + ( isStaff ? '<button class="pln-icon-btn" data-act="task-del" data-id="' + tk.id + '" title="' + esc( t( 'Delete' ) ) + '">' + icon( 'trash' ) + '</button>' : '' ) + '</li>';
	}

	function tabTasks( tasks ) {
		var open = tasks.filter( function ( x ) {
			return x.status === 'open';
		} );
		var done = tasks.filter( function ( x ) {
			return x.status === 'done';
		} );
		var add = isStaff ? '<form class="pln-card pln-inline-form pln-task-add" data-form="task"><input class="pln-input" name="title" placeholder="' + esc( t( 'Add a task' ) ) + '" required><select class="pln-select" name="assignee"><option value="client">' + esc( t( 'For the client' ) ) + '</option><option value="team">' + esc( t( 'For the team' ) ) + '</option></select><input class="pln-input pln-date" type="date" name="due_date" aria-label="' + esc( t( 'Due date' ) ) + '"><button class="pln-btn pln-btn-primary" type="submit">' + icon( 'plus' ) + esc( t( 'Add' ) ) + '</button></form>' : '';
		var out = add;
		out += '<div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'Open' ) ) + ' <span class="pln-count">' + open.length + '</span></h2></div>' + ( open.length ? '<ul class="pln-tasks">' + open.map( taskRow ).join( '' ) + '</ul>' : empty( 'checkcircle', t( 'Nothing to do right now' ), '' ) ) + '</div>';
		if ( done.length ) {
			out += '<div class="pln-card"><div class="pln-sec-head"><h2>' + esc( t( 'Completed' ) ) + ' <span class="pln-count">' + done.length + '</span></h2></div><ul class="pln-tasks">' + done.map( taskRow ).join( '' ) + '</ul></div>';
		}
		return out;
	}

	function tabActivity( items ) {
		return '<div class="pln-card">' + activityList( items, false ) + '</div>';
	}

	/* ------------------------------------------------------------------ clients (team) */

	function renderClients() {
		main.innerHTML = pageHead( t( 'Clients' ), t( 'People who can sign in to your portal.' ), '<button class="pln-btn pln-btn-primary" data-act="new-client">' + icon( 'plus' ) + esc( t( 'Add client' ) ) + '</button>' ) +
			'<div class="pln-toolbar"><div class="pln-search">' + icon( 'search' ) + '<input type="search" class="pln-input" placeholder="' + esc( t( 'Search clients…' ) ) + '" data-filter="client-search"></div></div><div id="pln-clist">' + skeleton( 3 ) + '</div>';
		loadClients( '' );
	}

	function loadClients( search ) {
		api( 'GET', 'clients?search=' + encodeURIComponent( search ) ).then( function ( list ) {
			S.clients = list;
			var box = document.getElementById( 'pln-clist' );
			if ( ! box ) {
				return;
			}
			if ( ! list.length ) {
				box.innerHTML = empty( 'users', search ? t( 'No clients found' ) : t( 'No clients yet' ), search ? '' : t( 'Add a client to give them their own private portal.' ), search ? '' : '<button class="pln-btn pln-btn-primary" data-act="new-client">' + icon( 'plus' ) + esc( t( 'Add client' ) ) + '</button>' );
				return;
			}
			box.innerHTML = '<div class="pln-grid pln-grid-clients">' + list.map( function ( c ) {
				return '<article class="pln-card pln-client"><div class="pln-client-top">' + avatar( c, 'lg' ) + '<div><h3>' + esc( c.name ) + '</h3><p>' + esc( c.company || t( 'No company' ) ) + '</p></div></div><div class="pln-client-lines"><span>' + icon( 'mail' ) + esc( c.email ) + '</span>' + ( c.phone ? '<span>' + icon( 'clock' ) + esc( c.phone ) + '</span>' : '' ) + '<span>' + icon( 'folder' ) + esc( t( '%s projects', c.projects ) ) + '</span></div><div class="pln-client-flags">' + ( c.last_login ? badge( t( 'Last seen %s', ago( c.last_login ) ), 'green' ) : badge( t( 'Never signed in' ), 'slate' ) ) + '</div><div class="pln-client-actions"><button class="pln-btn pln-btn-primary pln-btn-sm" data-act="client-project" data-id="' + c.id + '">' + icon( 'plus' ) + esc( t( 'Project' ) ) + '</button><button class="pln-btn pln-btn-ghost pln-btn-sm" data-act="client-edit" data-id="' + c.id + '">' + icon( 'pencil' ) + '</button><button class="pln-btn pln-btn-ghost pln-btn-sm" data-act="client-invite" data-id="' + c.id + '" title="' + esc( t( 'Send sign-in email' ) ) + '">' + icon( 'mail' ) + '</button>' + '<button class="pln-btn pln-btn-ghost pln-btn-sm pln-danger-text" data-act="client-del" data-id="' + c.id + '">' + icon( 'trash' ) + '</button></div></article>';
			} ).join( '' ) + '</div>';
		} ).catch( fail );
	}

	function findClient( id ) {
		return ( S.clients || [] ).filter( function ( c ) {
			return c.id === id;
		} )[ 0 ];
	}

	function clientModal( c ) {
		var body = '<form data-form="client" class="pln-form pln-form-2"><input type="hidden" name="id" value="' + ( c ? c.id : '' ) + '">' +
			field( t( 'First name' ), '<input class="pln-input" name="first_name" value="' + esc( c ? c.first_name : '' ) + '" required>' ) +
			field( t( 'Last name' ), '<input class="pln-input" name="last_name" value="' + esc( c ? c.last_name : '' ) + '">' ) +
			field( t( 'Email' ), '<input class="pln-input" type="email" name="email" value="' + esc( c ? c.email : '' ) + '" required>', '', 'pln-span2' ) +
			field( t( 'Company' ), '<input class="pln-input" name="company" value="' + esc( c ? c.company : '' ) + '">' ) +
			field( t( 'Phone' ), '<input class="pln-input" name="phone" value="' + esc( c ? c.phone : '' ) + '">' ) +
			( c ? '' : '<div class="pln-span2">' + toggle( 'send_invite', t( 'Email sign-in details' ), true, t( 'They get a link to choose a password and open the portal.' ) ) + '</div>' ) +
			'<div class="pln-form-actions pln-span2"><button type="button" class="pln-btn pln-btn-ghost" data-act="modal-close">' + esc( t( 'Cancel' ) ) + '</button><button class="pln-btn pln-btn-primary" type="submit">' + esc( c ? t( 'Save changes' ) : t( 'Add client' ) ) + '</button></div></form>';
		openModal( c ? t( 'Edit client' ) : t( 'Add client' ), body );
	}

	function ensureClients() {
		if ( S.clients ) {
			return Promise.resolve( S.clients );
		}
		return api( 'GET', 'clients' ).then( function ( l ) {
			S.clients = l;
			return l;
		} );
	}

	function projectModal( p, presetClient ) {
		ensureClients().then( function ( clients ) {
			if ( ! clients.length ) {
				openModal( t( 'Add a client first' ), '<p class="pln-modal-text">' + esc( t( 'Projects belong to a client. Add your first client, then create the project.' ) ) + '</p><div class="pln-modal-actions"><button class="pln-btn pln-btn-primary" data-act="new-client">' + esc( t( 'Add client' ) ) + '</button></div>', { size: 'sm' } );
				return;
			}
			var sel = p ? p.client_id : ( presetClient || 0 );
			var body = '<form data-form="project" class="pln-form pln-form-2"><input type="hidden" name="id" value="' + ( p ? p.id : '' ) + '">' +
				field( t( 'Project title' ), '<input class="pln-input" name="title" value="' + esc( p ? p.title : '' ) + '" required>', '', 'pln-span2' ) +
				field( t( 'Client' ), '<select class="pln-select" name="client_id" required><option value="">' + esc( t( 'Choose a client…' ) ) + '</option>' + clients.map( function ( c ) {
					return '<option value="' + c.id + '"' + ( c.id === sel ? ' selected' : '' ) + '>' + esc( c.name + ( c.company ? ' — ' + c.company : '' ) ) + '</option>';
				} ).join( '' ) + '</select>' ) +
				field( t( 'Status' ), '<select class="pln-select" name="status">' + Object.keys( cfg.statuses ).map( function ( k ) {
					return '<option value="' + k + '"' + ( ( p ? p.status : 'active' ) === k ? ' selected' : '' ) + '>' + esc( cfg.statuses[ k ] ) + '</option>';
				} ).join( '' ) + '</select>' ) +
				field( t( 'Start date' ), '<input class="pln-input" type="date" name="start_date" value="' + esc( p ? p.start_date : '' ) + '">' ) +
				field( t( 'Due date' ), '<input class="pln-input" type="date" name="due_date" value="' + esc( p ? p.due_date : '' ) + '">' ) +
				field( t( 'Description' ), '<textarea class="pln-textarea" name="description" rows="4" placeholder="' + esc( t( 'What is this project about?' ) ) + '">' + esc( p ? p.description.replace( /<[^>]+>/g, '' ) : '' ) + '</textarea>', '', 'pln-span2' ) +
				( p && ! p.milestones.length ? field( t( 'Progress (%)' ), '<input class="pln-input" type="number" min="0" max="100" name="manual_progress" value="' + p.manual_progress + '">', t( 'Used when there are no milestones. With milestones, progress is calculated for you.' ), 'pln-span2' ) : '' ) +
				'<div class="pln-form-actions pln-span2"><button type="button" class="pln-btn pln-btn-ghost" data-act="modal-close">' + esc( t( 'Cancel' ) ) + '</button><button class="pln-btn pln-btn-primary" type="submit">' + esc( p ? t( 'Save changes' ) : t( 'Create project' ) ) + '</button></div></form>';
			openModal( p ? t( 'Edit project' ) : t( 'New project' ), body );
		} ).catch( fail );
	}

	/* ------------------------------------------------------------------ settings (team) */

	function renderSettings() {
		main.innerHTML = pageHead( t( 'Settings' ), t( 'Brand your portal and choose how it behaves.' ) ) + skeleton( 3 );
		api( 'GET', 'settings' ).then( function ( s ) {
			S.settings = s;
			var html = pageHead( t( 'Settings' ), t( 'Brand your portal and choose how it behaves.' ) ) +
				'<form data-form="settings" class="pln-settings">' +
				section( 'spark', t( 'Brand' ), t( 'How your clients see your portal.' ),
					'<div class="pln-form pln-form-2">' +
					field( t( 'Brand name' ), '<input class="pln-input" name="brand_name" value="' + esc( s.brand_name ) + '">' ) +
					field( t( 'Accent colour' ), '<div class="pln-color"><input type="color" name="accent" value="' + esc( s.accent ) + '"><input class="pln-input" data-color-text value="' + esc( s.accent ) + '" maxlength="7"></div>' ) +
					field( t( 'Logo' ), '<div class="pln-logo-field"><input class="pln-input" name="logo_url" id="pln-logo-url" value="' + esc( s.logo_url ) + '" placeholder="https://"><button type="button" class="pln-btn pln-btn-ghost" data-act="pick-logo">' + icon( 'image' ) + esc( t( 'Choose' ) ) + '</button></div>', t( 'Shown in the portal header and in emails. Leave empty for the default mark.' ), 'pln-span2' ) +
					field( t( 'Welcome message' ), '<input class="pln-input" name="welcome" value="' + esc( s.welcome ) + '">', t( 'Shown at the top of the client home screen.' ), 'pln-span2' ) + '</div>' ) +
				section( 'lock', t( 'Portal access' ), t( 'What clients can do and where they land.' ),
					'<div class="pln-stackf">' +
					toggle( 'allow_messages', t( 'Clients can send messages' ), s.allow_messages ) +
					toggle( 'allow_uploads', t( 'Clients can upload files' ), s.allow_uploads ) +
					toggle( 'hide_admin_bar', t( 'Hide the WordPress toolbar from clients' ), s.hide_admin_bar ) +
					toggle( 'use_avatars', t( 'Show profile pictures' ), s.use_avatars, t( 'Loads pictures from the WordPress avatar service (Gravatar by default), which receives a hash of the email address.' ) ) +
					toggle( 'block_admin', t( 'Keep clients out of the WordPress admin' ), s.block_admin, t( 'Clients are sent to the portal if they open /wp-admin.' ) ) +
					field( t( 'Maximum upload size (MB)' ), '<input class="pln-input pln-narrow" type="number" min="1" max="512" name="max_upload_mb" value="' + esc( s.max_upload_mb ) + '">', t( 'Your server limit is %s.', cfg.serverMax ) ) + '</div>' ) +
				section( 'trash', t( 'Data' ), '', toggle( 'delete_data', t( 'Delete all Mhr Foyerly data when the plugin is deleted' ), s.delete_data, t( 'Projects, messages, files and settings. This cannot be undone.' ) ) ) +
				'<div class="pln-savebar"><span class="pln-muted">' + icon( 'link' ) + esc( t( 'Portal page' ) ) + ': <a href="' + esc( cfg.portalUrl ) + '" target="_blank" rel="noopener">' + esc( cfg.portalUrl ) + '</a></span><button class="pln-btn pln-btn-primary" type="submit">' + esc( t( 'Save settings' ) ) + '</button></div></form>';
			main.innerHTML = html;
		} ).catch( function ( e ) {
			main.innerHTML = empty( 'alert', t( 'Could not load settings' ), e.message );
		} );
	}

	function section( ic, title, sub, body ) {
		return '<section class="pln-card pln-section"><div class="pln-section-side"><span class="pln-tile">' + icon( ic ) + '</span><div><h2>' + esc( title ) + '</h2>' + ( sub ? '<p>' + esc( sub ) + '</p>' : '' ) + '</div></div><div class="pln-section-body">' + body + '</div></section>';
	}

	function collectSettings( form ) {
		var fd = {};
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( ! el.name ) {
				return;
			}
			fd[ el.name ] = el.type === 'checkbox' ? ( el.checked ? 1 : 0 ) : el.value;
		} );
		return fd;
	}

	/* ------------------------------------------------------------------ uploads */

	function uploadFiles( files ) {
		var box = document.getElementById( 'pln-uploads' );
		var pending = files.length;
		Array.prototype.forEach.call( files, function ( file ) {
			var row = document.createElement( 'div' );
			row.className = 'pln-upload';
			row.innerHTML = '<span>' + esc( file.name ) + '</span><div class="pln-bar"><span data-pln-w="0"></span></div><small>0%</small>';
			if ( box ) {
				box.appendChild( row );
			}
			var fd = new FormData();
			fd.append( 'file', file );
			var xhr = new XMLHttpRequest();
			xhr.open( 'POST', apiUrl( 'projects/' + S.project.id + '/files' ) );
			xhr.setRequestHeader( 'X-WP-Nonce', cfg.nonce );
			xhr.withCredentials = true;
			xhr.upload.onprogress = function ( e ) {
				if ( e.lengthComputable ) {
					var pct = Math.round( e.loaded / e.total * 100 );
					row.querySelector( '.pln-bar span' ).style.width = pct + '%';
					row.querySelector( 'small' ).textContent = pct + '%';
				}
			};
			xhr.onload = function () {
				var res = {};
				try {
					res = JSON.parse( xhr.responseText );
				} catch ( e ) {}
				if ( xhr.status >= 200 && xhr.status < 300 ) {
					row.classList.add( 'is-done' );
					row.querySelector( 'small' ).textContent = t( 'Done' );
				} else {
					row.classList.add( 'is-fail' );
					row.querySelector( 'small' ).textContent = res.message || t( 'Failed' );
					toast( res.message || t( 'Upload failed' ), 'err' );
				}
				if ( --pending === 0 ) {
					refreshProject( false ).then( function () {
						S.data.files = null;
						if ( S.tab === 'files' ) {
							loadTab();
						}
					} );
				}
			};
			xhr.onerror = function () {
				row.classList.add( 'is-fail' );
				row.querySelector( 'small' ).textContent = t( 'Failed' );
				if ( --pending === 0 ) {
					loadTab();
				}
			};
			xhr.send( fd );
		} );
	}

	/* ------------------------------------------------------------------ events */

	function formData( form ) {
		var o = {};
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( ! el.name || el.disabled ) {
				return;
			}
			if ( el.type === 'checkbox' ) {
				o[ el.name ] = el.checked ? 1 : 0;
			} else {
				o[ el.name ] = el.value;
			}
		} );
		return o;
	}

	function milestonesPayload( list ) {
		return list.map( function ( m ) {
			return { id: m.id, title: m.title, due: m.due, done: m.done ? 1 : 0 };
		} );
	}

	function saveMilestones( list ) {
		return api( 'PUT', 'projects/' + S.project.id, { milestones: milestonesPayload( list ) } ).then( function ( p ) {
			S.project = p;
			drawProject( 'overview' );
		} );
	}

	root.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( 'form[data-form]' );
		if ( ! form ) {
			return;
		}
		e.preventDefault();
		var kind = form.getAttribute( 'data-form' );
		var btn = form.querySelector( 'button[type=submit]' );
		var d = formData( form );

		if ( kind === 'message' ) {
			if ( ! d.body.trim() ) {
				return;
			}
			busy( btn, true );
			api( 'POST', 'projects/' + S.project.id + '/messages', { body: d.body } ).then( function ( m ) {
				form.reset();
				busy( btn, false );
				S.data.messages = S.data.messages || [];
				appendMessages( [ m ] );
				S.project.counts.messages++;
			} ).catch( function ( err ) {
				busy( btn, false );
				fail( err );
			} );
		} else if ( kind === 'task' ) {
			busy( btn, true );
			api( 'POST', 'projects/' + S.project.id + '/tasks', d ).then( function () {
				toast( t( 'Task added' ) );
				refreshProject( false ).then( loadTab );
			} ).catch( function ( err ) {
				busy( btn, false );
				fail( err );
			} );
		} else if ( kind === 'milestone' ) {
			var list = S.project.milestones.slice();
			list.push( { id: '', title: d.title, due: d.due, done: 0 } );
			busy( btn, true );
			saveMilestones( list ).catch( function ( err ) {
				busy( btn, false );
				fail( err );
			} );
		} else if ( kind === 'client' ) {
			busy( btn, true );
			var id = d.id;
			var req = id ? api( 'PUT', 'clients/' + id, d ) : api( 'POST', 'clients', d );
			req.then( function ( c ) {
				closeModal();
				S.clients = null;
				if ( id ) {
					toast( t( 'Client updated' ) );
				} else {
					toast( c.mailed ? t( 'Client added and sign-in email sent' ) : t( 'Client added' ) );
				}
				if ( cfg.view === 'clients' ) {
					renderClients();
				} else if ( cfg.view === 'dashboard' ) {
					renderDashboard();
				}
			} ).catch( function ( err ) {
				busy( btn, false );
				fail( err );
			} );
		} else if ( kind === 'project' ) {
			busy( btn, true );
			var pid = d.id;
			var payload = { title: d.title, client_id: d.client_id, status: d.status, start_date: d.start_date, due_date: d.due_date, description: d.description };
			if ( d.manual_progress !== undefined ) {
				payload.manual_progress = d.manual_progress;
			}
			var preq = pid ? api( 'PUT', 'projects/' + pid, payload ) : api( 'POST', 'projects', payload );
			preq.then( function ( p ) {
				closeModal();
				toast( pid ? t( 'Project updated' ) : t( 'Project created' ) );
				if ( pid ) {
					S.project = p;
					drawProject( S.tab );
				} else {
					navTo( cfg.pages.projects + '#/project/' + p.id );
				}
			} ).catch( function ( err ) {
				busy( btn, false );
				fail( err );
			} );
		} else if ( kind === 'settings' ) {
			busy( btn, true );
			api( 'POST', 'settings', collectSettings( form ) ).then( function () {
				busy( btn, false );
				toast( t( 'Settings saved' ) );
			} ).catch( function ( err ) {
				busy( btn, false );
				fail( err );
			} );
		}
	} );

	root.addEventListener( 'click', function ( e ) {
		var stop = e.target.closest( '[data-stop]' );
		if ( stop ) {
			e.stopPropagation();
			return;
		}
		var drop = e.target.closest( '#pln-drop' );
		if ( drop && ! e.target.closest( 'label' ) ) {
			document.getElementById( 'pln-file-input' ).click();
			return;
		}
		var el = e.target.closest( '[data-act]' );
		if ( ! el ) {
			return;
		}
		var act = el.getAttribute( 'data-act' );
		var id = parseInt( el.getAttribute( 'data-id' ), 10 ) || 0;

		switch ( act ) {
			case 'modal-close':
				closeModal();
				break;
			case 'new-project':
				if ( modalEl ) {
					closeModal();
				}
				projectModal( null );
				break;
			case 'edit-project':
				projectModal( S.project );
				break;
			case 'client-project':
				projectModal( null, id );
				break;
			case 'delete-project':
				confirmBox( t( 'Delete this project?' ), t( 'All files, messages, and tasks in this project will be permanently deleted.' ), t( 'Delete project' ), true ).then( function ( ok ) {
					if ( ok ) {
						api( 'DELETE', 'projects/' + S.project.id ).then( function () {
							toast( t( 'Project deleted' ) );
							S.project = null;
							go( '#/' );
						} ).catch( fail );
					}
				} );
				break;
			case 'filter-status':
				S.filter.status = el.getAttribute( 'data-v' );
				renderProjectList();
				break;
			case 'new-client':
				if ( modalEl ) {
					closeModal();
				}
				clientModal( null );
				break;
			case 'client-edit':
				clientModal( findClient( id ) );
				break;
			case 'client-invite':
				api( 'POST', 'clients/' + id + '/invite' ).then( function ( r ) {
					toast( r.mailed ? t( 'Sign-in email sent' ) : t( 'The email could not be sent' ), r.mailed ? 'ok' : 'err' );
				} ).catch( fail );
				break;
			case 'client-del':
				confirmBox( t( 'Delete this client?' ), t( 'Their account will be removed. Clients with projects cannot be deleted.' ), t( 'Delete client' ), true ).then( function ( ok ) {
					if ( ok ) {
						api( 'DELETE', 'clients/' + id ).then( function () {
							toast( t( 'Client deleted' ) );
							S.clients = null;
							renderClients();
						} ).catch( fail );
					}
				} );
				break;
			case 'ms-toggle':
				saveMilestones( S.project.milestones.map( function ( m ) {
					if ( m.id === el.getAttribute( 'data-id' ) ) {
						m.done = ! m.done;
					}
					return m;
				} ) ).catch( fail );
				break;
			case 'ms-del':
				saveMilestones( S.project.milestones.filter( function ( m ) {
					return m.id !== el.getAttribute( 'data-id' );
				} ) ).catch( fail );
				break;
			case 'file-del':
				confirmBox( t( 'Delete this file?' ), t( 'It will be permanently removed.' ), t( 'Delete file' ), true ).then( function ( ok ) {
					if ( ok ) {
						api( 'DELETE', 'files/' + id ).then( function () {
							toast( t( 'File deleted' ) );
							refreshProject( false ).then( loadTab );
						} ).catch( fail );
					}
				} );
				break;
			case 'task-toggle':
				var list = S.data.tasks || [];
				var tk = list.filter( function ( x ) {
					return x.id === id;
				} )[ 0 ];
				if ( tk ) {
					api( 'PUT', 'tasks/' + id, { status: tk.status === 'done' ? 'open' : 'done' } ).then( function () {
						refreshProject( false ).then( loadTab );
					} ).catch( fail );
				}
				break;
			case 'task-del':
				api( 'DELETE', 'tasks/' + id ).then( function () {
					refreshProject( false ).then( loadTab );
				} ).catch( fail );
				break;
			case 'hide-pro':
				api( 'POST', 'hide-pro', {} ).catch( fail );
				cfg.proHidden = true;
				el.closest( '#pln-pro' ).remove();
				break;
			case 'pick-logo':
				if ( window.wp && window.wp.media ) {
					var frame = window.wp.media( { title: t( 'Choose a logo' ), multiple: false, library: { type: 'image' } } );
					frame.on( 'select', function () {
						var a = frame.state().get( 'selection' ).first().toJSON();
						document.getElementById( 'pln-logo-url' ).value = a.url;
					} );
					frame.open();
				}
				break;
		}
	} );

	root.addEventListener( 'change', function ( e ) {
		var el = e.target;
		if ( el.id === 'pln-file-input' && el.files.length ) {
			uploadFiles( el.files );
			el.value = '';
		} else if ( el.getAttribute( 'data-act' ) === 'quick-status' ) {
			api( 'PUT', 'projects/' + S.project.id, { status: el.value } ).then( function ( p ) {
				S.project = p;
				toast( t( 'Status updated' ) );
				drawProject( S.tab );
			} ).catch( fail );
		} else if ( el.type === 'color' ) {
			var txt = el.closest( '.pln-color' ).querySelector( '[data-color-text]' );
			txt.value = el.value;
		}
	} );

	root.addEventListener( 'input', function ( e ) {
		var el = e.target;
		var f = el.getAttribute( 'data-filter' );
		if ( f === 'search' ) {
			clearTimeout( searchTimer );
			searchTimer = setTimeout( function () {
				S.filter.search = el.value;
				loadProjectList();
			}, 250 );
		} else if ( f === 'client-search' ) {
			clearTimeout( searchTimer );
			searchTimer = setTimeout( function () {
				loadClients( el.value );
			}, 250 );
		} else if ( el.hasAttribute( 'data-color-text' ) && /^#[0-9a-fA-F]{6}$/.test( el.value ) ) {
			el.closest( '.pln-color' ).querySelector( 'input[type=color]' ).value = el.value;
		} else if ( el.classList.contains( 'pln-textarea' ) && el.closest( '.pln-compose' ) ) {
			el.style.height = 'auto';
			el.style.height = Math.min( el.scrollHeight, 160 ) + 'px';
		}
	} );

	root.addEventListener( 'keydown', function ( e ) {
		if ( e.target.closest && e.target.closest( '.pln-compose' ) && e.key === 'Enter' && ( e.ctrlKey || e.metaKey ) ) {
			e.preventDefault();
			e.target.closest( 'form' ).requestSubmit();
		}
		if ( e.target.id === 'pln-drop' && ( e.key === 'Enter' || e.key === ' ' ) ) {
			e.preventDefault();
			document.getElementById( 'pln-file-input' ).click();
		}
	} );

	[ 'dragenter', 'dragover' ].forEach( function ( ev ) {
		root.addEventListener( ev, function ( e ) {
			var d = e.target.closest && e.target.closest( '#pln-drop' );
			if ( d ) {
				e.preventDefault();
				d.classList.add( 'is-over' );
			}
		} );
	} );
	[ 'dragleave', 'drop' ].forEach( function ( ev ) {
		root.addEventListener( ev, function ( e ) {
			var d = e.target.closest && e.target.closest( '#pln-drop' );
			if ( d ) {
				e.preventDefault();
				d.classList.remove( 'is-over' );
				if ( ev === 'drop' && e.dataTransfer && e.dataTransfer.files.length ) {
					uploadFiles( e.dataTransfer.files );
				}
			}
		} );
	} );

	/* ------------------------------------------------------------------ routing */

	function route() {
		closeModal();
		stopPoll();
		window.scrollTo( 0, 0 );
		var r = parseHash();
		if ( isStaff ) {
			if ( cfg.view === 'dashboard' ) {
				return renderDashboard();
			}
			if ( cfg.view === 'clients' ) {
				return renderClients();
			}
			if ( cfg.view === 'settings' ) {
				return renderSettings();
			}
			if ( r.name === 'project' ) {
				return renderProject( r.id, r.tab );
			}
			S.project = null;
			return renderProjectList();
		}
		if ( r.name === 'project' ) {
			return renderProject( r.id, r.tab );
		}
		S.project = null;
		renderPortalHome();
	}

	function start() {
		buildShell();
		if ( cfg.openProject && ! window.location.hash ) {
			window.location.hash = '#/project/' + cfg.openProject;
		}
		if ( isStaff ) {
			document.addEventListener( 'click', function ( e ) {
				if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
					return;
				}
				var a = e.target.closest ? e.target.closest( 'a[href]' ) : null;
				if ( ! a || a.target === '_blank' || ! viewForUrl( a.href ) ) {
					return;
				}
				if ( ! root.contains( a ) && ! a.closest( '#adminmenu' ) ) {
					return;
				}
				e.preventDefault();
				navTo( a.href );
			} );
			window.addEventListener( 'popstate', function () {
				var v = viewForUrl( window.location.href );
				if ( v && v !== cfg.view ) {
					cfg.view = v;
					syncChrome();
					route();
				}
			} );
		}
		window.addEventListener( 'hashchange', function () {
			var r = parseHash();
			if ( r.name === 'project' && S.project && S.project.id === r.id && document.getElementById( 'pln-tab' ) ) {
				stopPoll();
				drawProject( r.tab );
				return;
			}
			route();
		} );
		route();
	}

	start();
}() );
