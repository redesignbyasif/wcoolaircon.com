<?php
/**
 * Navigation data + renderer.
 *
 * The header/footer navigation mirrors the static site exactly. The primary
 * header nav is driven by the native WordPress "Primary Navigation" menu
 * (created idempotently by inc/setup.php) and rendered by
 * wcool_render_primary_nav(). If the menu is missing, a hardcoded fallback
 * built from these same arrays keeps the design intact.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Service pages (mega-menu columns). */
function wcool_services_all() {
	return array(
		array( 'General Aircon Servicing', '/aircon-servicing-singapore/' ),
		array( 'Aircon Maintenance', '/aircon-maintenance-singapore/' ),
		array( 'Chemical Wash', '/aircon-chemical-wash-singapore/' ),
		array( 'Chemical Overhaul', '/aircon-chemical-overhaul-singapore/' ),
		array( 'Aircon Repair', '/aircon-repair-singapore/' ),
		array( 'Aircon Troubleshooting', '/aircon-troubleshooting-singapore/' ),
		array( 'Water Leakage Repair', '/aircon-water-leakage-repair-singapore/' ),
		array( 'Gas Top-Up', '/aircon-gas-top-up-singapore/' ),
		array( 'Gas Leak Repair', '/aircon-gas-leak-repair-singapore/' ),
		array( 'Aircon Installation', '/aircon-installation-singapore/' ),
		array( 'Aircon Replacement', '/aircon-replacement-singapore/' ),
		array( 'Piping Installation', '/aircon-piping-installation-singapore/' ),
		array( 'Parts Replacement', '/aircon-parts-replacement-singapore/' ),
		array( 'Condenser Cleaning', '/aircon-condenser-cleaning-singapore/' ),
	);
}

function wcool_mega_cols() {
	$s = wcool_services_all();
	// All 14 services, unique, grouped by family (indexes into wcool_services_all).
	return array(
		array( 'Servicing &amp; Maintenance', array( $s[0], $s[1], $s[13] ) ),
		array( 'Cleaning &amp; Repair', array( $s[2], $s[3], $s[4], $s[5], $s[6], $s[12] ) ),
		array( 'Installation &amp; Gas', array( $s[9], $s[10], $s[11], $s[7], $s[8] ) ),
	);
}

function wcool_brands() {
	return array(
		array( 'Daikin', '/daikin-aircon-servicing/' ),
		array( 'Mitsubishi Electric', '/mitsubishi-electric-aircon-servicing/' ),
		array( 'Mitsubishi Heavy Industries', '/mitsubishi-heavy-industries-aircon-servicing/' ),
		array( 'Panasonic', '/panasonic-aircon-servicing/' ),
		array( 'Toshiba', '/toshiba-aircon-servicing/' ),
		array( 'Midea', '/midea-aircon-servicing/' ),
		array( 'Fujitsu', '/fujitsu-aircon-servicing/' ),
	);
}

function wcool_residential() {
	return array(
		array( 'HDB Flats', '/hdb-aircon-servicing/' ),
		array( 'Condominiums', '/condo-aircon-servicing/' ),
		array( 'Landed Properties', '/landed-property-aircon-servicing/' ),
	);
}

function wcool_commercial() {
	return array(
		array( 'Commercial Overview', '/commercial-aircon-servicing-singapore/' ),
		array( 'Office Aircon', '/office-aircon-servicing/' ),
		array( 'Ducted Systems', '/ducted-aircon-services-singapore/' ),
		array( 'VRV / VRF Systems', '/vrv-vrf-aircon-services-singapore/' ),
		array( 'Ceiling Cassettes', '/cassette-aircon-servicing-singapore/' ),
		array( 'Maintenance Contracts', '/commercial-aircon-maintenance-contract/' ),
	);
}

function wcool_areas() {
	return array(
		array( 'Tampines', '/aircon-servicing-tampines/' ),
		array( 'Bedok', '/aircon-servicing-bedok/' ),
		array( 'Jurong', '/aircon-servicing-jurong/' ),
		array( 'Woodlands', '/aircon-servicing-woodlands/' ),
		array( 'Yishun', '/aircon-servicing-yishun/' ),
		array( 'Sengkang & Punggol', '/aircon-servicing-sengkang-punggol/' ),
		array( 'Hougang', '/aircon-servicing-hougang/' ),
		array( 'Ang Mo Kio', '/aircon-servicing-ang-mo-kio/' ),
		array( 'Clementi', '/aircon-servicing-clementi/' ),
		array( 'Toa Payoh & Novena', '/aircon-servicing-toa-payoh-novena/' ),
	);
}

function wcool_pricing() {
	return array(
		array( 'Servicing Prices & Packages', '/aircon-servicing-price/' ),
		array( 'Installation Cost Guide', '/aircon-installation-cost-singapore/' ),
	);
}

function wcool_resources() {
	return array(
		array( 'Blog & Guides', '/blog/' ),
		array( 'Price & Packages', '/aircon-servicing-price/' ),
		array( 'Installation Costs', '/aircon-installation-cost-singapore/' ),
		array( 'Promotions', '/promotions/' ),
		array( 'Customer Reviews', '/reviews/' ),
		array( 'Our Work', '/our-work/' ),
		array( 'Book a Service', '/booking/' ),
	);
}

function wcool_company() {
	return array(
		array( 'About Us', '/about-us/' ),
		array( 'Contact Us', '/contact-us/' ),
	);
}

function wcool_legal() {
	return array(
		array( 'Privacy Policy', '/privacy-policy/' ),
		array( 'Terms & Conditions', '/terms-conditions/' ),
		array( 'HTML Sitemap', '/sitemap/' ),
	);
}

/** Current request path relative to home, e.g. "/about-us/". */
function wcool_current_path() {
	$path = wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH );
	$home = wp_parse_url( home_url(), PHP_URL_PATH );
	if ( $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	$path = '/' . trim( (string) $path, '/' );
	return '/' === $path ? '/' : trailingslashit( $path );
}

function wcool_is_current( $target ) {
	return wcool_current_path() === $target;
}

function wcool_link( $target, $label, $class = '' ) {
	$cur  = wcool_is_current( $target ) ? ' aria-current="page"' : '';
	$cls  = $class ? ' class="' . esc_attr( $class ) . '"' : '';
	return '<a href="' . esc_url( home_url( $target ) ) . '"' . $cls . $cur . '>' . esc_html( $label ) . '</a>';
}

/** SVG icons shared with the static site. */
function wcool_icon( $name ) {
	$icons = array(
		'caret'     => '<svg class="caret" width="11" height="7" viewBox="0 0 12 8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 1.5 6 6.5 11 1.5"/></svg>',
		'whatsapp'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.65-2.04-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.58-.48-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.87 1.22 3.07.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.75-.72 2-1.4.25-.7.25-1.28.17-1.4-.07-.13-.27-.2-.57-.35zM12.04 21.5h-.01a9.4 9.4 0 0 1-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.42 9.42 0 0 1-1.44-5.01c0-5.2 4.24-9.43 9.45-9.43 2.52 0 4.9.98 6.68 2.76a9.36 9.36 0 0 1 2.76 6.68c0 5.2-4.24 9.43-9.44 9.43zM20.5 3.49A11.8 11.8 0 0 0 12.04 0C5.5 0 .18 5.31.18 11.84c0 2.09.55 4.13 1.59 5.93L.08 24l6.37-1.67a11.85 11.85 0 0 0 5.59 1.42h.01c6.54 0 11.86-5.31 11.86-11.84 0-3.17-1.24-6.15-3.41-8.42z"/></svg>',
		'phone'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
		'mail'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
		'clock'     => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
		'chat'      => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
		'building'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01M12 6h.01M12 10h.01M12 14h.01"/></svg>',
		'receipt'   => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 2v20l2-1.5L8 22l2-1.5L12 22l2-1.5L16 22l2-1.5L20 22V2l-2 1.5L16 2l-2 1.5L12 2l-2 1.5L8 2 6 3.5z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>',
		'pin'       => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>',
		'check'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/** Simple link list for dropdowns / footer. */
function wcool_link_list( $items, $class = '' ) {
	$html = '<ul' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
	foreach ( $items as $item ) {
		$html .= '<li>' . wcool_link( $item[1], $item[0] ) . '</li>';
	}
	return $html . '</ul>';
}

/**
 * Render the primary header nav.
 *
 * Preferred: native "Primary Navigation" menu (hierarchy drives the
 * mega-menu / dropdown structure). Fallback: hardcoded arrays above.
 */
function wcool_render_primary_nav() {
	$menu = wp_get_nav_menu_object( 'primary' );
	$locs = get_nav_menu_locations();
	$use  = ( $menu && ! empty( $locs['primary'] ) ) ? wp_get_nav_menu_items( $locs['primary'] ) : false;

	if ( ! $use ) {
		return wcool_primary_nav_fallback();
	}

	// Build tree.
	$by_id = array();
	foreach ( $use as $item ) {
		$by_id[ (int) $item->ID ] = $item;
	}
	$children = array();
	$top      = array();
	foreach ( $use as $item ) {
		$pid = (int) $item->menu_item_parent;
		if ( $pid && isset( $by_id[ $pid ] ) ) {
			$children[ $pid ][] = $item;
		} else {
			$top[] = $item;
		}
	}

	$html = '<ul class="main-nav" id="primary-nav">';
	foreach ( $top as $item ) {
		$kids    = isset( $children[ (int) $item->ID ] ) ? $children[ (int) $item->ID ] : array();
		$url     = (string) $item->url;
		$is_mega = $kids && false !== strpos( $url, '/services/' );
		$is_areas = $kids && false !== stripos( $item->title, 'areas' );

		if ( ! $kids ) {
			$html .= '<li>' . wcool_link( wp_make_link_relative( $url ), $item->title ) . '</li>';
			continue;
		}

		$html .= '<li class="has-dropdown">';
		$html .= '<button type="button" class="nav-parent" aria-expanded="false">'
			. esc_html( $item->title ) . ' ' . wcool_icon( 'caret' ) . '</button>';

		if ( $is_mega ) {
			$html .= wcool_render_mega( $kids, $url );
		} else {
			$dd_cls = 'dropdown' . ( $is_areas ? ' dropdown-wide' : '' );
			$html  .= '<div class="' . esc_attr( $dd_cls ) . '">';
			if ( $is_areas ) {
				$html .= '<span class="dropdown-label">Singapore-wide coverage — key areas</span><div class="areas-grid">';
				foreach ( $kids as $k ) {
					$html .= wcool_link( wp_make_link_relative( $k->url ), $k->title );
				}
				$html .= '</div>';
			} elseif ( stripos( $item->title, 'solutions' ) !== false ) {
				$html .= wcool_solutions_groups( $kids );
			} else {
				foreach ( $kids as $k ) {
					$html .= wcool_link( wp_make_link_relative( $k->url ), $k->title );
				}
			}
			$html .= '</div>';
		}
		$html .= '</li>';
	}
	return $html . '</ul>';
}

function wcool_solutions_groups( $kids ) {
	$groups = array(
		'Residential' => wcool_residential(),
		'Commercial'  => wcool_commercial(),
	);
	$urls = array();
	foreach ( $kids as $k ) {
		$urls[] = wp_make_link_relative( $k->url );
	}
	$html = '';
	foreach ( $groups as $label => $group ) {
		$has = array_filter(
			$group,
			function ( $g ) use ( $urls ) {
				return in_array( $g[1], $urls, true );
			}
		);
		if ( ! $has ) {
			continue;
		}
		$html .= '<span class="dropdown-label">' . esc_html( $label ) . '</span>';
		foreach ( $has as $g ) {
			$html .= wcool_link( $g[1], $g[0] );
		}
	}
	// any remaining children not in known groups
	foreach ( $kids as $k ) {
		$rel = wp_make_link_relative( $k->url );
		$known = array_merge(
			array_map( fn( $x ) => $x[1], wcool_residential() ),
			array_map( fn( $x ) => $x[1], wcool_commercial() )
		);
		if ( ! in_array( $rel, $known, true ) ) {
			$html .= wcool_link( $rel, $k->title );
		}
	}
	return $html;
}

function wcool_render_mega( $kids, $parent_url ) {
	$child_urls = array();
	foreach ( $kids as $k ) {
		$child_urls[] = wp_make_link_relative( $k->url );
	}

	$html = '<div class="mega">';
	foreach ( wcool_mega_cols() as $col ) {
		$html .= '<div class="mega-col"><span class="dropdown-label">' . $col[0] . '</span>';
		foreach ( $col[1] as $entry ) {
			if ( in_array( $entry[1], $child_urls, true ) ) {
				$html .= wcool_link( $entry[1], $entry[0] );
			}
		}
		$html .= '</div>';
	}
	// Brands rail.
	$html .= '<div class="mega-col"><div class="mega-brands"><span class="dropdown-label">Brands we service</span>';
	foreach ( wcool_brands() as $b ) {
		if ( in_array( $b[1], $child_urls, true ) ) {
			$html .= wcool_link( $b[1], $b[0] );
		}
	}
	$html .= '</div></div>';

	$all_rel = wp_make_link_relative( $parent_url );
	$html   .= '<div class="mega-foot">'
		. wcool_link( $all_rel, 'All services overview', 'btn btn-ghost btn-sm' )
		. '<span class="note">All major brands · All system types · Island-wide Singapore</span>'
		. '</div>';
	return $html . '</div>';
}

/** Hardcoded fallback when no menu is assigned (design stays intact). */
function wcool_primary_nav_fallback() {
	$html = '<ul class="main-nav" id="primary-nav">';

	// Services mega.
	$html .= '<li class="has-dropdown"><button type="button" class="nav-parent" aria-expanded="false">Services ' . wcool_icon( 'caret' ) . '</button><div class="mega">';
	foreach ( wcool_mega_cols() as $col ) {
		$html .= '<div class="mega-col"><span class="dropdown-label">' . $col[0] . '</span>';
		foreach ( $col[1] as $e ) {
			$html .= wcool_link( $e[1], $e[0] );
		}
		$html .= '</div>';
	}
	$html .= '<div class="mega-col"><div class="mega-brands"><span class="dropdown-label">Brands we service</span>';
	foreach ( wcool_brands() as $b ) {
		$html .= wcool_link( $b[1], $b[0] );
	}
	$html .= '</div></div><div class="mega-foot">'
		. wcool_link( '/services/', 'All services overview', 'btn btn-ghost btn-sm' )
		. '<span class="note">All major brands · All system types · Island-wide Singapore</span></div></div></li>';

	// Solutions.
	$html .= '<li class="has-dropdown"><button type="button" class="nav-parent" aria-expanded="false">Solutions ' . wcool_icon( 'caret' ) . '</button><div class="dropdown">';
	$html .= '<span class="dropdown-label">Residential</span>';
	foreach ( wcool_residential() as $e ) {
		$html .= wcool_link( $e[1], $e[0] );
	}
	$html .= '<span class="dropdown-label">Commercial</span>';
	foreach ( wcool_commercial() as $e ) {
		$html .= wcool_link( $e[1], $e[0] );
	}
	$html .= '</div></li>';

	// Pricing.
	$html .= '<li class="has-dropdown"><button type="button" class="nav-parent" aria-expanded="false">Pricing ' . wcool_icon( 'caret' ) . '</button><div class="dropdown">';
	foreach ( wcool_pricing() as $e ) {
		$html .= wcool_link( $e[1], $e[0] );
	}
	$html .= '</div></li>';

	$html .= '<li>' . wcool_link( '/blog/', 'Blog' ) . '</li>';

	// Areas.
	$html .= '<li class="has-dropdown"><button type="button" class="nav-parent" aria-expanded="false">Areas We Serve ' . wcool_icon( 'caret' ) . '</button><div class="dropdown dropdown-wide"><span class="dropdown-label">Singapore-wide coverage — key areas</span><div class="areas-grid">';
	foreach ( wcool_areas() as $e ) {
		$html .= wcool_link( $e[1], $e[0] );
	}
	$html .= '</div></div></li>';

	$html .= '<li>' . wcool_link( '/about-us/', 'About' ) . '</li>';
	$html .= '<li>' . wcool_link( '/contact-us/', 'Contact' ) . '</li>';

	return $html . '</ul>';
}
