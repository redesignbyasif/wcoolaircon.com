<?php
/**
 * Template Name: W COOL — Utility (Privacy / Terms / Sitemap)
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
		'eyebrow' => wcool_meta( get_the_ID(), '_wcool_eyebrow', 'Support' ),
		'lead'    => wcool_meta( get_the_ID(), '_wcool_lead' ),
	) );
  ?>
  <section class="section">
    <div class="container-narrow"><article class="prose"><?php the_content(); ?></article></div>
  </section>
</main>
	<?php
endwhile;

get_footer();
