import { useState, useEffect, useMemo, useRef } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Button, Card, Notice, SelectControl } from '@wordpress/components';
import {
	SummaryList,
	SummaryNumber,
	Chart,
	TableCard,
	CompareButton,
	Search,
	ReportFilters,
	Link,
} from '@woocommerce/components';
import { updateQueryString, getNewPath, getPersistedQuery } from '@woocommerce/navigation';
import { getCurrentDates, getDateParamsFromQuery, appendTimestamp } from '@woocommerce/date';
import { calculateDelta } from '@woocommerce/number';
import CurrencyFactory from '@woocommerce/currency';
import { formatValue } from '@woocommerce/number';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

export default function NYPReport( props ) {
	const { query = {} } = props;
	const [ activeTab, setActiveTab ] = useState( 'over_min_revenue' );
	const [ isLoading, setIsLoading ] = useState( true );
	const [ loadError, setLoadError ] = useState( '' );
	const [ isBackfilling, setIsBackfilling ] = useState( false );
	const [ backfillMessage, setBackfillMessage ] = useState( '' );
	const [ backfillDismissed, setBackfillDismissed ] = useState( false );
	// The report refetches on every date or filter change, so this keeps one poll running at most.
	const backfillPoll = useRef( null );
	const [ reportData, setReportData ] = useState( {
		totals: {
			total_nyp_revenue: 0,
			total_nyp_items_sold: 0,
			total_over_min_revenue: 0,
			avg_price_paid: 0,
			avg_suggested_price: 0,
			avg_delta_vs_suggested: 0,
			over_minimum_premium: 0,
		},
		intervals: [],
		price_histogram: [],
		price_choice_breakdown: {
			paid_below_minimum: 0,
			paid_minimum: 0,
			paid_between_min_suggested: 0,
			paid_exact_suggested: 0,
			paid_above_suggested: 0,
		},
		items: [],
	} );
	// Totals for the comparison range picked in the date picker; they drive the summary tiles' change badges.
	const [ comparisonTotals, setComparisonTotals ] = useState( null );

	const allColumns = [
		{ key: 'items_sold', label: __( 'Items Sold', 'wc_name_your_price' ), isNumeric: true },
		{ key: 'total_nyp_revenue', label: __( 'Total Revenue', 'wc_name_your_price' ), isNumeric: true },
		{ key: 'total_baseline_revenue', label: __( 'Revenue at Minimum Price', 'wc_name_your_price' ), isNumeric: true },
		{ key: 'total_over_min_revenue', label: __( 'Revenue Above Minimum', 'wc_name_your_price' ), isNumeric: true },
		// Product settings rather than sales results, so they barely move; hidden until picked from the column menu.
		{ key: 'avg_min_price', label: __( 'Avg Min Price', 'wc_name_your_price' ), isNumeric: true, visible: false },
		{ key: 'avg_suggested_price', label: __( 'Avg Suggested Price', 'wc_name_your_price' ), isNumeric: true, visible: false },
		{ key: 'avg_price_paid', label: __( 'Avg Price Paid', 'wc_name_your_price' ), isNumeric: true },
		{ key: 'avg_over_min', label: __( 'Avg Over Min', 'wc_name_your_price' ), isNumeric: true },
	];

	// TableCard owns column visibility and reports changes through onColumnsChange; this mirror drives the summary strip and CSV.
	const [ visibleColumnKeys, setVisibleColumnKeys ] = useState(
		allColumns.filter( ( col ) => col.visible !== false ).map( ( col ) => col.key )
	);

	const [ compareMode, setCompareMode ] = useState( false );
	const [ searchQuery, setSearchQuery ] = useState( '' );

	const getRunningBackfillMessage = ( progress ) =>
		sprintf(
			/* translators: 1: scanned count, 2: updated count */
			__( 'Importing historical Name Your Price data in background… (%1$d items scanned, %2$d updated)', 'wc_name_your_price' ),
			progress?.scanned || 0,
			progress?.updated || 0
		);

	const stopPollingBackfill = () => {
		clearInterval( backfillPoll.current );
		backfillPoll.current = null;
	};

	const startPollingBackfill = () => {
		if ( backfillPoll.current ) {
			return;
		}
		backfillPoll.current = setInterval( () => {
			apiFetch( { path: '/wc-analytics/reports/nyp/backfill' } )
				.then( ( res ) => {
					if ( res?.status === 'running' ) {
						setIsBackfilling( true );
						setBackfillMessage( getRunningBackfillMessage( res ) );
					} else {
						// Idle means the batches stopped without finishing, so the prompt comes back rather than a success message.
						stopPollingBackfill();
						setIsBackfilling( false );
						setBackfillMessage( res?.status === 'completed' ? __( 'Historical data import completed successfully.', 'wc_name_your_price' ) : '' );
						fetchReport();
					}
				} )
				.catch( () => {
					stopPollingBackfill();
					setIsBackfilling( false );
				} );
		}, 3000 );
	};

	useEffect( () => stopPollingBackfill, [] );

	const fetchReport = () => {
		setIsLoading( true );
		setLoadError( '' );
		const path = '/wc-analytics/reports/nyp';
		const params = {};
		// Resolve the date picker the same way core reports do: presets (`period=`) and custom
		// ranges (`after`/`before` in the URL) both become an explicit primary range.
		const { primary, secondary } = getCurrentDates( query );
		params.after = appendTimestamp( primary.after, 'start' );
		params.before = appendTimestamp( primary.before, 'end' );
		if ( query.products && typeof query.products === 'string' && query.products.trim() ) {
			params.products = query.products;
		}
		if ( query.currency && typeof query.currency === 'string' && query.currency.trim() ) {
			params.currency = query.currency;
		}
		// The comparison range ("Previous period" / "Previous year" in the date picker) feeds the
		// summary tiles' change badges, so it carries the same product and currency filters.
		const comparisonParams = {
			...params,
			after: appendTimestamp( secondary.after, 'start' ),
			before: appendTimestamp( secondary.before, 'end' ),
		};

		Promise.all( [
			apiFetch( { path: addQueryArgs( path, params ) } ),
			// A failed comparison request only costs the badges, so it never fails the report.
			apiFetch( { path: addQueryArgs( path, comparisonParams ) } ).catch( () => null ),
		] )
			.then( ( [ response, comparisonResponse ] ) => {
				setReportData( response || {} );
				setComparisonTotals( comparisonResponse?.totals || null );
				setIsLoading( false );
				// A backfill started elsewhere (another tab, the status tool) shows its progress instead of offering a new import.
				if ( response?.backfill_status?.progress?.status === 'running' ) {
					setIsBackfilling( true );
					setBackfillMessage( getRunningBackfillMessage( response.backfill_status.progress ) );
					startPollingBackfill();
				}
			} )
			.catch( ( err ) => {
				setIsLoading( false );
				setLoadError( err?.message || __( 'The report could not be loaded for this date range.', 'wc_name_your_price' ) );
			} );
	};

	useEffect( () => {
		fetchReport();
	}, [ query.period, query.compare, query.before, query.after, query.products, query.currency ] );

	const handleRunBackfill = () => {
		setIsBackfilling( true );
		setBackfillMessage( __( 'Initiating background backfill…', 'wc_name_your_price' ) );

		apiFetch( { path: '/wc-analytics/reports/nyp/backfill', method: 'POST' } )
			.then( ( res ) => {
				if ( res?.status === 'completed' ) {
					setIsBackfilling( false );
					setBackfillMessage( __( 'Historical data import completed successfully.', 'wc_name_your_price' ) );
					fetchReport();
				} else {
					setBackfillMessage( getRunningBackfillMessage( res ) );
					startPollingBackfill();
				}
			} )
			.catch( ( err ) => {
				setIsBackfilling( false );
				setBackfillMessage( err?.message || __( 'Failed to run backfill.', 'wc_name_your_price' ) );
			} );
	};

	// Importing and resolving rates change the report's data, so users who can only view reports don't get the buttons.
	const canManage = !! window.nypAnalyticsData?.canManage;

	// The buttons are only for orders still waiting to be imported; a finished import is a message on its own.
	const showBackfillActions = canManage && ( isBackfilling || ( !! reportData?.backfill_status?.needs_backfill && ! backfillDismissed ) );

	const handleDismissBackfill = () => {
		setBackfillDismissed( true );
		apiFetch( { path: '/wc-analytics/reports/nyp/backfill', method: 'DELETE' } )
			.catch( () => {} );
	};

	// Amounts arrive already converted (or native, when a single currency is selected). The response says how to format them.
	const currencyInfo = reportData?.currency || window.nypAnalyticsData?.currency || {};
	const currencySymbol = currencyInfo.symbol || '$';

	const currencyFormatter = useMemo(
		() =>
			CurrencyFactory( {
				code: currencyInfo.code || 'USD',
				symbol: currencySymbol,
				decimalSeparator: currencyInfo.decimal_separator || '.',
				thousandSeparator: currencyInfo.thousand_separator || ',',
				precision: currencyInfo.decimals ?? 2,
				priceFormat: currencyInfo.price_format || '%1$s%2$s',
			} ),
		[ currencyInfo.code, currencySymbol, currencyInfo.decimal_separator, currencyInfo.thousand_separator, currencyInfo.decimals, currencyInfo.price_format ]
	);

	const formatCurrency = ( val ) => currencyFormatter.formatAmount( parseFloat( val || 0 ) );

	const presentCurrencies = currencyInfo.present || [];
	const isMultiCurrency = presentCurrencies.length > 1;
	const selectedCurrency = query.currency || 'base';

	const handleCurrencyChange = ( value ) => {
		updateQueryString( { currency: value } );
	};

	const [ ratesMessage, setRatesMessage ] = useState( '' );
	const [ ratesDismissed, setRatesDismissed ] = useState( false );

	const handleResolveRates = ( estimate ) => {
		setRatesMessage( __( 'Resolving exchange rates in the background…', 'wc_name_your_price' ) );
		apiFetch( { path: '/wc-analytics/reports/nyp/rates', method: 'POST', data: { estimate } } )
			.then( () => {
				setTimeout( () => {
					setRatesMessage( '' );
					fetchReport();
				}, 4000 );
			} )
			.catch( ( err ) => {
				setRatesMessage( err?.message || __( 'Failed to resolve exchange rates.', 'wc_name_your_price' ) );
			} );
	};

	const { totals = {}, intervals = [], price_histogram = [], price_choice_breakdown = {}, items = [] } = reportData || {};

	// Change badge for a summary tile, computed the way core's report summaries do it: percent change
	// from the comparison range, with the comparison value in the badge tooltip. Without comparison
	// totals (request failed) the badge reads N/A rather than a made-up 0%.
	const comparisonLabel = 'previous_period' === getDateParamsFromQuery( query ).compare
		? __( 'Previous period:', 'wc_name_your_price' )
		: __( 'Previous year:', 'wc_name_your_price' );
	const getTileComparison = ( key, format ) => {
		if ( ! comparisonTotals ) {
			return { prevLabel: comparisonLabel };
		}
		const current  = parseFloat( totals[ key ] || 0 );
		const previous = parseFloat( comparisonTotals[ key ] || 0 );
		return {
			delta: calculateDelta( current, previous ),
			prevLabel: comparisonLabel,
			prevValue: format( previous ),
		};
	};

	const formatPercent = ( val ) => ( null === val || undefined === val ? null : formatValue( currencyFormatter.getCurrencyConfig(), 'number', parseFloat( val ) ) + '%' );

	// A share is already a percentage, so its badge is the change in percentage points (60% to 75% reads +15%) rather than
	// core's relative change. A side with no sales has no share; core shows 0% when there's nothing to compare against, so this does too.
	const getShareComparison = ( key ) => {
		if ( ! comparisonTotals ) {
			return { prevLabel: comparisonLabel };
		}
		const current = totals[ key ];
		const previous = comparisonTotals[ key ];
		const hasBoth = null !== current && undefined !== current && null !== previous && undefined !== previous;
		return {
			delta: hasBoth ? Math.round( parseFloat( current ) - parseFloat( previous ) ) : 0,
			prevLabel: comparisonLabel,
			prevValue: formatPercent( previous ),
		};
	};

	const filteredItems = useMemo( () => {
		if ( ! items || ! Array.isArray( items ) ) return [];
		if ( ! searchQuery.trim() ) return items;
		const q = searchQuery.toLowerCase();
		return items.filter( ( item ) => {
			const t = item.product_title || item.title || '';
			return t.toLowerCase().includes( q );
		} );
	}, [ items, searchQuery ] );

	const tableColumns = useMemo( () => {
		const cols = [
			{
				key: 'title',
				label: __( 'Product title', 'wc_name_your_price' ),
				screenReaderLabel: __( 'Product title', 'wc_name_your_price' ),
				isLeftAligned: true,
				required: true,
			}
		];
		// Every column goes to TableCard, which drops the hidden ones from headers and rows by key.
		allColumns.forEach( ( col ) => {
			cols.push( {
				key: col.key,
				label: col.label,
				screenReaderLabel: col.label,
				isNumeric: col.isNumeric,
				visible: col.visible,
			} );
		} );
		return cols;
	}, [] );

	const tableRows = useMemo( () => {
		return filteredItems.map( ( item ) => {
			const pTitle = item.product_title || item.title || '';
			const sold = parseInt( item.items_sold ?? 0, 10 );
			const rev = parseFloat( item.total_nyp_revenue ?? item.total_revenue ?? 0 );
			const minP = parseFloat( item.avg_min_price ?? item.min_price ?? 0 );
			const base = parseFloat( item.total_baseline_revenue ?? ( minP * sold ) );
			const over = parseFloat( item.total_over_min_revenue ?? item.over_min_revenue ?? 0 );
			const suggP = parseFloat( item.avg_suggested_price ?? item.suggested_price ?? 0 );
			// Null when none of the units bought in the period were kept: there is no price left to average.
			const paidP = null === item.avg_price_paid || undefined === item.avg_price_paid ? null : parseFloat( item.avg_price_paid );
			const overMinP = null === item.avg_over_min || undefined === item.avg_over_min ? null : parseFloat( item.avg_over_min );

			// The title narrows the report to that product, the way core's product tables link to the single product view.
			const productLink = (
				<Link href={ getNewPath( getPersistedQuery( query ), '/analytics/nyp', { filter: 'single_product', products: item.product_id } ) } type="wc-admin">
					{ pTitle }
				</Link>
			);

			// One cell per entry in allColumns, in the same order.
			return [
				{ display: productLink, value: pTitle },
				{ display: sold.toString(), value: sold },
				{ display: formatCurrency( rev ), value: rev },
				{ display: formatCurrency( base ), value: base },
				{ display: formatCurrency( over ), value: over },
				{ display: formatCurrency( minP ), value: minP },
				{ display: formatCurrency( suggP ), value: suggP },
				{ display: null === paidP ? __( 'N/A', 'wc_name_your_price' ) : formatCurrency( paidP ), value: paidP },
				{ display: null === overMinP ? __( 'N/A', 'wc_name_your_price' ) : formatCurrency( overMinP ), value: overMinP },
			];
		} );
	}, [ filteredItems, query ] );

	const summaryRow = useMemo( () => {
		if ( ! items || ! Array.isArray( items ) || items.length === 0 ) return null;
		let totalUnits = 0;
		let totalNypRev = 0;
		let totalBaseRev = 0;
		let totalOverMinRev = 0;
		let weightedAvgPaid = 0;
		let weightedAvgOverMin = 0;
		let keptUnits = 0;

		items.forEach( ( it ) => {
			const u = parseInt( it.items_sold, 10 ) || 0;
			const nypRev = parseFloat( it.total_nyp_revenue ?? it.total_revenue ?? 0 );
			const minP = parseFloat( it.avg_min_price ?? it.min_price ?? 0 );
			const baseRev = parseFloat( it.total_baseline_revenue ?? ( minP * u ) );
			const overMinRev = parseFloat( it.total_over_min_revenue ?? it.over_min_revenue ?? 0 );

			totalUnits += u;
			totalNypRev += nypRev;
			totalBaseRev += baseRev;
			totalOverMinRev += overMinRev;
			// The row averages describe the units kept from purchases in the period, so they're weighted by those units.
			const kept = parseInt( it.units_kept, 10 ) || 0;
			if ( kept > 0 && null !== it.avg_price_paid && undefined !== it.avg_price_paid ) {
				keptUnits += kept;
				weightedAvgPaid += parseFloat( it.avg_price_paid ) * kept;
				weightedAvgOverMin += parseFloat( it.avg_over_min ?? 0 ) * kept;
			}
		} );

		// Averages of the rows' prices as entered, not revenue per unit. Revenue excludes tax, so on stores where prices include tax they'd differ.
		const notAvailable = __( 'N/A', 'wc_name_your_price' );
		const avgPaid = keptUnits > 0 ? formatCurrency( weightedAvgPaid / keptUnits ) : notAvailable;
		const avgOverMin = keptUnits > 0 ? formatCurrency( weightedAvgOverMin / keptUnits ) : notAvailable;

		// TableCard's summary strip takes { label, value } pairs and prints them as given (the { display, value }
		// shape is for body cells only), so the values are formatted here the way core's report tables do it.
		const row = [];
		if ( visibleColumnKeys.includes( 'items_sold' ) ) {
			row.push( {
				label: _n( 'Item sold', 'Items sold', totalUnits, 'wc_name_your_price' ),
				value: formatValue( currencyFormatter.getCurrencyConfig(), 'number', totalUnits ),
			} );
		}
		if ( visibleColumnKeys.includes( 'total_nyp_revenue' ) ) row.push( { label: __( 'Total revenue', 'wc_name_your_price' ), value: formatCurrency( totalNypRev ) } );
		if ( visibleColumnKeys.includes( 'total_baseline_revenue' ) ) row.push( { label: __( 'Revenue at minimum price', 'wc_name_your_price' ), value: formatCurrency( totalBaseRev ) } );
		if ( visibleColumnKeys.includes( 'total_over_min_revenue' ) ) row.push( { label: __( 'Revenue above minimum', 'wc_name_your_price' ), value: formatCurrency( totalOverMinRev ) } );
		if ( visibleColumnKeys.includes( 'avg_price_paid' ) ) row.push( { label: __( 'Avg price paid', 'wc_name_your_price' ), value: avgPaid } );
		if ( visibleColumnKeys.includes( 'avg_over_min' ) ) row.push( { label: __( 'Avg over min', 'wc_name_your_price' ), value: avgOverMin } );

		return row;
	}, [ items, visibleColumnKeys, currencyFormatter ] );

	// A text cell for the CSV. Quotes keep commas and line breaks in the cell. A spreadsheet runs text that starts with
	// = + - @, a tab or a carriage return as a formula, so it's prefixed with ', as WooCommerce's CSV exporter does.
	const csvText = ( value ) => {
		let text = String( value ?? '' );
		if ( /^[=+\-@\t\r]/.test( text ) ) {
			text = "'" + text;
		}
		return '"' + text.replace( /"/g, '""' ) + '"';
	};

	const handleDownloadCSV = () => {
		if ( ! filteredItems || filteredItems.length === 0 ) return;
		const headers = [ csvText( 'Product Title' ) ];
		allColumns.forEach( ( col ) => {
			if ( visibleColumnKeys.includes( col.key ) ) {
				headers.push( csvText( col.label ) );
			}
		} );

		const csvLines = [ headers.join( ',' ) ];
		filteredItems.forEach( ( item ) => {
			const line = [ csvText( item.product_title || item.title || '' ) ];
			if ( visibleColumnKeys.includes( 'items_sold' ) ) line.push( item.items_sold ?? 0 );
			if ( visibleColumnKeys.includes( 'total_nyp_revenue' ) ) line.push( item.total_nyp_revenue ?? item.total_revenue ?? 0 );
			if ( visibleColumnKeys.includes( 'total_baseline_revenue' ) ) {
				const minP = parseFloat( item.avg_min_price ?? item.min_price ?? 0 );
				const sold = parseInt( item.items_sold ?? 0, 10 );
				line.push( item.total_baseline_revenue ?? ( minP * sold ) );
			}
			if ( visibleColumnKeys.includes( 'total_over_min_revenue' ) ) line.push( item.total_over_min_revenue ?? item.over_min_revenue ?? 0 );
			if ( visibleColumnKeys.includes( 'avg_min_price' ) ) line.push( item.avg_min_price ?? item.min_price ?? 0 );
			if ( visibleColumnKeys.includes( 'avg_suggested_price' ) ) line.push( item.avg_suggested_price ?? item.suggested_price ?? 0 );
			// No kept units leaves the averages empty rather than 0.
			if ( visibleColumnKeys.includes( 'avg_price_paid' ) ) line.push( item.avg_price_paid ?? '' );
			if ( visibleColumnKeys.includes( 'avg_over_min' ) ) line.push( item.avg_over_min ?? '' );
			csvLines.push( line.join( ',' ) );
		} );

		const blob = new Blob( [ csvLines.join( '\n' ) ], { type: 'text/csv;charset=utf-8;' } );
		const url = URL.createObjectURL( blob );
		const link = document.createElement( 'a' );
		link.setAttribute( 'href', url );
		link.setAttribute( 'download', 'nyp-analytics-report.csv' );
		document.body.appendChild( link );
		link.click();
		document.body.removeChild( link );
	};

	const columnMenuItems = allColumns.map( ( col ) => ( {
		key: col.key,
		label: col.label,
		value: col.key,
	} ) );

	// Legend label for the chart series, e.g. "Year to date (Jan 1 - Oct 17, 2026)", as core reports do.
	const chartRangeLabel = useMemo( () => {
		const { primary } = getCurrentDates( query );
		return primary && primary.label && primary.range
			? `${ primary.label } (${ primary.range })`
			: __( 'Selected range', 'wc_name_your_price' );
	}, [ query.period, query.after, query.before, query.compare ] );

	// The Chart component expects rows shaped { date, <series>: { label, labelDate, value } }.
	// It reads `.value` from every non-date key for the legend totals and the empty-state check,
	// so a bare `value: number` renders as "NaN" and "No data".
	const chartData = useMemo( () => {
		if ( ! intervals || ! Array.isArray( intervals ) ) return [];
		return intervals.map( ( interval ) => {
			const dateStr = interval.date || interval.date_start || interval.interval_date || '';
			let val = 0;
			if ( activeTab === 'over_min_revenue' ) {
				val = parseFloat( interval.over_min_revenue ?? interval.subtotals?.total_over_min_revenue ?? 0 );
			} else if ( activeTab === 'nyp_revenue' ) {
				val = parseFloat( interval.total_revenue ?? interval.total_nyp_revenue ?? interval.subtotals?.total_nyp_revenue ?? 0 );
			} else if ( activeTab === 'items_sold' ) {
				val = parseInt( interval.items_sold ?? interval.subtotals?.total_nyp_items_sold ?? 0, 10 );
			}
			return {
				// The chart's default date parser is %Y-%m-%dT%H:%M:%S; the API returns a space separator.
				date: dateStr.replace( ' ', 'T' ),
				primary: {
					label: chartRangeLabel,
					labelDate: dateStr,
					value: isNaN( val ) ? 0 : val,
				},
			};
		} );
	}, [ intervals, activeTab, chartRangeLabel ] );

	const getProductLabels = useMemo( () => {
		return ( values ) => {
			const ids = Array.isArray( values ) ? values.join( ',' ) : values;
			if ( ! ids ) return Promise.resolve( [] );
			return apiFetch( { path: `/wc/v3/products?include=${ ids }` } )
				.then( ( products ) =>
					( products || [] ).map( ( p ) => ( {
						key: p.id,
						label: p.name,
					} ) )
				)
				.catch( () => [] );
		};
	}, [] );

	const reportFiltersConfig = useMemo( () => [
		{
			label: __( 'Show', 'wc_name_your_price' ),
			staticParams: [ 'chartType', 'paged', 'per_page' ],
			param: 'filter',
			showFilters: () => true,
			filters: [
				{ label: __( 'All products', 'wc_name_your_price' ), value: 'all' },
				{
					label: __( 'Single product', 'wc_name_your_price' ),
					value: 'select_product',
					chartMode: 'item-comparison',
					subFilters: [
						{
							component: 'Search',
							value: 'single_product',
							chartMode: 'item-comparison',
							path: [ 'select_product' ],
							settings: {
								type: 'products',
								param: 'products',
								getLabels: getProductLabels,
								labels: {
									placeholder: __( 'Type to search for a product', 'wc_name_your_price' ),
									button: __( 'Single product', 'wc_name_your_price' ),
								},
							},
						},
					],
				},
				{
					label: __( 'Comparison', 'wc_name_your_price' ),
					value: 'compare-products',
					chartMode: 'item-comparison',
					settings: {
						type: 'products',
						param: 'products',
						getLabels: getProductLabels,
						labels: {
							helpText: __( 'Check at least two products below to compare', 'wc_name_your_price' ),
							placeholder: __( 'Search for products to compare', 'wc_name_your_price' ),
							title: __( 'Compare Products', 'wc_name_your_price' ),
							update: __( 'Compare', 'wc_name_your_price' ),
						},
					},
				},
			],
		},
	], [ getProductLabels ] );

	// How buyers' prices sit against each sale's own minimum and suggested price. Every sale is compared with its own
	// product's prices, so unlike the histogram this stays meaningful across several products.
	const breakdownSegments = [
		{ key: 'paid_below_minimum', label: __( 'Below Minimum', 'wc_name_your_price' ), color: '#dc2626' },
		{ key: 'paid_minimum', label: __( 'Paid Minimum', 'wc_name_your_price' ), color: '#64748b' },
		{ key: 'paid_between_min_suggested', label: __( 'Min - Suggested', 'wc_name_your_price' ), color: '#0284c7' },
		{ key: 'paid_exact_suggested', label: __( 'Exact Suggested', 'wc_name_your_price' ), color: '#ea580c' },
		{ key: 'paid_above_suggested', label: __( 'Above Suggested', 'wc_name_your_price' ), color: '#16a34a' },
	];

	const renderBreakdown = ( { showBar = false } = {} ) => {
		const b = price_choice_breakdown || {};
		const getUnits = ( key ) => parseInt( b[ key ] || 0, 10 );
		const totalBreakdownUnits = breakdownSegments.reduce( ( sum, seg ) => sum + getUnits( seg.key ), 0 ) || 1;
		const getShare = ( key ) => ( getUnits( key ) / totalBreakdownUnits ) * 100;

		return (
			<div style={ { display: 'flex', flexDirection: 'column', gap: '12px' } }>
				{ showBar && (
					<div style={ { display: 'flex', height: '28px', borderRadius: '4px', overflow: 'hidden', background: '#f0f0f1' } }>
						{ breakdownSegments.map( ( seg ) => getUnits( seg.key ) > 0 && (
							<div
								key={ seg.key }
								title={ seg.label + ' — ' + getShare( seg.key ).toFixed( 1 ) + '%' }
								style={ { width: getShare( seg.key ) + '%', background: seg.color } }
							/>
						) ) }
					</div>
				) }
				<div style={ { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(140px, 1fr))', gap: '12px', background: '#f8fafc', padding: '16px', borderRadius: '6px', border: '1px solid #e2e8f0' } }>
					{ breakdownSegments.map( ( seg ) => (
						<div key={ seg.key } style={ { display: 'flex', flexDirection: 'column', gap: '4px', borderLeft: '3px solid ' + seg.color, paddingLeft: '10px' } }>
							<span style={ { fontSize: '11px', color: '#64748b', fontWeight: '600', textTransform: 'uppercase' } }>
								{ seg.label }
							</span>
							<span style={ { fontSize: '18px', fontWeight: 'bold', color: '#0f172a' } }>
								{ getUnits( seg.key ) } <small style={ { fontSize: '12px', color: '#64748b', fontWeight: 'normal' } }>({ getShare( seg.key ).toFixed( 1 ) }%)</small>
							</span>
						</div>
					) ) }
				</div>
			</div>
		);
	};

	const renderHistogram = () => {
		// One price axis only makes sense for one product: a $5-minimum product and a $100-suggested one can't share
		// buckets or reference lines, so several products get the breakdown on its own.
		if ( items.length > 1 ) {
			return (
				<div style={ { display: 'flex', flexDirection: 'column', gap: '16px' } }>
					<p style={ { margin: 0, color: '#646970', fontSize: '13px' } }>
						{ __( 'How customers priced their purchases against each product\'s own minimum and suggested price. To see the price histogram for one product, click its name in the table below.', 'wc_name_your_price' ) }
					</p>
					{ renderBreakdown( { showBar: true } ) }
				</div>
			);
		}

		if ( ! price_histogram || price_histogram.length === 0 ) {
			return (
				<div style={ { padding: '40px', textAlign: 'center', color: '#64748b' } }>
					{ __( 'No price distribution data available for the selected period.', 'wc_name_your_price' ) }
				</div>
			);
		}

		const width = 760;
		const height = 300;
		const padding = { top: 64, right: 24, bottom: 48, left: 48 };
		const graphW = width - padding.left - padding.right;
		const graphH = height - padding.top - padding.bottom;

		const minPriceVal = price_histogram[ 0 ]?.min_price ? parseFloat( price_histogram[ 0 ].min_price ) : null;
		const suggPriceVal = price_histogram[ 0 ]?.suggested_price ? parseFloat( price_histogram[ 0 ].suggested_price ) : null;

		// Group the exact prices into equal-width bins on a real price axis, so bars and the reference lines share one scale.
		// The range takes in the minimum and suggested price too, so both lines always land on the chart.
		const prices = price_histogram.map( ( h ) => parseFloat( h.unit_price ?? h.bucket ?? 0 ) );
		const rangeLow = Math.min( ...prices, ...[ minPriceVal, suggPriceVal ].filter( ( v ) => v !== null ) );
		const rangeHigh = Math.max( ...prices, ...[ minPriceVal, suggPriceVal ].filter( ( v ) => v !== null ) );
		// A 1, 2 or 5 step aiming at about eight bins, so the edges are round prices.
		const rawStep = Math.max( ( rangeHigh - rangeLow ) / 8, 0.01 );
		const magnitude = Math.pow( 10, Math.floor( Math.log10( rawStep ) ) );
		const step = [ 1, 2, 5, 10 ].map( ( m ) => m * magnitude ).find( ( m ) => m >= rawStep );
		const axisLow = Math.floor( rangeLow / step ) * step;
		const numBins = Math.floor( ( rangeHigh - axisLow ) / step + 1e-9 ) + 1;
		const axisHigh = axisLow + numBins * step;

		const bins = Array.from( { length: numBins }, ( _, i ) => ( { from: axisLow + i * step, to: axisLow + ( i + 1 ) * step, units: 0 } ) );
		price_histogram.forEach( ( h, idx ) => {
			const binIdx = Math.min( numBins - 1, Math.floor( ( prices[ idx ] - axisLow ) / step + 1e-9 ) );
			bins[ binIdx ].units += parseInt( h.units_sold || 0, 10 );
		} );

		const maxUnits = Math.max( ...bins.map( ( bin ) => bin.units ), 1 );
		const getY = ( units ) => padding.top + graphH - ( ( units / maxUnits ) * graphH );
		const getX = ( priceVal ) => padding.left + ( ( priceVal - axisLow ) / ( axisHigh - axisLow ) ) * graphW;
		const binW = graphW / numBins;
		const barGap = Math.min( 6, binW * 0.15 );

		// Whole-number steps don't need decimals on the axis.
		const axisFormatter = step >= 1 ? CurrencyFactory( { ...currencyFormatter.getCurrencyConfig(), precision: 0 } ) : currencyFormatter;
		const formatTick = ( val ) => axisFormatter.formatAmount( val );
		const tickEvery = numBins > 10 ? 2 : 1;

		// Reference labels are kept inside the chart, and the suggested one drops to a second row when it would overlap the minimum.
		const labelWidth = ( text ) => text.length * 6.2 + 16;
		const placeLabel = ( x, text ) => {
			const w = labelWidth( text );
			return { w, x: Math.max( padding.left, Math.min( width - padding.right - w, x - w / 2 ) ) };
		};
		const minText = minPriceVal !== null ? sprintf( /* translators: %s: minimum price */ __( 'Min %s', 'wc_name_your_price' ), formatCurrency( minPriceVal ) ) : '';
		const suggText = suggPriceVal !== null ? sprintf( /* translators: %s: suggested price */ __( 'Suggested %s', 'wc_name_your_price' ), formatCurrency( suggPriceVal ) ) : '';
		const minLabel = minPriceVal !== null ? placeLabel( getX( minPriceVal ), minText ) : null;
		const suggLabel = suggPriceVal !== null ? placeLabel( getX( suggPriceVal ), suggText ) : null;
		const labelsOverlap = minLabel && suggLabel && suggLabel.x < minLabel.x + minLabel.w + 6 && minLabel.x < suggLabel.x + suggLabel.w + 6;
		const minLabelY = padding.top - 30;
		const suggLabelY = labelsOverlap ? padding.top - 54 : padding.top - 30;

		const referenceLine = ( priceVal, label, labelY, text, color, dash ) => (
			<g>
				<line x1={ getX( priceVal ) } y1={ labelY + 20 } x2={ getX( priceVal ) } y2={ padding.top + graphH } stroke={ color } strokeWidth="2" strokeDasharray={ dash } />
				<rect x={ label.x } y={ labelY } width={ label.w } height="20" rx="4" fill={ color } />
				<text x={ label.x + label.w / 2 } y={ labelY + 14 } fontSize="11" fontWeight="bold" fill="#ffffff" textAnchor="middle">
					{ text }
				</text>
			</g>
		);

		const viewBoxStr = '0 0 ' + width + ' ' + height;

		return (
			<div style={ { display: 'flex', flexDirection: 'column', gap: '20px' } }>
				<svg viewBox={ viewBoxStr } style={ { width: '100%', maxWidth: width + 'px', height: 'auto', margin: '0 auto', background: '#fff', borderRadius: '4px' } }>
					{ [ 0, Math.ceil( maxUnits / 2 ), maxUnits ].filter( ( val, idx, arr ) => arr.indexOf( val ) === idx ).map( ( val ) => {
						const y = getY( val );
						return (
							<g key={ 'grid-' + val }>
								<line x1={ padding.left } y1={ y } x2={ width - padding.right } y2={ y } stroke="#e2e8f0" strokeDasharray="2,2" />
								<text x={ padding.left - 10 } y={ y + 4 } fontSize="11" fill="#64748b" textAnchor="end">
									{ val }
								</text>
							</g>
						);
					} ) }

					{ bins.map( ( bin, idx ) => {
						const barH = ( bin.units / maxUnits ) * graphH;
						return bin.units > 0 && (
							<rect
								key={ 'bar-' + idx }
								className="nyp-histogram-bar"
								x={ getX( bin.from ) + barGap / 2 }
								y={ padding.top + graphH - barH }
								width={ binW - barGap }
								height={ barH }
								fill="#2563eb"
								rx="3"
							>
								<title>
									{ sprintf(
										/* translators: 1: bin start price, 2: bin end price, 3: number of items */
										_n( '%1$s – %2$s: %3$d item', '%1$s – %2$s: %3$d items', bin.units, 'wc_name_your_price' ),
										formatCurrency( bin.from ),
										formatCurrency( bin.to ),
										bin.units
									) }
								</title>
							</rect>
						);
					} ) }

					<line x1={ padding.left } y1={ padding.top + graphH } x2={ width - padding.right } y2={ padding.top + graphH } stroke="#94a3b8" />
					{ bins.concat( [ { from: axisHigh } ] ).map( ( bin, idx ) => idx % tickEvery === 0 && (
						<text key={ 'tick-' + idx } x={ getX( bin.from ) } y={ padding.top + graphH + 18 } fontSize="11" fill="#475569" textAnchor="middle">
							{ formatTick( bin.from ) }
						</text>
					) ) }

					{ minLabel && referenceLine( minPriceVal, minLabel, minLabelY, minText, '#64748b', '4,4' ) }
					{ suggLabel && referenceLine( suggPriceVal, suggLabel, suggLabelY, suggText, '#ea580c', '2,2' ) }

					<text x={ padding.left + graphW / 2 } y={ height - 6 } fontSize="12" fontWeight="500" fill="#475569" textAnchor="middle">
						{ __( 'Price paid', 'wc_name_your_price' ) }
					</text>
				</svg>

				{ renderBreakdown() }
			</div>
		);
	};

	return (
		<div className="woocommerce-nyp-report" style={ { display: 'flex', flexDirection: 'column', gap: '24px' } }>
			<style>{ `
				.woocommerce-nyp-report .woocommerce-table__header {
					white-space: normal !important;
					word-break: break-word !important;
					min-width: 120px;
					vertical-align: bottom;
				}
				.woocommerce-nyp-report .woocommerce-table__header:first-child,
				.woocommerce-nyp-report .woocommerce-table__item:first-child {
					white-space: nowrap !important;
					min-width: 220px;
				}
				.woocommerce-nyp-report .woocommerce-summary {
					display: flex !important;
					flex-direction: row !important;
					flex-wrap: wrap !important;
				}
				.woocommerce-nyp-report .woocommerce-summary > * {
					flex: 1 1 0% !important;
					min-width: 0 !important;
				}
				/* Tiles with a one-line label are shorter than their stretched row, which left the list's grey showing beneath them. */
				.woocommerce-nyp-report .woocommerce-summary__item {
					height: 100%;
				}
				/* Core centres inline-block items, so a strip this long wraps into a ragged second line.
				   The card footer is a centred flex column, so the list has to be stretched or the grid collapses to one column. */
				.woocommerce-nyp-report .woocommerce-table__summary {
					display: grid;
					align-self: stretch;
					width: 100%;
					grid-template-columns: repeat( auto-fit, minmax( 160px, 1fr ) );
					gap: 12px 16px;
					padding: 0;
					list-style: none;
				}
				.woocommerce-nyp-report .woocommerce-table__summary-item {
					display: flex;
					flex-direction: column;
					align-items: center;
					margin: 0;
				}
				.woocommerce-nyp-report .woocommerce-table__summary-item .woocommerce-table__summary-label {
					margin-left: 0;
				}
			` }</style>



			{ ( showBackfillActions || backfillMessage ) && (
				<Card className="woocommerce-nyp-backfill-card" style={ { position: 'relative', border: '1px solid #c3c4c7', background: '#fff', borderRadius: '4px', padding: '16px 20px' } }>
					{ /* A finished import is just a message, so it can be closed. */ }
					{ ! showBackfillActions && ! isBackfilling && (
						<Button
							icon="no-alt"
							label={ __( 'Dismiss this notice', 'wc_name_your_price' ) }
							onClick={ () => setBackfillMessage( '' ) }
							style={ { position: 'absolute', top: '8px', right: '8px' } }
						/>
					) }
					<strong style={ { fontSize: '14px', color: '#1e1e1e', display: 'block', marginBottom: '6px' } }>
						{ __( 'Historical Data Import', 'wc_name_your_price' ) }
					</strong>
					<p style={ { fontSize: '13px', color: '#646970', lineHeight: '1.5', margin: showBackfillActions ? '0 0 16px 0' : 0 } }>
						{ backfillMessage || __( 'Your store has historical orders containing Name Your Price products that can be imported into Analytics. Note: Imported data uses current product minimum and suggested prices, which may be inaccurate if your price settings have changed over time.', 'wc_name_your_price' ) }
					</p>
					{ showBackfillActions && (
						<div style={ { display: 'flex', alignItems: 'center', gap: '8px' } }>
							<Button
								isPrimary
								onClick={ handleRunBackfill }
								isBusy={ isBackfilling }
								disabled={ isBackfilling }
							>
								{ isBackfilling ? __( 'Importing…', 'wc_name_your_price' ) : __( 'Import Data', 'wc_name_your_price' ) }
							</Button>
							{ ! isBackfilling && (
								<Button
									isSecondary
									onClick={ handleDismissBackfill }
								>
									{ __( 'Dismiss', 'wc_name_your_price' ) }
								</Button>
							) }
						</div>
					) }
				</Card>
			) }

			{ isMultiCurrency && (
				<div style={ { display: 'flex', alignItems: 'center', gap: '12px', margin: '0 0 12px 0' } }>
					<SelectControl
						label={ __( 'Currency', 'wc_name_your_price' ) }
						value={ selectedCurrency }
						options={ [
							{
								value: 'base',
								/* translators: %s: store currency code */
								label: sprintf( __( 'All, converted to %s', 'wc_name_your_price' ), currencyInfo.base || '' ),
							},
							...presentCurrencies.map( ( code ) => ( { value: code, label: code } ) ),
						] }
						onChange={ handleCurrencyChange }
						__nextHasNoMarginBottom
					/>
					{ currencyInfo.converted && (
						<span style={ { fontSize: '12px', color: '#646970' } }>
							{ __( "Converted at each order's own exchange rate.", 'wc_name_your_price' ) }
							{ totals.estimated_items > 0 && (
								' ' + sprintf(
									/* translators: %d: number of items */
									__( '%d items use estimated rates.', 'wc_name_your_price' ),
									totals.estimated_items
								)
							) }
						</span>
					) }
				</div>
			) }

			{ ( ( currencyInfo.converted && totals.unconverted_items > 0 && ! ratesDismissed ) || ratesMessage ) && (
				<Card className="woocommerce-nyp-rates-card" style={ { border: '1px solid #c3c4c7', background: '#fff', borderRadius: '4px', padding: '16px 20px' } }>
					<strong style={ { fontSize: '14px', color: '#1e1e1e', display: 'block', marginBottom: '6px' } }>
						{ __( 'Exchange rates missing', 'wc_name_your_price' ) }
					</strong>
					<p style={ { fontSize: '13px', color: '#646970', lineHeight: '1.5', margin: ! ratesMessage && canManage ? '0 0 16px 0' : 0 } }>
						{ ratesMessage || sprintf(
							/* translators: %d: number of items */
							__( "%d historical items in other currencies couldn't be converted and are left out of these totals. You can estimate them using today's exchange rates, but the converted totals will then be approximate.", 'wc_name_your_price' ),
							totals.unconverted_items
						) }
					</p>
					{ ! ratesMessage && canManage && (
						<div style={ { display: 'flex', alignItems: 'center', gap: '8px' } }>
							<Button isPrimary onClick={ () => handleResolveRates( true ) }>
								{ __( "Estimate with today's rates", 'wc_name_your_price' ) }
							</Button>
							<Button isSecondary onClick={ () => setRatesDismissed( true ) }>
								{ __( 'Leave out of converted totals', 'wc_name_your_price' ) }
							</Button>
						</div>
					) }
				</Card>
			) }

			<ReportFilters
				query={ query }
				path={ props.path || '/analytics/nyp' }
				showDatePicker={ true }
				filters={ reportFiltersConfig }
			/>

			{ loadError && (
				<Notice status="error" isDismissible={ false }>
					{ loadError }
				</Notice>
			) }

			<div className="woocommerce-stats-overview">
				<SummaryList>
					{ () => [
						<SummaryNumber
							key="over_min_revenue"
							label={ __( 'Revenue Above Minimum', 'wc_name_your_price' ) }
							value={ formatCurrency( totals.total_over_min_revenue ) }
							selected={ activeTab === 'over_min_revenue' }
							onLinkClickCallback={ ( e ) => {
								if ( e && e.preventDefault ) e.preventDefault();
								setActiveTab( 'over_min_revenue' );
							} }
							onToggle={ () => setActiveTab( 'over_min_revenue' ) }
							{ ...getTileComparison( 'total_over_min_revenue', formatCurrency ) }
						/>,
						<SummaryNumber
							key="nyp_revenue"
							label={ __( 'Total Revenue', 'wc_name_your_price' ) }
							value={ formatCurrency( totals.total_nyp_revenue ) }
							selected={ activeTab === 'nyp_revenue' }
							onLinkClickCallback={ ( e ) => {
								if ( e && e.preventDefault ) e.preventDefault();
								setActiveTab( 'nyp_revenue' );
							} }
							onToggle={ () => setActiveTab( 'nyp_revenue' ) }
							{ ...getTileComparison( 'total_nyp_revenue', formatCurrency ) }
						/>,
						<SummaryNumber
							key="items_sold"
							label={ __( 'Items Sold', 'wc_name_your_price' ) }
							value={ totals.total_nyp_items_sold || 0 }
							selected={ activeTab === 'items_sold' }
							onLinkClickCallback={ ( e ) => {
								if ( e && e.preventDefault ) e.preventDefault();
								setActiveTab( 'items_sold' );
							} }
							onToggle={ () => setActiveTab( 'items_sold' ) }
							{ ...getTileComparison( 'total_nyp_items_sold', ( val ) => Math.round( val ) ) }
						/>,
						<SummaryNumber
							key="distribution"
							label={ __( 'Paid Above Minimum', 'wc_name_your_price' ) }
							value={ formatPercent( totals.pct_paid_above_minimum ) }
							selected={ activeTab === 'distribution' }
							onLinkClickCallback={ ( e ) => {
								if ( e && e.preventDefault ) e.preventDefault();
								setActiveTab( 'distribution' );
							} }
							onToggle={ () => setActiveTab( 'distribution' ) }
							{ ...getShareComparison( 'pct_paid_above_minimum' ) }
						/>,
					] }
				</SummaryList>

				{ activeTab === 'distribution' ? (
					<div style={ { padding: '24px', background: '#fff', border: '1px solid #c3c4c7', borderTop: 0, marginTop: '-16px', borderRadius: '0 0 4px 4px' } }>
						{ renderHistogram() }
					</div>
				) : (
					<Chart
						data={ chartData }
						title={
							activeTab === 'over_min_revenue'
								? __( 'Revenue Above Minimum Over Time', 'wc_name_your_price' )
								: activeTab === 'nyp_revenue'
								? __( 'Total Revenue Over Time', 'wc_name_your_price' )
								: __( 'Items Sold Over Time', 'wc_name_your_price' )
						}
						chartType={ query.chartType === 'line' ? 'line' : 'bar' }
						mode="time-comparison"
						interval="day"
						valueType={ activeTab === 'items_sold' ? 'number' : 'currency' }
						tooltipValueFormat={ activeTab === 'items_sold' ? ',' : currencyFormatter.formatAmount }
						currency={ currencyFormatter.getCurrencyConfig() }
						isRequesting={ isLoading }
						emptyMessage={ __( 'No data for the selected date range', 'wc_name_your_price' ) }
					/>
				) }
			</div>

			<TableCard
				title={ __( 'Name Your Price Products', 'wc_name_your_price' ) }
				hasSearch={ true }
				rows={ tableRows }
				headers={ tableColumns }
				summary={ summaryRow }
				onColumnsChange={ setVisibleColumnKeys }
				isLoading={ isLoading }
				totalRows={ filteredItems.length }
				rowsPerPage={ 25 }
				page={ 1 }
				actions={ [
					<CompareButton
						key="compare"
						onClick={ () => setCompareMode( ! compareMode ) }
						count={ compareMode ? 2 : 0 }
						helpText={ __( 'Check at least two products below to compare', 'wc_name_your_price' ) }
					>
						{ __( 'Compare', 'wc_name_your_price' ) }
					</CompareButton>,
					<Search
						key="search"
						type="products"
						placeholder={ __( 'Search by product name', 'wc_name_your_price' ) }
						selected={ searchQuery ? [ { key: searchQuery, label: searchQuery } ] : [] }
						onChange={ ( selected ) => {
							if ( Array.isArray( selected ) && selected.length > 0 ) {
								const terms = selected.map( ( s ) => s.label || s.key || s.name || s ).filter( Boolean );
								setSearchQuery( terms.join( ' ' ) );
							} else {
								setSearchQuery( '' );
							}
						} }
						allowFreeTextSearch={ true }
						showClearButton={ true }
						inlineTags={ true }
					/>,
					<Button
						key="download"
						className="woocommerce-table__download-button"
						onClick={ handleDownloadCSV }
					>
						<svg
							role="img"
							aria-hidden="true"
							focusable="false"
							version="1.1"
							xmlns="http://www.w3.org/2000/svg"
							width="18"
							height="18"
							viewBox="0 0 24 24"
							style={ { marginRight: '4px', fill: 'currentColor' } }
						>
							<path d="M18,9c-0.009,0-0.017,0.002-0.025,0.003C17.72,5.646,14.922,3,11.5,3C7.91,3,5,5.91,5,9.5c0,0.524,0.069,1.031,0.186,1.519C5.123,11.016,5.064,11,5,11c-2.209,0-4,1.791-4,4c0,1.202,0.541,2.267,1.38,3h18.593C22.196,17.089,23,15.643,23,14C23,11.239,20.761,9,18,9z M12,16l-4-5h3V8h2v3h3L12,16z" />
						</svg>
						<span className="woocommerce-table__download-button__label">
							{ __( 'Download', 'wc_name_your_price' ) }
						</span>
					</Button>,
				] }
			/>
		</div>
	);
}
