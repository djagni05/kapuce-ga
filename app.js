

// ============================================================
// KAPUCE.G — Application principale
// ============================================================

// ============================================================
// LOGO COMPONENT
// ============================================================
const KapuceGLogo = {
  /*
   * Icône SVG : maison épurée, toit triangulaire + porte centrée
   * Fond géré par CSS (gradient animé), SVG en blanc pur
   */
  _svg: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <!-- Toit -->
    <path d="M2.5 10.5 L12 3 L21.5 10.5" stroke="rgba(255,255,255,.9)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    <!-- Corps -->
    <path d="M5 10.5 V20 C5 20.55 5.45 21 6 21 H18 C18.55 21 19 20.55 19 20 V10.5" fill="rgba(255,255,255,.9)"/>
    <!-- Porte -->
    <rect x="9.5" y="14" width="5" height="7" rx="1.5" fill="rgba(27,79,216,.55)"/>
    <!-- Fenêtre gauche -->
    <rect x="6" y="13" width="3" height="2.5" rx=".6" fill="rgba(255,255,255,.5)"/>
    <!-- Fenêtre droite -->
    <rect x="15" y="13" width="3" height="2.5" rx=".6" fill="rgba(255,255,255,.5)"/>
  </svg>`,

  /**
   * @param {boolean} dark   — Version fond sombre (footer, auth)
   * @param {string}  size   — 'sm' | 'md' | 'hero'
   */
  render(dark = false, size = 'md') {
    const sizeClass = size === 'hero' ? ' kapuce-logo-hero' : '';
    const darkClass = dark ? ' kapuce-logo-dark' : '';
    return `
      <a href="index.html" class="kapuce-logo-wrap${sizeClass}${darkClass}" aria-label="KAPUCE.G Gabon – Accueil">
        <div class="kapuce-logo-icon">${this._svg}</div>
        <div style="display:flex;align-items:baseline;gap:0;line-height:1">
          <span class="kapuce-logo-kam">KAPUCE</span><span class="kapuce-logo-a">.G</span>
        </div>
        <span class="kapuce-logo-tag">Gabon</span>
      </a>`;
  },

  /** Remplace chaque .kapuce-logo-placeholder par le rendu HTML du logo */
  injectAll() {
    document.querySelectorAll('.kapuce-logo-placeholder').forEach(el => {
      const dark = el.dataset.dark === 'true';
      const size = el.dataset.size  || 'md';
      const tmp  = document.createElement('span');
      tmp.innerHTML = this.render(dark, size);
      el.replaceWith(tmp.firstElementChild);
    });
  }
};

// ============================================================
// UTILITIES
// ============================================================
const KapuceGUtils = {
  uid() { return Date.now().toString(36) + Math.random().toString(36).substr(2, 9); },
  formatPrice(n) { return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA'; },
  timeAgo(ts) {
    const d = Date.now() - ts, m = Math.floor(d / 60000);
    if (m < 1) return 'À l\'instant';
    if (m < 60) return m + ' min';
    const h = Math.floor(m / 60);
    if (h < 24) return h + 'h';
    const days = Math.floor(h / 24);
    if (days === 1) return 'Hier';
    if (days < 30) return 'Il y a ' + days + 'j';
    return new Date(ts).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
  },
  generateReferralCode(name) {
    return 'KAPUCE-' + name.substr(0, 3).toUpperCase() + '-' + Math.random().toString(36).substr(2, 5).toUpperCase();
  },
  getParam(name) { return new URLSearchParams(window.location.search).get(name); },
  validateEmail(e) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e); },
  showToast(msg, type = 'info') {
    document.getElementById('kapuce-toast')?.remove();
    const t = document.createElement('div');
    t.id = 'kapuce-toast';
    t.className = `toast toast-${type}`;
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    t.innerHTML = `<span class="toast-icon">${icons[type] || 'ℹ'}</span><span>${msg}</span>`;
    document.body.appendChild(t);
    requestAnimationFrame(() => t.classList.add('show'));
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3500);
  }
};

// ============================================================
// CRYPTO — Chiffrement XOR+base64 pour les téléphones
// ============================================================
const KapuceGCrypto = {
  _k: 'KapG@Gabon#2025!',
  encode(s) {
    if (!s) return '';
    return btoa(s.split('').map((c, i) => String.fromCharCode(c.charCodeAt(0) ^ this._k.charCodeAt(i % this._k.length))).join(''));
  },
  decode(enc) {
    if (!enc) return '';
    try { return atob(enc).split('').map((c, i) => String.fromCharCode(c.charCodeAt(0) ^ this._k.charCodeAt(i % this._k.length))).join(''); }
    catch { return enc; }
  }
};

// ============================================================
// PHONE — Masquage par rôle (locataire ↔ propriétaire)
// ============================================================
const KapuceGPhone = {
  TENANTS: ['user', 'student'],
  OWNERS:  ['owner', 'agent'],

  canSee(viewerRole, targetRole) {
    if (viewerRole === 'admin') return true;
    if (this.OWNERS.includes(viewerRole)  && this.TENANTS.includes(targetRole)) return false;
    if (this.TENANTS.includes(viewerRole) && this.OWNERS.includes(targetRole))  return false;
    return true;
  },

  raw(user)  { return user?.phone ? KapuceGCrypto.decode(user.phone) : ''; },

  display(encodedPhone, viewerRole, targetRole) {
    if (!encodedPhone) return '—';
    if (!this.canSee(viewerRole, targetRole)) return '•••• •••• ••';
    return KapuceGCrypto.decode(encodedPhone) || '—';
  }
};

// ============================================================
// INDEXEDDB — Stockage vidéos (localStorage trop limité)
// ============================================================
const KapuceIDB = {
  _db: null,

  open() {
    if (this._db) return Promise.resolve(this._db);
    return new Promise((resolve, reject) => {
      const req = indexedDB.open('kapuce_media', 1);
      req.onupgradeneeded = e => {
        e.target.result.createObjectStore('videos', { keyPath: 'id' });
      };
      req.onsuccess  = e => { this._db = e.target.result; resolve(this._db); };
      req.onerror    = e => reject(e.target.error);
    });
  },

  async saveVideo(listingId, blob) {
    const db = await this.open();
    return new Promise((resolve, reject) => {
      const tx = db.transaction('videos', 'readwrite');
      tx.objectStore('videos').put({ id: listingId, blob, savedAt: Date.now() });
      tx.oncomplete = resolve;
      tx.onerror    = e => reject(e.target.error);
    });
  },

  async getVideoUrl(listingId) {
    const db = await this.open();
    return new Promise((resolve) => {
      const tx  = db.transaction('videos', 'readonly');
      const req = tx.objectStore('videos').get(listingId);
      req.onsuccess = e => {
        const blob = e.target.result?.blob;
        resolve(blob ? URL.createObjectURL(blob) : null);
      };
      req.onerror = () => resolve(null);
    });
  },

  async deleteVideo(listingId) {
    const db = await this.open();
    return new Promise((resolve) => {
      const tx = db.transaction('videos', 'readwrite');
      tx.objectStore('videos').delete(listingId);
      tx.oncomplete = resolve;
      tx.onerror    = resolve; // ignorer si inexistant
    });
  }
};

// ============================================================
// DATABASE LAYER
// ============================================================
const KapuceGDB = {
  _g(k) { try { return JSON.parse(localStorage.getItem('kapuce_' + k)); } catch { return null; } },
  _s(k, v) { try { localStorage.setItem('kapuce_' + k, JSON.stringify(v)); } catch(e) { console.error(e); } },

  getUsers() { return this._g('users') || []; },
  saveUsers(u) { this._s('users', u); },
  getUserById(id) { return this.getUsers().find(u => u.id === id) || null; },
  getUserByEmail(e) { return this.getUsers().find(u => u.email === e.toLowerCase()) || null; },
  saveUser(user) {
    const arr = this.getUsers(); const i = arr.findIndex(u => u.id === user.id);
    if (i >= 0) arr[i] = user; else arr.push(user); this.saveUsers(arr);
    const s = this.getSession(); if (s && s.id === user.id) this.saveSession(user);
  },

  getListings() { return this._g('listings') || []; },
  saveListings(l) { this._s('listings', l); },
  getListingById(id) { return this.getListings().find(l => l.id === id) || null; },
  saveListing(listing) {
    const arr = this.getListings(); const i = arr.findIndex(l => l.id === listing.id);
    if (i >= 0) arr[i] = listing; else arr.push(listing); this.saveListings(arr);
  },
  deleteListing(id) { this.saveListings(this.getListings().filter(l => l.id !== id)); },

  getConversations() { return this._g('conversations') || []; },
  saveConversations(c) { this._s('conversations', c); },
  getConversationById(id) { return this.getConversations().find(c => c.id === id) || null; },
  saveConversation(conv) {
    const arr = this.getConversations(); const i = arr.findIndex(c => c.id === conv.id);
    if (i >= 0) arr[i] = conv; else arr.push(conv); this.saveConversations(arr);
  },
  getMessages(convId) { const all = this._g('messages') || {}; return all[convId] || []; },
  saveMessage(convId, msg) {
    const all = this._g('messages') || {}; if (!all[convId]) all[convId] = [];
    all[convId].push(msg); this._s('messages', all);
  },
  markMessagesRead(convId, userId) {
    const all = this._g('messages') || {};
    if (all[convId]) all[convId] = all[convId].map(m => m.senderId !== userId ? { ...m, read: true } : m);
    this._s('messages', all);
  },

  getVerifications() { return this._g('verifications') || []; },
  saveVerifications(v) { this._s('verifications', v); },
  getVerificationByUserId(uid) { return this.getVerifications().find(v => v.userId === uid) || null; },
  saveVerification(v) {
    const arr = this.getVerifications(); const i = arr.findIndex(x => x.userId === v.userId);
    if (i >= 0) arr[i] = v; else arr.push(v); this.saveVerifications(arr);
  },

  getReviews() { return this._g('reviews') || []; },
  saveReview(r) { const arr = this.getReviews(); arr.push(r); this._s('reviews', arr); },
  getReviewsByListing(lid) { return this.getReviews().filter(r => r.listingId === lid); },

  getNotifications(uid) { const all = this._g('notifications') || {}; return all[uid] || []; },
  addNotification(uid, notif) {
    const all = this._g('notifications') || {};
    if (!all[uid]) all[uid] = [];
    all[uid].unshift({ ...notif, id: KapuceGUtils.uid(), createdAt: Date.now(), read: false });
    this._s('notifications', all);
  },
  markNotifsRead(uid) {
    const all = this._g('notifications') || {};
    if (all[uid]) all[uid] = all[uid].map(n => ({ ...n, read: true }));
    this._s('notifications', all);
  },

  getRentals() { return this._g('rentals') || []; },
  getRentalById(id) { return this.getRentals().find(r => r.id === id) || null; },
  saveRental(rental) {
    const arr = this.getRentals(); const i = arr.findIndex(r => r.id === rental.id);
    if (i >= 0) arr[i] = rental; else arr.push(rental); this._s('rentals', arr);
  },

  getSession() { return this._g('session'); },
  saveSession(u) { this._s('session', u); },
  clearSession() { localStorage.removeItem('kapuce_session'); },

  getReferrals() { return this._g('referrals') || {}; },
  getReferralByCode(code) { return this.getReferrals()[code] || null; },
  saveReferral(code, data) { const r = this.getReferrals(); r[code] = data; this._s('referrals', r); },

  getEscrows() { return this._g('escrows') || []; },
  getEscrowById(id) { return this.getEscrows().find(e => e.id === id) || null; },
  saveEscrow(escrow) {
    const arr = this.getEscrows(); const i = arr.findIndex(e => e.id === escrow.id);
    if (i >= 0) arr[i] = escrow; else arr.push(escrow); this._s('escrows', arr);
  },

  isSeeded() { return !!this._g('seeded'); },
  markSeeded() { this._s('seeded', true); },
  getVersion() { return this._g('version') || 0; },
  setVersion(v) { this._s('version', v); },

  // ── Configuration plateforme ──
  getPlatformConfig() {
    return this._g('platform_config') || {
      commissions_actives: false, taux_utilisateur: 3.00,
      taux_etudiant: 1.50, taux_proprietaire: -5.00, taux_agence: -7.00
    };
  },
  savePlatformConfig(c) { this._s('platform_config', Object.assign(this.getPlatformConfig(), c)); },

  // ── Plans d'abonnement ──
  getPlans() { return this._g('plans') || []; },
  getPlanById(id) { return this.getPlans().find(p => p.id === id) || null; },
  savePlan(plan) {
    const arr = this.getPlans(); const i = arr.findIndex(p => p.id === plan.id);
    if (i >= 0) arr[i] = plan; else arr.push(plan); this._s('plans', arr);
  },

  // ── Abonnements utilisateurs ──
  getSubscriptions() { return this._g('subscriptions') || []; },
  getUserSubscription(userId) {
    const sub = this.getSubscriptions().find(s => s.userId === userId && s.statut === 'active');
    return sub ? { ...sub, plan: this.getPlanById(sub.planId) } : null;
  },
  saveUserSubscription(sub) {
    const arr = this.getSubscriptions(); const i = arr.findIndex(s => s.id === sub.id);
    if (i >= 0) arr[i] = sub; else arr.push(sub); this._s('subscriptions', arr);
  },

  // ── Annonces sponsorisées ──
  getSponsoredListings() {
    const now = Date.now();
    return (this._g('sponsored') || []).filter(s => s.actif && s.dateFin > now);
  },
  getAllSponsored() { return this._g('sponsored') || []; },
  saveSponsoredListing(s) {
    const arr = this._g('sponsored') || []; const i = arr.findIndex(x => x.id === s.id);
    if (i >= 0) arr[i] = s; else arr.push(s); this._s('sponsored', arr);
  },

  // ── Transactions Kapuce (commissions) ──
  getKapuceTransactions() { return this._g('kapuce_txns') || []; },
  saveKapuceTransaction(t) {
    const arr = this.getKapuceTransactions(); arr.push(t); this._s('kapuce_txns', arr);
  },

  // ── Demandes de badge vérifié ──
  getBadgeRequests() { return this._g('badge_reqs') || []; },
  saveBadgeRequest(r) {
    const arr = this.getBadgeRequests(); const i = arr.findIndex(x => x.id === r.id);
    if (i >= 0) arr[i] = r; else arr.push(r); this._s('badge_reqs', arr);
  }
};

// ============================================================
// MONETIZATION MODULE
// ============================================================
const KapuceGMonetization = {

  getConfig() { return KapuceGDB.getPlatformConfig(); },

  // Commission asymétrique : tenant paie +X%, propriétaire/agence reçoit -Y%
  calcCommission(basePrice, tenantRole, ownerRole) {
    const cfg = this.getConfig();
    if (!cfg.commissions_actives) {
      return { basePrice, tenantFee: 0, tenantPays: basePrice, ownerReceives: basePrice, kapuceEarns: 0, tenantRate: 0, ownerRate: 0 };
    }
    const tenantRate = (tenantRole === 'student') ? cfg.taux_etudiant : cfg.taux_utilisateur;
    const ownerRate  = (ownerRole  === 'agent')   ? cfg.taux_agence   : cfg.taux_proprietaire;

    const tenantFee     = Math.round(basePrice * tenantRate / 100);
    const tenantPays    = basePrice + tenantFee;
    const ownerDeduct   = Math.round(basePrice * Math.abs(ownerRate) / 100);
    const ownerReceives = basePrice - ownerDeduct;
    const kapuceEarns   = tenantFee + ownerDeduct;

    return { basePrice, tenantFee, tenantPays, ownerReceives, kapuceEarns, tenantRate, ownerRate };
  },

  // Vérifie si l'utilisateur peut créer une nouvelle annonce selon son plan
  canCreateListing(userId) {
    const sub = KapuceGDB.getUserSubscription(userId);
    const maxAnnonces = sub?.plan?.max_annonces ?? 2; // plan Gratuit = 2 par défaut
    if (maxAnnonces === -1) return true;
    const active = KapuceGDB.getListings().filter(l => l.ownerId === userId && l.status === 'active').length;
    return active < maxAnnonces;
  },

  getUserPlan(userId) {
    return KapuceGDB.getUserSubscription(userId)?.plan || null;
  },

  isListingSponsored(listingId) {
    return KapuceGDB.getSponsoredListings().some(s => s.annonceId === listingId);
  },

  getSponsoredListingsForDisplay() {
    return KapuceGDB.getSponsoredListings();
  },

  // Enregistre une transaction Kapuce
  recordTransaction(reservationId, calc) {
    if (calc.kapuceEarns <= 0) return null;
    const t = {
      id: KapuceGUtils.uid(), reservationId,
      montantTotal: calc.tenantPays,
      commissionLocataire: calc.tenantRate,
      commissionProprietaire: calc.ownerRate,
      totalKapuce: calc.kapuceEarns,
      statut: 'pending', createdAt: Date.now()
    };
    KapuceGDB.saveKapuceTransaction(t);
    return t;
  },

  // Stats revenus pour le dashboard admin
  getRevenueStats() {
    const txns    = KapuceGDB.getKapuceTransactions().filter(t => t.statut === 'completed');
    const subs    = KapuceGDB.getSubscriptions().filter(s => s.statut === 'active');
    const plans   = KapuceGDB.getPlans();
    const allSpon = KapuceGDB.getAllSponsored();
    const badges  = KapuceGDB.getBadgeRequests().filter(r => r.statut === 'approved');

    const totalCommissions   = txns.reduce((s, t) => s + (t.totalKapuce || 0), 0);
    const totalSubscriptions = subs.reduce((s, sub) => {
      const p = plans.find(p => p.id === sub.planId);
      return s + (p?.prix || 0);
    }, 0);
    const totalSponsored = allSpon.reduce((s, sp) => s + (sp.prixFcfa || 0), 0);
    const totalBadges    = badges.length * 10000;

    const now = new Date();
    const monthlyRevenue = Array.from({ length: 12 }, (_, m) =>
      txns.filter(t => { const d = new Date(t.createdAt); return d.getFullYear() === now.getFullYear() && d.getMonth() === m; })
          .reduce((s, t) => s + (t.totalKapuce || 0), 0)
    );

    return {
      totalCommissions, totalSubscriptions, totalSponsored, totalBadges,
      totalRevenue: totalCommissions + totalSubscriptions + totalSponsored + totalBadges,
      transactionsCount: txns.length,
      activeSubscriptions: subs.length,
      monthlyRevenue,
      subscriptionsByPlan: plans.map(p => ({
        name: p.nom, prix: p.prix, count: subs.filter(s => s.planId === p.id).length
      }))
    };
  },

  // Demande de badge vérifié (10 000 FCFA)
  requestBadge(userId) {
    const existing = KapuceGDB.getBadgeRequests().find(r => r.userId === userId && r.statut !== 'rejected');
    if (existing) return { success: false, error: 'Une demande est déjà en cours ou approuvée.' };
    const req = { id: KapuceGUtils.uid(), userId, statut: 'pending', createdAt: Date.now() };
    KapuceGDB.saveBadgeRequest(req);
    const admin = KapuceGDB.getUsers().find(u => u.role === 'admin');
    if (admin) KapuceGDB.addNotification(admin.id, { type: 'info', title: '🔰 Demande badge vérifié', message: `${KapuceGDB.getUserById(userId)?.name} demande un badge vérifié (10 000 FCFA).` });
    return { success: true };
  },

  // Sponsoriser une annonce
  sponsorListing(listingId, userId, dureeDays) {
    const prix = dureeDays === 3 ? 2000 : dureeDays === 7 ? 3500 : 5000;
    const s = {
      id: KapuceGUtils.uid(), annonceId: listingId, userId,
      dureeDays, prixFcfa: prix,
      dateDebut: Date.now(), dateFin: Date.now() + dureeDays * 86400000,
      actif: true, createdAt: Date.now()
    };
    KapuceGDB.saveSponsoredListing(s);
    const listing = KapuceGDB.getListingById(listingId);
    if (listing) { listing.sponsorise = true; KapuceGDB.saveListing(listing); }
    return s;
  }
};

// ============================================================
// AUTH MODULE
// ============================================================
const KapuceGAuth = {
  currentUser: null,
  init() {
    this.currentUser = KapuceGDB.getSession();
    this._updateNav();
  },

  register(data) {
    if (!data.name || !data.email || !data.password || !data.role)
      return { success: false, error: 'Tous les champs obligatoires doivent être remplis.' };
    if (!KapuceGUtils.validateEmail(data.email))
      return { success: false, error: 'Adresse email invalide.' };
    if (data.password.length < 6)
      return { success: false, error: 'Le mot de passe doit contenir au moins 6 caractères.' };
    if (KapuceGDB.getUserByEmail(data.email))
      return { success: false, error: 'Cette adresse email est déjà utilisée.' };

    // Roles nécessitant validation admin
    const PENDING_ROLES = ['owner', 'agent', 'student'];
    const needsValidation = PENDING_ROLES.includes(data.role);
    const status = needsValidation ? 'pending' : 'active';

    const referralCode = KapuceGUtils.generateReferralCode(data.name);
    const user = {
      id: KapuceGUtils.uid(), name: data.name, email: data.email.toLowerCase(),
      password: btoa(data.password),
      phone: data.phone ? KapuceGCrypto.encode(data.phone) : '',
      role: data.role,
      avatar: null, bio: '', verified: false,
      active: !needsValidation,
      status,
      agencyName: data.role === 'agent' ? (data.agencyName || '') : null,
      referralCode, referredBy: data.referralCode || null,
      referralCount: 0, rewardPoints: 0, isAmbassador: false,
      studentData: data.role === 'student' ? {
        verified: false, verificationStatus: 'not-submitted',
        university: data.university || '', studentId: data.studentId || null
      } : null,
      createdAt: Date.now(), lastLogin: needsValidation ? null : Date.now()
    };
    KapuceGDB.saveUser(user);
    KapuceGDB.saveReferral(referralCode, { userId: user.id, uses: [], rewards: [] });

    // Notifier l'admin d'une nouvelle inscription en attente
    if (needsValidation) {
      const adminId = KapuceGDB.getUsers().find(u => u.role === 'admin')?.id;
      if (adminId) {
        const roleLabels = { owner: 'Propriétaire', agent: 'Agence', student: 'Étudiant' };
        KapuceGDB.addNotification(adminId, {
          type: 'warning',
          title: '🆕 Nouveau compte en attente',
          message: `${user.name} (${roleLabels[user.role] || user.role}) vient de s'inscrire et attend votre validation.`
        });
      }
    }

    if (data.referralCode && !needsValidation) {
      const ref = KapuceGDB.getReferralByCode(data.referralCode);
      if (ref) {
        ref.uses.push({ userId: user.id, date: Date.now() });
        KapuceGDB.saveReferral(data.referralCode, ref);
        const referrer = KapuceGDB.getUserById(ref.userId);
        if (referrer) {
          referrer.referralCount = (referrer.referralCount || 0) + 1;
          const pts = referrer.referralCount >= 10 ? 500 : referrer.referralCount >= 5 ? 200 : 50;
          referrer.rewardPoints = (referrer.rewardPoints || 0) + pts;
          KapuceGDB.saveUser(referrer);
          KapuceGDB.addNotification(referrer.id, {
            type: 'referral', title: 'Nouveau parrainage !',
            message: `${user.name} a rejoint KAPUCE.G avec votre code. +${pts} points gagnés !`
          });
        }
      }
    }

    if (!needsValidation) {
      KapuceGDB.saveSession(user); this.currentUser = user; this._updateNav();
    }
    return { success: true, user, pending: needsValidation };
  },

  login(email, password) {
    const user = KapuceGDB.getUserByEmail(email);
    if (!user) return { success: false, error: 'Aucun compte trouvé avec cet email.' };
    if (user.password !== btoa(password)) return { success: false, error: 'Mot de passe incorrect.' };
    if (user.status === 'pending') return { success: false, error: 'Votre compte est en attente de validation par notre équipe. Vous serez notifié sous 24–48h.', pending: true };
    if (user.status === 'rejected') return { success: false, error: 'Votre demande de compte a été refusée. Contactez le support pour plus d\'informations.' };
    if (!user.active) return { success: false, error: 'Ce compte a été suspendu.' };
    user.lastLogin = Date.now(); KapuceGDB.saveUser(user);
    KapuceGDB.saveSession(user); this.currentUser = user; this._updateNav();
    return { success: true, user };
  },

  logout() { KapuceGDB.clearSession(); this.currentUser = null; window.location.href = 'index.html'; },
  isLoggedIn() { return !!this.currentUser; },
  isAdmin() { return this.currentUser?.role === 'admin'; },
  isStudent() { return this.currentUser?.role === 'student'; },
  isVerifiedStudent() { return this.isStudent() && this.currentUser?.studentData?.verified; },

  requireAuth() {
    if (!this.isLoggedIn()) {
      window.location.href = 'auth.html?redirect=' + encodeURIComponent(window.location.href);
      return false;
    }
    return true;
  },
  requireAdmin() {
    if (!this.isAdmin()) { window.location.href = 'index.html'; return false; }
    return true;
  },

  canPublish() {
    const r = this.currentUser?.role;
    return r === 'admin' || r === 'owner' || r === 'agent';
  },

  requirePublisher() {
    if (!this.isLoggedIn()) {
      window.location.href = 'auth.html?redirect=' + encodeURIComponent(window.location.href);
      return false;
    }
    if (!this.canPublish()) {
      KapuceGUtils.showToast('Seuls les propriétaires et agences peuvent publier des annonces.', 'warning');
      setTimeout(() => { window.location.href = 'index.html'; }, 2000);
      return false;
    }
    return true;
  },

  _updateNav() {
    const nav = document.getElementById('nav-auth');
    if (!nav) return;
    if (this.currentUser) {
      const unread = KapuceGDB.getNotifications(this.currentUser.id).filter(n => !n.read).length;
      const convs = (KapuceGDB.getConversations ? KapuceGDB.getConversations() : [])
        .filter(c => c.participants && c.participants.includes(this.currentUser.id));
      const unreadMsgs = convs.reduce((total, c) => {
        const msgs = KapuceGDB.getMessages ? KapuceGDB.getMessages(c.id) : [];
        return total + msgs.filter(m => m.senderId !== this.currentUser.id && !m.read).length;
      }, 0);
      const canPub = this.canPublish();
      nav.innerHTML = `
        ${canPub ? `<a href="post-listing.html" class="btn btn-primary btn-sm" style="border-radius:var(--radius-full)">
          <i class="fa-solid fa-plus"></i> Publier
        </a>` : ''}
        <a href="messages.html" class="nav-icon" title="Messages" style="position:relative">
          <i class="fa-regular fa-comment-dots"></i>${unreadMsgs > 0 ? `<span class="badge-dot">${unreadMsgs > 9 ? '9+' : unreadMsgs}</span>` : ''}
        </a>
        <a href="dashboard.html" class="nav-icon" title="Notifications" style="position:relative">
          <i class="fa-regular fa-bell"></i>${unread > 0 ? `<span class="badge-dot">${unread}</span>` : ''}
        </a>
        <div class="nav-user-wrap">
          <button class="nav-avatar-btn" onclick="toggleUserMenu()">
            <div class="avatar-sm">${this.currentUser.name.charAt(0)}</div>
            <span>${this.currentUser.name.split(' ')[0]}</span>
            <i class="fa-solid fa-chevron-down fa-xs" style="color:var(--muted)"></i>
          </button>
          <div class="user-drop" id="user-drop">
            <div style="padding:.6rem .85rem .3rem;font-size:.75rem;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em">Mon compte</div>
            <a href="dashboard.html"><i class="fa-solid fa-gauge-high" style="color:var(--blue)"></i> Tableau de bord</a>
            ${canPub ? '<a href="post-listing.html"><i class="fa-solid fa-plus" style="color:var(--green)"></i> Publier une annonce</a>' : ''}
            <a href="messages.html"><i class="fa-regular fa-comment-dots" style="color:var(--blue)"></i> Messages ${unreadMsgs > 0 ? `<span class="badge badge-blue" style="margin-left:auto;font-size:.65rem">${unreadMsgs > 9 ? '9+' : unreadMsgs}</span>` : ''}</a>
            ${this.currentUser.role === 'student' ? '<a href="student.html"><i class="fa-solid fa-graduation-cap" style="color:var(--green)"></i> Espace Étudiant</a>' : ''}
            ${this.isAdmin() ? '<a href="admin.html"><i class="fa-solid fa-shield-halved" style="color:var(--yellow)"></i> Administration</a>' : ''}
            <hr>
            <a href="#" onclick="KapuceGAuth.logout()" style="color:var(--red)"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
          </div>
        </div>`;
    } else {
      nav.innerHTML = `
        <a href="auth.html?mode=login" class="btn btn-ghost btn-sm">Connexion</a>
        <a href="auth.html?mode=register" class="btn btn-primary btn-sm">Inscription gratuite</a>`;
    }
  }
};

// ============================================================
// LISTINGS MODULE
// ============================================================
const KapuceGListings = {
  TYPES: {
    'house-rent':   { label: 'Location Maison',   icon: 'fa-house',              period: '/mois', cat: 'housing', color: '#EFF6FF' },
    'house-sale':   { label: 'Vente Maison',       icon: 'fa-house-chimney',      period: '',      cat: 'housing', color: '#F0FDF4' },
    'land':         { label: 'Terrain',            icon: 'fa-mountain-sun',       period: '',      cat: 'housing', color: '#FEF3C7' },
    'car-rent':     { label: 'Location Voiture',   icon: 'fa-car',                period: '/jour', cat: 'vehicle', color: '#FFF7ED' },
    'car-sale':     { label: 'Vente Voiture',      icon: 'fa-car-side',           period: '',      cat: 'vehicle', color: '#FDF4FF' },
    'student-room': { label: 'Chambre Étudiant',   icon: 'fa-graduation-cap',     period: '/mois', cat: 'student', color: '#D1FAE5' },
    'colocation':   { label: 'Colocation',         icon: 'fa-people-roof',        period: '/pers/mois', cat: 'student', color: '#F5F3FF' },
  },

  COLOC_GENDER: {
    'mixed':       { label: 'Mixte',         icon: 'fa-venus-mars',   color: '#7C3AED' },
    'female-only': { label: 'Femmes uniquement', icon: 'fa-venus',   color: '#DB2777' },
    'male-only':   { label: 'Hommes uniquement', icon: 'fa-mars',    color: '#2563EB' },
  },

  SHARED_SPACES: {
    'cuisine':       { label: 'Cuisine',     icon: 'fa-kitchen-set' },
    'salon':         { label: 'Salon',       icon: 'fa-couch' },
    'salle-de-bain': { label: 'Salle de bain', icon: 'fa-bath' },
    'wifi':          { label: 'WiFi',        icon: 'fa-wifi' },
    'parking':       { label: 'Parking',     icon: 'fa-car' },
    'terrasse':      { label: 'Terrasse',    icon: 'fa-sun' },
    'machine-a-laver':{ label: 'Lave-linge', icon: 'fa-jug-detergent' },
  },
  CITIES: ['Libreville', 'Port-Gentil', 'Franceville', 'Oyem', 'Moanda', 'Lambaréné', 'Tchibanga', 'Koulamoutou'],
  UNIVERSITIES: ['Université Omar Bongo (UOB)', 'USTM - Masuku', 'ENSET', 'Institut National des Sciences de Gestion (INSG)', 'École Normale Supérieure (ENS)'],

  search(query, filters = {}) {
    let ls = KapuceGDB.getListings().filter(l => l.status === 'active');
    if (query) {
      const q = query.toLowerCase();
      ls = ls.filter(l => l.title?.toLowerCase().includes(q) || l.description?.toLowerCase().includes(q) || l.city?.toLowerCase().includes(q) || l.district?.toLowerCase().includes(q));
    }
    if (filters.type) ls = ls.filter(l => l.type === filters.type);
    if (filters.city) ls = ls.filter(l => l.city === filters.city);
    if (filters.minPrice) ls = ls.filter(l => l.price >= +filters.minPrice);
    if (filters.maxPrice) ls = ls.filter(l => l.price <= +filters.maxPrice);
    if (filters.studentOnly) ls = ls.filter(l => l.studentFriendly || l.studentDeal || l.type === 'student-room' || l.type === 'colocation');
    if (filters.furnished) ls = ls.filter(l => l.furnished);
    if (filters.cat) {
      const types = Object.entries(this.TYPES).filter(([,v]) => v.cat === filters.cat).map(([k]) => k);
      ls = ls.filter(l => types.includes(l.type));
    }
    switch (filters.sort) {
      case 'price-asc': ls.sort((a, b) => a.price - b.price); break;
      case 'price-desc': ls.sort((a, b) => b.price - a.price); break;
      case 'newest': ls.sort((a, b) => b.createdAt - a.createdAt); break;
      case 'popular': ls.sort((a, b) => b.views - a.views); break;
      default: ls.sort((a, b) => (b.featured ? 1 : 0) - (a.featured ? 1 : 0) || b.createdAt - a.createdAt);
    }
    return ls;
  },

  create(data, userId) {
    if (!KapuceGMonetization.canCreateListing(userId)) {
      const sub  = KapuceGDB.getUserSubscription(userId);
      const plan = sub?.plan;
      const max  = plan?.max_annonces ?? 2;
      throw new Error(`Limite atteinte (${max} annonce${max > 1 ? 's' : ''} max sur votre plan ${plan?.nom || 'Gratuit'}). Passez au plan supérieur pour publier davantage.`);
    }
    const isVerifiedStudent = KapuceGAuth.isVerifiedStudent?.() || false;
    const sponsorise = KapuceGMonetization.isListingSponsored(data.id || '');
    const listing = {
      id: KapuceGUtils.uid(), ...data, ownerId: userId,
      status: 'active', views: 0, saves: [], featured: false,
      sponsorise: false, badgeVerifie: KapuceGDB.getUserById(userId)?.badge_verifie || false,
      createdAt: Date.now(), updatedAt: Date.now()
    };
    KapuceGDB.saveListing(listing);
    return listing;
  },

  incrementView(id) {
    const l = KapuceGDB.getListingById(id);
    if (l) { l.views = (l.views || 0) + 1; KapuceGDB.saveListing(l); }
  },

  toggleSave(listingId, userId) {
    const l = KapuceGDB.getListingById(listingId); if (!l) return false;
    const i = l.saves.indexOf(userId);
    if (i >= 0) l.saves.splice(i, 1); else l.saves.push(userId);
    KapuceGDB.saveListing(l); return i < 0;
  },

  isSaved(listingId, userId) { return KapuceGDB.getListingById(listingId)?.saves?.includes(userId) || false; },

  card(l, uid = null) {
    const type  = this.TYPES[l.type] || { label: l.type, icon: 'fa-home', period: '', color: '#EFF6FF' };
    const saved = uid ? this.isSaved(l.id, uid) : false;
    const desc  = l.description ? l.description.substring(0, 80) + (l.description.length > 80 ? '…' : '') : '';
    const views = l.views || 0;
    const isColoc = l.type === 'colocation';
    const genderInfo = isColoc && l.colocGender ? (this.COLOC_GENDER[l.colocGender] || null) : null;
    const placeholder = `
      <div class="img-placeholder" style="background:linear-gradient(135deg,${type.color || '#EFF6FF'},#fff)">
        <i class="fa-solid ${type.icon}" style="font-size:3.2rem;opacity:.35"></i>
      </div>`;
    return `
      <article class="listing-card${l.featured ? ' card-featured' : ''}${isColoc ? ' card-coloc' : ''}" onclick="window.location='listing-detail.html?id=${l.id}'">
        <div class="card-img">
          ${l.images?.length ? `<img src="${l.images[0]}" alt="${l.title}" loading="lazy">` : placeholder}
          <div class="card-badges">
            ${l.featured ? '<span class="badge badge-gold"><i class="fa-solid fa-star fa-xs"></i> Vedette</span>' : ''}
            ${isColoc ? '<span class="badge badge-coloc"><i class="fa-solid fa-people-roof fa-xs"></i> Colocation</span>' : ''}
            ${l.studentDeal && !isColoc ? '<span class="badge badge-student"><i class="fa-solid fa-graduation-cap fa-xs"></i> Deal Étudiant</span>' : ''}
            ${l.studentFriendly && !l.studentDeal && !isColoc ? '<span class="badge badge-green"><i class="fa-solid fa-check fa-xs"></i> Étudiant OK</span>' : ''}
          </div>
          ${genderInfo ? `<div class="card-gender-chip" style="background:${genderInfo.color}"><i class="fa-solid ${genderInfo.icon}"></i> ${genderInfo.label}</div>` : ''}
          ${uid ? `<button class="save-btn${saved ? ' saved' : ''}" onclick="event.stopPropagation();saveListing('${l.id}')" title="${saved ? 'Retirer des favoris' : 'Sauvegarder'}">
            <i class="fa-${saved ? 'solid' : 'regular'} fa-heart"></i></button>` : ''}
        </div>
        <div class="card-body">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.4rem">
            <p class="card-type"><i class="fa-solid ${type.icon}"></i> ${type.label}</p>
            ${views > 0 ? `<span style="font-size:.7rem;color:var(--muted);display:flex;align-items:center;gap:.2rem"><i class="fa-regular fa-eye"></i> ${views}</span>` : ''}
          </div>
          <h3 class="card-title">${l.title}</h3>
          <p class="card-loc"><i class="fa-solid fa-location-dot" style="color:var(--coral)"></i> ${l.district ? l.district + ', ' : ''}${l.city}</p>
          ${desc ? `<p style="font-size:.78rem;color:var(--muted);line-height:1.45;margin-bottom:.6rem;display:-webkit-box;-webkit-line-clamp:2;line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">${desc}</p>` : ''}
          ${isColoc && (l.roomsAvailable || l.totalRooms) ? `
          <div class="coloc-info-strip">
            <span><i class="fa-solid fa-people-group"></i> ${l.roomsAvailable || '?'}/${l.totalRooms || '?'} places</span>
            ${l.distanceToUniversity ? `<span><i class="fa-solid fa-graduation-cap"></i> ${l.distanceToUniversity}</span>` : ''}
          </div>` : ''}
          <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-top:auto;padding-top:.6rem;border-top:1px solid var(--border)">
            <div>
              <span class="price-main">${KapuceGUtils.formatPrice(l.price)}</span>
              ${type.period ? `<span class="price-period">${type.period}</span>` : ''}
            </div>
            <span style="font-size:.72rem;color:var(--muted)">${KapuceGUtils.timeAgo(l.createdAt)}</span>
          </div>
          ${!isColoc && (l.bedrooms || l.bathrooms || l.area || l.year) ? `
          <div class="card-meta" style="border-top:none;padding-top:.5rem;margin-top:.5rem">
            ${l.bedrooms ? `<span><i class="fa-solid fa-bed"></i> ${l.bedrooms} ch.</span>` : ''}
            ${l.bathrooms ? `<span><i class="fa-solid fa-bath"></i> ${l.bathrooms} sdb</span>` : ''}
            ${l.area ? `<span><i class="fa-solid fa-ruler-combined"></i> ${l.area} m²</span>` : ''}
            ${l.year ? `<span><i class="fa-solid fa-calendar-days"></i> ${l.year}</span>` : ''}
            ${l.furnished ? `<span style="color:var(--green)"><i class="fa-solid fa-couch"></i> Meublé</span>` : ''}
          </div>` : ''}
        </div>
      </article>`;
  },

  grid(listings, el, uid = null) {
    if (!el) return;
    if (!listings.length) {
      el.innerHTML = `
        <div class="empty-state" style="grid-column:1/-1">
          <div class="empty-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
          <h3>Aucune annonce trouvée</h3>
          <p>Essayez de modifier vos filtres ou vos critères de recherche</p>
          <a href="listings.html" class="btn btn-outline btn-sm">Voir toutes les annonces</a>
        </div>`;
      return;
    }
    el.innerHTML = listings.map(l => this.card(l, uid)).join('');
  }
};

// ============================================================
// MESSAGING MODULE
// ============================================================
// ============================================================
// FILTRE DE MESSAGERIE — Protection anti-contournement
// ============================================================
const KapuceGFilter = {

  // ── Patterns de détection ──
  PATTERNS: [
    // Téléphones gabonais : 077, 066, 060, 074, etc.
    { id: 'phone_ga',  rx: /(\+?241[\s.\-]?)?(0[67][0-9][\s.\-]?[0-9]{2}[\s.\-]?[0-9]{2}[\s.\-]?[0-9]{2})/gi,  label: 'numéro de téléphone gabonais' },
    // Téléphones africains génériques : +225, +237, +242, +33, etc.
    { id: 'phone_intl', rx: /(\+|00)[1-9][0-9]{6,14}/g,                                                            label: 'numéro de téléphone international' },
    // Suites de chiffres ressemblant à un numéro (7+ chiffres groupés)
    { id: 'phone_raw',  rx: /\b(0[67]\d[\s.\-]?\d{2}[\s.\-]?\d{2}[\s.\-]?\d{2})\b/g,                             label: 'numéro de téléphone' },
    // WhatsApp
    { id: 'whatsapp',   rx: /wa\.me\/[^\s]*/gi,                                                                     label: 'lien WhatsApp (wa.me)' },
    { id: 'whatsapp2',  rx: /whatsapp\.com\/[^\s]*/gi,                                                              label: 'lien WhatsApp' },
    { id: 'whatsapp3',  rx: /\bwhatsapp\b.*?\d{6,}/gi,                                                              label: 'contact WhatsApp' },
    // Emails
    { id: 'email',      rx: /[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/g,                                  label: 'adresse email' },
    // Liens externes (http, https, www)
    { id: 'url',        rx: /https?:\/\/[^\s]+/gi,                                                                   label: 'lien externe' },
    { id: 'www',        rx: /\bwww\.[a-z0-9\-]+\.[a-z]{2,}[^\s]*/gi,                                              label: 'lien externe (www)' },
    // Réseaux sociaux populaires
    { id: 'social',     rx: /\b(t\.me|telegram\.me|instagram\.com|facebook\.com|tiktok\.com|snapchat\.com)\b/gi,    label: 'lien réseau social' },
    // Telegram username (@xxx avec format typique)
    { id: 'telegram',   rx: /@[a-zA-Z][a-zA-Z0-9_]{4,}(?!\.[a-zA-Z])/g,                                           label: 'identifiant Telegram/réseau social' },
  ],

  // ── Analyser un texte ──
  // Retourne { safe, violations, cleaned }
  scan(text) {
    if (!text) return { safe: true, violations: [], cleaned: text };
    const violations = [];
    let cleaned = text;

    for (const p of this.PATTERNS) {
      const matches = text.match(p.rx);
      if (matches) {
        violations.push({ id: p.id, label: p.label, matches });
        cleaned = cleaned.replace(p.rx, '[Contact masqué par KAPUCE.G]');
      }
    }

    return { safe: violations.length === 0, violations, cleaned };
  },

  // ── Logger une tentative ──
  log(senderId, content, violations) {
    const logs = JSON.parse(localStorage.getItem('kapuce_filter_logs') || '[]');
    logs.unshift({
      id:         KapuceGUtils.uid(),
      senderId,
      senderName: KapuceGDB.getUserById(senderId)?.name || '?',
      content,
      violations: violations.map(v => v.label),
      matches:    violations.flatMap(v => v.matches),
      timestamp:  Date.now()
    });
    // Garder max 500 entrées
    if (logs.length > 500) logs.splice(500);
    localStorage.setItem('kapuce_filter_logs', JSON.stringify(logs));
  },

  // ── Récupérer les logs (pour l'admin) ──
  getLogs() {
    return JSON.parse(localStorage.getItem('kapuce_filter_logs') || '[]');
  },

  // ── Message d'avertissement formaté ──
  warningMessage(violations) {
    const types = [...new Set(violations.map(v => v.label))].join(', ');
    return `⚠️ Message bloqué : votre message contient un ${types}. Échangez vos coordonnées uniquement après avoir finalisé la transaction sur KAPUCE.G.`;
  }
};

const KapuceGMsg = {
  getAdminId() {
    return KapuceGDB.getUsers().find(u => u.role === 'admin')?.id || null;
  },

  getOrCreate(senderId, receiverId, listingId) {
    let conv = KapuceGDB.getConversations().find(c =>
      c.listingId === listingId && c.participants.includes(senderId) && c.participants.includes(receiverId)
    );
    if (!conv) {
      conv = { id: KapuceGUtils.uid(), participants: [senderId, receiverId], listingId, lastMessage: null, lastAt: Date.now(), createdAt: Date.now() };
      KapuceGDB.saveConversation(conv);
    }
    return conv;
  },

  // Route contact request through admin — stores ownerId for admin reference
  getOrCreateViaAdmin(buyerId, listingId, ownerId) {
    const adminId = this.getAdminId();
    if (!adminId) return null;
    let conv = KapuceGDB.getConversations().find(c =>
      c.listingId === listingId && c.participants.includes(buyerId) && c.participants.includes(adminId)
    );
    if (!conv) {
      conv = { id: KapuceGUtils.uid(), participants: [buyerId, adminId], listingId, ownerId, lastMessage: null, lastAt: Date.now(), createdAt: Date.now(), mediated: true };
      KapuceGDB.saveConversation(conv);
    } else if (!conv.ownerId) {
      conv.ownerId = ownerId;
      KapuceGDB.saveConversation(conv);
    }
    return conv;
  },

  send(convId, senderId, content) {
    // ── COUCHE 2 : vérification côté "backend" avant enregistrement ──
    const raw = content.trim();
    const { safe, violations, cleaned } = KapuceGFilter.scan(raw);

    if (!safe) {
      // Logger la tentative
      KapuceGFilter.log(senderId, raw, violations);
      // Enregistrer le message avec contenu masqué
      content = cleaned;
    }

    const msg = { id: KapuceGUtils.uid(), convId, senderId, content, timestamp: Date.now(), read: false, filtered: !safe };
    KapuceGDB.saveMessage(convId, msg);
    const conv = KapuceGDB.getConversationById(convId);
    if (conv) {
      const preview = content.substring(0, 60) + (content.length > 60 ? '…' : '');
      conv.lastMessage = preview; conv.lastAt = Date.now(); KapuceGDB.saveConversation(conv);
      const otherId = conv.participants.find(p => p !== senderId);
      const sender = KapuceGDB.getUserById(senderId);
      if (otherId && sender) {
        KapuceGDB.addNotification(otherId, { type: 'message', title: 'Nouveau message', message: `${sender.name}: ${preview}`, link: `messages.html?conv=${convId}` });
      }
    }
    return { msg, filtered: !safe, violations };
  },

  getUserConvs(userId) {
    return KapuceGDB.getConversations()
      .filter(c => c.participants.includes(userId))
      .sort((a, b) => b.lastAt - a.lastAt)
      .map(conv => {
        const otherId = conv.participants.find(p => p !== userId);
        const msgs = KapuceGDB.getMessages(conv.id);
        return { ...conv, other: KapuceGDB.getUserById(otherId), listing: KapuceGDB.getListingById(conv.listingId), unread: msgs.filter(m => m.senderId !== userId && !m.read).length };
      });
  },

  // Build a commission-aware introductory message for direct tenant↔owner conversations
  buildPriceMessage(listing, tenantRole, ownerRole, intent = 'interest') {
    const commCalc = KapuceGMonetization.calcCommission(listing.price, tenantRole, ownerRole);
    const cfg = KapuceGMonetization.getConfig();
    const period = KapuceGListings.TYPES?.[listing.type]?.period || '';
    const fmt = v => KapuceGUtils.formatPrice(v);

    let msg = intent === 'visit'
      ? `Bonjour ! Je viens de faire une demande de visite pour "${listing.title}".\n\n`
      : `Bonjour ! Je suis intéressé(e) par votre annonce "${listing.title}".\n\n`;

    msg += `Prix de l'annonce : ${fmt(listing.price)} FCFA${period ? ' ' + period : ''}`;

    if (cfg.commissions_actives) {
      if (commCalc.tenantFee > 0) {
        msg += `\nFrais de service (${commCalc.tenantRate}%) : +${fmt(commCalc.tenantFee)} FCFA`;
        msg += `\nTotal à ma charge : ${fmt(commCalc.tenantPays)} FCFA`;
      }
      if (commCalc.ownerReceives !== listing.price) {
        msg += `\nMontant reçu par le propriétaire : ${fmt(commCalc.ownerReceives)} FCFA`;
      }
    }

    msg += intent === 'visit'
      ? '\n\nPouvez-vous me confirmer un créneau de visite ?'
      : '\n\nPouvez-vous confirmer la disponibilité pour une visite ?';
    return msg;
  },

  // Open or reuse a direct tenant↔owner conversation, send intro if new
  openDirectWithOwner(tenantId, ownerId, listing, intent = 'interest') {
    const tenant = KapuceGDB.getUserById(tenantId);
    const owner  = KapuceGDB.getUserById(ownerId);
    if (!tenant || !owner) return null;

    const conv = this.getOrCreate(tenantId, ownerId, listing.id);
    const msgs  = KapuceGDB.getMessages(conv.id);
    if (!msgs.length) {
      const introMsg = this.buildPriceMessage(listing, tenant.role, owner.role, intent);
      this.send(conv.id, tenantId, introMsg);
    }
    return conv;
  }
};

// ============================================================
// RENTAL MODULE — Location de voitures
// ============================================================
const KapuceGRentals = {

  calc(dailyPrice, days, renterRole = 'user', ownerRole = 'owner') {
    const basePrice = dailyPrice * days;
    const c = KapuceGMonetization.calcCommission(basePrice, renterRole, ownerRole);
    return {
      days, dailyPrice, basePrice,
      tenantFee: c.tenantFee,
      totalAmount: c.tenantPays,
      ownerReceives: c.ownerReceives,
      kapuceReceives: c.kapuceEarns,
      tenantRate: c.tenantRate,
      ownerRate: c.ownerRate
    };
  },

  create(listingId, renterId, startDate, days) {
    const listing = KapuceGDB.getListingById(listingId);
    if (!listing || listing.type !== 'car-rent') return null;
    const ownerId = listing.ownerId;
    if (renterId === ownerId) return null;
    const renter = KapuceGDB.getUserById(renterId);
    const owner  = KapuceGDB.getUserById(ownerId);
    if (!renter || !owner) return null;

    const c = this.calc(listing.price, days, renter.role, owner.role);
    const start = new Date(startDate).setHours(0, 0, 0, 0);
    const rental = {
      id: KapuceGUtils.uid(), listingId, renterId, ownerId,
      startDate: start, endDate: start + days * 86400000,
      ...c, status: 'pending', paymentStatus: 'pending', extensions: [], createdAt: Date.now()
    };
    KapuceGDB.saveRental(rental);
    KapuceGMonetization.recordTransaction(rental.id, { tenantPays: c.totalAmount, tenantRate: c.tenantRate, ownerRate: c.ownerRate, kapuceEarns: c.kapuceReceives });
    KapuceGDB.addNotification(ownerId, {
      type: 'info', title: 'Nouvelle demande de location',
      message: `${renter.name} souhaite louer votre véhicule "${listing.title}" pour ${days} jour(s).`,
      link: 'dashboard.html'
    });
    return rental;
  },

  pay(rentalId, uid) {
    const r = KapuceGDB.getRentalById(rentalId);
    if (!r || r.renterId !== uid || r.paymentStatus !== 'pending') return false;
    r.paymentStatus = 'paid'; r.status = 'active'; r.paidAt = Date.now();
    KapuceGDB.saveRental(r);
    const listing = KapuceGDB.getListingById(r.listingId);
    KapuceGDB.addNotification(r.ownerId, {
      type: 'success', title: 'Paiement reçu !',
      message: `Location de "${listing?.title}" confirmée. KAPUCE.G vous reverse ${KapuceGUtils.formatPrice(r.ownerReceives)} (commission déduite).`,
      link: 'dashboard.html'
    });
    return true;
  },

  requestExtension(rentalId, uid, extraDays) {
    const r = KapuceGDB.getRentalById(rentalId);
    if (!r || r.renterId !== uid || !['active','extended'].includes(r.status)) return null;
    const listing = KapuceGDB.getListingById(r.listingId);
    if (!listing) return null;
    const renter = KapuceGDB.getUserById(r.renterId);
    const owner  = KapuceGDB.getUserById(r.ownerId);
    if (!renter || !owner) return null;

    const c = this.calc(listing.price, extraDays, renter.role, owner.role);
    const ext = { id: KapuceGUtils.uid(), requestedAt: Date.now(), days: extraDays, ...c, status: 'pending', paymentStatus: 'pending' };
    r.extensions.push(ext);
    KapuceGDB.saveRental(r);
    KapuceGDB.addNotification(r.ownerId, {
      type: 'info', title: 'Demande de prolongation',
      message: `${renter.name} demande une prolongation de ${extraDays} jour(s) pour "${listing.title}".`,
      link: 'dashboard.html'
    });
    return ext;
  },

  payExtension(rentalId, extId, uid) {
    const r = KapuceGDB.getRentalById(rentalId);
    if (!r || r.renterId !== uid) return false;
    const ext = r.extensions.find(e => e.id === extId);
    if (!ext || ext.paymentStatus !== 'pending') return false;
    ext.paymentStatus = 'paid'; ext.status = 'active'; ext.paidAt = Date.now();
    r.endDate        += ext.days * 86400000;
    r.days           += ext.days;
    r.kapuceReceives  = (r.kapuceReceives || 0) + (ext.kapuceReceives || 0);
    r.ownerReceives   = (r.ownerReceives  || 0) + (ext.ownerReceives  || 0);
    r.totalAmount     = (r.totalAmount    || 0) + (ext.totalAmount    || 0);
    r.status = 'extended';
    KapuceGDB.saveRental(r);
    const listing = KapuceGDB.getListingById(r.listingId);
    KapuceGDB.addNotification(r.ownerId, {
      type: 'success', title: 'Prolongation payée',
      message: `Prolongation de ${ext.days} jour(s) pour "${listing?.title}" confirmée. Reversé : ${KapuceGUtils.formatPrice(ext.ownerReceives || 0)}.`,
      link: 'dashboard.html'
    });
    return true;
  },

  complete(rentalId, uid) {
    const r = KapuceGDB.getRentalById(rentalId);
    if (!r) return false;
    r.status = 'completed'; r.completedAt = Date.now();
    KapuceGDB.saveRental(r);
    return true;
  },

  getByRenter(uid) { return KapuceGDB.getRentals().filter(r => r.renterId === uid); },
  getByOwner(uid)  { return KapuceGDB.getRentals().filter(r => r.ownerId  === uid); },

  adminStats() {
    const all = KapuceGDB.getRentals();
    let totalKapuce = 0, totalOwnerPayout = 0;
    all.filter(r => r.paymentStatus === 'paid').forEach(r => {
      totalKapuce      += r.kapuceReceives || 0;
      totalOwnerPayout += r.ownerReceives  || 0;
      r.extensions.filter(e => e.paymentStatus === 'paid').forEach(e => {
        totalKapuce      += e.kapuceReceives || 0;
        totalOwnerPayout += e.ownerReceives  || 0;
      });
    });
    return {
      total:     all.length,
      pending:   all.filter(r => r.status === 'pending').length,
      active:    all.filter(r => ['active','extended'].includes(r.status)).length,
      completed: all.filter(r => r.status === 'completed').length,
      totalKapuce, totalOwnerPayout
    };
  }
};

// ============================================================
// ESCROW MODULE — Transactions immobilières sécurisées
// ============================================================
const KapuceGEscrow = {

  calc(basePrice, tenantRole = 'user', ownerRole = 'owner') {
    const c = KapuceGMonetization.calcCommission(basePrice, tenantRole, ownerRole);
    return {
      basePrice:   c.basePrice,
      tenantFee:   c.tenantFee,
      ownerFee:    c.kapuceEarns - c.tenantFee,
      tenantPays:  c.tenantPays,
      ownerGets:   c.ownerReceives,
      kapuceEarns: c.kapuceEarns,
      tenantRate:  c.tenantRate,
      ownerRate:   c.ownerRate
    };
  },

  create(listingId, tenantId) {
    const listing = KapuceGDB.getListingById(listingId);
    if (!listing) return null;
    const ownerId = listing.ownerId;
    if (tenantId === ownerId) return { error: 'Vous ne pouvez pas réserver votre propre bien.' };
    const tenant = KapuceGDB.getUserById(tenantId);
    const owner  = KapuceGDB.getUserById(ownerId);
    if (!tenant || !owner) return null;

    const c = this.calc(listing.price, tenant.role, owner.role);
    const escrow = {
      id: KapuceGUtils.uid(), listingId, tenantId, ownerId,
      ...c, status: 'pending',
      createdAt: Date.now(), confirmedAt: null, cancelledAt: null, cancelReason: null
    };
    KapuceGDB.saveEscrow(escrow);
    KapuceGMonetization.recordTransaction(escrow.id, { tenantPays: c.tenantPays, tenantRate: c.tenantRate, ownerRate: c.ownerRate, kapuceEarns: c.kapuceEarns });

    // Open direct tenant↔owner conversation with commission-aware intro
    const directConv = KapuceGMsg.openDirectWithOwner(tenantId, ownerId, listing, 'visit');

    // Notify owner
    KapuceGDB.addNotification(ownerId, {
      type: 'info', title: 'Nouvelle demande de visite',
      message: `${tenant.name} souhaite visiter "${listing.title}". Un message direct vous attend dans la messagerie.`,
      link: directConv ? `messages.html?conv=${directConv.id}` : 'dashboard.html'
    });
    return { ...escrow, directConvId: directConv?.id || null };
  },

  confirm(escrowId, ownerId) {
    const e = KapuceGDB.getEscrowById(escrowId);
    if (!e || e.ownerId !== ownerId || e.status !== 'pending') return false;
    e.status = 'confirmed'; e.confirmedAt = Date.now();
    KapuceGDB.saveEscrow(e);
    const listing = KapuceGDB.getListingById(e.listingId);
    const owner   = KapuceGDB.getUserById(ownerId);
    const tenant  = KapuceGDB.getUserById(e.tenantId);
    const fmt = v => KapuceGUtils.formatPrice(v);

    // Send confirmation message in the direct tenant↔owner conversation
    const directConv = KapuceGDB.getConversations().find(c =>
      c.listingId === e.listingId &&
      c.participants.includes(e.tenantId) &&
      c.participants.includes(ownerId) &&
      !c.mediated
    );
    if (directConv) {
      const cfg = KapuceGMonetization.getConfig();
      let confirmMsg = `Votre demande de visite pour "${listing?.title}" est confirmée !\n\n`;
      confirmMsg += `Prix de base : ${fmt(e.basePrice)} FCFA`;
      if (cfg.commissions_actives && e.tenantFee > 0) {
        confirmMsg += `\nFrais de service (${e.tenantRate}%) : +${fmt(e.tenantFee)} FCFA`;
        confirmMsg += `\nTotal à payer : ${fmt(e.tenantPays)} FCFA`;
      }
      confirmMsg += `\n\nContactez-moi pour fixer l'heure et le lieu de rendez-vous.`;
      KapuceGMsg.send(directConv.id, ownerId, confirmMsg);
    }

    KapuceGDB.addNotification(e.tenantId, {
      type: 'success', title: '✅ Visite confirmée !',
      message: `Votre demande de visite pour "${listing?.title}" a été acceptée. Retrouvez les détails dans votre messagerie.`,
      link: directConv ? `messages.html?conv=${directConv.id}` : 'dashboard.html'
    });
    return true;
  },

  cancel(escrowId, byUserId, reason = '') {
    const e = KapuceGDB.getEscrowById(escrowId);
    if (!e || e.status !== 'pending') return false;
    if (e.tenantId !== byUserId && e.ownerId !== byUserId) return false;
    e.status = 'cancelled'; e.cancelledAt = Date.now(); e.cancelReason = reason;
    KapuceGDB.saveEscrow(e);
    const listing = KapuceGDB.getListingById(e.listingId);
    const notifyId = byUserId === e.tenantId ? e.ownerId : e.tenantId;
    KapuceGDB.addNotification(notifyId, {
      type: 'warning', title: 'Demande de visite annulée',
      message: `La demande de visite pour "${listing?.title}" a été annulée.${reason ? ' Motif : ' + reason : ''}`,
      link: 'dashboard.html'
    });
    return true;
  },

  getByTenant(uid) { return KapuceGDB.getEscrows().filter(e => e.tenantId === uid); },
  getByOwner(uid)  { return KapuceGDB.getEscrows().filter(e => e.ownerId  === uid); },

  adminStats() {
    const all = KapuceGDB.getEscrows();
    const confirmed = all.filter(e => e.status === 'confirmed');
    return {
      total: all.length,
      pending:   all.filter(e => e.status === 'pending').length,
      confirmed: confirmed.length,
      cancelled: all.filter(e => e.status === 'cancelled').length,
      totalKapuceEarnings: confirmed.reduce((s, e) => s + e.kapuceEarns, 0),
      totalOwnerPayouts:   confirmed.reduce((s, e) => s + e.ownerGets, 0)
    };
  }
};

// ============================================================
// ADMIN MODULE
// ============================================================
const KapuceGAdmin = {
  stats() {
    const u = KapuceGDB.getUsers(), l = KapuceGDB.getListings(), v = KapuceGDB.getVerifications();
    return {
      totalUsers: u.length, students: u.filter(x => x.role === 'student').length,
      verifiedStudents: u.filter(x => x.role === 'student' && x.studentData?.verified).length,
      owners: u.filter(x => x.role === 'owner').length, agents: u.filter(x => x.role === 'agent').length,
      ambassadors: u.filter(x => x.isAmbassador).length,
      totalListings: l.length, activeListings: l.filter(x => x.status === 'active').length,
      studentListings: l.filter(x => x.studentDeal || x.studentFriendly || x.type === 'student-room').length,
      pendingVerifications: v.filter(x => x.status === 'pending').length,
      pendingAccounts: u.filter(x => x.status === 'pending').length,
      totalConversations: KapuceGDB.getConversations().length
    };
  },

  approveStudent(userId) {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.studentData = { ...user.studentData, verified: true, verificationStatus: 'approved' };
    KapuceGDB.saveUser(user);
    const v = KapuceGDB.getVerificationByUserId(userId);
    if (v) { v.status = 'approved'; v.reviewedAt = Date.now(); v.reviewerId = KapuceGAuth.currentUser?.id; KapuceGDB.saveVerification(v); }
    KapuceGDB.addNotification(userId, { type: 'success', title: '🎓 Student Verified!', message: 'Your student account has been approved. You now have all student benefits including 50% fee discount!' });
    return true;
  },

  rejectStudent(userId, reason = '') {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.studentData = { ...user.studentData, verificationStatus: 'rejected' };
    KapuceGDB.saveUser(user);
    const v = KapuceGDB.getVerificationByUserId(userId);
    if (v) { v.status = 'rejected'; v.reviewedAt = Date.now(); v.reviewerId = KapuceGAuth.currentUser?.id; v.notes = reason; KapuceGDB.saveVerification(v); }
    KapuceGDB.addNotification(userId, { type: 'warning', title: 'Verification Rejected', message: 'Your student verification was not approved. ' + (reason || 'Please resubmit with valid documents.') });
    return true;
  },

  approveUser(userId) {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.status = 'active'; user.active = true;
    if (user.role === 'student') {
      user.studentData = { ...user.studentData, verified: true, verificationStatus: 'approved' };
    }
    KapuceGDB.saveUser(user);
    const v = KapuceGDB.getVerificationByUserId(userId);
    if (v) { v.status = 'approved'; v.reviewedAt = Date.now(); v.reviewerId = KapuceGAuth.currentUser?.id; KapuceGDB.saveVerification(v); }
    const roleLabels = { owner: 'Propriétaire', agent: 'Agence', student: 'Étudiant' };
    KapuceGDB.addNotification(userId, {
      type: 'success', title: '✅ Compte validé !',
      message: `Votre compte ${roleLabels[user.role] || ''} a été approuvé. Vous pouvez maintenant vous connecter et accéder à toutes vos fonctionnalités.`
    });
    return true;
  },

  rejectUser(userId, reason = '') {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.status = 'rejected'; user.active = false;
    if (user.role === 'student') user.studentData = { ...user.studentData, verificationStatus: 'rejected' };
    KapuceGDB.saveUser(user);
    const v = KapuceGDB.getVerificationByUserId(userId);
    if (v) { v.status = 'rejected'; v.reviewedAt = Date.now(); v.reviewerId = KapuceGAuth.currentUser?.id; v.notes = reason; KapuceGDB.saveVerification(v); }
    KapuceGDB.addNotification(userId, {
      type: 'error', title: 'Demande refusée',
      message: 'Votre demande de compte n\'a pas été approuvée. ' + (reason || 'Contactez le support pour plus d\'informations.')
    });
    return true;
  },

  getPendingUsers() {
    return KapuceGDB.getUsers().filter(u => u.status === 'pending');
  },

  makeAmbassador(userId) {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.isAmbassador = true; user.ambassadorSince = Date.now(); KapuceGDB.saveUser(user);
    KapuceGDB.addNotification(userId, { type: 'success', title: '🏆 Campus Ambassador!', message: 'Congratulations! You are now a KAPUCE.G Campus Ambassador. Your commissions and bonuses are now active.' });
    return true;
  },

  toggleFeatured(listingId) {
    const l = KapuceGDB.getListingById(listingId); if (!l) return false;
    l.featured = !l.featured; KapuceGDB.saveListing(l); return l.featured;
  },

  setListingStatus(listingId, status) {
    const l = KapuceGDB.getListingById(listingId); if (!l) return false;
    l.status = status; KapuceGDB.saveListing(l); return true;
  },

  suspendUser(userId) {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.active = !user.active; KapuceGDB.saveUser(user); return user.active;
  },

  // ── Revenus & configuration plateforme ──
  getRevenueStats() { return KapuceGMonetization.getRevenueStats(); },

  getPlatformConfig() { return KapuceGDB.getPlatformConfig(); },

  updatePlatformConfig(cfg) {
    KapuceGDB.savePlatformConfig(cfg);
    return KapuceGDB.getPlatformConfig();
  },

  toggleCommissions(enabled) {
    KapuceGDB.savePlatformConfig({ commissions_actives: !!enabled });
    return KapuceGDB.getPlatformConfig().commissions_actives;
  },

  // ── Badge vérifié ──
  getPendingBadgeRequests() {
    return KapuceGDB.getBadgeRequests().filter(r => r.statut === 'pending').map(r => ({
      ...r, user: KapuceGDB.getUserById(r.userId)
    }));
  },

  approveBadge(userId) {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.badge_verifie = true; KapuceGDB.saveUser(user);
    const req = KapuceGDB.getBadgeRequests().find(r => r.userId === userId && r.statut === 'pending');
    if (req) { req.statut = 'approved'; req.approvedAt = Date.now(); KapuceGDB.saveBadgeRequest(req); }
    KapuceGDB.getListings().filter(l => l.ownerId === userId).forEach(l => { l.badgeVerifie = true; KapuceGDB.saveListing(l); });
    KapuceGDB.addNotification(userId, { type: 'success', title: '🔰 Badge Vérifié activé !', message: 'Votre badge vérifié est désormais affiché sur votre profil et toutes vos annonces.' });
    return true;
  },

  revokeBadge(userId) {
    const user = KapuceGDB.getUserById(userId); if (!user) return false;
    user.badge_verifie = false; KapuceGDB.saveUser(user);
    KapuceGDB.getListings().filter(l => l.ownerId === userId).forEach(l => { l.badgeVerifie = false; KapuceGDB.saveListing(l); });
    KapuceGDB.addNotification(userId, { type: 'warning', title: 'Badge retiré', message: 'Votre badge vérifié a été retiré suite à un signalement. Contactez le support.' });
    return true;
  }
};

// ============================================================
// SEED DATA
// ============================================================
function seedData() {
  if (KapuceGDB.isSeeded()) return;
  const aid = KapuceGUtils.uid(), o1 = KapuceGUtils.uid(), o2 = KapuceGUtils.uid(), ag = KapuceGUtils.uid(), s1 = KapuceGUtils.uid(), s2 = KapuceGUtils.uid(), u1 = KapuceGUtils.uid();

  const users = [
    { id: aid, name: 'Admin KAPUCE.G', email: 'kapuce.g@gmail.com', password: btoa('Carl2002'), phone: KapuceGCrypto.encode('+24107700001'), role: 'admin', status: 'active', verified: true, active: true, isAmbassador: false, referralCode: 'KAPUCE-ADM-00001', referralCount: 0, rewardPoints: 0, referredBy: null, studentData: null, agencyName: null, avatar: null, bio: 'Platform Administrator', createdAt: Date.now() - 864e5 * 30, lastLogin: Date.now() },
    { id: o1, name: 'Jean-Paul Mbeng', email: 'jp@owner.com', password: btoa('owner123'), phone: KapuceGCrypto.encode('+24107701234'), role: 'owner', status: 'active', verified: true, active: true, isAmbassador: false, referralCode: 'KAPUCE-JPM-X7K2P', referralCount: 2, rewardPoints: 100, referredBy: null, studentData: null, agencyName: null, avatar: null, bio: 'Propriétaire immobilier à Libreville', createdAt: Date.now() - 864e5 * 20, lastLogin: Date.now() },
    { id: o2, name: 'Marie Nkoghe', email: 'marie@owner.com', password: btoa('owner123'), phone: KapuceGCrypto.encode('+24106600432'), role: 'owner', status: 'active', verified: true, active: true, isAmbassador: false, referralCode: 'KAPUCE-MNK-A3B9Q', referralCount: 1, rewardPoints: 50, referredBy: null, studentData: null, agencyName: null, avatar: null, bio: 'Propriétaire immobilier – Port-Gentil', createdAt: Date.now() - 864e5 * 15, lastLogin: Date.now() },
    { id: ag, name: 'Rodrigue Obame', email: 'rodrigue@agent.com', password: btoa('agent123'), phone: KapuceGCrypto.encode('+24107400567'), role: 'agent', status: 'active', verified: true, active: true, isAmbassador: false, referralCode: 'KAPUCE-ROB-C6D2W', referralCount: 5, rewardPoints: 250, referredBy: null, studentData: null, agencyName: 'ImmoGabon SARL', avatar: null, bio: 'Agent immobilier certifié, 5 ans d\'expérience', createdAt: Date.now() - 864e5 * 10, lastLogin: Date.now() },
    { id: s1, name: 'Esther Moussavou', email: 'esther@student.com', password: btoa('student123'), phone: KapuceGCrypto.encode('+24107700987'), role: 'student', status: 'active', verified: false, active: true, isAmbassador: true, ambassadorSince: Date.now() - 864e5 * 5, referralCode: 'KAPUCE-EST-P8F4R', referralCount: 3, rewardPoints: 150, referredBy: null, studentData: { verified: true, verificationStatus: 'approved', university: 'Université Omar Bongo (UOB)', studentId: null }, agencyName: null, avatar: null, bio: 'Étudiante en droit à l\'UOB', createdAt: Date.now() - 864e5 * 7, lastLogin: Date.now() },
    { id: s2, name: 'Kevin Nzamba', email: 'kevin@student.com', password: btoa('student123'), phone: KapuceGCrypto.encode('+24106600876'), role: 'student', status: 'pending', verified: false, active: false, isAmbassador: false, referralCode: 'KAPUCE-KEV-T1N7Z', referralCount: 0, rewardPoints: 0, referredBy: null, studentData: { verified: false, verificationStatus: 'pending', university: 'USTM - Masuku', studentId: null }, agencyName: null, avatar: null, bio: 'Étudiant en ingénierie à l\'USTM', createdAt: Date.now() - 864e5 * 3, lastLogin: null },
    { id: u1, name: 'Alice Mba', email: 'alice@user.com', password: btoa('user123'), phone: KapuceGCrypto.encode('+24107711000'), role: 'user', status: 'active', verified: false, active: true, isAmbassador: false, referralCode: 'KAPUCE-AMB-Z9Q3X', referralCount: 0, rewardPoints: 0, referredBy: null, studentData: null, agencyName: null, avatar: null, bio: 'Locataire à Libreville', createdAt: Date.now() - 864e5 * 2, lastLogin: Date.now() }
  ];

  const listings = [
    { id: KapuceGUtils.uid(), title: 'Modern 3-Bedroom Villa – Batterie IV', description: 'Beautiful fully furnished villa with garden, parking and 24/7 security. Located in prestigious Batterie IV neighborhood near all amenities. Ideal for families or professionals.', type: 'house-rent', price: 500000, city: 'Libreville', district: 'Batterie IV', bedrooms: 3, bathrooms: 2, area: 180, furnished: true, images: [], ownerId: o1, agentId: ag, status: 'active', views: 47, saves: [s1], studentFriendly: false, studentDeal: false, featured: true, commission: 10, createdAt: Date.now() - 864e5 * 5 },
    { id: KapuceGUtils.uid(), title: 'Cozy Studio near UOB Campus', description: 'Perfect for students! Fully furnished studio 5 minutes walk from Université Omar Bongo. WiFi, water and electricity included. Quiet, clean and secure building.', type: 'student-room', price: 75000, city: 'Libreville', district: 'Nzeng-Ayong', bedrooms: 1, bathrooms: 1, area: 35, furnished: true, distanceToUniversity: '5 min walk to UOB', images: [], ownerId: o1, agentId: null, status: 'active', views: 89, saves: [s1, s2], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 2 },
    { id: KapuceGUtils.uid(), title: 'Shared Apartment – 2 Rooms Available', description: 'Spacious shared apartment with 2 rooms for students. Common kitchen, living room and bathroom. Safe neighborhood, near university bus stop.', type: 'student-room', price: 45000, city: 'Libreville', district: 'Owendo', bedrooms: 1, bathrooms: 1, area: 25, furnished: true, distanceToUniversity: '15 min by bus to UOB', images: [], ownerId: o2, agentId: null, status: 'active', views: 124, saves: [s2], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 1 },
    { id: KapuceGUtils.uid(), title: 'Plot of Land 500m² – Akanda', description: 'Prime land in Akanda district, perfectly located for residential construction. All documents in order. Access road, electricity and water available.', type: 'land', price: 25000000, city: 'Libreville', district: 'Akanda', area: 500, images: [], ownerId: o1, agentId: ag, status: 'active', views: 31, saves: [], studentFriendly: false, studentDeal: false, featured: true, commission: 10, createdAt: Date.now() - 864e5 * 8 },
    { id: KapuceGUtils.uid(), title: '2021 Toyota Corolla – Daily/Weekly Rental', description: 'Well-maintained Toyota Corolla available for rent. Full insurance included. Delivery available in Libreville. Minimum 1 day rental.', type: 'car-rent', price: 35000, city: 'Libreville', district: 'Centre-ville', year: 2021, brand: 'Toyota', model: 'Corolla', fuel: 'Petrol', transmission: 'Automatic', images: [], ownerId: o2, agentId: null, status: 'active', views: 63, saves: [], studentFriendly: true, studentDeal: false, featured: false, commission: 10, createdAt: Date.now() - 864e5 * 4 },
    { id: KapuceGUtils.uid(), title: '4-Bedroom Family Home – Louis', description: 'Spacious two-floor house with large garden and covered parking for 2 vehicles. Quiet residential area with 24h security. Ideal for a family.', type: 'house-sale', price: 85000000, city: 'Libreville', district: 'Louis', bedrooms: 4, bathrooms: 3, area: 250, furnished: false, images: [], ownerId: o2, agentId: ag, status: 'active', views: 22, saves: [], studentFriendly: false, studentDeal: false, featured: false, commission: 10, createdAt: Date.now() - 864e5 * 12 },
    { id: KapuceGUtils.uid(), title: '2019 Honda CR-V – Excellent Condition', description: 'Honda CR-V 2019, 45,000 km. Full options: GPS, leather, sunroof, parking sensors. All papers in order. Price negotiable.', type: 'car-sale', price: 18000000, city: 'Port-Gentil', district: 'Centre', year: 2019, brand: 'Honda', model: 'CR-V', fuel: 'Petrol', transmission: 'Automatic', images: [], ownerId: o1, agentId: null, status: 'active', views: 78, saves: [], studentFriendly: false, studentDeal: false, featured: false, commission: 10, createdAt: Date.now() - 864e5 * 6 },
    { id: KapuceGUtils.uid(), title: 'Student Room near ENSET', description: 'Comfortable furnished room for students near ENSET. Includes desk, WiFi, wardrobe. Shared kitchen and bathroom. Bills included.', type: 'student-room', price: 40000, city: 'Libreville', district: 'Haut de Gué-Gué', bedrooms: 1, bathrooms: 1, area: 20, furnished: true, distanceToUniversity: '10 min walk to ENSET', images: [], ownerId: o2, agentId: null, status: 'active', views: 55, saves: [s1], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 3 },
    { id: KapuceGUtils.uid(), title: 'Studio Apartment – Port-Gentil Center', description: 'Nice studio in central Port-Gentil with sea view. Fully furnished, parking included. Ideal for professionals or couples.', type: 'house-rent', price: 150000, city: 'Port-Gentil', district: 'Centre', bedrooms: 1, bathrooms: 1, area: 45, furnished: true, images: [], ownerId: o2, agentId: null, status: 'active', views: 41, saves: [], studentFriendly: false, studentDeal: false, featured: false, commission: 10, createdAt: Date.now() - 864e5 * 11 },
    { id: KapuceGUtils.uid(), title: '2022 Kia Sportage – For Sale', description: 'Brand new look Kia Sportage 2022. Only 20,000 km, impeccable condition. Full options, heated seats, 360 camera. Gabon plates.', type: 'car-sale', price: 22000000, city: 'Libreville', district: 'Plein Ciel', year: 2022, brand: 'Kia', model: 'Sportage', fuel: 'Petrol', transmission: 'Automatic', images: [], ownerId: o1, agentId: ag, status: 'active', views: 93, saves: [], studentFriendly: false, studentDeal: false, featured: false, commission: 10, createdAt: Date.now() - 864e5 * 2 },
    { id: KapuceGUtils.uid(), title: 'Colocation 4 personnes – Proche UOB', description: 'Grand appartement en colocation avec 2 chambres disponibles sur 4. Ambiance conviviale, règles de vie respectueuses. WiFi haut débit, cuisine équipée, salon commun. Proximité immédiate de l\'UOB et des transports.', type: 'colocation', price: 55000, city: 'Libreville', district: 'Nzeng-Ayong', area: 110, totalRooms: 4, roomsAvailable: 2, colocGender: 'mixed', sharedSpaces: ['cuisine','salon','salle-de-bain','wifi'], distanceToUniversity: '8 min à pied UOB', images: [], ownerId: o2, agentId: null, status: 'active', views: 38, saves: [s1], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 1 },
    { id: KapuceGUtils.uid(), title: 'Colocation féminine 3 places – ENSET', description: 'Colocation réservée aux étudiantes dans un appartement calme et sécurisé à 5 minutes de l\'ENSET. Ambiance studieuse garantie. Charges incluses (eau, électricité). 1 chambre disponible immédiatement.', type: 'colocation', price: 48000, city: 'Libreville', district: 'Haut de Gué-Gué', area: 85, totalRooms: 3, roomsAvailable: 1, colocGender: 'female-only', sharedSpaces: ['cuisine','salon','wifi','machine-a-laver'], distanceToUniversity: '5 min à pied ENSET', images: [], ownerId: o1, agentId: null, status: 'active', views: 62, saves: [s2], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 4 }
  ];

  users.forEach(u => KapuceGDB.saveUser(u));
  listings.forEach(l => KapuceGDB.saveListing(l));
  users.forEach(u => KapuceGDB.saveReferral(u.referralCode, { userId: u.id, uses: [], rewards: [] }));

  // Verification records
  KapuceGDB.saveVerification({ userId: s1, documentType: 'id-card', documentData: 'student_card_esther.jpg', university: 'Université Omar Bongo (UOB)', status: 'approved', submittedAt: Date.now() - 864e5 * 6, reviewedAt: Date.now() - 864e5 * 5, reviewerId: aid, notes: null });
  KapuceGDB.saveVerification({ userId: s2, documentType: 'school-email', documentData: 'k.nzamba@ustm.edu.ga', university: 'USTM - Masuku', status: 'pending', submittedAt: Date.now() - 864e5 * 2, reviewedAt: null, reviewerId: null, notes: null });

  // Sample conversation
  const convId = KapuceGUtils.uid();
  const sampleListing = KapuceGDB.getListings().find(l => l.type === 'student-room');
  if (sampleListing) {
    KapuceGDB.saveConversation({ id: convId, participants: [s1, o1], listingId: sampleListing.id, lastMessage: 'Can we visit Saturday morning?', lastAt: Date.now() - 900000, createdAt: Date.now() - 3600000 });
    KapuceGDB.saveMessage(convId, { id: KapuceGUtils.uid(), convId, senderId: s1, content: 'Hello! Is the room still available?', timestamp: Date.now() - 3600000, read: true });
    KapuceGDB.saveMessage(convId, { id: KapuceGUtils.uid(), convId, senderId: o1, content: 'Yes it is! Would you like to schedule a visit?', timestamp: Date.now() - 1800000, read: true });
    KapuceGDB.saveMessage(convId, { id: KapuceGUtils.uid(), convId, senderId: s1, content: 'Can we visit Saturday morning?', timestamp: Date.now() - 900000, read: false });
  }

  // ── Plans d'abonnement par défaut ──
  if (!KapuceGDB.getPlans().length) {
    [
      { id: 'plan-gratuit',   nom: 'Gratuit',    prix: 0,     max_annonces: 2,  badge_verifie: false, priorite_recherche: false, multi_agents: false, roles: ['owner','agent'] },
      { id: 'plan-standard',  nom: 'Standard',   prix: 5000,  max_annonces: 10, badge_verifie: false, priorite_recherche: false, multi_agents: false, roles: ['owner','agent'] },
      { id: 'plan-premium',   nom: 'Premium',    prix: 15000, max_annonces: -1, badge_verifie: true,  priorite_recherche: true,  multi_agents: false, roles: ['owner','agent'] },
      { id: 'plan-agence-pro',nom: 'Agence Pro', prix: 35000, max_annonces: -1, badge_verifie: true,  priorite_recherche: true,  multi_agents: true,  roles: ['agent'] }
    ].forEach(p => KapuceGDB.savePlan(p));
  }

  // ── Config plateforme (Phase 1 : commissions désactivées) ──
  if (!KapuceGDB._g('platform_config')) {
    KapuceGDB.savePlatformConfig({ commissions_actives: false, taux_utilisateur: 3.00, taux_etudiant: 1.50, taux_proprietaire: -5.00, taux_agence: -7.00 });
  }

  KapuceGDB.markSeeded();
}

// ============================================================
// GLOBAL HELPERS
// ============================================================
function toggleUserMenu() { document.getElementById('user-drop')?.classList.toggle('active'); }

function saveListing(id) {
  if (!KapuceGAuth.isLoggedIn()) { window.location.href = 'auth.html?redirect=' + encodeURIComponent(window.location.href); return; }
  const saved = KapuceGListings.toggleSave(id, KapuceGAuth.currentUser.id);
  KapuceGUtils.showToast(saved ? 'Saved to favourites!' : 'Removed from favourites', saved ? 'success' : 'info');
  const btn = document.querySelector(`.listing-card[onclick*="${id}"] .save-btn, .save-btn[onclick*="${id}"]`);
  if (btn) { btn.classList.toggle('saved', saved); btn.querySelector('i').className = `fa-${saved ? 'solid' : 'regular'} fa-heart`; }
}

document.addEventListener('click', e => { if (!e.target.closest('.nav-user-wrap')) document.getElementById('user-drop')?.classList.remove('active'); });

function toggleMobileNav() {
  const nav = document.querySelector('.mobile-nav');
  const hbg = document.querySelector('.hamburger');
  const overlay = document.getElementById('nav-overlay');
  if (!nav) return;
  const isOpen = nav.classList.toggle('open');
  hbg?.classList.toggle('open', isOpen);
  overlay?.classList.toggle('open', isOpen);
  document.body.style.overflow = isOpen ? 'hidden' : '';
}

function closeMobileNav() {
  const nav = document.querySelector('.mobile-nav');
  const hbg = document.querySelector('.hamburger');
  const overlay = document.getElementById('nav-overlay');
  if (!nav) return;
  nav.classList.remove('open');
  hbg?.classList.remove('open');
  overlay?.classList.remove('open');
  document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', () => {
  // Inject nav overlay
  if (!document.getElementById('nav-overlay')) {
    const ov = document.createElement('div');
    ov.className = 'nav-overlay';
    ov.id = 'nav-overlay';
    ov.addEventListener('click', closeMobileNav);
    document.body.appendChild(ov);
  }

  // Inject drawer header (logo + close button) inside .mobile-nav
  const mobileNav = document.querySelector('.mobile-nav');
  if (mobileNav && !mobileNav.querySelector('.mobile-nav-header')) {
    const header = document.createElement('div');
    header.className = 'mobile-nav-header';
    header.innerHTML = `<span class="kapuce-logo-placeholder"></span><button class="mobile-nav-close" onclick="closeMobileNav()" aria-label="Fermer le menu"><i class="fa-solid fa-xmark"></i></button>`;
    mobileNav.insertBefore(header, mobileNav.firstChild);
    // Re-run logo injection for the new placeholder
    setTimeout(() => KapuceGLogo?.injectAll(), 0);
  }

  // Clic sur un lien du menu → ferme le menu
  document.querySelectorAll('.mobile-nav a').forEach(a => {
    a.addEventListener('click', closeMobileNav);
  });
});

// ============================================================
// MIGRATIONS
// ============================================================
function runMigrations() {
  const v = KapuceGDB.getVersion();

  // v1 → v2 : ajout des colocations de démo
  if (v < 2 && KapuceGDB.isSeeded()) {
    const users = KapuceGDB.getUsers();
    const o1 = users.find(u => u.email === 'jp@owner.com')?.id;
    const o2 = users.find(u => u.email === 'marie@owner.com')?.id;
    if (o1 && o2 && !KapuceGDB.getListings().some(l => l.type === 'colocation')) {
      [
        { id: KapuceGUtils.uid(), title: 'Colocation 4 personnes – Proche UOB', description: 'Grand appartement en colocation avec 2 chambres disponibles sur 4. Ambiance conviviale, règles de vie respectueuses. WiFi haut débit, cuisine équipée, salon commun. Proximité immédiate de l\'UOB et des transports.', type: 'colocation', price: 55000, city: 'Libreville', district: 'Nzeng-Ayong', area: 110, totalRooms: 4, roomsAvailable: 2, colocGender: 'mixed', sharedSpaces: ['cuisine','salon','salle-de-bain','wifi'], distanceToUniversity: '8 min à pied UOB', images: [], ownerId: o2, agentId: null, status: 'active', views: 38, saves: [], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 1 },
        { id: KapuceGUtils.uid(), title: 'Colocation féminine 3 places – ENSET', description: 'Colocation réservée aux étudiantes dans un appartement calme et sécurisé à 5 minutes de l\'ENSET. Ambiance studieuse garantie. Charges incluses (eau, électricité). 1 chambre disponible immédiatement.', type: 'colocation', price: 48000, city: 'Libreville', district: 'Haut de Gué-Gué', area: 85, totalRooms: 3, roomsAvailable: 1, colocGender: 'female-only', sharedSpaces: ['cuisine','salon','wifi','machine-a-laver'], distanceToUniversity: '5 min à pied ENSET', images: [], ownerId: o1, agentId: null, status: 'active', views: 62, saves: [], studentFriendly: true, studentDeal: true, featured: false, commission: 5, createdAt: Date.now() - 864e5 * 4 }
      ].forEach(l => KapuceGDB.saveListing(l));
    }
    KapuceGDB.setVersion(2);
  }

  // v2 → v3 : chiffrement des téléphones + ajout status + ajout rôle user
  if (v < 3 && KapuceGDB.isSeeded()) {
    const users = KapuceGDB.getUsers();
    users.forEach(u => {
      let changed = false;
      // Chiffrer les téléphones non encore chiffrés (commencent par + ou chiffre)
      if (u.phone && (u.phone.startsWith('+') || /^\d/.test(u.phone))) {
        u.phone = KapuceGCrypto.encode(u.phone);
        changed = true;
      }
      // Ajouter status si absent
      if (!u.status) {
        u.status = u.active ? 'active' : 'pending';
        changed = true;
      }
      if (changed) KapuceGDB.saveUser(u);
    });
    // Ajouter le compte locataire démo s'il n'existe pas
    if (!users.find(u => u.role === 'user')) {
      KapuceGDB.saveUser({
        id: KapuceGUtils.uid(), name: 'Alice Mba', email: 'alice@user.com',
        password: btoa('user123'), phone: KapuceGCrypto.encode('+24107711000'),
        role: 'user', status: 'active', verified: false, active: true,
        isAmbassador: false, referralCode: 'KAPUCE-AMB-Z9Q3X',
        referralCount: 0, rewardPoints: 0, referredBy: null,
        studentData: null, agencyName: null, avatar: null, bio: 'Locataire à Libreville',
        createdAt: Date.now(), lastLogin: Date.now()
      });
    }
    KapuceGDB.setVersion(3);
  }

  // v3 → v4 : mise à jour des identifiants admin
  if (v < 4 && KapuceGDB.isSeeded()) {
    const users = KapuceGDB.getUsers();
    const admin = users.find(u => u.role === 'admin');
    if (admin) {
      admin.email    = 'kapuce.g@gmail.com';
      admin.password = btoa('Carl2002');
      KapuceGDB.saveUser(admin);
    }
    KapuceGDB.setVersion(4);
  }
}

// ============================================================
// BOTTOM NAVIGATION BAR (mobile)
// ============================================================
function injectBottomNav() {
  if (document.getElementById('bottom-nav')) return;
  const page = window.location.pathname.split('/').pop() || 'index.html';
  const a = (p) => page === p ? ' active' : '';
  const nav = document.createElement('nav');
  nav.className = 'bottom-nav';
  nav.id = 'bottom-nav';
  nav.innerHTML = `<div class="bottom-nav-inner">
    <a class="bn-item${a('index.html')}" href="index.html">
      <i class="fa-solid fa-house"></i><span>Accueil</span>
    </a>
    <a class="bn-item${a('listings.html')}" href="listings.html">
      <i class="fa-solid fa-magnifying-glass"></i><span>Annonces</span>
    </a>
    <a class="bn-post" href="post-listing.html">
      <div class="bn-post-btn"><i class="fa-solid fa-plus"></i></div>
      <span>Publier</span>
    </a>
    <a class="bn-item${a('messages.html')}" href="messages.html" id="bn-messages-link">
      <i class="fa-solid fa-comments"></i><span>Messages</span>
      <span class="bn-badge" id="bn-msg-badge" style="display:none"></span>
    </a>
    <a class="bn-item${a('dashboard.html')}" href="dashboard.html">
      <i class="fa-solid fa-user"></i><span>Profil</span>
    </a>
  </div>`;
  document.body.appendChild(nav);

  // Show unread message badge
  const user = KapuceGAuth.currentUser;
  if (user) {
    const convs = (KapuceGDB.getConversations ? KapuceGDB.getConversations() : [])
      .filter(c => c.participants && c.participants.includes(user.id));
    const unread = convs.reduce((total, c) => {
      const msgs = KapuceGDB.getMessages ? KapuceGDB.getMessages(c.id) : [];
      return total + msgs.filter(m => m.senderId !== user.id && !m.read).length;
    }, 0);
    const badge = document.getElementById('bn-msg-badge');
    if (badge && unread > 0) {
      badge.textContent = unread > 9 ? '9+' : unread;
      badge.style.display = 'inline-flex';
    }
  }
}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  seedData();
  runMigrations();
  KapuceGAuth.init();
  injectBottomNav();
  KapuceGCaution.verifierEtLibererAuto();
});

// ============================================================
// PHASE 2 — LOCATION VÉHICULE : MODULES AVANCÉS
// ============================================================

// ── Extension KapuceGDB : collections permis, cautions, photos ──
Object.assign(KapuceGDB, {
  getPermis()                 { return this._g('permis') || []; },
  savePermis(arr)             { this._s('permis', arr); },
  getPermisByUser(uid)        { return this.getPermis().find(p => p.userId === uid) || null; },
  savePermisEntry(p) {
    const arr = this.getPermis(), i = arr.findIndex(x => x.userId === p.userId);
    if (i >= 0) arr[i] = p; else arr.push(p);
    this.savePermis(arr);
  },

  getCautions()               { return this._g('cautions') || []; },
  getCautionById(id)          { return this.getCautions().find(c => c.id === id) || null; },
  getCautionByReservation(r)  { return this.getCautions().find(c => c.reservationId === r) || null; },
  saveCaution(caution) {
    const arr = this.getCautions(), i = arr.findIndex(c => c.id === caution.id);
    if (i >= 0) arr[i] = caution; else arr.push(caution);
    this._s('cautions', arr);
  },

  getPhotosVehicule()         { return this._g('photos_vehicule') || []; },
  savePhotoVehicule(photo) {
    const arr = this.getPhotosVehicule(); arr.push(photo);
    this._s('photos_vehicule', arr);
  },
  deletePhotoVehicule(id)     { this._s('photos_vehicule', this.getPhotosVehicule().filter(p => p.id !== id)); },
  getPhotosByReservation(r)   { return this.getPhotosVehicule().filter(p => p.reservationId === r); },
});

// ── Extension KapuceGRentals : calcul dégressif véhicule ──
KapuceGRentals.calcVehicule = function(dailyPrice, days, withDriver = false, driverPricePerDay = 0) {
  // Taux dégressifs selon la durée (toujours actifs pour véhicules)
  let tenantRate, ownerRate;
  if      (days <=  3) { tenantRate = 5; ownerRate = 5; } // 10% total
  else if (days <=  7) { tenantRate = 4; ownerRate = 5; } //  9% total
  else if (days <= 15) { tenantRate = 3; ownerRate = 5; } //  8% total
  else                 { tenantRate = 3; ownerRate = 4; } //  7% total

  const sousTotal           = dailyPrice * days;
  const fraisService        = Math.round(sousTotal * tenantRate / 100);
  const totalLocataire      = sousTotal + fraisService;
  const deductProp          = Math.round(sousTotal * ownerRate  / 100);
  const proprietaireRecoit  = sousTotal - deductProp;
  const kapuceGagne         = fraisService + deductProp;

  const chauffeurBase   = withDriver ? driverPricePerDay * days : 0;
  const chauffeurKapuce = withDriver ? Math.round(chauffeurBase * 0.05) : 0;
  const chauffeurProp   = withDriver ? chauffeurBase - chauffeurKapuce  : 0;
  const grandTotal      = totalLocataire + chauffeurBase;

  return {
    dailyPrice, days, sousTotal, tenantRate, ownerRate,
    fraisService, totalLocataire,
    deductProp, proprietaireRecoit, kapuceGagne,
    withDriver, driverPricePerDay,
    chauffeurBase, chauffeurKapuce, chauffeurProp, grandTotal,
    // Alias compat code existant
    basePrice: sousTotal, tenantFee: fraisService,
    totalAmount: totalLocataire,
    ownerReceives: proprietaireRecoit + chauffeurProp,
    kapuceReceives: kapuceGagne + chauffeurKapuce,
  };
};

// Nouveau flux de réservation véhicule (remplace KapuceGRentals.create pour car-rent)
KapuceGRentals.creerLocationVehicule = function(listingId, renterId, startDate, days, options = {}) {
  const listing = KapuceGDB.getListingById(listingId);
  if (!listing || listing.type !== 'car-rent') return { error: 'Annonce introuvable ou type incorrect.' };

  const permisErr = KapuceGPermis.checkAvantReservation(renterId);
  if (permisErr) return { error: permisErr };

  if (renterId === listing.ownerId) return { error: 'Vous ne pouvez pas louer votre propre véhicule.' };

  const renter = KapuceGDB.getUserById(renterId);
  const owner  = KapuceGDB.getUserById(listing.ownerId);
  if (!renter || !owner) return { error: 'Utilisateur introuvable.' };

  const withDriver   = !!(options.withDriver && listing.avecChauffeur);
  const driverPrice  = withDriver ? (listing.prixChauffeurJour || 0) : 0;
  const c            = this.calcVehicule(listing.price, days, withDriver, driverPrice);
  const cautionMontant = listing.cautionFcfa || 0;

  const start = new Date(startDate).setHours(0, 0, 0, 0);
  const rental = {
    id: KapuceGUtils.uid(), listingId, renterId, ownerId: listing.ownerId,
    startDate: start, endDate: start + days * 86400000,
    ...c,
    statut: 'en_attente',
    paymentStatus: 'paid',
    cautionMontant,
    avecChauffeur: withDriver,
    extensions: [],
    createdAt: Date.now()
  };
  KapuceGDB.saveRental(rental);

  if (cautionMontant > 0) KapuceGCaution.bloquer(rental.id, cautionMontant);

  KapuceGMonetization.recordTransaction(rental.id, {
    tenantPays: c.grandTotal, tenantRate: c.tenantRate,
    ownerRate: c.ownerRate,   kapuceEarns: c.kapuceReceives,
  });

  const df = new Date(start).toLocaleDateString('fr-FR');
  KapuceGDB.addNotification(listing.ownerId, {
    type: 'info', title: '🚗 Nouvelle demande de location',
    message: `${renter.name} souhaite louer "${listing.title}" à partir du ${df} pour ${days} jour(s). Montant : ${KapuceGUtils.formatPrice(c.grandTotal)}. Répondez sous 24h.`,
    link: 'dashboard.html'
  });
  return rental;
};

KapuceGRentals.confirmerParProprietaire = function(rentalId, ownerId) {
  const r = KapuceGDB.getRentalById(rentalId);
  if (!r || r.ownerId !== ownerId || r.statut !== 'en_attente') return false;
  r.statut = 'confirmee'; r.confirmedAt = Date.now();
  KapuceGDB.saveRental(r);
  const listing = KapuceGDB.getListingById(r.listingId);
  KapuceGDB.addNotification(r.renterId, {
    type: 'success', title: '✅ Réservation confirmée !',
    message: `Le propriétaire a accepté votre demande pour "${listing?.title}". La remise des clés sera organisée sous peu.`,
    link: 'dashboard.html'
  });
  return true;
};

KapuceGRentals.refuserParProprietaire = function(rentalId, ownerId, raison = '') {
  const r = KapuceGDB.getRentalById(rentalId);
  if (!r || r.ownerId !== ownerId || r.statut !== 'en_attente') return false;
  r.statut = 'annulee'; r.refusedAt = Date.now(); r.raisonRefus = raison;
  KapuceGDB.saveRental(r);
  const caution = KapuceGDB.getCautionByReservation(rentalId);
  if (caution) { caution.statut = 'remboursee'; caution.dateLiberation = Date.now(); KapuceGDB.saveCaution(caution); }
  const listing = KapuceGDB.getListingById(r.listingId);
  KapuceGDB.addNotification(r.renterId, {
    type: 'warning', title: 'Réservation refusée',
    message: `"${listing?.title}" : le propriétaire n'est pas disponible.${raison ? ' Motif : ' + raison : ''} Votre caution sera remboursée.`,
    link: 'dashboard.html'
  });
  return true;
};

KapuceGRentals.demarrerLocation = function(rentalId, ownerId) {
  const r = KapuceGDB.getRentalById(rentalId);
  if (!r || r.ownerId !== ownerId || r.statut !== 'confirmee') return { ok: false, error: 'Statut invalide.' };
  const nbAvant = KapuceGDB.getPhotosByReservation(rentalId).filter(p => p.type === 'avant').length;
  if (nbAvant < 4) return { ok: false, error: `Uploadez au moins 4 photos avant la remise des clés (${nbAvant}/4 actuellement).` };
  r.statut = 'en_cours'; r.startedAt = Date.now();
  KapuceGDB.saveRental(r);
  const listing = KapuceGDB.getListingById(r.listingId);
  KapuceGDB.addNotification(r.renterId, {
    type: 'info', title: '🔑 Clés remises — location en cours',
    message: `Votre location de "${listing?.title}" est maintenant active. Bon trajet !`,
    link: 'dashboard.html'
  });
  return { ok: true };
};

KapuceGRentals.terminerLocation = function(rentalId, ownerId) {
  const r = KapuceGDB.getRentalById(rentalId);
  if (!r || r.ownerId !== ownerId || r.statut !== 'en_cours') return { ok: false, error: 'Statut invalide.' };
  const nbApres = KapuceGDB.getPhotosByReservation(rentalId).filter(p => p.type === 'apres').length;
  if (nbApres < 1) return { ok: false, error: 'Uploadez au moins 1 photo après le retour du véhicule.' };
  r.statut = 'terminee'; r.completedAt = Date.now();
  r.cautionLibereAt = Date.now() + 48 * 3600 * 1000;
  KapuceGDB.saveRental(r);
  const caution = KapuceGDB.getCautionByReservation(rentalId);
  if (caution) { caution.statut = 'en_attente_liberation'; KapuceGDB.saveCaution(caution); }
  const listing = KapuceGDB.getListingById(r.listingId);
  KapuceGDB.addNotification(r.renterId, {
    type: 'success', title: '✅ Location terminée',
    message: `Votre caution de ${KapuceGUtils.formatPrice(r.cautionMontant || 0)} sera libérée automatiquement dans 48h. Merci pour votre confiance !`,
    link: 'dashboard.html'
  });
  KapuceGDB.addNotification(ownerId, {
    type: 'success', title: '💰 Véhicule restitué',
    message: `"${listing?.title}" rendu. Vous recevrez ${KapuceGUtils.formatPrice(r.ownerReceives || 0)} après déduction de la commission. La caution est libérée dans 48h si aucun litige.`,
    link: 'dashboard.html'
  });
  return { ok: true };
};

KapuceGRentals.signalerLitigeVehicule = function(rentalId, ownerId, raison) {
  const r = KapuceGDB.getRentalById(rentalId);
  if (!r || r.ownerId !== ownerId) return false;
  r.statut = 'litige'; r.litigeAt = Date.now(); r.litigeRaison = raison;
  KapuceGDB.saveRental(r);
  const caution = KapuceGDB.getCautionByReservation(rentalId);
  if (caution) { caution.statut = 'litige'; KapuceGDB.saveCaution(caution); }
  const admin = KapuceGDB.getUsers().find(u => u.role === 'admin');
  if (admin) KapuceGDB.addNotification(admin.id, {
    type: 'error', title: '⚠️ Litige véhicule signalé',
    message: `Litige sur la réservation #${rentalId.slice(-6)}. Raison : ${raison}. Arbitrage requis.`,
    link: 'admin.html'
  });
  return true;
};

// ============================================================
// MODULE PERMIS DE CONDUIRE
// ============================================================
const KapuceGPermis = {
  soumettre(userId, data) {
    if (!data.numeroPermis || !data.dateExpiration)
      return { success: false, error: 'Numéro de permis et date d\'expiration requis.' };
    if (new Date(data.dateExpiration) <= new Date())
      return { success: false, error: 'Votre permis est expiré. Veuillez le renouveler.' };
    const permis = {
      userId,
      numeroPermis:    data.numeroPermis,
      dateExpiration:  new Date(data.dateExpiration).getTime(),
      photoRectoUrl:   data.photoRectoUrl  || null,
      photoVersoUrl:   data.photoVersoUrl  || null,
      statut:          'en_attente',
      createdAt:       Date.now(),
      updatedAt:       Date.now()
    };
    KapuceGDB.savePermisEntry(permis);
    const admin = KapuceGDB.getUsers().find(u => u.role === 'admin');
    if (admin) KapuceGDB.addNotification(admin.id, {
      type: 'info', title: '🪪 Nouveau permis à valider',
      message: `${KapuceGDB.getUserById(userId)?.name} a soumis son permis de conduire. Validation requise.`,
      link: 'admin.html'
    });
    return { success: true };
  },

  getByUser(userId)  { return KapuceGDB.getPermisByUser(userId); },

  estValide(userId) {
    const p = KapuceGDB.getPermisByUser(userId);
    return p?.statut === 'valide' && new Date(p.dateExpiration) > new Date();
  },

  checkAvantReservation(userId) {
    const user = KapuceGDB.getUserById(userId);
    if (user?.role === 'admin') return null;
    const p = KapuceGDB.getPermisByUser(userId);
    if (!p)                    return 'Soumettez votre permis de conduire avant de réserver un véhicule (profil → Permis).';
    if (p.statut === 'en_attente') return 'Votre permis est en cours de validation (24-48h). Réessayez bientôt.';
    if (p.statut === 'rejete')     return 'Votre permis a été rejeté. Soumettez-en un nouveau depuis votre profil.';
    if (new Date(p.dateExpiration) <= new Date()) return 'Votre permis est expiré. Mettez-le à jour dans votre profil.';
    return null;
  },

  valider(userId) {
    const p = KapuceGDB.getPermisByUser(userId);
    if (!p) return false;
    p.statut = 'valide'; p.updatedAt = Date.now();
    KapuceGDB.savePermisEntry(p);
    const user = KapuceGDB.getUserById(userId);
    if (user) { user.permisValide = true; KapuceGDB.saveUser(user); }
    KapuceGDB.addNotification(userId, {
      type: 'success', title: '🪪 Permis validé !',
      message: 'Votre permis de conduire a été vérifié. Vous pouvez maintenant réserver des véhicules sur KAPUCE.G.',
      link: 'dashboard.html'
    });
    return true;
  },

  rejeter(userId, raison = '') {
    const p = KapuceGDB.getPermisByUser(userId);
    if (!p) return false;
    p.statut = 'rejete'; p.raisonRejet = raison; p.updatedAt = Date.now();
    KapuceGDB.savePermisEntry(p);
    const user = KapuceGDB.getUserById(userId);
    if (user) { user.permisValide = false; KapuceGDB.saveUser(user); }
    KapuceGDB.addNotification(userId, {
      type: 'error', title: 'Permis non accepté',
      message: `Votre permis de conduire n'a pas été validé.${raison ? ' Motif : ' + raison : ''} Soumettez-en un nouveau.`,
      link: 'profile.html'
    });
    return true;
  }
};

// ============================================================
// MODULE CAUTION SÉCURISÉE
// ============================================================
const KapuceGCaution = {
  bloquer(reservationId, montant) {
    const caution = {
      id: KapuceGUtils.uid(),
      reservationId,
      montantFcfa:            montant,
      stripePaymentIntentId:  'pi_simul_' + KapuceGUtils.uid(),
      statut:                 'bloquee',
      dateBlocage:            Date.now(),
      dateLiberation:         null,
      createdAt:              Date.now()
    };
    KapuceGDB.saveCaution(caution);
    return caution;
  },

  liberer(cautionId) {
    const c = KapuceGDB.getCautionById(cautionId);
    if (!c || ['liberee','remboursee','liberee_proprietaire'].includes(c.statut)) return false;
    c.statut = 'liberee'; c.dateLiberation = Date.now();
    KapuceGDB.saveCaution(c);
    const rental = KapuceGDB.getRentals().find(r => r.id === c.reservationId);
    if (rental) KapuceGDB.addNotification(rental.renterId, {
      type: 'success', title: '💳 Caution libérée',
      message: `Votre caution de ${KapuceGUtils.formatPrice(c.montantFcfa)} a été restituée. Merci d'avoir utilisé KAPUCE.G !`,
      link: 'dashboard.html'
    });
    return true;
  },

  rembourserAuLocataire(cautionId) {
    const c = KapuceGDB.getCautionById(cautionId);
    if (!c) return false;
    c.statut = 'remboursee'; c.dateLiberation = Date.now();
    KapuceGDB.saveCaution(c);
    const rental = KapuceGDB.getRentals().find(r => r.id === c.reservationId);
    if (rental) KapuceGDB.addNotification(rental.renterId, {
      type: 'success', title: '💳 Caution remboursée',
      message: `Décision d'arbitrage : votre caution de ${KapuceGUtils.formatPrice(c.montantFcfa)} vous est remboursée.`,
      link: 'dashboard.html'
    });
    return true;
  },

  verserAuProprietaire(cautionId) {
    const c = KapuceGDB.getCautionById(cautionId);
    if (!c) return false;
    c.statut = 'liberee_proprietaire'; c.dateLiberation = Date.now();
    KapuceGDB.saveCaution(c);
    const rental = KapuceGDB.getRentals().find(r => r.id === c.reservationId);
    if (rental) KapuceGDB.addNotification(rental.ownerId, {
      type: 'success', title: '💰 Caution versée',
      message: `Décision d'arbitrage : la caution de ${KapuceGUtils.formatPrice(c.montantFcfa)} vous est versée en compensation.`,
      link: 'dashboard.html'
    });
    return true;
  },

  // Libération automatique 48h après la fin de location
  verifierEtLibererAuto() {
    const now = Date.now();
    KapuceGDB.getCautions().forEach(c => {
      if (c.statut !== 'en_attente_liberation') return;
      const rental = KapuceGDB.getRentals().find(r => r.id === c.reservationId);
      if (!rental?.cautionLibereAt) return;
      if (now >= rental.cautionLibereAt) {
        this.liberer(c.id);
        rental.statut = 'terminee';
        KapuceGDB.saveRental(rental);
      }
    });
  }
};

// ============================================================
// MODULE PHOTOS VÉHICULE (avant / après)
// ============================================================
const KapuceGPhotos = {
  sauvegarder(reservationId, type, dataUrl, userId) {
    if (!['avant', 'apres'].includes(type)) return null;
    const photo = {
      id: KapuceGUtils.uid(), reservationId, type,
      urlPhoto: dataUrl, uploadedBy: userId, createdAt: Date.now()
    };
    KapuceGDB.savePhotoVehicule(photo);
    return photo;
  },

  getParReservation(rid)      { return KapuceGDB.getPhotosByReservation(rid); },
  getAvant(rid)               { return KapuceGDB.getPhotosByReservation(rid).filter(p => p.type === 'avant'); },
  getApres(rid)               { return KapuceGDB.getPhotosByReservation(rid).filter(p => p.type === 'apres'); },
  countAvant(rid)             { return this.getAvant(rid).length; },
  minPhotosAvantOK(rid)       { return this.countAvant(rid) >= 4; },

  // Convertit un File en data URL (compressée)
  fileToDataUrl(file, maxW = 1000, quality = 0.72) {
    return new Promise((resolve, reject) => {
      if (!file?.type.startsWith('image/')) { reject('Format non valide'); return; }
      const img = new Image();
      img.onload = () => {
        let w = img.width, h = img.height;
        if (w > maxW) { h = Math.round(h * maxW / w); w = maxW; }
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        c.getContext('2d').drawImage(img, 0, 0, w, h);
        resolve(c.toDataURL('image/jpeg', quality));
        URL.revokeObjectURL(img.src);
      };
      img.onerror = () => reject('Erreur de lecture');
      img.src = URL.createObjectURL(file);
    });
  }
};

// ── Extension KapuceGAdmin : permis, cautions, stats véhicules ──
Object.assign(KapuceGAdmin, {
  getPendingPermis() {
    return KapuceGDB.getPermis()
      .filter(p => p.statut === 'en_attente')
      .map(p => ({ ...p, user: KapuceGDB.getUserById(p.userId) }));
  },
  validerPermis(userId)         { return KapuceGPermis.valider(userId); },
  rejeterPermis(userId, raison) { return KapuceGPermis.rejeter(userId, raison); },

  getLitigesCaution() {
    return KapuceGDB.getCautions()
      .filter(c => c.statut === 'litige')
      .map(c => {
        const r = KapuceGDB.getRentalById(c.reservationId);
        return {
          ...c,
          reservation: r,
          listing: r ? KapuceGDB.getListingById(r.listingId) : null,
          renter:  r ? KapuceGDB.getUserById(r.renterId)     : null,
          owner:   r ? KapuceGDB.getUserById(r.ownerId)      : null,
        };
      });
  },

  arbitrerCaution(cautionId, decision) {
    if (decision === 'proprietaire') return KapuceGCaution.verserAuProprietaire(cautionId);
    if (decision === 'locataire')    return KapuceGCaution.rembourserAuLocataire(cautionId);
    return false;
  },

  statsVehicules() {
    const rentals = KapuceGDB.getRentals().filter(r => {
      const l = KapuceGDB.getListingById(r.listingId);
      return l?.type === 'car-rent';
    });
    const cautions = KapuceGDB.getCautions();
    return {
      total:            rentals.length,
      enAttente:        rentals.filter(r => r.statut === 'en_attente').length,
      confirmees:       rentals.filter(r => r.statut === 'confirmee').length,
      enCours:          rentals.filter(r => r.statut === 'en_cours').length,
      terminees:        rentals.filter(r => r.statut === 'terminee').length,
      litiges:          rentals.filter(r => r.statut === 'litige').length,
      annulees:         rentals.filter(r => r.statut === 'annulee').length,
      cautionsBloquees: cautions.filter(c => ['bloquee','en_attente_liberation'].includes(c.statut)).length,
      cautionsMontant:  cautions.filter(c => ['bloquee','en_attente_liberation'].includes(c.statut))
                                .reduce((s, c) => s + c.montantFcfa, 0),
      permisEnAttente:  KapuceGDB.getPermis().filter(p => p.statut === 'en_attente').length,
    };
  }
});

// ── Migration v5 : champs véhicule sur les annonces car-rent existantes ──
(function migrateV5() {
  const v = KapuceGDB.getVersion();
  if (v < 5 && KapuceGDB.isSeeded()) {
    KapuceGDB.getListings()
      .filter(l => l.type === 'car-rent')
      .forEach(l => {
        let changed = false;
        const defaults = {
          cautionFcfa: 75000, avecChauffeur: false, prixChauffeurJour: 0,
          kilometrageType: 'illimite', kmInclusJour: null, prixKmSupp: null,
          estAssure: true, vehiculeType: 'berline'
        };
        Object.entries(defaults).forEach(([k, v]) => {
          if (l[k] === undefined) { l[k] = v; changed = true; }
        });
        if (changed) KapuceGDB.saveListing(l);
      });
    KapuceGDB.setVersion(5);
  }
})();
