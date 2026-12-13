<?php
/**
 * Front page — dark hero, trust strip, homepage content, CTA band.
 * Mirrors docs/index.html section-for-section.
 *
 * @package Wcool_Aircon
 */

get_header();

$front_id = (int) get_option( 'page_on_front' );
$front    = $front_id ? get_post( $front_id ) : null;
?>
<main id="main">
<?php if ( $front ) : ?>
  <?php wcool_home_hero( $front ); ?>
  <?php wcool_trust_strip(); ?>
  <section class="section">
    <div class="container">
      <article class="prose">
        <?php echo apply_filters( 'the_content', $front->post_content ); // phpcs:ignore ?>
      </article>
    </div>
  </section>
  <?php wcool_cta_band( $front ); ?>
<?php else : ?>
  <section class="hero hero-dark">
    <div class="container hero-inner">
      <div>
        <span class="pill"><span class="dot"></span>Air Conditioning Services · Singapore</span>
        <h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
        <p class="hero-lead">Professional Aircon Installation, Servicing, Repair &amp; Maintenance Solutions in Singapore.</p>
        <div class="hero-cta">
          <a class="btn btn-cyan btn-lg" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>">Book a service</a>
          <a class="btn btn-outline-light btn-lg" href="https://wa.me/6586278810" target="_blank" rel="noopener">WhatsApp us</a>
        </div>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
          <p class="hero-lead" style="margin-top:24px"><?php esc_html_e( 'Setup required: run Appearance → W COOL Setup to import all pages, menus and content.', 'wcool-aircon' ); ?></p>
        <?php endif; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
</main>
<?php
get_footer();
