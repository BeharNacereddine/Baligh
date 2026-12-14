<?php // footer.php — Footer + scripts (v1.0 Final) ?>

<!-- ── FOOTER ─────────────────────────────────────────────── -->
<footer class="mt-auto py-5 border-top" style="background:var(--surface);">
  <div class="container">
    <div class="row gy-4 align-items-start">

      <!-- Brand col -->
      <div class="col-12 col-md-4">
        <div class="d-flex align-items-center gap-2 mb-2">
          <div class="balligh-brand-icon" style="width:34px;height:34px;font-size:16px;">🏘️</div>
          <span class="fw-800" style="font-size:17px;"><?=$lang==='ar'?'بلّغ+':($lang==='fr'?'BALIGH+':'BALIGH+')??'BALIGH+'?></span>
          <span class="balligh-brand-badge">v1.0</span>
        </div>
        <p class="text-muted small mb-0" style="max-width:240px;line-height:1.7;">
          <?=$lang==='fr'?'Plateforme Intelligente de Signalement des Problèmes.':
            ($lang==='en'?'Smart Problem Reporting Platform.':
             'منصة الإبلاغ الذكي عن المشاكل.')?>
        </p>
      </div>

      <!-- Links col -->
      <div class="col-6 col-md-2">
        <div class="fw-bold small mb-3" style="color:var(--text);">
          <?=$lang==='fr'?'Navigation':($lang==='en'?'Navigation':'روابط')?>
        </div>
        <div class="d-flex flex-column gap-2">
          <a href="index.php?lang=<?=h($lang)?>"   class="text-muted small footer-link"><?=$lang==='fr'?'Accueil':($lang==='en'?'Home':'الرئيسية')?></a>
          <a href="reports.php?lang=<?=h($lang)?>" class="text-muted small footer-link"><?=$lang==='fr'?'Signalements':($lang==='en'?'Reports':'البلاغات')?></a>
          <a href="map.php?lang=<?=h($lang)?>"     class="text-muted small footer-link"><?=$lang==='fr'?'Carte':($lang==='en'?'Map':'الخريطة')?></a>
        </div>
      </div>

      <!-- Account col -->
      <div class="col-6 col-md-2">
        <div class="fw-bold small mb-3" style="color:var(--text);">
          <?=$lang==='fr'?'Compte':($lang==='en'?'Account':'الحساب')?>
        </div>
        <div class="d-flex flex-column gap-2">
          <?php $me = currentUser(); if ($me): ?>
          <a href="my_reports.php?lang=<?=h($lang)?>" class="text-muted small footer-link"><?=$lang==='fr'?'Mes signalements':($lang==='en'?'My Reports':'بلاغاتي')?></a>
          <a href="profile.php?lang=<?=h($lang)?>"    class="text-muted small footer-link"><?=$lang==='fr'?'Profil':($lang==='en'?'Profile':'الملف الشخصي')?></a>
          <a href="logout.php?lang=<?=h($lang)?>"     class="text-muted small footer-link"><?=$lang==='fr'?'Déconnexion':($lang==='en'?'Logout':'خروج')?></a>
          <?php else: ?>
          <a href="login.php?lang=<?=h($lang)?>"             class="text-muted small footer-link"><?=$lang==='fr'?'Connexion':($lang==='en'?'Sign In':'دخول')?></a>
          <a href="login.php?tab=register&lang=<?=h($lang)?>" class="text-muted small footer-link"><?=$lang==='fr'?"S'inscrire":($lang==='en'?'Register':'تسجيل')?></a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Language col -->
      <div class="col-12 col-md-4 text-md-end">
        <div class="fw-bold small mb-3" style="color:var(--text);">
          <?=$lang==='fr'?'Langue':($lang==='en'?'Language':'اللغة')?>
        </div>
        <div class="d-flex gap-2 justify-content-md-end">
          <?php foreach(['ar'=>['🇩🇿','العربية'],'fr'=>['🇫🇷','Français'],'en'=>['🇬🇧','English']] as $code=>[$flag,$name]): ?>
          <a href="?<?=http_build_query(array_merge($_GET,['lang'=>$code]))?>"
             class="d-flex align-items-center gap-1 px-3 py-2 rounded-3 small fw-semibold text-decoration-none"
             style="background:<?=$lang===$code?'var(--primary-ultra)':'var(--surface-2)'?>;
                    color:<?=$lang===$code?'var(--primary)':'var(--text-2)'?>;
                    border:1.5px solid <?=$lang===$code?'rgba(28,110,242,.2)':'var(--border)'?>;
                    transition:all .18s;">
            <?=$flag?> <?=$name?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

    <hr class="my-4" style="border-color:var(--border);">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div class="text-muted small">
        &copy; <?=date('Y')?> <strong style="color:var(--text);"><?=$lang==='ar'?'بلّغ+':($lang==='fr'?'BALIGH+':'BALIGH+')??'BALIGH+'?></strong>.
        <?=$lang==='fr'?'Tous droits réservés.':($lang==='en'?'All rights reserved.':'جميع الحقوق محفوظة.')?>
      </div>
      <div class="text-muted small">
        <?=$lang==='fr'?'Fait avec ❤️ pour l\'Algérie':($lang==='en'?'Made with ❤️ for Algeria':'صُنع بـ ❤️ للجزائر')?>
      </div>
    </div>
  </div>
</footer>

<!-- Scroll to top -->
<button id="scrollTop" class="scroll-top-btn" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Top">
  <i class="bi bi-arrow-up"></i>
</button>

<!-- ── SCRIPTS ─────────────────────────────────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
// App globals
const APP_LANG   = '<?=h($lang)?>';
const APP_IS_RTL = <?=$isRTL?'true':'false'?>;
const APP_USER   = <?=$me ? json_encode(['id'=>$me['id'],'name'=>$me['name']]) : 'null'?>;
const APP_ADMIN  = <?=isAdmin()?'true':'false'?>;

// ── Mobile Nav ───────────────────────────────────────────────
function openMobileNav() {
  const nav  = document.getElementById('mobileNav');
  const tog  = document.getElementById('mobileToggler');
  const back = document.getElementById('navBackdrop');
  nav.classList.add('open');
  tog.classList.add('open');
  back.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeMobileNav() {
  const nav  = document.getElementById('mobileNav');
  const tog  = document.getElementById('mobileToggler');
  const back = document.getElementById('navBackdrop');
  nav.classList.remove('open');
  tog.classList.remove('open');
  back.classList.remove('open');
  document.body.style.overflow = '';
}
function toggleMobileNav() {
  const nav = document.getElementById('mobileNav');
  nav.classList.contains('open') ? closeMobileNav() : openMobileNav();
}

// Close mobile nav on ESC
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeMobileNav(); closeAllNotifPanels(); }
});

// ── Notification Panel ───────────────────────────────────────
let _notifOpen = false;
function toggleNotif(e) {
  if (e) e.stopPropagation();
  _notifOpen = !_notifOpen;
  const panel = document.getElementById('notifPanel');
  if (!panel) return;
  if (_notifOpen) {
    panel.classList.add('open');
    loadNotifs();
  } else {
    panel.classList.remove('open');
  }
}
function closeAllNotifPanels() {
  _notifOpen = false;
  const panel = document.getElementById('notifPanel');
  if (panel) panel.classList.remove('open');
}
document.addEventListener('click', e => {
  const panel = document.getElementById('notifPanel');
  const bell  = document.getElementById('bellBtn');
  if (panel && bell && !panel.contains(e.target) && !bell.contains(e.target)) {
    closeAllNotifPanels();
  }
});

// ── Scroll to top ─────────────────────────────────────────────
const _stBtn = document.getElementById('scrollTop');
if (_stBtn) {
  window.addEventListener('scroll', () => {
    _stBtn.style.display = window.scrollY > 320 ? 'flex' : 'none';
  });
}

// ── Notifications load ────────────────────────────────────────
function loadNotifs() {
  fetch('api.php?action=notifs&lang=' + APP_LANG)
    .then(r => r.json())
    .then(data => {
      const list = document.getElementById('notifList');
      if (!list) return;
      if (!data || !data.length) {
        list.innerHTML = `<div class="balligh-notif-empty">
          <i class="bi bi-bell-slash"></i>
          <span>${APP_LANG==='ar'?'لا توجد إشعارات':APP_LANG==='fr'?'Aucune notification':'No notifications'}</span>
        </div>`;
        return;
      }
      const icons = {new_report:'📋',status_update:'🔄',vote:'👍',comment:'💬',new_user:'👤',report_sent:'✅'};
      list.innerHTML = data.slice(0,30).map(n => `
        <div class="balligh-notif-item ${n.is_read==0?'unread':''}">
          ${n.is_read==0?'<div class="balligh-notif-dot mt-1"></div>':'<div style="width:7px"></div>'}
          <span class="balligh-notif-icon">${icons[n.type]||'🔔'}</span>
          <div>
            <div class="balligh-notif-title">${n.title}</div>
            <div class="balligh-notif-body">${n.body}</div>
            <div class="balligh-notif-date">${n.created_at}</div>
          </div>
        </div>`).join('');
      // Update badge counts
      const unread = data.filter(n=>n.is_read==0).length;
      document.querySelectorAll('.balligh-bell-badge').forEach(b=>{
        b.textContent = unread > 9 ? '9+' : unread;
        b.style.display = unread ? 'flex' : 'none';
      });
    }).catch(()=>{});
}
function markAllRead() {
  fetch('api.php?action=mark_read', {method:'POST'})
    .then(()=>{ loadNotifs(); showToast(APP_LANG==='ar'?'✅ تم':'✅ Marqué comme lu','success'); });
}

// ── Scroll reveal ─────────────────────────────────────────────
if ('IntersectionObserver' in window) {
  const io = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('fade-up'); io.unobserve(e.target); }
    });
  }, { threshold: .1, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.reveal').forEach(el => {
    el.style.opacity = '0'; el.style.transform = 'translateY(16px)';
    el.style.transition = 'opacity .45s ease, transform .45s ease';
    io.observe(el);
  });
}

// ── Periodic notif refresh ────────────────────────────────────
setInterval(()=>{ if(_notifOpen) loadNotifs(); }, 30000);
</script>
<script src="assets/script.js"></script>
</body>
</html>
<style>
/* Footer link hover */
.footer-link { transition: color .15s; }
.footer-link:hover { color: var(--primary) !important; }
.fw-800 { font-weight: 800 !important; }
.fw-900 { font-weight: 900 !important; }
</style>
