/*
 * OxyEasy — logica della schermata di caricamento.
 * JavaScript semplice, senza dipendenze: la pagina deve aprirsi in fretta
 * anche con due tacche di rete.
 *
 * I testi non stanno qui: arrivano tradotti da PHP dentro DATA.i18n, cosi'
 * finiscono nel .pot come tutte le altre stringhe del plugin.
 */
( function () {
	'use strict';

	// I dati arrivano da PHP come script inline (wp_add_inline_script).
	var DATA = window.WP_EASY_DATA;
	if ( ! DATA ) {
		return;
	}
	var T = DATA.i18n;
	var MAX_BYTES = 900 * 1024;
	var QUALITY_STEPS = [ DATA.quality, DATA.quality - 0.1, DATA.quality - 0.2, DATA.quality - 0.32 ];

	var photos = [];
	var sending = false;

	var $ = function ( id ) {
		return document.getElementById( id );
	};

	/**
	 * Sostituisce i segnaposto di sprintf usati nelle stringhe tradotte:
	 * %s, %d e le forme numerate %1$s, %2$d che servono ai traduttori per
	 * cambiare l'ordine delle parole.
	 */
	function fmt( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var next = 0;

		return String( template ).replace( /%(?:(\d+)\$)?([sd%])/g, function ( match, position, type ) {
			if ( '%' === type ) {
				return '%';
			}
			var value = position ? args[ position - 1 ] : args[ next++ ];
			return ( undefined === value ) ? '' : String( value );
		} );
	}

	/* ---------------------------------------------------------------- foto */

	/**
	 * Ridimensiona e ricomprime lo scatto: uno scatto da telefono pesa 3-12 MB
	 * e su rete mobile e' il collo di bottiglia dell'intera operazione.
	 */
	function compress( file ) {
		return loadImage( file ).then( function ( source ) {
			var w = source.width;
			var h = source.height;
			var scale = Math.min( 1, DATA.maxSide / Math.max( w, h ) );

			var canvas = document.createElement( 'canvas' );
			canvas.width = Math.max( 1, Math.round( w * scale ) );
			canvas.height = Math.max( 1, Math.round( h * scale ) );

			var ctx = canvas.getContext( '2d' );
			ctx.imageSmoothingQuality = 'high';
			// Sfondo bianco: i PNG con trasparenza altrimenti diventano neri.
			ctx.fillStyle = '#ffffff';
			ctx.fillRect( 0, 0, canvas.width, canvas.height );
			ctx.drawImage( source, 0, 0, canvas.width, canvas.height );
			if ( source.close ) {
				source.close();
			}

			return shrink( canvas, 0 );
		} ).then( function ( blob ) {
			return {
				blob: blob,
				name: safeName( file.name ),
				url: URL.createObjectURL( blob ),
				originalBytes: file.size,
				bytes: blob.size
			};
		} );
	}

	/** Abbassa la qualita' finche' il file non sta sotto la soglia. */
	function shrink( canvas, step ) {
		return new Promise( function ( resolve ) {
			canvas.toBlob( function ( blob ) {
				if ( ! blob ) {
					resolve( null );
				} else if ( blob.size <= MAX_BYTES || step >= QUALITY_STEPS.length - 1 ) {
					resolve( blob );
				} else {
					resolve( shrink( canvas, step + 1 ) );
				}
			}, 'image/jpeg', Math.max( 0.4, QUALITY_STEPS[ step ] ) );
		} );
	}

	/**
	 * createImageBitmap con imageOrientation rispetta l'EXIF: senza, le foto
	 * scattate in verticale finiscono coricate sulla scheda prodotto.
	 */
	function loadImage( file ) {
		if ( window.createImageBitmap ) {
			try {
				return createImageBitmap( file, { imageOrientation: 'from-image' } ).catch( fallback );
			} catch ( e ) {
				return fallback();
			}
		}
		return fallback();

		function fallback() {
			return new Promise( function ( resolve, reject ) {
				var url = URL.createObjectURL( file );
				var img = new Image();
				img.onload = function () {
					URL.revokeObjectURL( url );
					resolve( img );
				};
				img.onerror = function () {
					URL.revokeObjectURL( url );
					reject( new Error( T.unreadable ) );
				};
				img.src = url;
			} );
		}
	}

	function safeName( name ) {
		var stem = String( name || 'foto' ).replace( /\.[^.]+$/, '' ).replace( /[^a-zA-Z0-9-_]+/g, '-' ).slice( 0, 40 );
		return ( stem || 'foto' ) + '.jpg';
	}

	function formatBytes( bytes ) {
		if ( bytes >= 1024 * 1024 ) {
			return ( bytes / ( 1024 * 1024 ) ).toFixed( 1 ) + ' MB';
		}
		return Math.round( bytes / 1024 ) + ' KB';
	}

	function addFiles( list ) {
		if ( ! list || ! list.length ) {
			return;
		}
		message( null );

		var room = DATA.maxPhotos - photos.length;
		var files = Array.prototype.slice.call( list, 0, Math.max( 0, room ) );
		if ( ! files.length ) {
			message( 'error', fmt( T.tooManyPhotos, DATA.maxPhotos ) );
			return;
		}

		setBusy( true, T.optimising );

		files.reduce( function ( chain, file ) {
			return chain.then( function () {
				if ( file.type.indexOf( 'image/' ) !== 0 ) {
					return null;
				}
				return compress( file ).then( function ( photo ) {
					photos.push( photo );
					renderPhotos();
				} ).catch( function ( err ) {
					message( 'error', fmt( T.photoError, file.name, err.message ) );
				} );
			} );
		}, Promise.resolve() ).then( function () {
			setBusy( false );
			renderPhotos();
		} );
	}

	function removePhoto( index ) {
		URL.revokeObjectURL( photos[ index ].url );
		photos.splice( index, 1 );
		renderPhotos();
	}

	function renderPhotos() {
		var box = $( 'photos' );
		box.innerHTML = '';

		photos.forEach( function ( photo, i ) {
			var wrap = document.createElement( 'div' );
			wrap.className = 'thumb';

			var img = document.createElement( 'img' );
			img.src = photo.url;
			img.alt = fmt( T.photoAlt, i + 1 );
			wrap.appendChild( img );

			var remove = document.createElement( 'button' );
			remove.type = 'button';
			remove.className = 'remove';
			remove.setAttribute( 'aria-label', fmt( T.removePhoto, i + 1 ) );
			remove.textContent = '×';
			remove.addEventListener( 'click', function () {
				removePhoto( i );
			} );
			wrap.appendChild( remove );

			var badge = document.createElement( 'span' );
			badge.className = 'badge';
			badge.textContent = i === 0 ? T.cover : formatBytes( photo.bytes );
			wrap.appendChild( badge );

			box.appendChild( wrap );
		} );

		var info = $( 'photo-info' );
		if ( photos.length ) {
			var before = photos.reduce( function ( n, p ) { return n + p.originalBytes; }, 0 );
			var after = photos.reduce( function ( n, p ) { return n + p.bytes; }, 0 );
			info.textContent = fmt( T.photoSummary, photos.length, formatBytes( after ), formatBytes( before ) );
			info.hidden = false;
		} else {
			info.hidden = true;
		}

		$( 'photo-actions' ).hidden = photos.length >= DATA.maxPhotos;

		// Le miniature vengono ridisegnate da capo a ogni cambiamento: gli
		// add-on che ci mettono sopra i propri comandi devono sapere quando
		// rifarlo, altrimenti se li ritrovano cancellati.
		document.dispatchEvent( new CustomEvent( 'wp-easy:photos-rendered', {
			detail: { count: photos.length }
		} ) );
	}

	/* ------------------------------------------------------------- messaggi */

	function message( kind, text, link ) {
		var box = $( 'feedback' );
		if ( ! kind ) {
			box.hidden = true;
			box.innerHTML = '';
			return;
		}

		box.className = 'msg ' + kind;
		box.textContent = text;
		if ( link ) {
			box.appendChild( document.createTextNode( ' ' ) );
			var a = document.createElement( 'a' );
			a.href = link;
			a.target = '_blank';
			a.rel = 'noreferrer';
			a.textContent = T.openOnSite;
			box.appendChild( a );
		}
		box.hidden = false;
		window.scrollTo( { top: 0, behavior: 'smooth' } );
	}

	function setBusy( busy, label ) {
		var submit = $( 'btn-submit' );
		submit.disabled = busy;
		if ( busy && label ) {
			submit.textContent = label;
		} else if ( ! busy ) {
			submit.textContent = T.submit;
		}
	}

	/* --------------------------------------------------------------- invio */

	function submit( event ) {
		event.preventDefault();
		if ( sending ) {
			return;
		}

		var title = $( 'title' ).value.trim();
		var price = $( 'price' ).value.trim();
		if ( ! title || ! price ) {
			message( 'error', T.missingFields );
			return;
		}

		var form = new FormData();
		form.append( 'title', title );
		form.append( 'description', $( 'description' ).value );
		form.append( 'price', price );
		form.append( 'quantity', $( 'quantity' ).value.replace( /[^\d]/g, '' ) );
		form.append( 'status', $( 'status' ).value );
		photos.forEach( function ( photo ) {
			form.append( 'photos[]', photo.blob, photo.name );
		} );

		// Campi aggiunti dagli add-on con l'azione wp_easy_form_fields: chi li
		// stampa marca l'elemento con data-wp-easy-field="nome" e finiscono
		// nell'invio senza che questo file sappia cosa sono.
		Array.prototype.forEach.call(
			document.querySelectorAll( '#upload-form [data-wp-easy-field]' ),
			function ( el ) {
				if ( 'checkbox' === el.type && ! el.checked ) {
					return;
				}
				form.append( el.dataset.wpEasyField, el.value );
			}
		);

		// XMLHttpRequest e non fetch: serve la percentuale di avanzamento, che
		// su rete mobile e' l'unica cosa che dice all'utente che non e' bloccato.
		var xhr = new XMLHttpRequest();
		xhr.open( 'POST', DATA.root + '/products' );
		xhr.setRequestHeader( 'X-WP-Nonce', DATA.nonce );

		var bar = $( 'progress' );
		bar.hidden = false;
		bar.firstElementChild.style.width = '0%';

		xhr.upload.onprogress = function ( ev ) {
			if ( ev.lengthComputable ) {
				var pct = Math.round( ( ev.loaded / ev.total ) * 100 );
				bar.firstElementChild.style.width = pct + '%';
				setBusy( true, pct < 100 ? fmt( T.sending, pct ) : T.creating );
			}
		};

		xhr.onload = function () {
			sending = false;
			bar.hidden = true;
			setBusy( false );

			var body = {};
			try {
				body = JSON.parse( xhr.responseText );
			} catch ( e ) {
				body = {};
			}

			if ( xhr.status >= 200 && xhr.status < 300 ) {
				message( 'ok', body.status === 'publish' ? T.published : T.drafted, body.permalink );
				// Gli add-on si agganciano qui per sapere cosa e' stato creato.
				document.dispatchEvent( new CustomEvent( 'wp-easy:created', { detail: body } ) );
				reset();
				loadHistory();
			} else {
				// I messaggi del server arrivano gia' tradotti da PHP.
				message( 'error', body.message || fmt( T.uploadFailed, xhr.status ) );
			}
		};

		xhr.onerror = function () {
			sending = false;
			bar.hidden = true;
			setBusy( false );
			message( 'error', T.connectionLost );
		};

		sending = true;
		setBusy( true, fmt( T.sending, 0 ) );
		message( null );
		xhr.send( form );
	}

	function reset() {
		photos.forEach( function ( photo ) {
			URL.revokeObjectURL( photo.url );
		} );
		photos = [];
		renderPhotos();
		$( 'title' ).value = '';
		$( 'description' ).value = '';
		$( 'price' ).value = '';
		$( 'quantity' ).value = '';

		// Anche i campi degli add-on tornano vuoti, sennò il secondo articolo
		// nasce con la categoria del primo.
		Array.prototype.forEach.call(
			document.querySelectorAll( '#upload-form [data-wp-easy-field]' ),
			function ( el ) {
				if ( 'checkbox' === el.type || 'radio' === el.type ) {
					el.checked = false;
				} else {
					el.value = '';
				}
			}
		);
		document.dispatchEvent( new CustomEvent( 'wp-easy:reset' ) );
	}

	/* -------------------------------------------------------------- storico */

	function loadHistory() {
		var box = $( 'history' );

		fetch( DATA.root + '/products', {
			headers: { 'X-WP-Nonce': DATA.nonce },
			credentials: 'same-origin'
		} ).then( function ( res ) {
			return res.json();
		} ).then( function ( items ) {
			box.innerHTML = '';

			if ( ! items || ! items.length ) {
				box.innerHTML = '<p class="empty"></p>';
				box.firstChild.textContent = T.noProducts;
				return;
			}

			var card = document.createElement( 'div' );
			card.className = 'card';

			items.forEach( function ( item ) {
				var row = document.createElement( 'div' );
				row.className = 'item';

				if ( item.thumb ) {
					var img = document.createElement( 'img' );
					img.src = item.thumb;
					img.alt = '';
					row.appendChild( img );
				}

				var body = document.createElement( 'div' );
				body.className = 'body';

				var t = document.createElement( 'div' );
				t.className = 't';
				var a = document.createElement( 'a' );
				a.href = item.permalink;
				a.target = '_blank';
				a.rel = 'noreferrer';
				a.textContent = item.title;
				t.appendChild( a );
				body.appendChild( t );

				var m = document.createElement( 'div' );
				m.className = 'm';
				// price arriva gia' formattato da WooCommerce, con il suo markup.
				m.innerHTML = item.date + ' · ' + item.price +
					( item.stock === null ? '' : ' · ' + fmt( T.pieces, item.stock ) );
				body.appendChild( m );

				row.appendChild( body );

				var pill = document.createElement( 'span' );
				pill.className = 'pill' + ( item.status === 'publish' ? ' publish' : '' );
				pill.textContent = item.status === 'publish' ? T.statePublished : T.stateDraft;
				row.appendChild( pill );

				card.appendChild( row );
			} );

			box.appendChild( card );
		} ).catch( function () {
			box.innerHTML = '<p class="empty"></p>';
			box.firstChild.textContent = T.historyFailed;
		} );
	}

	/* ---------------------------------------------------------------- viste */

	var TITLES = {
		carica: T.titleUpload,
		articoli: T.titleHistory,
		altro: T.titleMore
	};

	function show( view ) {
		[ 'carica', 'articoli', 'altro' ].forEach( function ( name ) {
			$( 'view-' + name ).hidden = name !== view;
		} );

		Array.prototype.forEach.call( document.querySelectorAll( '.tabbar a' ), function ( a ) {
			a.classList.toggle( 'active', a.dataset.view === view );
		} );

		$( 'screen-title' ).textContent = TITLES[ view ];
		window.scrollTo( 0, 0 );

		if ( 'articoli' === view ) {
			loadHistory();
		}
	}

	/* ----------------------------------------------------------------- avvio */

	$( 'btn-camera' ).addEventListener( 'click', function () {
		$( 'input-camera' ).click();
	} );
	$( 'btn-gallery' ).addEventListener( 'click', function () {
		$( 'input-gallery' ).click();
	} );

	[ 'input-camera', 'input-gallery' ].forEach( function ( id ) {
		$( id ).addEventListener( 'change', function ( event ) {
			addFiles( event.target.files );
			event.target.value = '';
		} );
	} );

	$( 'upload-form' ).addEventListener( 'submit', submit );

	Array.prototype.forEach.call( document.querySelectorAll( '.tabbar a' ), function ( a ) {
		a.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			show( a.dataset.view );
		} );
	} );

	renderPhotos();
}() );
