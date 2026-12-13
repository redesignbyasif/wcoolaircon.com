<?php
/**
 * Blog posts index (page_for_posts = /blog/).
 * Renders the imported Blog Hub content first, then latest posts.
 *
 * @package Wcool_Aircon
 */

get_header();

$hub_id = (int) get_option( 'page_for_posts' );
$hub    = $hub_id ? get_post( $hub_id ) : null;
?>
<main id="main">
  <?php
  if ( $hub ) {
	  wcool_hero( array(
		  'variant' => 'center',
		  'post'    => $hub,
		  'eyebrow' => wcool_meta( $hub->ID, '_wcool_eyebrow', 'Resources' ),
		  'lead'    => wcool_meta( $hub->ID, '_wcool_lead' ),
		  'cta_p'   => array(
			  'label' => wcool_meta( $hub->ID, '_wcool_cta_p_label', 'Browse guides' ),
			  'href'  => wcool_meta( $hub->ID, '_wcool_cta_p_href', '/blog/' ),
		  ),
		  'cta_s'   => wcool_meta( $hub->ID, '_wcool_cta_s_label' ) ? array(
			  'label' => wcool_meta( $hub->ID, '_wcool_cta_s_label' ),
			  'href'  => wcool_meta( $hub->ID, '_wcool_cta_s_href', '/aircon-troubleshooting-singapore/' ),
		  ) : null,
	  ) );
  } else {
	  wcool_hero( array(
		  'variant' => 'center',
		  'eyebrow' => 'Resources',
		  'lead'    => 'Practical, honest guides about aircon ownership in Singapore.',
	  ) );
  }
  ?>
  <section class="section">
    <div class="container">
      <article class="prose">
        <?php if ( $hub ) : ?>
          <?php echo apply_filters( 'the_content', $hub->post_content ); // phpcs:ignore ?>
        <?php endif; ?>
      </article>
      <?php
      $q = new WP_Query( array(
		  'post_type'           => 'post',
		  'posts_per_page'      => 6,
		  'ignore_sticky_posts' => true,
	  ) );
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
  <?php if ( $hub ) : ?>
    <?php wcool_cta_band( $hub ); ?>
  <?php endif; ?>
</main>
<?php
get_footer();
