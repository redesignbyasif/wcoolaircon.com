<?php
/**
 * Reusable renderers shared by all page templates.
 *
 * These mirror the static-site markup exactly so both versions stay
 * visually identical. Meta values (_wcool_*) are written by inc/setup.php
 * from the master CSV export (inc/data/pages.json).
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wcool_meta( $post_id, $key, $default = '' ) {
	$v = get_post_meta( $post_id, $key, true );
	return '' !== $v ? $v : $default;
}

/** Visible breadcrumb (Rank Math emits its own BreadcrumbList schema). */
function wcool_breadcrumb( $post = null ) {
	$post = $post ? $post : get_post();
	$path = wcool_current_path();
	if ( '/' === $path ) {
		return;
	}
	$parts = array( array( 'Home', '/' ) );

	// Services parent for service & brand pages.
	$pt = get_post_type( $post );
	$slug = $post ? $post->post_name : '';
	$service_slugs = array();
	foreach ( wcool_services_all() as $s ) {
		$service_slugs[] = trim( $s[1], '/' );
	}
	$brand_slugs = array();
	foreach ( wcool_brands() as $b ) {
		$brand_slugs[] = trim( $b[1], '/' );
	}
	if ( in_array( $slug, $service_slugs, true ) || in_array( $slug, $brand_slugs, true ) ) {
		$parts[] = array( 'Services', '/services/' );
	}

	$segs = array_values( array_filter( explode( '/', trim( $path, '/' ) ) ) );
	$acc  = '';
	foreach ( $segs as $i => $seg ) {
		$acc .= '/' . $seg . '/';
		if ( $i === count( $segs ) - 1 ) {
			$parts[] = array( $post ? get_the_title( $post ) : $seg, $acc );
		} else {
			$parts[] = array( ucwords( str_replace( array( '-', '/' ), ' ', $seg ) ), $acc );
		}
	}

	$html = '<nav aria-label="Breadcrumb"><ol class="breadcrumb">';
	$n    = count( $parts );
	foreach ( $parts as $i => $c ) {
		$last = ( $i === $n - 1 );
		if ( $last ) {
			$html .= '<li><span aria-current="page">' . esc_html( $c[0] ) . '</span></li>';
		} else {
			$html .= '<li><a href="' . esc_url( home_url( $c[1] ) ) . '">' . esc_html( $c[0] ) . '</a></li>';
		}
		if ( ! $last ) {
			$html .= '<li aria-hidden="true"><span class="sep">/</span></li>';
		}
	}
	return $html . '</ol></nav>';
}

/**
 * Page hero.
 *
 * $args:
 *  - variant: 'dark-split' | 'light-split' | 'center' | 'status'
 *  - post: WP_Post
 *  - eyebrow, lead: strings
 *  - image, image_alt: theme asset filenames
 *  - cta_p, cta_s: array(label, href) or null
 */
function wcool_hero( $args = array() ) {
	$defaults = array(
		'variant'    => 'center',
		'post'       => null,
		'eyebrow'    => '',
		'lead'       => '',
		'image'      => '',
		'image_alt'  => '',
		'cta_p'      => null,
		'cta_s'      => null,
		'status_icon'=> '',
		'status_code'=> '',
	);
	$a   = wp_parse_args( $args, $defaults );
	$post = $a['post'] ? $a['post'] : get_post();
	$h1  = $post ? get_the_title( $post ) : '';
	$lead = $a['lead'] ? $a['lead'] : wcool_meta( $post ? $post->ID : 0, '_wcool_lead' );
	$crumb = wcool_breadcrumb( $post );

	$btns = '';
	if ( $a['cta_p'] ) {
		$btns .= wcool_hero_btn( $a['cta_p'], true, 'dark' === $a['variant'] );
	}
	if ( $a['cta_s'] ) {
		$btns .= wcool_hero_btn( $a['cta_s'], false, 'dark' === $a['variant'] );
	}

	$pill = $a['eyebrow'] ? '<span class="pill"><span class="dot"></span>' . esc_html( $a['eyebrow'] ) . '</span>' : '';

	if ( 'status' === $a['variant'] ) {
		$icon = $a['status_icon'] ? '<div class="thankyou-icon" aria-hidden="true">' . $a['status_icon'] . '</div>' : '';
		$code = $a['status_code'] ? '<div class="code" aria-hidden="true">' . esc_html( $a['status_code'] ) . '</div>' : '';
		echo '<section class="status-hero"><div class="container-narrow">'
			. $code . $icon . $crumb
			. '<h1>' . esc_html( $h1 ) . '</h1></div></section>';
		return;
	}

	$figure = '';
	if ( $a['image'] ) {
		$alt = $a['image_alt'] ? $a['image_alt'] : $h1;
		$figure = wcool_picture( $a['image'], $alt );
	}

	if ( 'dark-split' === $a['variant'] ) {
		echo '<section class="hero hero-dark"><div class="container hero-inner"><div>'
			. $crumb
			. '<span class="pill"><span class="dot"></span>Air Conditioning Services · Singapore</span>'
			. '<h1>' . esc_html( $h1 ) . '</h1>'
			. '<p class="hero-lead">' . esc_html( $lead ) . '</p>'
			. '<div class="hero-cta">' . $btns . '</div>'
			. '</div><div class="hero-figure">' . $figure . '</div></div></section>';
		return;
	}

	if ( 'light-split' === $a['variant'] && $a['image'] ) {
		echo '<section class="hero hero-light split"><div class="container hero-inner"><div>'
			. $crumb . $pill
			. '<h1>' . esc_html( $h1 ) . '</h1>'
			. '<p class="hero-lead">' . esc_html( $lead ) . '</p>'
			. '<div class="hero-cta">' . $btns . '</div>'
			. '</div><div class="hero-figure">' . $figure . '</div></div></section>';
		return;
	}

	echo '<section class="hero hero-light hero-center"><div class="container hero-inner"><div>'
		. $crumb . $pill
		. '<h1>' . esc_html( $h1 ) . '</h1>'
		. '<p class="hero-lead">' . esc_html( $lead ) . '</p>'
		. '<div class="hero-cta">' . $btns . '</div>'
		. '</div></div></section>';
}

function wcool_hero_btn( $cta, $primary, $dark ) {
	$label = $cta['label'];
	$href  = $cta['href'];
	$cls   = $primary ? 'btn btn-cyan btn-lg' : ( $dark ? 'btn btn-outline-light btn-lg' : 'btn btn-ghost btn-lg');
	$icon  = ( false !== strpos( strtolower( $label ), 'whatsapp' ) ) ? wcool_icon( 'whatsapp' ) : '';
	$ext   = ( 0 === strpos( $href, 'http' ) ) ? ' target="_blank" rel="noopener"' : '';
	$url   = ( 0 === strpos( $href, 'http' ) ) ? $href : home_url( $href );
	return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '"' . $ext . '>' . $icon . esc_html( $label ) . '</a>';
}

/** <picture> helper (webp + png/jpg fallback), same as the static site. */
function wcool_picture( $file, $alt, $lazy = true, $caption = '' ) {
	$base  = preg_replace( '/\.(jpg|jpeg|png|webp)$/', '', $file );
	$src   = WCOOL_URI . '/assets/images/' . $file;
	$webp  = WCOOL_URI . '/assets/images/' . $base . '.webp';
	$loading = $lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high" decoding="async"';
	$img   = '<picture><source type="image/webp" srcset="' . esc_url( $webp ) . '" sizes="(max-width:960px) 100vw, 560px">'
		. '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" width="1376" height="768"' . $loading . '></picture>';
	if ( $caption ) {
		return '<figure>' . $img . '<figcaption>' . esc_html( $caption ) . '</figcaption></figure>';
	}
	return '<figure>' . $img . '</figure>';
}

/** Home trust strip (owner-verified facts only). */
function wcool_trust_strip() {
	$items = array(
		array( 'building', 'ACRA-registered company', 'Singapore entity · UEN 202655024M' ),
		array( 'receipt', 'GST-inclusive pricing', 'The price you see includes 9% GST' ),
		array( 'clock', '24/7 operations', 'Open 7 days a week, island-wide' ),
		array( 'chat', 'Reply within 1 hour', 'Enquiries answered fast, every day' ),
	);
	$html = '<section class="trust-strip" aria-label="Why customers trust us"><div class="container"><div class="trust-grid">';
	foreach ( $items as $i ) {
		$html .= '<div class="trust-item"><span class="t-icon">' . wcool_icon( $i[0] ) . '</span>'
			. '<div><div class="t-title">' . esc_html( $i[1] ) . '</div>'
			. '<div class="t-sub">' . esc_html( $i[2] ) . '</div></div></div>';
	}
	echo $html . '</div></div></section>';
}

/** Conversion CTA band — CTAs come from page meta (CSV Primary/Secondary CTA). */
function wcool_cta_band( $post = null ) {
	$post = $post ? $post : get_post();
	if ( ! $post ) {
		return;
	}
	$p = array(
		'label' => wcool_meta( $post->ID, '_wcool_cta_p_label', 'Book a service' ),
		'href'  => wcool_meta( $post->ID, '_wcool_cta_p_href', '/booking/' ),
	);
	$s_label = wcool_meta( $post->ID, '_wcool_cta_s_label' );
	$s_href  = wcool_meta( $post->ID, '_wcool_cta_s_href' );
	$s       = $s_label ? array( 'label' => $s_label, 'href' => $s_href ) : null;

	echo '<div class="cta-band-wrap"><div class="container"><section class="cta-band" aria-labelledby="cta-heading">'
		. '<h2 id="cta-heading">Book with W COOL AIRCON — replies within 1 hour, 7 days a week</h2>'
		. '<p>Tell us the symptom and your address. We confirm scope and a written, GST-inclusive price before any work starts.</p>'
		. '<div class="hero-cta">' . wcool_hero_btn( $p, true, true ) . ( $s ? wcool_hero_btn( $s, false, true ) : '' ) . '</div>'
		. '<div class="cta-note">'
		. '<span>' . wcool_icon( 'check' ) . ' No obligation quote</span>'
		. '<span>' . wcool_icon( 'check' ) . ' Written scope before work</span>'
		. '<span>' . wcool_icon( 'check' ) . ' All brands · All system types</span>'
		. '</div></section></div></div>';
}

/** "Other areas we serve" chips (location pages). */
function wcool_areas_band() {
	$html = '<section class="areas-band" aria-label="Other areas we serve"><div class="container">'
		. '<h2>Other areas we serve</h2><div class="chip-row">';
	foreach ( wcool_areas() as $a ) {
		$html .= wcool_link( $a[1], $a[0], 'chip' );
	}
	echo $html . '</div></div></section>';
}

/** Strict 4-field lead form (Name, Phone, Service Type, Description). */
function wcool_lead_form( $event = 'quote_request', $heading = 'Send an enquiry', $sub = '' ) {
	if ( ! $sub ) {
		$sub = 'Four fields. We reply within 1 hour with next steps or a written price.';
	}
	$options = array(
		'General aircon servicing',
		'Maintenance plan / contract',
		'Chemical wash',
		'Chemical overhaul',
		'Aircon repair / fault fixing',
		'Troubleshooting / diagnosis',
		'Gas top-up or leak check',
		'Water leakage repair',
		'New installation',
		'Replacement / upgrade',
		'Piping works',
		'Parts replacement',
		'Condenser cleaning',
		'Commercial / office aircon',
		'Not sure — please advise',
	);
	$opts = '<option value="">Select the service you need…</option>';
	foreach ( $options as $o ) {
		$opts .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
	}
	?>
	<section class="section section-alt" id="enquiry">
	  <div class="container">
	    <div class="split-2">
	      <div>
	        <span class="section-eyebrow">Get started</span>
	        <h2><?php echo esc_html( $heading ); ?></h2>
	        <p><?php echo esc_html( $sub ); ?> Prefer chat? Use the WhatsApp button — it opens the same team.</p>
	        <div class="form-side">
	          <div class="contact-card"><span class="c-icon"><?php echo wcool_icon( 'whatsapp' ); ?></span><div><h3>WhatsApp</h3><p>Fastest channel — send unit photos for pre-diagnosis.<br><a href="https://wa.me/6586278810" target="_blank" rel="noopener">+65 8627 8810</a></p></div></div>
	          <div class="contact-card"><span class="c-icon"><?php echo wcool_icon( 'phone' ); ?></span><div><h3>Call us</h3><p>Open 24 hours, 7 days a week.<br><a href="tel:+6586278810">+65 8627 8810</a></p></div></div>
	          <div class="contact-card"><span class="c-icon"><?php echo wcool_icon( 'mail' ); ?></span><div><h3>Email</h3><p><a href="mailto:sales@wcoolaircon.com">sales@wcoolaircon.com</a></p></div></div>
	          <div class="contact-card"><span class="c-icon"><?php echo wcool_icon( 'pin' ); ?></span><div><h3>Registered office</h3><p>50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874</p></div></div>
	        </div>
	      </div>
	      <form class="form-card" data-lead-form data-endpoint="" data-event="<?php echo esc_attr( $event ); ?>" data-success-url="/thank-you/" novalidate aria-label="<?php echo esc_attr( $heading ); ?> form">
	        <div class="form-grid">
	          <div class="form-field">
	            <label for="f-name">Name <span class="req" aria-hidden="true">*</span></label>
	            <input id="f-name" name="name" type="text" autocomplete="name" required placeholder="Your full name" maxlength="120">
	            <span class="field-error" aria-live="polite"></span>
	          </div>
	          <div class="form-field">
	            <label for="f-phone">Phone Number <span class="req" aria-hidden="true">*</span></label>
	            <input id="f-phone" name="phone" type="tel" autocomplete="tel" required placeholder="e.g. 8123 4567" maxlength="20" inputmode="tel">
	            <span class="field-error" aria-live="polite"></span>
	          </div>
	          <div class="form-field full">
	            <label for="f-service">Service Type <span class="req" aria-hidden="true">*</span></label>
	            <select id="f-service" name="service_type" required>
	              <?php echo $opts; // phpcs:ignore -- escaped above ?>
	            </select>
	            <span class="field-error" aria-live="polite"></span>
	          </div>
	          <div class="form-field full">
	            <label for="f-desc">Description</label>
	            <textarea id="f-desc" name="description" placeholder="Tell us the symptom, number of units, property type and preferred timing. Photos help — send them on WhatsApp." maxlength="2000"></textarea>
	            <span class="field-error" aria-live="polite"></span>
	          </div>
	          <div class="form-notice" role="status"></div>
	          <div class="form-actions">
	            <button class="btn btn-primary btn-lg" type="submit">Send enquiry</button>
	            <span class="form-hint">No spam. Your details are only used to answer this enquiry.</span>
	          </div>
	        </div>
	      </form>
	    </div>
	  </div>
	</section>
	<?php
}

/** Home trust hero (dark) with positioning line + dual CTA. */
function wcool_home_hero( $post ) {
	$tagline = 'Professional Aircon Installation, Servicing, Repair & Maintenance Solutions in Singapore.';
	$p       = array(
		'label' => wcool_meta( $post->ID, '_wcool_cta_p_label', 'WhatsApp us for a quote' ),
		'href'  => wcool_meta( $post->ID, '_wcool_cta_p_href', 'https://wa.me/6586278810' ),
	);
	$s       = array(
		'label' => wcool_meta( $post->ID, '_wcool_cta_s_label', 'View our pricing' ),
		'href'  => wcool_meta( $post->ID, '_wcool_cta_s_href', '/aircon-servicing-price/' ),
	);
	$image   = wcool_meta( $post->ID, '_wcool_image', 'hero-technician.jpg' );
	$alt     = wcool_meta( $post->ID, '_wcool_image_alt',
		'W COOL AIRCON technician servicing a wall-mounted aircon unit in a Singapore home (illustrative)' );

	echo '<section class="hero hero-dark"><div class="container hero-inner"><div>'
		. wcool_breadcrumb( $post )
		. '<span class="pill"><span class="dot"></span>Air Conditioning Services · Singapore</span>'
		. '<h1>' . esc_html( get_the_title( $post ) ) . '</h1>'
		. '<p class="hero-lead">' . esc_html( $tagline ) . '</p>'
		. '<div class="hero-cta">' . wcool_hero_btn( $p, true, true ) . wcool_hero_btn( $s, false, true ) . '</div>'
		. '</div><div class="hero-figure">' . wcool_picture( $image, $alt, false ) . '</div></div></section>';
}
