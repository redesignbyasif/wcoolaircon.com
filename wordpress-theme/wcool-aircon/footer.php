<?php
/**
 * Global footer — mirrors the static site exactly (NAP block, GST note,
 * legal/company/services/solutions/resources/areas columns).
 *
 * @package Wcool_Aircon
 */
?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-main">
        <div class="footer-brand">
          <a class="f-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="W COOL AIRCON — home">
            <img src="<?php echo esc_url( WCOOL_URI . '/assets/images/logo-640.png' ); ?>" width="186" height="66" alt="W COOL AIRCON Engineering Pte. Ltd. logo" loading="lazy">
          </a>
          <p class="f-tag">Professional Aircon Installation, Servicing, Repair &amp; Maintenance Solutions in Singapore. Honest diagnosis, written quotes and GST-inclusive pricing across Singapore.</p>
          <span class="f-uen"><?php echo wcool_icon( 'building' ); ?> Registered in Singapore · UEN 202655024M</span>
        </div>
        <div class="footer-col">
          <h4><?php echo wcool_link( '/services/', 'Services' ); ?></h4>
          <ul>
            <li><?php echo wcool_link( '/services/', 'All Services' ); ?></li>
            <?php foreach ( wcool_services_all() as $s ) : ?>
              <li><?php echo wcool_link( $s[1], $s[0] ); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Solutions</h4>
          <span class="sub-label">Residential</span>
          <?php echo wcool_link_list( wcool_residential() ); // phpcs:ignore ?>
          <span class="sub-label">Commercial</span>
          <?php echo wcool_link_list( wcool_commercial() ); // phpcs:ignore ?>
        </div>
        <div class="footer-col">
          <h4>Resources</h4>
          <?php echo wcool_link_list( wcool_resources() ); // phpcs:ignore ?>
        </div>
        <div class="footer-col">
          <h4>Areas We Serve</h4>
          <?php echo wcool_link_list( wcool_areas() ); // phpcs:ignore ?>
        </div>
        <div class="footer-col">
          <h4>Company</h4>
          <?php echo wcool_link_list( wcool_company() ); // phpcs:ignore ?>
        </div>
        <div class="footer-col">
          <h4>Legal</h4>
          <?php echo wcool_link_list( wcool_legal() ); // phpcs:ignore ?>
        </div>
      </div>
      <div class="footer-nap">
        <div>
          <h4>Registered business</h4>
          <address>
            <span class="nap-name">W COOL AIRCON ENGINEERING PTE. LTD.</span><br>
            UEN 202655024M · ACRA business registration<br>
            50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874
          </address>
        </div>
        <div>
          <h4>Contact</h4>
          <address>
            Phone &amp; WhatsApp: <a href="tel:+6586278810">+65 8627 8810</a><br>
            Email: <a href="mailto:sales@wcoolaircon.com">sales@wcoolaircon.com</a><br>
            <a href="https://share.google/oSuFzRfulZj8n785u" target="_blank" rel="noopener">Google Business Profile</a>
          </address>
        </div>
        <div>
          <h4>Operating hours</h4>
          <address>
            Open 24 hours, 7 days a week<br>
            Enquiries answered within 1 hour (maximum)<br>
            Island-wide Singapore coverage
          </address>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© <span data-year><?php echo esc_html( gmdate( 'Y' ) ); ?></span> W COOL AIRCON ENGINEERING PTE. LTD. All rights reserved.</span>
        <span class="fb-links">
          <?php echo wcool_link( '/privacy-policy/', 'Privacy Policy' ); // phpcs:ignore ?>
          <?php echo wcool_link( '/terms-conditions/', 'Terms & Conditions' ); // phpcs:ignore ?>
          <?php echo wcool_link( '/sitemap/', 'Sitemap' ); // phpcs:ignore ?>
        </span>
        <span class="gst-note">All prices quoted on this website are inclusive of 9% GST. Business registration verified with ACRA (UEN 202655024M) — registration only; no technical certifications, HVAC licences or professional accreditations are claimed or displayed.</span>
      </div>
    </div>
  </footer>
  <div class="mobile-cta" aria-label="Quick contact">
    <a class="btn btn-wa" href="https://wa.me/6586278810" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> WhatsApp</a>
    <a class="btn btn-primary" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>">Book Now</a>
  </div>
<?php wp_footer(); ?>
</body>
</html>
