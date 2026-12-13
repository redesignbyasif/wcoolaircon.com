<?php
/**
 * Template Name: W COOL — Blog Hub
 *
 * Used when /blog/ is a regular page instead of the posts page.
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
		'eyebrow' => wcool_meta( get_the_ID(), '_wcool_eyebrow', 'Resources' ),
		'lead'    => wcool_meta( get_the_ID(), '_wcool_lead' ),
		'cta_p'   => array(
			'label' => wcool_meta( get_the_ID(), '_wcool_cta_p_label', 'Browse guides' ),
			'href'  => wcool_meta( get_the_ID(), '_wcool_cta_p_href', '/blog/' ),
		),
		'cta_s'   => wcool_meta( get_the_ID(), '_wcool_cta_s_label' ) ? array(
			'label' => wcool_meta( get_the_ID(), '_wcool_cta_s_label' ),
			'href'  => wcool_meta( get_the_ID(), '_wcool_cta_s_href', '/aircon-troubleshooting-singapore/' ),
		) : null,
	) );
  ?>
  <section class="section">
    <div class="container">
      <article class="prose"><?php the_content(); ?></article>
      <?php
      $q = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 6, 'ignore_sticky_posts' => true ) );
      if ( $q->have_posts() ) :
	      ?>
        <div class="section-head" style="margin-top:48px">
          <span class="section-eyebrow">Latest</span>
          <h2>Latest guides</h2>
        </div>
        <div class="card-grid">
          <?php
          while ( $q->have_posts() ) :
	          $q->the_post();
	          ?>
            <article class="card">
              <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
              <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
              <a class="card-link" href="<?php the_permalink(); ?>">Read guide →</a>
            </article>
            <?php
          endwhile;
          ?>
        </div>
        <?php
      endif;
      wp_reset_postdata();
      ?>
    </div>
  </section>
  <?php wcool_cta_band( get_post() ); ?>
</main>
	<?php
endwhile;

get_footer();
