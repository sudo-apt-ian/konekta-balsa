/**
 * ============================================================
 * WAVERESERVE — Main JavaScript Utility ("Lagoon Editorial")
 * ============================================================
 * Global utilities: AJAX helper, toast notifications,
 * scroll animations, form validation helpers.
 * ============================================================
 */

const KB = {
  baseUrl: document.querySelector('meta[name="base-url"]')?.content || '',

  // ── AJAX Helper ─────────────────────────────────────────
  async request(url, options = {}) {
    const defaults = {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    };
    const config = { ...defaults, ...options };

    if (config.body && typeof config.body === 'object' && !(config.body instanceof FormData)) {
      config.body = JSON.stringify(config.body);
    }
    if (config.body instanceof FormData) {
      delete config.headers['Content-Type'];
    }

    try {
      const res = await fetch(url, config);
      let payload = null;
      try {
        payload = await res.json();
      } catch (_) {
        payload = null;
      }
      if (!res.ok) {
        return {
          success: false,
          status: res.status,
          message: (payload && payload.message) || `Request failed (HTTP ${res.status}). Please try again.`,
        };
      }
      return payload ?? { success: false, message: 'Unexpected server response.' };
    } catch (err) {
      console.error('KB.request error:', err);
      return { success: false, networkError: true, message: 'Connection issue. Please check your internet and try again.' };
    }
  },

  // ── Toast Notifications ─────────────────────────────────
  toast(message, type = 'success', duration = 4000) {
    let container = document.getElementById('kb-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'kb-toast-container';
      container.className = 'kb-toast-stack';
      container.setAttribute('role', 'status');
      container.setAttribute('aria-live', 'polite');
      container.setAttribute('aria-atomic', 'false');
      document.body.appendChild(container);
    }

    const icons = {
      success: 'bi-check-circle',
      danger: 'bi-exclamation-octagon',
      warning: 'bi-exclamation-triangle',
      info: 'bi-info-circle',
    };

    const variant = ['success', 'danger', 'warning', 'info'].includes(type) ? type : 'info';

    const toast = document.createElement('div');
    toast.className = `kb-toast kb-toast--${variant}`;

    const icon = document.createElement('i');
    icon.className = `bi ${icons[variant]}`;
    icon.setAttribute('aria-hidden', 'true');

    const text = document.createElement('span');
    text.className = 'kb-toast-text';
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'kb-toast-close';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';

    toast.append(icon, text, close);
    container.appendChild(toast);

    let timer = null;
    let remaining = duration;
    let startedAt = 0;

    function dismiss() {
      clearTimeout(timer);
      toast.classList.remove('is-open');
      setTimeout(() => toast.remove(), 200);
    }

    function schedule(ms) {
      if (ms <= 0) return;
      startedAt = Date.now();
      timer = setTimeout(dismiss, ms);
    }

    function pause() {
      if (!timer) return;
      clearTimeout(timer);
      timer = null;
      remaining -= Date.now() - startedAt;
    }

    function resume() {
      if (timer || remaining <= 0 || !toast.isConnected) return;
      schedule(remaining);
    }

    close.addEventListener('click', dismiss);
    toast.addEventListener('kb:dismiss', dismiss);
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', resume);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', (event) => {
      if (!toast.contains(event.relatedTarget)) resume();
    });

    // Entrance on the next frame so the transition runs (never from scale(0))
    requestAnimationFrame(() => toast.classList.add('is-open'));
    schedule(duration);
  },

  // ── Mobile Console Drawer ───────────────────────────────
  initAppDrawer() {
    const toggle = document.getElementById('kbAdminDrawerToggle');
    const sidebar = document.getElementById('kbAdminSidebar');
    const scrim = document.getElementById('kbAdminScrim');
    if (!toggle || !sidebar || !scrim) return;

    const desktop = window.matchMedia('(min-width: 992px)');
    let lastFocused = null;

    const isOpen = () => sidebar.classList.contains('is-open');

    function open() {
      lastFocused = document.activeElement;
      sidebar.classList.add('is-open');
      scrim.hidden = false;
      requestAnimationFrame(() => scrim.classList.add('is-open'));
      document.body.style.overflow = 'hidden';
      toggle.setAttribute('aria-expanded', 'true');
      const firstLink = sidebar.querySelector('.kb-app-link');
      if (firstLink) firstLink.focus();
    }

    function close({ restoreFocus = true } = {}) {
      sidebar.classList.remove('is-open');
      scrim.classList.remove('is-open');
      document.body.style.overflow = '';
      toggle.setAttribute('aria-expanded', 'false');
      setTimeout(() => { scrim.hidden = true; }, 220);
      if (restoreFocus && lastFocused instanceof HTMLElement) lastFocused.focus();
    }

    toggle.addEventListener('click', () => (isOpen() ? close() : open()));
    scrim.addEventListener('click', () => close());

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen()) close();

      // Keep focus inside the open drawer
      if (e.key === 'Tab' && isOpen()) {
        const focusables = sidebar.querySelectorAll('a[href], button, input, [tabindex]:not([tabindex="-1"])');
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    // Leaving mobile closes the drawer so desktop never inherits a locked body
    desktop.addEventListener('change', (e) => {
      if (e.matches && isOpen()) close({ restoreFocus: false });
    });
  },

  // ── Scroll Reveal Animation ─────────────────────────────
  initScrollReveal() {
    if (!('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('revealed');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1 }
    );

    document.querySelectorAll('.reveal-on-scroll').forEach((el) => observer.observe(el));
  },

  // ── Form Validation Helper ──────────────────────────────
  validateForm(formEl) {
    let isValid = true;
    formEl.querySelectorAll('[required]').forEach((input) => {
      const wrapper = input.closest('.mb-3') || input.parentElement;
      let feedback = wrapper.querySelector('.invalid-feedback');

      if (!input.value.trim()) {
        isValid = false;
        input.classList.add('is-invalid');
        if (!feedback) {
          feedback = document.createElement('div');
          feedback.className = 'invalid-feedback';
          feedback.textContent = 'This field is required.';
          wrapper.appendChild(feedback);
        }
      } else {
        input.classList.remove('is-invalid');
      }
    });
    return isValid;
  },

  // ── Date & Currency Formatting ──────────────────────────
  formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  },

  formatCurrency(amount) {
    return '₱' + Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  },

  // ── One-Tap Copy-to-Clipboard Helper ────────────────────
  initCopyButtons() {
    document.addEventListener('click', async (event) => {
      const btn = event.target instanceof Element ? event.target.closest('[data-copy]') : null;
      if (!btn) return;
      const rawValue = btn.getAttribute('data-copy') || '';
      if (!rawValue) return;
      const label = btn.getAttribute('data-copy-label') || 'Account number';

      let ok = false;
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(rawValue);
          ok = true;
        }
      } catch (_) {
        ok = false;
      }

      if (!ok) {
        const ta = document.createElement('textarea');
        ta.value = rawValue;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
          ok = document.execCommand('copy');
        } catch (_) {
          ok = false;
        }
        ta.remove();
      }

      if (ok) {
        if (!btn.dataset.origHtml) {
          btn.dataset.origHtml = btn.innerHTML;
        }
        btn.classList.add('is-copied');
        btn.innerHTML = '<i class="bi bi-check2" aria-hidden="true"></i><span>Copied!</span>';
        this.toast(`${label} copied: ${rawValue}`, 'success', 2600);
        clearTimeout(Number(btn.dataset.copyTimer || 0));
        btn.dataset.copyTimer = String(setTimeout(() => {
          btn.classList.remove('is-copied');
          if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
        }, 2000));
      } else {
        this.toast(`Please copy manually: ${rawValue}`, 'info', 4000);
      }
    });
  },

  // ── Form Loading & Double-Submit Guard ──────────────────
  initFormLoadingStates() {
    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
      if (form.dataset.noLoading === 'true') return;

      const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');
      if (!submitter || submitter.classList.contains('is-loading')) return;

      // Avoid disabling submitter synchronously so its name/value still submits in POST
      submitter.classList.add('is-loading');
      submitter.setAttribute('aria-busy', 'true');
      setTimeout(() => {
        if (submitter.isConnected) {
          submitter.disabled = true;
        }
      }, 0);

      // Safety fallback in case navigation is cancelled or downloads a file
      setTimeout(() => {
        submitter.classList.remove('is-loading');
        submitter.removeAttribute('aria-busy');
        submitter.disabled = false;
      }, 12000);
    });

    // Reset button states when returning via browser Back button (bfcache)
    window.addEventListener('pageshow', () => {
      document.querySelectorAll('.is-loading').forEach((btn) => {
        btn.classList.remove('is-loading');
        btn.removeAttribute('aria-busy');
        if ('disabled' in btn) btn.disabled = false;
      });
    });
  },

  // ── Live Unread Badge Polling ───────────────────────────
  _pollFailures: 0,

  async pollBadges() {
    const msgBadges = document.querySelectorAll('.kb-unread-msgs');
    const notifBadges = document.querySelectorAll('.kb-unread-notifs');
    if (msgBadges.length === 0 && notifBadges.length === 0) return;

    const endpoint = (this.baseUrl || '') + '/api/notifications.php';
    const data = await this.request(endpoint, { method: 'GET' });
    if (!data || !data.success) {
      this._pollFailures += 1;
      if (data && data.networkError && this._pollFailures === 2) {
        this.toast('Connection looks unstable. Live notifications will resume automatically.', 'warning', 5000);
      }
      return;
    }
    this._pollFailures = 0;
    if (!data.authenticated) return;

    const msgs = Number(data.unread_messages || 0);
    const notifs = Number(data.unread_notifications || 0);

    msgBadges.forEach((el) => {
      el.textContent = String(msgs);
      el.classList.toggle('d-none', msgs <= 0);
    });
    notifBadges.forEach((el) => {
      el.textContent = String(notifs);
      el.classList.toggle('d-none', notifs <= 0);
    });

    // The badge is decorative; keep the link's accessible name in sync
    // so screen-reader users hear the count instead of a bare icon.
    const msgLink = msgBadges[0]?.closest('a');
    if (msgLink) {
      msgLink.setAttribute('aria-label', `Messages${msgs > 0 ? `, ${msgs} unread` : ''}`);
    }
    const notifLink = notifBadges[0]?.closest('a');
    if (notifLink) {
      notifLink.setAttribute('aria-label', `Notifications${notifs > 0 ? `, ${notifs} unread` : ''}`);
    }
  },
};

document.documentElement.classList.add('kb-js');

document.addEventListener('DOMContentLoaded', () => {
  // Prevent "Resubmit the form? (ERR_CACHE_MISS)" on browser Refresh / Back
  if (window.history && window.history.replaceState) {
    window.history.replaceState(null, '', window.location.href);
  }

  KB.initScrollReveal();
  KB.initAppDrawer();
  KB.initCopyButtons();
  KB.initFormLoadingStates();

  // Escape dismisses the most recent toast; the close button stays the
  // primary affordance so the action is never hidden.
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const open = document.querySelector('.kb-toast.is-open');
    if (open) open.dispatchEvent(new CustomEvent('kb:dismiss'));
  });

  if (document.querySelector('.kb-unread-msgs, .kb-unread-notifs')) {
    // 60s keeps badge latency reasonable while reducing load on shared hosting.
    setInterval(() => KB.pollBadges(), 60000);
  }

  if (typeof flatpickr === 'function') {
    document.querySelectorAll('.datepicker').forEach((el) => {
      flatpickr(el, {
        dateFormat: 'Y-m-d',
        minDate: 'today',
        disableMobile: true,
      });
    });
  }
});
