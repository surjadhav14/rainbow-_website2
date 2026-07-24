<?php
require_once __DIR__ . '/includes/functions.php';
$s = getAllSettings();
pageHead('Contact Us');
?>
<?php renderHeader('contact'); ?>

<section class="page-hero">
  <div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <p class="breadcrumb"><a href="index.php">HOME</a> / <span class="bc-current">CONTACT US</span></p>
    <div class="rainbow-divider"></div>
    <h1>LET'S BUILD<br>SOMETHING <span class="rainbow-word-1">AMAZING</span><br>TOGETHER</h1>
    <p>We're here to help with premium aluminium solutions.<br>Reach out for enquiries, support or partnerships.</p>
  </div>
  <div class="page-hero-image">
    <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=900&q=80" alt="RainBow Colours" />
  </div>
</section>

<!-- CONTACT STRIP -->
<section class="contact-strip">
  <div class="cs-item"><div class="cs-icon red"><i class="fas fa-phone"></i></div><div><strong>Call Us</strong><p><?= htmlspecialchars($s['phone'] ?? '') ?><?= !empty($s['phone2']) ? ' / '.$s['phone2'] : '' ?><?= !empty($s['phone3']) ? ' / '.$s['phone3'] : '' ?></p></div></div>
  <div class="cs-item"><div class="cs-icon yellow"><i class="fas fa-envelope"></i></div><div><strong>Email Us</strong><p><?= htmlspecialchars($s['email'] ?? '') ?></p></div></div>
  <div class="cs-item"><div class="cs-icon green"><i class="fas fa-clock"></i></div><div><strong>Working Hours</strong><p><?= htmlspecialchars($s['working_hours'] ?? 'Mon–Sat: 9 AM – 6 PM') ?></p></div></div>
  <div class="cs-item"><div class="cs-icon purple"><i class="fas fa-location-dot"></i></div><div><strong>Visit Us</strong><p><?php
    $addrParts = array_map('trim', explode(',', $s['address'] ?? ''));
    $visitShort = trim(($addrParts[0] ?? '') . (!empty($addrParts[1]) ? ', ' . $addrParts[1] : ''));
    echo htmlspecialchars($visitShort);
  ?></p></div></div>
</section>

<!-- CONTACT MAIN -->
<section class="contact-main">
  <!-- FORM -->
  <div class="contact-form-wrap">
    <h3>SEND US A MESSAGE</h3>
    <div class="rainbow-divider"></div>
    <p class="form-subtitle">Fill in the form and we'll get back to you within 24 hours.</p>

    <div id="formSuccess" class="form-success" style="display:none;">
      <i class="fas fa-circle-check"></i>
      <div><strong>Thank you!</strong><br><span id="successMsg">Your message has been received. We'll respond within 24 hours.</span></div>
    </div>

    <form class="contact-form-new" id="contactForm" novalidate>
      <div class="form-row">
        <div class="input-group-new">
          <label for="cfName"><i class="fas fa-user"></i> Full Name <span class="req">*</span></label>
          <input type="text" id="cfName" name="name" placeholder="Your Full Name" required />
          <span class="err-msg">Please enter your name.</span>
        </div>
        <div class="input-group-new">
          <label for="cfEmail"><i class="fas fa-envelope"></i> Email Address <span class="req">*</span></label>
          <input type="email" id="cfEmail" name="email" placeholder="Your Email Address" required />
          <span class="err-msg">Please enter a valid email.</span>
        </div>
      </div>
      <div class="form-row">
        <div class="input-group-new">
          <label for="cfPhone"><i class="fas fa-phone"></i> Phone Number</label>
          <input type="tel" id="cfPhone" name="phone" placeholder="+91 XXXXX XXXXX" />
        </div>
        <div class="input-group-new">
          <label for="cfSubject"><i class="fas fa-tag"></i> Subject <span class="req">*</span></label>
          <select id="cfSubject" name="subject" required>
            <option value="">— Select a Subject —</option>
            <option>Product Enquiry</option>
            <option>Service Enquiry</option>
            <option>Custom Order</option>
            <option>Price Quotation</option>
            <option>Partnership</option>
            <option>Other</option>
          </select>
          <span class="err-msg">Please select a subject.</span>
        </div>
      </div>
      <div class="input-group-new">
        <label for="cfCompany"><i class="fas fa-building"></i> Company / Organisation</label>
        <input type="text" id="cfCompany" name="company" placeholder="Your Company Name (optional)" />
      </div>
      <div class="input-group-new">
        <label for="cfMessage"><i class="fas fa-message"></i> Message <span class="req">*</span></label>
        <textarea id="cfMessage" name="message" placeholder="Describe your requirement in detail..." rows="5" required></textarea>
        <span class="err-msg">Please enter a message.</span>
      </div>
      <div class="form-footer-row">
        <label class="checkbox-label">
          <input type="checkbox" id="cfConsent" required />
          I agree that Rainbow Colours may contact me regarding my enquiry.
        </label>
        <button type="submit" class="btn-send" id="submitBtn">
          SEND MESSAGE <i class="fas fa-paper-plane"></i>
        </button>
      </div>
    </form>
  </div>

  <!-- GET IN TOUCH -->
  <div class="contact-info-wrap">
    <h3>GET IN TOUCH</h3>
    <div class="rainbow-divider"></div>
    <ul class="contact-details">
      <li><div class="ci-icon red"><i class="fas fa-location-dot"></i></div><div><strong>ADDRESS</strong><p><?= nl2br(htmlspecialchars($s['address'] ?? '')) ?></p></div></li>
      <li><div class="ci-icon yellow"><i class="fas fa-phone"></i></div><div><strong>PHONE</strong><p><?= htmlspecialchars($s['phone'] ?? '') ?><?= !empty($s['phone2']) ? '<br>'.htmlspecialchars($s['phone2']) : '' ?><?= !empty($s['phone3']) ? '<br>'.htmlspecialchars($s['phone3']) : '' ?></p></div></li>
      <li><div class="ci-icon green"><i class="fas fa-envelope"></i></div><div><strong>EMAIL</strong><p><?= htmlspecialchars($s['email'] ?? '') ?><?= !empty($s['email2']) ? '<br>'.htmlspecialchars($s['email2']) : '' ?></p></div></li>
      <li><div class="ci-icon blue"><i class="fas fa-globe"></i></div><div><strong>WEBSITE</strong><p><?= htmlspecialchars($s['website'] ?? '') ?></p></div></li>
      <li><div class="ci-icon purple"><i class="fas fa-clock"></i></div><div><strong>WORKING HOURS</strong><p><?= htmlspecialchars($s['working_hours'] ?? 'Mon – Sat: 9:00 AM – 6:00 PM') ?></p></div></li>
    </ul>
    <?php $wa = preg_replace('/[^0-9]/', '', $s['whatsapp'] ?? ''); ?>
    <?php if ($wa): ?>
    <a href="https://wa.me/<?= $wa ?>" target="_blank" class="whatsapp-btn">
      <i class="fab fa-whatsapp"></i> Chat on WhatsApp
    </a>
    <?php endif; ?>
  </div>

  <!-- MAP -->
  <div class="contact-map-wrap">
    <h3>FIND US HERE</h3>
    <div class="rainbow-divider"></div>
    <div class="map-embed">
      <iframe src="<?= htmlspecialchars($s['map_embed'] ?? '') ?>" width="100%" height="280" style="border:0;" allowfullscreen="" loading="lazy" title="RainBow Colours Location"></iframe>
    </div>
    <a href="https://maps.google.com/?q=Kopargaon+Industrial+Estate+Plot+No+A%2F40+Ahilyanagar" target="_blank" class="get-directions">
      <i class="fas fa-diamond-turn-right"></i> Get Directions
    </a>
  </div>
</section>

<script>
(function(){
  const form = document.getElementById('contactForm');
  const successBox = document.getElementById('formSuccess');
  const btn = document.getElementById('submitBtn');

  form.addEventListener('submit', async function(e) {
    e.preventDefault();
    let valid = true;
    ['cfName','cfEmail','cfSubject','cfMessage'].forEach(id => {
      const el = document.getElementById(id);
      const err = el.parentElement.querySelector('.err-msg');
      const bad = !el.value.trim() || (id==='cfEmail' && !/\S+@\S+\.\S+/.test(el.value));
      el.classList.toggle('invalid', bad);
      if (err) err.style.display = bad ? 'block' : 'none';
      if (bad) valid = false;
    });
    if (!document.getElementById('cfConsent').checked) { valid = false; }
    if (!valid) return;

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    btn.disabled = true;

    const fd = new FormData(form);
    try {
      const res = await fetch('/api/contact.php', { method:'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        form.style.display = 'none';
        document.getElementById('successMsg').textContent = data.message;
        successBox.style.display = 'flex';
      } else {
        btn.innerHTML = 'SEND MESSAGE <i class="fas fa-paper-plane"></i>';
        btn.disabled = false;
        alert(data.message);
      }
    } catch(err) {
      btn.innerHTML = 'SEND MESSAGE <i class="fas fa-paper-plane"></i>';
      btn.disabled = false;
      alert('Error sending message. Please try again.');
    }
  });

  form.querySelectorAll('input,select,textarea').forEach(el => {
    el.addEventListener('input', () => {
      el.classList.remove('invalid');
      const err = el.parentElement.querySelector('.err-msg');
      if (err) err.style.display = 'none';
    });
  });
})();
</script>

<?php renderFooter(); pageEnd(); ?>
