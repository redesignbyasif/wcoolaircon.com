<?php
/**
 * 404 error page — content driven by the SUP-04 record (inc/data/pages.json).
 *
 * @package Wcool_Aircon
 */

get_header();

$data = wcool_page_data( 'SUP-04' );
$lead = $data ? $data['lead'] : 'The page you are looking for has moved or never existed.';
$title = $data ? $data['title'] : "We Can't Find That Page";
?>
<main id="main">
  <section class="status-hero">
    <div class="container-narrow">
      <div class="code" aria-hidden="true">404</div>
      <nav aria-label="Breadcrumb"><ol class="breadcrumb">
        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a></li>
        <li aria-hidden="true"><span class="sep">/</span></li>
        <li><span aria-current="page">Page not found</span></li>
      </ol></nav>
      <h1><?php echo esc_html( $title ); ?></h1>
      <p class="hero-lead"><?php echo esc_html( $lead ); ?></p>
      <div class="hero-cta">
        <a class="btn btn-primary btn-lg" href="<?php echo esc_url( home_url( '/' ) ); ?>">Go to homepage</a>
        <a class="btn btn-ghost btn-lg" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>">Book a service</a>
      </div>
    </div>
  </section>
  <section class="section">
    <div class="container-narrow">
      <article class="prose">
        <?php if ( $data ) : ?>
          <?php echo apply_filters( 'the_content', $data['content'] ); // phpcs:ignore ?>
        <?php endif; ?>
      </article>
    </div>
  </section>
</main>
<?php
get_footer();
