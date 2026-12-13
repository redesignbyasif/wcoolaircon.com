<?php
/**
 * Single blog post (the 22 articles imported via the separate workbook).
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
		'eyebrow' => 'Guide',
		'lead'    => wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 32 ),
	) );
  ?>
  <section class="section">
    <div class="container">
      <article class="prose">
        <p class="form-hint"><?php echo esc_html( get_the_date() ); ?></p>
        <?php the_content(); ?>
        <?php
        wp_link_pages( array(
			'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'wcool-aircon' ),
			'after'  => '</div>',
		) );
        ?>
      </article>
      <?php
      $related = new WP_Query( array(
		  'category__in'        => wp_get_post_categories( get_the_ID() ),
		  'post__not_in'        => array( get_the_ID() ),
		  'posts_per_page'      => 3,
		  'ignore_sticky_posts' => true,
	  ) );
      if ( $related->have_posts() ) :
	      ?>
        <div class="section-head" style="margin-top:48px">
          <span class="section-eyebrow">Keep reading</span>
          <h2>Related guides</h2>
        </div>
        <div class="card-grid">
          <?php
          while ( $related->have_posts() ) :
	          $related->the_post();
	          ?>
            <article class="card">
              <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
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
  <div class="cta-band-wrap"><div class="container">
    <section class="cta-band" aria-labelledby="cta-heading">
      <h2 id="cta-heading">Need this sorted? Book with W COOL AIRCON</h2>
      <p>Replies within 1 hour, 7 days a week. Written, GST-inclusive price before any work starts.</p>
      <div class="hero-cta">
        <a class="btn btn-cyan btn-lg" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>">Book a service</a>
        <a class="btn btn-outline-light btn-lg" href="<?php echo esc_url( home_url( '/aircon-servicing-price/' ) ); ?>">View our pricing</a>
      </div>
    </section>
  </div></div>
</main>
	<?php
endwhile;

get_footer();
