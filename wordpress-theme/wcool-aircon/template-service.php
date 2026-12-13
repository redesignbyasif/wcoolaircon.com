<?php
/**
 * Template Name: W COOL — Service Detail
 *
 * @package Wcool_Aircon
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
<main id="main">
  <?php
  wcool_hero( array(
		'variant'   => 'light-split',
		'post'      => get_post(),
		'eyebrow'   => wcool_meta( get_the_ID(), '_wcool_eyebrow', 'Aircon Services' ),
		'lead'      => wcool_meta( get_the_ID(), '_wcool_lead' ),
		'image'     => wcool_meta( get_the_ID(), '_wcool_image', 'hero-technician.jpg' ),
		'image_alt' => wcool_meta( get_the_ID(), '_wcool_image_alt', 'W COOL AIRCON technician at work in Singapore (illustrative)' ),
		'cta_p'     => array(
			'label' => wcool_meta( get_the_ID(), '_wcool_cta_p_label', 'Book a service' ),
			'href'  => wcool_meta( get_the_ID(), '_wcool_cta_p_href', '/booking/' ),
		),
		'cta_s'     => wcool_meta( get_the_ID(), '_wcool_cta_s_label' ) ? array(
			'label' => wcool_meta( get_the_ID(), '_wcool_cta_s_label' ),
			'href'  => wcool_meta( get_the_ID(), '_wcool_cta_s_href', '/aircon-servicing-price/' ),
		) : null,
	) );
  ?>
  <section class="section">
    <div class="container"><article class="prose"><?php the_content(); ?></article></div>
  </section>
  <?php wcool_cta_band( get_post() ); ?>
</main>
	<?php
endwhile;

get_footer();
