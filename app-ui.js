// ============================================================
// KAPUCE.G — JavaScript côté client (UI seulement)
// Toute la logique métier est maintenant côté serveur (PHP)
// ============================================================

// ── Utilitaires globaux ───────────────────────────────────────

function formatPrice(n) {
  return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
}

function timeAgo(ts) {
  const d = Date.now() - ts, m = Math.floor(d / 60000);
  if (m < 1)  return 'À l\'instant';
  if (m < 60) return m + ' min';
  const h = Math.floor(m / 60);
  if (h < 24) return h + 'h';
  const days = Math.floor(h / 24);
  if (days === 1) return 'Hier';
  if (days < 30)  return 'Il y a ' + days + 'j';
  return new Date(ts).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
}

// ── Toast notifications ───────────────────────────────────────
function showToast(msg, type = 'info') {
  let t = document.getElementById('kapuce-toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'kapuce-toast';
    document.body.appendChild(t);
  }
  const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
  t.className  = `toast toast-${type} show`;
  t.innerHTML  = `<span class="toast-icon">${icons[type] || 'ℹ'}</span><span>${msg}</span>`;
  t.style.display = 'flex';
  clearTimeout(t._timeout);
  t._timeout = setTimeout(() => {
    t.classList.remove('show');
    setTimeout(() => { t.style.display = 'none'; }, 300);
  }, 3500);
}

// ── Mobile Navigation ─────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {

  // Hamburger
  const hamburger = document.getElementById('hamburger');
  const mobileNav = document.getElementById('mobile-nav');
  const overlay   = document.getElementById('mobile-overlay');

  hamburger?.addEventListener('click', () => {
    const open = mobileNav?.classList.contains('open');
    if (open) closeMobileNav(); else openMobileNav();
  });

  function openMobileNav() {
    mobileNav?.classList.add('open');
    overlay?.classList.add('visible');
    hamburger?.setAttribute('aria-expanded', 'true');
    mobileNav?.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  window.closeMobileNav = function() {
    mobileNav?.classList.remove('open');
    overlay?.classList.remove('visible');
    hamburger?.setAttribute('aria-expanded', 'false');
    mobileNav?.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  };

  // User dropdown
  window.toggleUserMenu = function() {
    document.getElementById('user-drop')?.classList.toggle('open');
  };

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.nav-user-wrap')) {
      document.getElementById('user-drop')?.classList.remove('open');
    }
  });

  // Navbar scroll effect
  const navbar = document.getElementById('navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 20);
    }, { passive: true });
  }

  // Bottom nav active state
  const path = window.location.pathname;
  document.querySelectorAll('.bn-item').forEach(item => {
    const href = item.getAttribute('href') || '';
    if (path.includes(href.split('?')[0].replace('/', '')) && href !== '/index.php') {
      item.classList.add('active');
    } else if (href === '/index.php' && (path === '/' || path.endsWith('/index.php'))) {
      item.classList.add('active');
    }
  });

  // Active nav link
  document.querySelectorAll('.nav-links a').forEach(a => {
    if (a.getAttribute('href') && path.includes(a.getAttribute('href').split('?')[0].replace('/', ''))) {
      a.classList.add('active');
    }
  });

});

// ── Toggle save annonce (AJAX) ─────────────────────────────────
window.toggleSave = async function(listingId) {
  const res = await fetch('/api/listings.php?action=toggle_save', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ listing_id: listingId })
  });
  const d = await res.json();
  if (d.success) {
    const btn = document.querySelector(`[onclick*="toggleSave('${listingId}")"]`);
    if (btn) {
      btn.classList.toggle('saved', d.saved);
      const icon = btn.querySelector('i');
      if (icon) {
        icon.className = d.saved ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
      }
    }
    showToast(d.saved ? 'Annonce sauvegardée' : 'Retiré des favoris', 'success');
  } else {
    showToast(d.error || 'Connexion requise', 'warning');
  }
};

// ── Lazy loading images ────────────────────────────────────────
if ('IntersectionObserver' in window) {
  const lazyImages = document.querySelectorAll('img[loading="lazy"]');
  const observer   = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const img = entry.target;
        if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
        observer.unobserve(img);
      }
    });
  }, { rootMargin: '200px' });
  lazyImages.forEach(img => observer.observe(img));
}

// ── Confirmation dialog helper ────────────────────────────────
window.confirmAction = function(message, callback) {
  if (confirm(message)) callback();
};

// ── Auto-hide alerts ──────────────────────────────────────────
document.querySelectorAll('.alert').forEach(el => {
  if (el.classList.contains('alert-success')) {
    setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, 5000);
  }
});
