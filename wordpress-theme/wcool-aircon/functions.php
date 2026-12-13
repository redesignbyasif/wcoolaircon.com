<?php
/**
 * W COOL Aircon theme bootstrap.
 *
 * Design fidelity notes:
 * - Visual system: assets/css/main.css (byte-identical to the static site)
 * - SEO output: intentionally NONE from the theme — Rank Math Pro owns
 *   titles, metas, canonicals, Open Graph and schema. The theme never
 *   hardcodes SEO metadata, so there are no duplicate meta tags.
 * - Forms: 4-field lead form posted to a nonce-protected REST endpoint
 *   (inc/forms.php). No fake success states.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCOOL_VERSION', '1.0.0' );
define( 'WCOOL_DIR', get_template_directory() );
define( 'WCOOL_URI', get_template_directory_uri() );

require WCOOL_DIR . '/inc/nav-data.php';
require WCOOL_DIR . '/inc/template-tags.php';
require WCOOL_DIR . '/inc/forms.php';
require WCOOL_DIR . '/inc/setup.php';

/**
 * Theme supports, menus.
 */
function wcool_setup() {
	load_theme_textdomain( 'wcool-aircon', WCOOL_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array(
		'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script',
	) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	register_nav_menus( array(
		'primary' => __( 'Primary Navigation', 'wcool-aircon' ),
	) );
}
add_action( 'after_setup_theme', 'wcool_setup' );

/**
 * Styles & scripts — same assets as the static site.
 */
function wcool_assets() {
	$ver = WCOOL_VERSION;

	wp_enqueue_style( 'wcool-main', WCOOL_URI . '/assets/css/main.css', array(), $ver );
	wp_enqueue_style( 'wcool-theme', WCOOL_URI . '/assets/css/theme.css', array( 'wcool-main' ), $ver );
	wp_enqueue_style( 'wcool-style', get_stylesheet_uri(), array( 'wcool-theme' ), $ver );

	wp_enqueue_script( 'wcool-main', WCOOL_URI . '/assets/js/main.js', array(), $ver, true );

	// Endpoint + REST nonce for the lead form (config consumed by main.js).
	wp_add_inline_script( 'wcool-main', 'window.WCOOL_CONFIG = ' . wp_json_encode( array(
		'formEndpoint' => esc_url_raw( rest_url( 'wcool/v1/enquiry' ) ),
		'nonce'        => wp_create_nonce( 'wp_rest' ),
	) ) . ';' );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'wcool_assets' );

/**
 * Preload the two critical fonts (performance parity with the static site).
 */
function wcool_preload_fonts() {
	printf( '<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n", esc_url( WCOOL_URI . '/assets/fonts/manrope-700.woff2' ) );
	printf( '<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n", esc_url( WCOOL_URI . '/assets/fonts/inter-400.woff2' ) );
}
add_action( 'wp_head', 'wcool_preload_fonts', 1 );

/**
 * Favicon from the original brand logo.
 */
function wcool_favicon() {
	printf( '<link rel="icon" type="image/png" href="%s">' . "\n", esc_url( WCOOL_URI . '/assets/images/favicon.png' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( WCOOL_URI . '/assets/images/apple-touch-icon.png' ) );
}
add_action( 'wp_head', 'wcool_favicon', 2 );

/**
 * Rank Math compatibility: the theme outputs no SEO meta of its own.
 * Keep Rank Math's hooks untouched; this filter only exposes page data the
 * plugin can reuse if desired (focus keyword reference from setup import).
 */
function wcool_rank_math_support( $support ) {
	$support[] = 'rank-math';
	return $support;
}
add_filter( 'wcool_theme_supports', 'wcool_rank_math_support' );

/**
 * Clean up default body classes we don't style.
 */
function wcool_body_classes( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'wcool-front';
	}
	return $classes;
}
add_filter( 'body_class', 'wcool_body_classes' );
