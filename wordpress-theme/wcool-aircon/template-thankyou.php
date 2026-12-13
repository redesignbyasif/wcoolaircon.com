<?php
/**
 * Template Name: W COOL — Thank You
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
		'variant'    => 'status',
		'post'       => get_post(),
		'status_icon' => wcool_icon( 'check' ),
	) );
  ?>
  <section class="section">
    <div class="container-narrow"><article class="prose"><?php the_content(); ?></article></div>
  </section>
</main>
	<?php
endwhile;

get_footer();
