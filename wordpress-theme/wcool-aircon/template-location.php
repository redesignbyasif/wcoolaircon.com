<?php
/**
 * Template Name: W COOL — Location Area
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
		'variant' => 'center',
		'post'    => get_post(),
		'eyebrow' => wcool_meta( get_the_ID(), '_wcool_eyebrow', 'Areas We Serve' ),
		'lead'    => wcool_meta( get_the_ID(), '_wcool_lead' ),
		'cta_p'   => array(
			'label' => wcool_meta( get_the_ID(), '_wcool_cta_p_label', 'Book in your area' ),
			'href'  => wcool_meta( get_the_ID(), '_wcool_cta_p_href', '/booking/' ),
		),
		'cta_s'   => wcool_meta( get_the_ID(), '_wcool_cta_s_label' ) ? array(
			'label' => wcool_meta( get_the_ID(), '_wcool_cta_s_label' ),
			'href'  => wcool_meta( get_the_ID(), '_wcool_cta_s_href', 'https://wa.me/6586278810' ),
		) : null,
	) );
  ?>
  <section class="section">
    <div class="container"><article class="prose"><?php the_content(); ?></article></div>
  </section>
  <?php wcool_areas_band(); ?>
  <?php wcool_cta_band( get_post() ); ?>
</main>
	<?php
endwhile;

get_footer();
