/**
 * Edit in Cart - Interactivity API store.
 *
 * One script for the Cart block and the classic cart. The edit form is printed once,
 * server-side, inside our interactive region. Edit links are rendered by React (Cart block)
 * or PHP (classic cart) and can't carry directives, so a document-level click directive
 * catches them and moves the hydrated form next to the clicked link.
 */

import * as interactivity from '@wordpress/interactivity';

const { store, getElement } = interactivity;

// Handlers that call preventDefault() need a synchronous event (WP 6.8+). Older versions are always sync.
// Computed access stops webpack turning this into a named import, which would throw before WP 6.8.
const SYNC_EVENT_EXPORT = 'withSyncEvent';
const withSyncEvent = interactivity[ SYNC_EVENT_EXPORT ] || ( ( callback ) => callback );

const NAMESPACE = 'wc-name-your-price/edit-in-cart';
const EXTENSION_NAMESPACE = 'wc-name-your-price';
const CART_STORE_KEY = 'wc/store/cart';

/**
 * DOM references are kept outside of state, which is proxied.
 */
const dom = {
	form: null, // The hydrated edit form.
	home: null, // Where the form lives when it isn't in use.
	link: null, // The edit link currently being edited.
	hidden: [], // Elements hidden while the form is open.
};

const formatNumber = ( value ) =>
	typeof window.wc_nyp_format_number === 'function' ? window.wc_nyp_format_number( value ) : value;

// NaN for input that isn't a number in the store's format, e.g. 7e0 or 7.5.0, so it's refused rather than guessed at.
const unformatNumber = ( value ) =>
	typeof window.wc_nyp_parse_number === 'function' ? window.wc_nyp_parse_number( value ) : parseFloat( value );

/**
 * Get the Cart block data store, if loaded on this page.
 *
 * @return {Object|null}
 */
const getCartDataStore = () => {
	const data = window.wp?.data;
	return data && data.select( CART_STORE_KEY ) ? data.dispatch( CART_STORE_KEY ) : null;
};

const MESSAGE_PLACEHOLDER = '%%MESSAGE%%';
const CLASSIC_NOTICE_ID = 'wc-nyp-edit-in-cart-notice';
const INLINE_NOTICE_ID = 'wc-nyp-edit-in-cart-error';

/**
 * Remove the notice we added, from wherever it was shown.
 */
const clearNotice = () => {
	document.querySelectorAll( '[data-wc-nyp-notice]' ).forEach( ( el ) => el.remove() );

	state.inlineError = '';
};

/**
 * Classic cart: clone the theme's own error notice template, printed server-side, into the form's alert region.
 *
 * @param {string} message
 * @return {boolean} Was the notice shown?
 */
const showClassicNotice = ( message ) => {
	const template = document.getElementById( 'wc-nyp-classic-error-template' );

	if ( ! template || ! dom.form ) {
		return false;
	}

	const notice = template.content.cloneNode( true );
	const root = notice.firstElementChild;

	if ( ! root ) {
		return false;
	}

	// The template markup belongs to the theme, so find the placeholder wherever it is.
	const walker = document.createTreeWalker( root, window.NodeFilter.SHOW_TEXT );
	let node = walker.nextNode();
	while ( node && ! node.nodeValue.includes( MESSAGE_PLACEHOLDER ) ) {
		node = walker.nextNode();
	}

	if ( ! node ) {
		return false;
	}

	node.nodeValue = node.nodeValue.replace( MESSAGE_PLACEHOLDER, message );
	const region = dom.form.querySelector( '.wc-nyp-edit-in-cart-dialog__errors' );

	if ( ! region ) {
		return false;
	}

	// The region is the live region, so the notice doesn't need to be an alert too.
	root.removeAttribute( 'role' );
	root.setAttribute( 'data-wc-nyp-notice', '' );
	root.id = CLASSIC_NOTICE_ID;
	region.append( root );
	return true;
};

/**
 * Show an error next to the input. Classic carts use the theme's notice template;
 * the blocks use the banner printed in the form, which has WooCommerce's classes.
 *
 * @param {string} message
 */
const showError = ( message ) => {
	clearNotice();
	state.error = message;
	state.inlineError = state.isClassic && showClassicNotice( message ) ? '' : message;

	// Put the shopper back in the input, unless they're already in it: the alert region does the announcing then.
	const input = dom.form?.querySelector( 'input[name="nyp"]' );
	if ( input && document.activeElement !== input ) {
		input.focus();
		input.select();
	}
};

/**
 * Return the form to its home and show the link again.
 *
 * @param {boolean} returnFocus Move focus back to the link, so keyboard and screen reader users keep their place.
 */
const restoreForm = ( returnFocus = false ) => {
	const link = dom.link;

	dom.hidden.forEach( ( el ) => {
		el.hidden = false;
	} );
	dom.hidden = [];
	dom.link = null;

	// The form may already be detached if React re-rendered the cart item.
	if ( dom.form && dom.home && dom.form.parentNode !== dom.home ) {
		dom.home.appendChild( dom.form );
	}

	if ( returnFocus && link?.isConnected ) {
		link.focus();
	}
};

/**
 * Find the edit link for a cart item.
 *
 * @param {string} cartKey
 * @return {HTMLElement|null}
 */
const findEditLink = ( cartKey ) =>
	[ ...document.querySelectorAll( '.wc-nyp-cart-item__edit-link' ) ].find(
		( el ) => ( el.dataset.cartKey || el.dataset.nypKey ) === cartKey && ! el.hidden
	) || null;

/**
 * After an update the cart re-renders and the link is replaced, so wait for the new one.
 * Gives up waiting after a second and focuses whatever is there.
 *
 * @param {string}      cartKey
 * @param {HTMLElement} oldLink Link that was in the page when the update was saved.
 */
const focusEditLinkWhenReady = ( cartKey, oldLink ) => {
	let done = false;
	let observer;
	let timer;

	const finish = () => {
		if ( done ) {
			return;
		}
		done = true;
		observer?.disconnect();
		window.clearTimeout( timer );
		findEditLink( cartKey )?.focus();
	};

	const check = () => {
		const link = findEditLink( cartKey );
		if ( link && link !== oldLink ) {
			finish();
		}
	};

	observer = new window.MutationObserver( check );
	observer.observe( document.body, { childList: true, subtree: true } );
	timer = window.setTimeout( finish, 1000 );
};

/**
 * Hide the trigger and open the form after it.
 *
 * @param {HTMLElement} trigger Element that opened the form.
 * @param {Object}      args
 * @param {string}      args.cartKey   Cart item key.
 * @param {string}      args.price     Current price, as a decimal.
 * @param {string}      args.productName Product name, to label the form.
 * @param {boolean}     args.isClassic Is this the classic cart?
 * @param {boolean}     args.isMiniCart Is this the Interactivity API Mini-Cart?
 * @param {Array}       args.alsoHide  Other elements to hide while editing.
 */
const openForm = ( trigger, { cartKey, price, productName = '', isClassic = false, isMiniCart = false, alsoHide = [] } ) => {
	if ( state.isSaving || trigger === dom.link ) {
		return;
	}

	restoreForm();

	dom.link = trigger;
	dom.hidden = [ trigger, ...alsoHide ];
	dom.hidden.forEach( ( el ) => {
		el.hidden = true;
	} );

	trigger.after( dom.form );

	// The amount arrives as a plain decimal with a dot, as PHP and the Store API send it. Convert it to a number
	// before formatting: formatNumber() reads strings in the store's own format, and on a comma-decimal store it
	// would take the dot for the thousands separator and turn 62.5 into 625.
	const amount = typeof price === 'number' ? price : parseFloat( price );

	state.cartKey = cartKey;
	state.productName = productName;
	state.status = '';
	state.price = isNaN( amount ) ? '' : formatNumber( amount );
	state.isClassic = isClassic;
	state.isMiniCart = isMiniCart;
	clearNotice();
	state.error = '';
	state.isOpen = true;
};

const { state } = store( NAMESPACE, {
	state: {
		cartKey: '',
		productName: '',
		status: '',
		price: '',
		isOpen: false,
		isSaving: false,
		error: '',
		inlineError: '',
		isClassic: false,
		isMiniCart: false,
		get hasError() {
			return !! state.error;
		},
		// The notice describing the input, so it's read when the input is focused.
		get errorId() {
			if ( ! state.error ) {
				return undefined;
			}
			return state.inlineError ? INLINE_NOTICE_ID : CLASSIC_NOTICE_ID;
		},
		get groupLabel() {
			return state.productName ? state.i18nGroupLabel.replace( '%s', state.productName ) : state.i18nEnterAmount;
		},
		get hasInlineError() {
			return !! state.inlineError;
		},
		get submitText() {
			return state.isSaving ? state.i18nUpdating : state.i18nUpdate;
		},
	},
	actions: {
		/**
		 * Document-level click handler. Opens the form for any edit link.
		 *
		 * @param {MouseEvent} event
		 */
		handleDocumentClick: withSyncEvent( ( event ) => {
			const link = event.target.closest?.( '.wc-nyp-cart-item__edit-link' );

			// Mini-Cart buttons have no cart key and are handled by actions.openFromMiniCart.
			if ( ! link?.dataset.cartKey ) {
				return;
			}

			// Let modified clicks fall through to the link href (edit on product page).
			if ( event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0 ) {
				return;
			}

			event.preventDefault();

			// In the classic cart, also hide the price the link sits next to.
			const amount = link.parentElement?.querySelector( ':scope > .amount' );

			openForm( link, {
				cartKey: link.dataset.cartKey,
				price: link.dataset.nyp || '',
				productName: link.dataset.productName || '',
				isClassic: !! link.closest( '.woocommerce-cart-form' ),
				alsoHide: amount ? [ amount ] : [],
			} );
		} ),

		/**
		 * Open the form from the edit button in the Interactivity API Mini-Cart.
		 */
		openFromMiniCart() {
			const { ref } = getElement();

			// The button's directives copy the cart item onto it. The Mini-Cart's own store is private.
			const { nypKey, nypAmount, nypMinorUnit } = ref.dataset;
			const minorUnit = parseInt( nypMinorUnit, 10 );
			const digits = isNaN( minorUnit ) ? 2 : minorUnit;

			if ( ! nypKey ) {
				return;
			}

			openForm( ref, {
				cartKey: nypKey,
				productName: ref.dataset.nypName || '',
				isMiniCart: true,
				price: ( parseInt( nypAmount, 10 ) / Math.pow( 10, digits ) ).toFixed( digits ),
			} );
		},

		close() {
			if ( state.isSaving ) {
				return;
			}
			state.isOpen = false;
			clearNotice();
			state.error = '';
			restoreForm( true );
		},

		handleKeydown: withSyncEvent( ( event ) => {
			if ( 'Escape' === event.key ) {
				// Don't let Escape also close the Mini-Cart drawer.
				event.preventDefault();
				event.stopPropagation();
				state.isOpen = false;
				clearNotice();
				state.error = '';
				restoreForm( true );
			}
		} ),

		updatePrice( event ) {
			state.price = event.target.value;
		},

		normalizePrice( event ) {
			const amount = unformatNumber( event.target.value );

			state.price = isNaN( amount ) ? event.target.value : formatNumber( amount );
		},

		submit: withSyncEvent( function* ( event ) {
			event.preventDefault();

			// The buttons are aria-disabled, not disabled, so focus isn't lost while saving.
			if ( state.isSaving ) {
				return;
			}

			const nyp = unformatNumber( state.price );

			if ( isNaN( nyp ) || nyp < 0 ) {
				// Point out the store's decimal mark when the amount used the other one, as in 7.50 on a comma-decimal store.
				const otherDecimal = { '.': ',', ',': '.' }[ window.woocommerce_nyp_params?.currency_format_decimal_sep ];

				showError( isNaN( nyp ) && otherDecimal && state.price.includes( otherDecimal ) ? state.i18nDecimalPrice : state.i18nInvalidPrice );
				return;
			}

			// The Store API takes the price in the smallest unit of the currency: 750 for 7.50.
			const data = { key: state.cartKey, nyp: parseInt( nyp.toFixed( state.priceDecimals ).replace( '.', '' ), 10 ) };
			const cartDataStore = getCartDataStore();

			clearNotice();
			state.error = '';
			state.isSaving = true;
			state.status = state.i18nSaving;

			try {
				if ( cartDataStore ) {
					// Cart block: updates the React cart, which also syncs the iAPI Mini-Cart.
					yield cartDataStore.applyExtensionCartUpdate( { namespace: EXTENSION_NAMESPACE, data } );
				} else {
					const response = yield window.fetch( state.storeApiUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: {
							'Content-Type': 'application/json',
							Nonce: state.storeApiNonce,
						},
						body: JSON.stringify( { namespace: EXTENSION_NAMESPACE, data } ),
					} );

					if ( ! response.ok ) {
						throw yield response.json().catch( () => ( {} ) );
					}
				}

				const editedKey = state.cartKey;
				const oldLink = dom.link;

				state.isSaving = false;
				state.isOpen = false;
				state.status = state.i18nSaved;
				restoreForm();
				focusEditLinkWhenReady( editedKey, oldLink );

				if ( state.isClassic && window.jQuery ) {
					// Classic cart: WooCommerce's cart.js re-fetches the cart HTML.
					window.jQuery( document.body ).trigger( 'wc_update_cart' );
				}

				if ( ! cartDataStore ) {
					// Let the iAPI Mini-Cart refresh, if present.
					window.dispatchEvent(
						new window.CustomEvent( 'wc-blocks_store_sync_required', {
							detail: { type: 'from_@wordpress/data' },
						} )
					);
				}
			} catch ( error ) {
				state.isSaving = false;
				state.status = '';
				showError( error?.message || state.i18nError );
			}
		} ),
	},
	callbacks: {
		/**
		 * Grab the hydrated form and remember where it lives.
		 */
		initForm() {
			const { ref } = getElement();
			dom.form = ref;
			dom.home = ref.parentNode;
		},

		/**
		 * Focus the input whenever the form opens for an item.
		 */
		focusOnOpen() {
			const { ref } = getElement();
			if ( state.isOpen && state.cartKey ) {
				ref.focus();
				ref.select();
			}
		},
	},
} );
