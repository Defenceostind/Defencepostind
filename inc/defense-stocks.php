<?php
/**
 * DefencePostInd Geo-Based Defense Stocks Engine
 *
 * Dynamically fetches, ranks (Top Performers), caches (WP Transients), and serves
 * regional defence & aerospace stock quotes via a cache-safe REST endpoint.
 * Supports Yahoo Finance (free, no API key), optional Twelve Data API key,
 * and automatic fallback to last-known cache or manual lines.
 *
 * @package DefencePostInd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Supported stock regions with metadata and default curated defence watchlists.
 *
 * @return array<string, array<string, string>>
 */
function defencepostind_stocks_regions_meta() {
	return array(
		'IN'     => array(
			'code'      => 'IN',
			'short'     => 'IN',
			'label'     => 'India Defense',
			'exchanges' => 'NSE · BSE',
			'default'   => 'HAL.NS:HAL, BEL.NS:BEL, MAZDOCK.NS:MAZDOCK, BDL.NS:BDL, COCHINSHIP.NS:COCHINSHIP, SOLARINDS.NS:SOLARINDS, DATAPATTNS.NS:DATAPATTNS, GRSE.NS:GRSE, PARAS.NS:PARAS, BEML.NS:BEML, ZENTEC.NS:ZENTEC, ASTRAMICRO.NS:ASTRAMICRO, MIDHANI.NS:MIDHANI, MTARTECH.NS:MTARTECH, DCXINDIA.NS:DCXINDIA, BHARATFORG.NS:BHARATFORG, IDEAFORGE.NS:IDEAFORGE, APOLLO.NS:APOLLO, CYIENTDLM.NS:CYIENTDLM, DYNAMATECH.NS:DYNAMATECH, PREMEXPLN.NS:PREMEXPLN, WALCHANNAG.NS:WALCHANNAG',
		),
		'US'     => array(
			'code'      => 'US',
			'short'     => 'US',
			'label'     => 'US Defense',
			'exchanges' => 'NYSE · NASDAQ',
			'default'   => 'LMT:LMT, RTX:RTX, NOC:NOC, GD:GD, LHX:LHX, BA:BA, KTOS:KTOS, AVAV:AVAV, HII:HII, LDOS:LDOS, BWXT:BWXT, PLTR:PLTR, CW:CW, TDG:TDG, HEI:HEI',
		),
		'EU'     => array(
			'code'      => 'EU',
			'short'     => 'EU',
			'label'     => 'Europe Defense',
			'exchanges' => 'XETRA · LSE · EPA',
			'default'   => 'RHM.DE:RHM (DE), BA.L:BA. (LSE), AIR.PA:AIR (EU), LDO.MI:LDO (IT), SAAB-B.ST:SAAB (SE), HO.PA:THALES, SAF.PA:SAFRAN, RR.L:ROLLS (UK), QQ.L:QINETIQ, HAG.DE:HENSOLDT, MTX.DE:MTU AERO, KOG.OL:KONGSBERG',
		),
		'APAC'   => array(
			'code'      => 'APAC',
			'short'     => 'APAC',
			'label'     => 'Asia-Pacific Defense',
			'exchanges' => 'TSE · KRX · ASX · SGX',
			'default'   => '7011.T:MHI (JP), 7012.T:KHI (JP), 7013.T:IHI (JP), 012450.KS:HANWHA, 079550.KS:LIG NEX1, 047810.KS:KAI (KR), 064350.KS:ROTEM, DRO.AX:DRONESHLD, EOS.AX:EOS (AU), S63.SI:ST ENG, ASB.AX:AUSTAL, 2634.TW:AIDC (TW)',
		),
		'GLOBAL' => array(
			'code'      => 'GLOBAL',
			'short'     => 'Global',
			'label'     => 'Global Defense',
			'exchanges' => 'NYSE · NSE · XETRA · LSE',
			'default'   => 'LMT:LMT (US), RTX:RTX (US), HAL.NS:HAL (IN), RHM.DE:RHM (DE), BA.L:BA. (UK), BEL.NS:BEL (IN), NOC:NOC (US), GD:GD (US), AIR.PA:AIR (EU), LDO.MI:LDO (IT), SAAB-B.ST:SAAB (SE), MAZDOCK.NS:MAZDOCK, 7011.T:MHI (JP), 012450.KS:HANWHA, PLTR:PLTR (US), HO.PA:THALES',
		),
	);
}

/**
 * Default settings for the Defense Stocks engine.
 *
 * @return array<string, mixed>
 */
function defencepostind_stocks_default_settings() {
	$regions    = defencepostind_stocks_regions_meta();
	$watchlists = array();
	foreach ( $regions as $code => $meta ) {
		$watchlists[ $code ] = $meta['default'];
	}

	return array(
		'mode'           => 'auto',        // Always live geo-based auto-fetch
		'provider'       => 'yahoo',       // 'yahoo' | 'twelvedata'
		'api_key'        => '',            // Optional Twelve Data API key
		'sort_by'        => 'top_gainers', // 'top_gainers' | 'top_movers' | 'watchlist'
		'cache_minutes'  => 5,             // 1 | 2 | 5 | 15 | 30 | 60
		'default_region' => 'IN',          // Fallback region if country cannot be matched
		'watchlists'     => $watchlists,
	);
}

/**
 * Retrieve merged Defense Stocks settings.
 *
 * @return array<string, mixed>
 */
function defencepostind_stocks_get_settings() {
	$defaults = defencepostind_stocks_default_settings();
	$saved    = get_option( 'dpi_stocks_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$settings               = wp_parse_args( $saved, $defaults );
	$settings['watchlists'] = wp_parse_args(
		isset( $saved['watchlists'] ) && is_array( $saved['watchlists'] ) ? $saved['watchlists'] : array(),
		$defaults['watchlists']
	);

	if ( ! in_array( $settings['mode'], array( 'auto', 'manual' ), true ) ) {
		$settings['mode'] = 'auto';
	}
	if ( ! in_array( $settings['provider'], array( 'yahoo', 'twelvedata' ), true ) ) {
		$settings['provider'] = 'yahoo';
	}
	if ( ! in_array( $settings['sort_by'], array( 'top_gainers', 'top_movers', 'watchlist' ), true ) ) {
		$settings['sort_by'] = 'top_gainers';
	}
	$ttl = absint( $settings['cache_minutes'] );
	$settings['cache_minutes'] = in_array( $ttl, array( 1, 2, 5, 15, 30, 60 ), true ) ? $ttl : 5;

	$valid_regions = array_keys( defencepostind_stocks_regions_meta() );
	if ( ! in_array( $settings['default_region'], $valid_regions, true ) ) {
		$settings['default_region'] = 'IN';
	}

	return $settings;
}

/**
 * Map a 2-letter ISO country code to a Defense Stocks region code.
 *
 * @param string $country_code 2-letter ISO code (e.g. IN, US, GB, DE, JP).
 * @return string Region code (IN, US, EU, APAC, GLOBAL).
 */
function defencepostind_stocks_country_to_region( $country_code ) {
	$cc = strtoupper( trim( (string) $country_code ) );
	if ( 'IN' === $cc ) {
		return 'IN';
	}
	if ( in_array( $cc, array( 'US', 'CA', 'MX' ), true ) ) {
		return 'US';
	}
	if ( in_array( $cc, array( 'GB', 'UK', 'DE', 'FR', 'IT', 'ES', 'NL', 'BE', 'SE', 'NO', 'FI', 'DK', 'PL', 'CH', 'AT', 'IE', 'PT', 'CZ', 'GR', 'RO', 'HU', 'UA', 'SK', 'BG', 'HR' ), true ) ) {
		return 'EU';
	}
	if ( in_array( $cc, array( 'JP', 'KR', 'AU', 'NZ', 'SG', 'TW', 'MY', 'TH', 'ID', 'VN', 'PH', 'HK' ), true ) ) {
		return 'APAC';
	}
	return 'GLOBAL';
}

/**
 * Parse a region watchlist string ("HAL.NS:HAL (NSE), BEL.NS:BEL (NSE)") into structured entries.
 *
 * @param string $raw Comma- or newline-separated symbols.
 * @return array<int, array{symbol:string, label:string}>
 */
function defencepostind_stocks_parse_watchlist( $raw ) {
	$items  = array();
	$seen   = array();
	$tokens = preg_split( '/[\r\n,]+/', (string) $raw );
	if ( ! is_array( $tokens ) ) {
		return $items;
	}

	foreach ( $tokens as $tok ) {
		$tok = trim( $tok );
		if ( '' === $tok ) {
			continue;
		}
		$parts  = explode( ':', $tok, 2 );
		$symbol = strtoupper( preg_replace( '/[^A-Za-z0-9.\-^=]/', '', trim( $parts[0] ) ) );
		if ( '' === $symbol || isset( $seen[ $symbol ] ) ) {
			continue;
		}
		$seen[ $symbol ] = true;

		if ( isset( $parts[1] ) && '' !== trim( $parts[1] ) ) {
			$label = sanitize_text_field( trim( $parts[1] ) );
		} else {
			$label = preg_replace( '/\.(NS|BO|L|DE|PA|MI|ST|T|KS|AX|SI)$/i', '', $symbol );
		}

		$items[] = array(
			'symbol' => $symbol,
			'label'  => $label,
		);
	}

	return $items;
}

/**
 * Format stock price cleanly with currency symbol.
 *
 * @param float  $price    Raw numeric price.
 * @param string $currency ISO currency code (INR, USD, EUR, GBP, GBp, JPY, KRW, AUD, SEK, SGD).
 * @return string
 */
function defencepostind_stocks_format_price( $price, $currency ) {
	$cur = trim( (string) $currency );
	// London Stock Exchange quotes in GBp/GBX (pence): convert to GBP (£).
	if ( 'GBp' === $cur || 'GBX' === $cur ) {
		$price = $price / 100;
		$cur   = 'GBP';
	}
	$cur_upper = strtoupper( $cur );

	$symbols = array(
		'INR' => '₹',
		'USD' => '$',
		'EUR' => '€',
		'GBP' => '£',
		'JPY' => '¥',
		'KRW' => '₩',
		'AUD' => 'A$',
		'CAD' => 'C$',
		'SGD' => 'S$',
		'CHF' => 'CHF ',
		'SEK' => 'kr ',
		'NOK' => 'kr ',
		'TWD' => 'NT$',
	);
	$prefix   = isset( $symbols[ $cur_upper ] ) ? $symbols[ $cur_upper ] : ( $cur_upper ? $cur_upper . ' ' : '' );
	$decimals = in_array( $cur_upper, array( 'JPY', 'KRW', 'TWD' ), true ) ? 0 : 2;

	return $prefix . number_format( (float) $price, $decimals, '.', ',' );
}

/**
 * Parse manual fallback lines from theme_mod `dpi_stocks_lines`.
 *
 * @return array<int, array<string, mixed>>
 */
function defencepostind_stocks_manual_items() {
	$default_stocks = "HAL (NSE) | ₹4,820.50 | +2.85%\nBEL (NSE) | ₹318.40 | +1.92%\nMAZDOCK | ₹5,145.00 | +3.40%\nBDL (NSE) | ₹1,495.20 | +2.10%\nLMT (US) | $586.40 | +0.88%";
	$stocks_raw     = trim( (string) get_theme_mod( 'dpi_stocks_lines', $default_stocks ) );
	$out            = array();

	foreach ( preg_split( '/\r\n|\r|\n/', $stocks_raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) >= 3 && '' !== $parts[0] ) {
			$pct_num = (float) preg_replace( '/[^0-9.\-+]/', '', $parts[2] );
			$out[]   = array(
				'symbol'    => $parts[0],
				'label'     => $parts[0],
				'price'     => $parts[1],
				'change'    => $parts[2],
				'changePct' => $pct_num,
				'isNeg'     => 0 === strpos( $parts[2], '-' ),
			);
		}
	}

	return $out;
}

/**
 * Fetch quotes from Yahoo Finance Chart API v8 (free, no API key required).
 * Uses parallel Requests::request_multiple() when available for < 1s response times.
 *
 * @param array<int, array{symbol:string, label:string}> $entries Parsed watchlist entries.
 * @return array<int, array<string, mixed>>
 */
function defencepostind_stocks_fetch_yahoo( $entries ) {
	if ( empty( $entries ) ) {
		return array();
	}

	$headers = array(
		'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
		'Accept'     => 'application/json',
	);

	$bodies = array();

	if ( class_exists( '\WpOrg\Requests\Requests' ) ) {
		$requests = array();
		foreach ( $entries as $idx => $entry ) {
			$requests[ $idx ] = array(
				'url'     => 'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode( $entry['symbol'] ) . '?interval=1d&range=5d',
				'headers' => $headers,
				'type'    => 'GET',
			);
		}
		try {
			$responses = \WpOrg\Requests\Requests::request_multiple(
				$requests,
				array(
					'timeout'          => 6,
					'connect_timeout'  => 4,
					'follow_redirects' => true,
				)
			);
			foreach ( $responses as $idx => $resp ) {
				if ( is_object( $resp ) && ! ( $resp instanceof \Throwable ) && isset( $resp->status_code ) && 200 === (int) $resp->status_code && ! empty( $resp->body ) ) {
					$bodies[ $idx ] = $resp->body;
				}
			}
		} catch ( \Throwable $e ) {
			$bodies = array();
		}
	}

	// Graceful sequential fallback if Requests::request_multiple didn't populate.
	if ( empty( $bodies ) ) {
		foreach ( $entries as $idx => $entry ) {
			$url  = 'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode( $entry['symbol'] ) . '?interval=1d&range=5d';
			$resp = wp_remote_get(
				$url,
				array(
					'timeout' => 5,
					'headers' => $headers,
				)
			);
			if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
				$bodies[ $idx ] = wp_remote_retrieve_body( $resp );
			}
		}
	}

	$quotes = array();
	foreach ( $entries as $idx => $entry ) {
		if ( empty( $bodies[ $idx ] ) ) {
			continue;
		}
		$json = json_decode( $bodies[ $idx ], true );
		$meta = isset( $json['chart']['result'][0]['meta'] ) ? $json['chart']['result'][0]['meta'] : null;
		if ( ! is_array( $meta ) || ! isset( $meta['regularMarketPrice'] ) ) {
			continue;
		}

		$price = (float) $meta['regularMarketPrice'];
		if ( $price <= 0 ) {
			continue;
		}

		$prev = 0.0;
		if ( ! empty( $meta['chartPreviousClose'] ) ) {
			$prev = (float) $meta['chartPreviousClose'];
		} elseif ( ! empty( $meta['previousClose'] ) ) {
			$prev = (float) $meta['previousClose'];
		} else {
			// Fallback to second-to-last valid close in series.
			$closes = isset( $json['chart']['result'][0]['indicators']['quote'][0]['close'] )
				? array_values( array_filter( (array) $json['chart']['result'][0]['indicators']['quote'][0]['close'], 'is_numeric' ) )
				: array();
			if ( count( $closes ) >= 2 ) {
				$prev = (float) $closes[ count( $closes ) - 2 ];
			}
		}

		$pct = ( $prev > 0 ) ? ( ( $price - $prev ) / $prev ) * 100 : 0.0;
		$cur = ! empty( $meta['currency'] ) ? (string) $meta['currency'] : 'USD';

		$quotes[] = array(
			'symbol'    => $entry['symbol'],
			'label'     => $entry['label'],
			'price'     => defencepostind_stocks_format_price( $price, $cur ),
			'change'    => ( $pct >= 0 ? '+' : '' ) . number_format( $pct, 2, '.', '' ) . '%',
			'changePct' => round( $pct, 4 ),
			'isNeg'     => $pct < 0,
			'currency'  => $cur,
		);
	}

	return $quotes;
}

/**
 * Convert Yahoo-style ticker suffix (HAL.NS, RHM.DE, BA.L) to Twelve Data symbol format.
 *
 * @param string $symbol Yahoo-style symbol.
 * @return string
 */
function defencepostind_stocks_to_twelvedata_symbol( $symbol ) {
	$map = array(
		'.NS' => ':NSE',
		'.BO' => ':BSE',
		'.L'  => ':LSE',
		'.DE' => ':XETR',
		'.PA' => ':EPA',
		'.MI' => ':BIT',
		'.ST' => ':OMX',
		'.T'  => ':TSE',
		'.KS' => ':KRX',
		'.AX' => ':ASX',
		'.SI' => ':SGX',
		'.OL' => ':OSL',
		'.TW' => ':TWSE',
	);
	foreach ( $map as $suffix => $exchange ) {
		if ( substr( $symbol, -strlen( $suffix ) ) === $suffix ) {
			return substr( $symbol, 0, -strlen( $suffix ) ) . $exchange;
		}
	}
	return $symbol;
}

/**
 * Fetch quotes from Twelve Data REST API (requires API key).
 *
 * @param array<int, array{symbol:string, label:string}> $entries Parsed watchlist entries.
 * @param string                                         $api_key Twelve Data API key.
 * @return array<int, array<string, mixed>>
 */
function defencepostind_stocks_fetch_twelvedata( $entries, $api_key ) {
	if ( empty( $entries ) || '' === trim( $api_key ) ) {
		return array();
	}

	$td_map     = array();
	$td_symbols = array();
	foreach ( $entries as $entry ) {
		$td_sym            = defencepostind_stocks_to_twelvedata_symbol( $entry['symbol'] );
		$td_symbols[]      = $td_sym;
		$td_map[ $td_sym ] = $entry;
	}

	$url = add_query_arg(
		array(
			'symbol' => implode( ',', $td_symbols ),
			'apikey' => trim( $api_key ),
		),
		'https://api.twelvedata.com/quote'
	);

	$resp = wp_remote_get( $url, array( 'timeout' => 8 ) );
	if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
		return array();
	}

	$json = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( ! is_array( $json ) ) {
		return array();
	}

	// Single symbol returns flat quote object; multiple symbols return keyed map.
	$rows = isset( $json['symbol'] ) ? array( $td_symbols[0] => $json ) : $json;

	$quotes = array();
	foreach ( $td_symbols as $td_sym ) {
		if ( empty( $rows[ $td_sym ] ) || ! is_array( $rows[ $td_sym ] ) ) {
			continue;
		}
		$row = $rows[ $td_sym ];
		if ( isset( $row['status'] ) && 'error' === $row['status'] ) {
			continue;
		}
		$price = isset( $row['close'] ) ? (float) $row['close'] : ( isset( $row['price'] ) ? (float) $row['price'] : 0.0 );
		if ( $price <= 0 ) {
			continue;
		}
		$pct   = isset( $row['percent_change'] ) ? (float) $row['percent_change'] : 0.0;
		$cur   = ! empty( $row['currency'] ) ? (string) $row['currency'] : 'USD';
		$entry = $td_map[ $td_sym ];

		$quotes[] = array(
			'symbol'    => $entry['symbol'],
			'label'     => $entry['label'],
			'price'     => defencepostind_stocks_format_price( $price, $cur ),
			'change'    => ( $pct >= 0 ? '+' : '' ) . number_format( $pct, 2, '.', '' ) . '%',
			'changePct' => round( $pct, 4 ),
			'isNeg'     => $pct < 0,
			'currency'  => $cur,
		);
	}

	return $quotes;
}

/**
 * Sort fetched quotes according to Dashboard ranking rule.
 *
 * @param array<int, array<string, mixed>> $quotes  Quotes list.
 * @param string                           $sort_by 'top_gainers' | 'top_movers' | 'watchlist'.
 * @return array<int, array<string, mixed>>
 */
function defencepostind_stocks_sort_quotes( $quotes, $sort_by ) {
	if ( 'watchlist' === $sort_by || count( $quotes ) < 2 ) {
		return $quotes;
	}
	usort(
		$quotes,
		function ( $a, $b ) use ( $sort_by ) {
			$av = (float) ( isset( $a['changePct'] ) ? $a['changePct'] : 0 );
			$bv = (float) ( isset( $b['changePct'] ) ? $b['changePct'] : 0 );
			if ( 'top_movers' === $sort_by ) {
				$av = abs( $av );
				$bv = abs( $bv );
			}
			if ( $bv === $av ) {
				return 0;
			}
			return ( $bv > $av ) ? 1 : -1;
		}
	);
	return $quotes;
}

/**
 * Clear cached transients for one or all regions.
 *
 * @param string $region Region code or 'ALL'.
 */
function defencepostind_stocks_clear_cache( $region = 'ALL' ) {
	$regions = array_keys( defencepostind_stocks_regions_meta() );
	if ( 'ALL' === $region ) {
		foreach ( $regions as $code ) {
			delete_transient( 'dpi_stocks_cache_' . $code );
		}
	} elseif ( in_array( $region, $regions, true ) ) {
		delete_transient( 'dpi_stocks_cache_' . $region );
	}
}

/**
 * Get Defense Stocks payload for a region (with WP Transient caching, stale backup & manual fallback).
 *
 * @param string $region        Region code (IN, US, EU, APAC, GLOBAL).
 * @param bool   $force_refresh Bypass transient cache and fetch fresh quotes now.
 * @return array<string, mixed>
 */
function defencepostind_stocks_get_quotes( $region = '', $force_refresh = false ) {
	$settings     = defencepostind_stocks_get_settings();
	$regions_meta = defencepostind_stocks_regions_meta();

	$region = strtoupper( trim( (string) $region ) );
	if ( ! isset( $regions_meta[ $region ] ) ) {
		$region = $settings['default_region'];
	}
	$meta = $regions_meta[ $region ];

	// Manual Mode: serve static lines from Customizer / Dashboard directly.
	if ( 'manual' === $settings['mode'] ) {
		return array(
			'mode'         => 'manual',
			'region'       => $region,
			'regionLabel'  => 'Defense & Aerospace Benchmark',
			'exchanges'    => 'BSE · NSE · NYSE',
			'provider'     => 'manual',
			'sortBy'       => 'watchlist',
			'items'        => defencepostind_stocks_manual_items(),
			'totalFetched' => 5,
			'updatedAt'    => current_time( 'timestamp' ),
			'updatedHuman' => 'Manual',
			'isFallback'   => false,
		);
	}

	$transient_key = 'dpi_stocks_cache_' . $region;
	$stale_key     = 'dpi_stocks_stale_' . $region;
	$ttl_seconds   = max( 60, absint( $settings['cache_minutes'] ) * MINUTE_IN_SECONDS );
	$now_utc       = time();

	if ( ! $force_refresh ) {
		$cached = get_transient( $transient_key );
		if ( is_array( $cached ) && ! empty( $cached['items'] ) ) {
			$age = isset( $cached['updatedUtc'] )
				? ( $now_utc - (int) $cached['updatedUtc'] )
				: ( current_time( 'timestamp' ) - (int) $cached['updatedAt'] );
			if ( $age >= 0 && $age < $ttl_seconds ) {
				$cached['updatedHuman'] = ( $age < 60 ) ? 'Just now' : human_time_diff( (int) $cached['updatedAt'], current_time( 'timestamp' ) ) . ' ago';
				$cached['cacheMinutes'] = (int) $settings['cache_minutes'];
				return $cached;
			}
		}
	}

	$watchlist_str = isset( $settings['watchlists'][ $region ] ) ? $settings['watchlists'][ $region ] : $meta['default'];
	$entries       = defencepostind_stocks_parse_watchlist( $watchlist_str );

	$quotes        = array();
	$used_provider = $settings['provider'];

	if ( 'twelvedata' === $settings['provider'] && ! empty( $settings['api_key'] ) ) {
		$quotes = defencepostind_stocks_fetch_twelvedata( $entries, $settings['api_key'] );
		if ( empty( $quotes ) ) {
			// Seamless failover to Yahoo Finance if Twelve Data hits quota/plan limit.
			$quotes        = defencepostind_stocks_fetch_yahoo( $entries );
			$used_provider = 'yahoo';
		}
	} else {
		$quotes        = defencepostind_stocks_fetch_yahoo( $entries );
		$used_provider = 'yahoo';
	}

	if ( ! empty( $quotes ) ) {
		$sorted  = defencepostind_stocks_sort_quotes( $quotes, $settings['sort_by'] );
		$now_ts  = current_time( 'timestamp' );
		$payload = array(
			'mode'         => 'auto',
			'region'       => $region,
			'regionLabel'  => $meta['label'],
			'exchanges'    => $meta['exchanges'],
			'provider'     => $used_provider,
			'sortBy'       => $settings['sort_by'],
			'items'        => $sorted,
			'totalFetched' => count( $quotes ),
			'updatedAt'    => $now_ts,
			'updatedUtc'   => $now_utc,
			'updatedHuman' => 'Just now',
			'cacheMinutes' => (int) $settings['cache_minutes'],
			'isFallback'   => false,
		);

		set_transient( $transient_key, $payload, $ttl_seconds );
		update_option( $stale_key, $payload, false );
		return $payload;
	}

	// Tier 2 fallback: last known live quotes from stale option (cache retry for 3 min).
	$stale = get_option( $stale_key, null );
	if ( is_array( $stale ) && ! empty( $stale['items'] ) ) {
		$stale['isFallback']   = true;
		$stale['updatedHuman'] = human_time_diff( (int) $stale['updatedAt'], current_time( 'timestamp' ) ) . ' ago';
		set_transient( $transient_key, $stale, 3 * MINUTE_IN_SECONDS );
		return $stale;
	}

	// Tier 3 fallback: manual ticker lines so header is never empty.
	return array(
		'mode'         => 'auto',
		'region'       => $region,
		'regionLabel'  => $meta['label'],
		'exchanges'    => $meta['exchanges'],
		'provider'     => 'fallback',
		'sortBy'       => $settings['sort_by'],
		'items'        => defencepostind_stocks_manual_items(),
		'totalFetched' => 0,
		'updatedAt'    => current_time( 'timestamp' ),
		'updatedHuman' => 'Fallback',
		'isFallback'   => true,
	);
}

/**
 * Register public cache-safe REST endpoint: GET /wp-json/dpi-stocks/v1/quotes
 */
function defencepostind_stocks_register_rest() {
	register_rest_route(
		'dpi-stocks/v1',
		'/quotes',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				$region  = sanitize_text_field( (string) $request->get_param( 'region' ) );
				$country = sanitize_text_field( (string) $request->get_param( 'country' ) );

				if ( '' === $region && '' !== $country ) {
					$region = defencepostind_stocks_country_to_region( $country );
				}

				$data = defencepostind_stocks_get_quotes( $region, false );
				$resp = new WP_REST_Response( $data, 200 );
				$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
				$resp->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
				return $resp;
			},
		)
	);
}
add_action( 'rest_api_init', 'defencepostind_stocks_register_rest' );

/**
 * Register custom WP-Cron intervals & automatic background refresh for Defense Stocks.
 */
function defencepostind_stocks_cron_schedules( $schedules ) {
	$schedules['dpi_every_5m'] = array(
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every 5 Minutes (Defense Stocks)', 'defencepostind' ),
	);
	$schedules['dpi_every_15m'] = array(
		'interval' => 15 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every 15 Minutes (Defense Stocks)', 'defencepostind' ),
	);
	return $schedules;
}
add_filter( 'cron_schedules', 'defencepostind_stocks_cron_schedules' );

function defencepostind_stocks_ensure_cron() {
	if ( ! wp_next_scheduled( 'dpi_stocks_cron_refresh' ) ) {
		wp_schedule_event( time() + 60, 'dpi_every_5m', 'dpi_stocks_cron_refresh' );
	}
}
add_action( 'init', 'defencepostind_stocks_ensure_cron' );

function defencepostind_stocks_run_cron() {
	$settings = defencepostind_stocks_get_settings();
	// Refresh default region automatically; other regions refresh on demand when their TTL expires.
	defencepostind_stocks_get_quotes( $settings['default_region'], false );
}
add_action( 'dpi_stocks_cron_refresh', 'defencepostind_stocks_run_cron' );

/**
 * Admin POST action: Force-refresh cached Defense Stocks quotes immediately.
 */
function defencepostind_handle_stocks_force_refresh() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'defencepostind' ) );
	}
	check_admin_referer( 'dpi_stocks_refresh' );

	$region = isset( $_REQUEST['region'] ) ? strtoupper( sanitize_key( wp_unslash( $_REQUEST['region'] ) ) ) : 'IN';
	$valid  = array_keys( defencepostind_stocks_regions_meta() );
	if ( ! in_array( $region, $valid, true ) ) {
		$region = 'IN';
	}

	defencepostind_stocks_clear_cache( 'ALL' );
	defencepostind_stocks_get_quotes( $region, true );

	wp_safe_redirect( admin_url( 'index.php?dpi_dash_msg=stocks_refreshed&dpi_tab=stocks&dpi_stocks_preview=' . $region ) );
	exit;
}
add_action( 'admin_post_dpi_stocks_refresh', 'defencepostind_handle_stocks_force_refresh' );
