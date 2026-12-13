/* ==========================================================================
   W COOL AIRCON — site interactions
   - Accessible dropdown / mobile navigation
   - Sticky header state
   - 4-field lead form: validation + configurable submission endpoint
   IMPORTANT: no fake success states. If no endpoint is configured the form
   tells the visitor how to reach us instead of pretending to submit.
   ========================================================================== */
(function () {
  'use strict';

  /* ---- Global configuration -------------------------------------------
     Set formEndpoint to a real URL (e.g. Formspree / your own handler) to
     enable online submissions. WordPress uses its own REST endpoint
     automatically (see theme assets/js). Empty string = not configured.   */
  window.WCOOL_CONFIG = window.WCOOL_CONFIG || { formEndpoint: '' };

  var WA_LINK = 'https://wa.me/6586278810';

  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  /* ---- Header shadow on scroll ---------------------------------------- */
  function initStickyHeader() {
    var header = document.querySelector('.site-header');
    if (!header) return;
    var onScroll = function () {
      header.classList.toggle('is-stuck', window.scrollY > 8);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---- Desktop dropdowns (hover + keyboard) ---------------------------- */
  function initDropdowns() {
    var nav = document.querySelector('.main-nav');
    if (!nav) return;
    var mobile = window.matchMedia('(max-width:1080px)');

    var closeAll = function (except) {
      nav.querySelectorAll('li.is-open').forEach(function (li) {
        if (li !== except) {
          li.classList.remove('is-open');
          var t = li.querySelector(':scope > .nav-parent, :scope > a[data-dropdown]');
          if (t) t.setAttribute('aria-expanded', 'false');
        }
      });
    };

    nav.querySelectorAll('li.has-dropdown').forEach(function (li) {
      var trigger = li.querySelector(':scope > .nav-parent, :scope > a[data-dropdown]');
      if (!trigger) return;
      var hoverTimer;

      li.addEventListener('mouseenter', function () {
        if (mobile.matches) return;
        clearTimeout(hoverTimer);
        closeAll(li);
        li.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
      });
      li.addEventListener('mouseleave', function () {
        if (mobile.matches) return;
        hoverTimer = setTimeout(function () {
          li.classList.remove('is-open');
          trigger.setAttribute('aria-expanded', 'false');
        }, 140);
      });
      trigger.addEventListener('click', function (e) {
        e.preventDefault();
        var open = li.classList.contains('is-open');
        closeAll();
        if (!open) {
          li.classList.add('is-open');
          trigger.setAttribute('aria-expanded', 'true');
        }
      });
      li.addEventListener('focusout', function (e) {
        if (!li.contains(e.relatedTarget)) {
          li.classList.remove('is-open');
          trigger.setAttribute('aria-expanded', 'false');
        }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAll();
    });
    document.addEventListener('click', function (e) {
      if (!nav.contains(e.target)) closeAll();
    });
  }

  /* ---- Mobile navigation ---------------------------------------------- */
  function initMobileNav() {
    var header = document.querySelector('.site-header');
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.querySelector('.main-nav');
    if (!header || !toggle || !nav) return;

    toggle.addEventListener('click', function () {
      var open = header.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && header.classList.contains('nav-open')) {
        header.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        toggle.focus();
      }
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 1080 && header.classList.contains('nav-open')) {
        header.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      }
    });
  }

  /* ---- Footer year ------------------------------------------------------ */
  function initYear() {
    document.querySelectorAll('[data-year]').forEach(function (el) {
      el.textContent = String(new Date().getFullYear());
    });
  }

  /* ---- Lead form -------------------------------------------------------- */
  function showNotice(form, type, html) {
    var notice = form.querySelector('.form-notice');
    if (!notice) return;
    notice.className = 'form-notice show' + (type ? ' is-' + type : '');
    notice.setAttribute('role', type === 'error' ? 'alert' : 'status');
    notice.innerHTML = html;
  }

  function setFieldError(field, msg) {
    var wrap = field.closest('.form-field');
    if (!wrap) return;
    wrap.classList.toggle('has-error', !!msg);
    var err = wrap.querySelector('.field-error');
    if (err) err.textContent = msg || '';
    field.setAttribute('aria-invalid', msg ? 'true' : 'false');
  }

  function validateField(field) {
    var v = (field.value || '').trim();
    if (field.hasAttribute('required') && !v) {
      setFieldError(field, 'This field is required.');
      return false;
    }
    if (field.name === 'name' && v && v.length < 2) {
      setFieldError(field, 'Please enter your name (at least 2 characters).');
      return false;
    }
    if (field.name === 'phone' && v) {
      var digits = v.replace(/[^\d]/g, '');
      if (digits.length < 8 || digits.length > 15 || !/^[+\d][\d\s\-()]+$/.test(v)) {
        setFieldError(field, 'Please enter a valid phone number (e.g. 8123 4567).');
        return false;
      }
    }
    setFieldError(field, '');
    return true;
  }

  function initForms() {
    document.querySelectorAll('form[data-lead-form]').forEach(function (form) {
      var fields = form.querySelectorAll('input[name="name"], input[name="phone"], select[name="service_type"], textarea[name="description"]');

      fields.forEach(function (f) {
        f.addEventListener('blur', function () { validateField(f); });
        f.addEventListener('input', function () {
          if (f.closest('.form-field') && f.closest('.form-field').classList.contains('has-error')) validateField(f);
        });
      });

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var ok = true;
        fields.forEach(function (f) { if (!validateField(f)) ok = false; });
        if (!ok) {
          var first = form.querySelector('.has-error input, .has-error select, .has-error textarea');
          if (first) first.focus();
          return;
        }

        var endpoint = form.getAttribute('data-endpoint') || window.WCOOL_CONFIG.formEndpoint;
        var payload = {
          name: form.querySelector('[name="name"]').value.trim(),
          phone: form.querySelector('[name="phone"]').value.trim(),
          service_type: form.querySelector('[name="service_type"]').value,
          description: form.querySelector('[name="description"]').value.trim(),
          page: window.location.pathname
        };

        if (!endpoint) {
          /* No endpoint configured — do NOT fake a success message. */
          showNotice(form, '', [
            'Online submission is not configured yet on this site.',
            'Please send your enquiry directly: ',
            '<a href="' + WA_LINK + '" target="_blank" rel="noopener">WhatsApp +65 8627 8810</a>',
            ' or call <a href="tel:+6586278810">+65 8627 8810</a>. ',
            'Your details have not been sent anywhere.'
          ].join(''));
          if (window.dataLayer) {
            window.dataLayer.push({ event: 'lead_form_blocked_no_endpoint' });
          }
          return;
        }

        var btn = form.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = 'Sending…'; }

        fetch(endpoint, {
          method: 'POST',
          headers: (function () {
            var h = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
            if (window.WCOOL_CONFIG.nonce) h['X-WP-Nonce'] = window.WCOOL_CONFIG.nonce;
            return h;
          })(),
          body: JSON.stringify(payload)
        })
          .then(function (r) {
            if (!r.ok) throw new Error('Request failed: ' + r.status);
            return r.json().catch(function () { return {}; });
          })
          .then(function () {
            if (window.dataLayer) {
              window.dataLayer.push({
                event: form.getAttribute('data-event') || 'lead_submit',
                form_page: window.location.pathname,
                service_type: payload.service_type
              });
            }
            var next = form.getAttribute('data-success-url');
            if (next) { window.location.href = next; return; }
            showNotice(form, 'success', 'Thank you — your enquiry has been received. We reply within 1 hour, 7 days a week. For anything urgent, <a href="' + WA_LINK + '" target="_blank" rel="noopener">WhatsApp us</a>.');
            form.reset();
          })
          .catch(function () {
            showNotice(form, 'error', 'Sorry — something went wrong sending your enquiry. Please <a href="' + WA_LINK + '" target="_blank" rel="noopener">WhatsApp +65 8627 8810</a> or call <a href="tel:+6586278810">+65 8627 8810</a> instead.');
          })
          .finally(function () {
            if (btn && btn.dataset.label) { btn.disabled = false; btn.textContent = btn.dataset.label; }
          });
      });
    });
  }

  ready(function () {
    initStickyHeader();
    initDropdowns();
    initMobileNav();
    initYear();
    initForms();
  });
})();
