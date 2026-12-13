<?php
/**
 * Idempotent site setup: imports pages from inc/data/pages.json, assigns
 * page templates and meta, configures Reading settings and builds the
 * native Primary Navigation menu.
 *
 * Run from wp-cli:   wp wcool-setup
 * or from the admin: Appearance → W COOL Setup → "Run setup"
 *
 * Running it twice never creates duplicate pages or menu items.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Load the generated page data (single source: master CSV export). */
function wcool_pages_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$path = WCOOL_DIR . '/inc/data/pages.json';
	if ( ! file_exists( $path ) ) {
		$data = array();
		return $data;
	}
	$json = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$data = is_array( $json ) ? $json : array();
	return $data;
}

/** Find one page record by its CSV Page_ID (e.g. "SUP-04"). */
function wcool_page_data( $page_id ) {
	foreach ( wcool_pages_data() as $row ) {
		if ( isset( $row['id'] ) && $row['id'] === $page_id ) {
			return $row;
		}
	}
	return null;
}

/** Root-relative asset URLs → theme asset URLs for imported content. */
function wcool_rewrite_assets( $content ) {
	return str_replace( '/assets/images/', WCOOL_URI . '/assets/images/', $content );
}

/**
 * Run the full setup. Returns a stats array for the admin UI / WP-CLI.
 */
function wcool_run_setup( $force = false ) {
	$stats = array(
		'pages_created' => 0,
		'pages_skipped' => 0,
		'pages_updated' => 0,
		'menu_items'    => 0,
		'approval'      => array(),
		'errors'        => array(),
	);

	$data = wcool_pages_data();
	if ( ! $data ) {
		$stats['errors'][] = 'inc/data/pages.json missing or empty.';
		return $stats;
	}

	$home_id = 0;
	$blog_id = 0;

	foreach ( $data as $row ) {
		if ( empty( $row['create_page'] ) ) {
			continue; // 404 is served by 404.php.
		}
		$slug   = sanitize_title( $row['slug'] );
		$status = ( 'pending' === $row['status'] ) ? 'publish' : $row['status'];
		// NOTE: Proposed pages are imported as "publish" so navigation works,
		// but flagged with _wcool_pending_approval + Rank Math noindex until
		// the client approves them (see README → Pending confirmations).
		$needs_approval = ( 'Proposed' === $row['page_status'] );
		if ( $needs_approval ) {
			$stats['approval'][] = $row['title'];
		}

		$existing = get_page_by_path( $slug );
		$content  = wcool_rewrite_assets( $row['content'] );

		if ( $existing ) {
			$pid = (int) $existing->ID;
			$stats['pages_skipped']++;
			if ( $force ) {
				wp_update_post( array(
					'ID'           => $pid,
					'post_title'   => $row['title'],
					'post_content' => $content,
					'post_status'  => $status,
				) );
				$stats['pages_updated']++;
			}
		} else {
			$pid = wp_insert_post( array(
				'post_type'    => 'page',
				'post_name'    => $slug,
				'post_title'   => $row['title'],
				'post_content' => $content,
				'post_status'  => $status,
			) );
			if ( ! $pid || is_wp_error( $pid ) ) {
				$stats['errors'][] = 'Could not create page: ' . $row['slug'];
				continue;
			}
			$pid = (int) $pid;
			$stats['pages_created']++;
		}

		// Template.
		if ( 'page' !== $row['template'] && $row['template'] ) {
			$tpl = $row['template'] . '.php';
			if ( file_exists( WCOOL_DIR . '/' . $tpl ) ) {
				update_post_meta( $pid, '_wp_page_template', $tpl );
			}
		}

		// Design/content meta (from CSV columns).
		update_post_meta( $pid, '_wcool_lead', (string) $row['lead'] );
		update_post_meta( $pid, '_wcool_eyebrow', (string) $row['eyebrow'] );
		update_post_meta( $pid, '_wcool_image', (string) $row['hero_image'] );
		update_post_meta( $pid, '_wcool_image_alt', (string) $row['hero_image_alt'] );
		update_post_meta( $pid, '_wcool_cta_p_label', (string) $row['cta_primary']['label'] );
		update_post_meta( $pid, '_wcool_cta_p_href', (string) $row['cta_primary']['href'] );
		if ( ! empty( $row['cta_secondary'] ) ) {
			update_post_meta( $pid, '_wcool_cta_s_label', (string) $row['cta_secondary']['label'] );
			update_post_meta( $pid, '_wcool_cta_s_href', (string) $row['cta_secondary']['href'] );
		}
		// SEO reference data (output stays with Rank Math; theme never prints it).
		update_post_meta( $pid, '_wcool_seo_title_ref', (string) $row['seo']['title'] );
		update_post_meta( $pid, '_wcool_seo_desc_ref', (string) $row['seo']['description'] );
		update_post_meta( $pid, '_wcool_focus_kw_ref', (string) $row['seo']['focus_keyword'] );

		if ( $needs_approval ) {
			update_post_meta( $pid, '_wcool_pending_approval', '1' );
			// Rank Math robots meta: noindex until client approval.
			update_post_meta( $pid, '_rank_math_robots', array( 'noindex', 'nofollow' ) );
		} else {
			delete_post_meta( $pid, '_wcool_pending_approval' );
		}

		if ( '/' === $row['url'] ) {
			$home_id = $pid;
		}
		if ( '/blog/' === $row['url'] ) {
			$blog_id = $pid;
		}
	}

	// Reading settings: static front page + posts page (/blog/).
	if ( $home_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}
	if ( $blog_id ) {
		update_option( 'page_for_posts', $blog_id );
	}

	// Native primary menu (idempotent).
	$stats['menu_items'] = wcool_setup_menu();

	flush_rewrite_rules();
	return $stats;
}

/** Build the Primary Navigation menu structure (matches the static header). */
function wcool_setup_menu() {
	$menu_name = 'Primary';
	$menu      = wp_get_nav_menu_object( $menu_name );
	$menu_id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( $menu_name );
	if ( is_wp_error( $menu_id ) ) {
		return 0;
	}

	$existing = wp_get_nav_menu_items( $menu_id );
	$have     = array();
	if ( $existing ) {
		foreach ( $existing as $it ) {
			$path = wp_parse_url( (string) $it->url, PHP_URL_PATH );
			$key  = $it->title . '|' . ( $path ? trailingslashit( $path ) : '#' );
			$have[ $key ] = (int) $it->ID;
		}
	}

	$rel = function ( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		return $path ? trailingslashit( $path ) : '#';
	};

	$structure = array(
		array(
			'title'    => 'Services',
			'url'      => home_url( '/services/' ),
			'children' => array_merge(
				array_map(
					function ( $s ) {
						return array( $s[0], home_url( $s[1] ) );
					},
					wcool_services_all()
				),
				array_map(
					function ( $b ) {
						return array( $b[0], home_url( $b[1] ) );
					},
					wcool_brands()
				)
			),
		),
		array(
			'title'    => 'Solutions',
			'url'      => '#',
			'children' => array_merge(
				array_map(
					function ( $s ) {
						return array( $s[0], home_url( $s[1] ) );
					},
					wcool_residential()
				),
				array_map(
					function ( $s ) {
						return array( $s[0], home_url( $s[1] ) );
					},
					wcool_commercial()
				)
			),
		),
		array(
			'title'    => 'Pricing',
			'url'      => '#',
			'children' => array_map(
				function ( $s ) {
					return array( $s[0], home_url( $s[1] ) );
				},
				wcool_pricing()
			),
		),
		array( 'title' => 'Blog', 'url' => home_url( '/blog/' ), 'children' => array() ),
		array(
			'title'    => 'Areas We Serve',
			'url'      => '#',
			'children' => array_map(
				function ( $s ) {
					return array( $s[0], home_url( $s[1] ) );
				},
				wcool_areas()
			),
		),
		array( 'title' => 'About', 'url' => home_url( '/about-us/' ), 'children' => array() ),
		array( 'title' => 'Contact', 'url' => home_url( '/contact-us/' ), 'children' => array() ),
	);

	$order = 10;
	foreach ( $structure as $top ) {
		$key = $top['title'] . '|' . $rel( $top['url'] );
		if ( isset( $have[ $key ] ) ) {
			$parent_id = $have[ $key ];
		} else {
			$parent_id = wp_update_nav_menu_item( $menu_id, 0, array(
				'menu-item-title'     => $top['title'],
				'menu-item-url'       => $top['url'],
				'menu-item-status'    => 'publish',
				'menu-item-order'     => $order,
			) );
			if ( is_wp_error( $parent_id ) ) {
				continue;
			}
		}
		$order += 10;

		$c_order = 10;
		foreach ( $top['children'] as $child ) {
			$ckey = $child[0] . '|' . $rel( $child[1] );
			if ( isset( $have[ $ckey ] ) ) {
				continue;
			}
			wp_update_nav_menu_item( $menu_id, 0, array(
				'menu-item-title'     => $child[0],
				'menu-item-url'       => $child[1],
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent_id,
				'menu-item-order'     => $c_order,
			) );
			$c_order += 10;
		}
	}

	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	$items = wp_get_nav_menu_items( $menu_id );
	return $items ? count( $items ) : 0;
}

/* ---------------------------------------------------------------------------
 * Admin UI: Appearance → W COOL Setup
 * ------------------------------------------------------------------------- */

function wcool_setup_admin_menu() {
	add_theme_page(
		'W COOL Setup',
		'W COOL Setup',
		'manage_options',
		'wcool-setup',
		'wcool_setup_admin_render'
	);
}
add_action( 'admin_menu', 'wcool_setup_admin_menu' );

function wcool_setup_admin_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pending = array();
	foreach ( wcool_pages_data() as $row ) {
		if ( isset( $row['page_status'] ) && 'Proposed' === $row['page_status'] ) {
			$pending[] = $row['title'];
		}
	}
	?>
  <div class="wrap">
    <h1>W COOL Aircon — Site Setup</h1>
    <p>Imports all 56 pages from <code>inc/data/pages.json</code> (generated from the master CSV),
      assigns page templates, meta, Reading settings and the native <strong>Primary Navigation</strong> menu.
      The script is <strong>idempotent</strong> — running it again never duplicates pages or menu items.</p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
      <?php wp_nonce_field( 'wcool_run_setup', 'wcool_setup_nonce' ); ?>
      <input type="hidden" name="action" value="wcool_run_setup">
      <p>
        <button class="button button-primary button-hero" type="submit">Run setup</button>
        <label style="margin-left:12px">
          <input type="checkbox" name="force" value="1">
          Force-update existing page content (otherwise existing pages are left untouched)
        </label>
      </p>
    </form>
    <?php if ( $pending ) : ?>
      <div class="notice notice-warning"><p>
        <strong><?php echo esc_html( count( $pending ) ); ?> pages are marked "Proposed" in the CSV</strong>
        and are imported published but <em>noindexed</em> (Rank Math robots meta) until the client approves them:
        <?php echo esc_html( implode( ', ', $pending ) ); ?>.
      </p></div>
    <?php endif; ?>
    <hr>
    <h2>After setup</h2>
    <ol>
      <li>Install &amp; activate <strong>Rank Math Pro</strong> and paste each page's SEO title / meta description /
        focus keyword from the mapping table in <code>README.md</code> (stored on each page as reference meta
        <code>_wcool_seo_title_ref</code> etc.).</li>
      <li>Import the 22 blog articles with the separate workbook plugin, then set their categories.</li>
      <li>Review "Proposed" pages and remove their noindex after approval.</li>
      <li>Test the enquiry form (Appearance → W COOL Setup is unrelated to forms; submissions are stored under
        <strong>Enquiries</strong> in the admin and emailed to the site admin).</li>
    </ol>
  </div>
	<?php
}

function wcool_setup_admin_handler() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'wcool-aircon' ) );
	}
	check_admin_referer( 'wcool_run_setup', 'wcool_setup_nonce' );
	$force  = ! empty( $_POST['force'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$stats  = wcool_run_setup( (bool) $force );
	$qs     = array(
		'page'         => 'wcool-setup',
		'wcool_result' => rawurlencode( wp_json_encode( $stats ) ),
	);
	wp_safe_redirect( add_query_arg( $qs, admin_url( 'themes.php' ) ) );
	exit;
}
add_action( 'admin_post_wcool_run_setup', 'wcool_setup_admin_handler' );

/** Result notice after a run. */
function wcool_setup_admin_notice() {
	if ( empty( $_GET['wcool_result'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$stats = json_decode( rawurldecode( wp_unslash( $_GET['wcool_result'] ) ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! is_array( $stats ) ) {
		return;
	}
	printf(
		'<div class="notice notice-success is-dismissible"><p><strong>W COOL setup complete:</strong> %d pages created, %d skipped (already exist), %d force-updated, %d menu items.</p></div>',
		(int) $stats['pages_created'],
		(int) $stats['pages_skipped'],
		(int) $stats['pages_updated'],
		(int) $stats['menu_items']
	);
	if ( ! empty( $stats['errors'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( implode( ' ', $stats['errors'] ) ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'wcool_setup_admin_notice' );

/* ---------------------------------------------------------------------------
 * WP-CLI: wp wcool-setup [--force]
 * ------------------------------------------------------------------------- */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'wcool-setup', function ( $args, $assoc_args ) {
		$force  = ! empty( $assoc_args['force'] );
		$stats  = wcool_run_setup( $force );
		WP_CLI::success( sprintf(
			'Created: %d · Skipped: %d · Updated: %d · Menu items: %d',
			$stats['pages_created'],
			$stats['pages_skipped'],
			$stats['pages_updated'],
			$stats['menu_items']
		) );
		if ( ! empty( $stats['approval'] ) ) {
			WP_CLI::log( 'Pending approval (noindexed): ' . implode( ', ', $stats['approval'] ) );
		}
		if ( ! empty( $stats['errors'] ) ) {
			WP_CLI::warning( implode( ' ', $stats['errors'] ) );
		}
	} );
}
