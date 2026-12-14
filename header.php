<?php
// header.php — Professional Bootstrap 5 navbar (v1.0 Final)
$me    = currentUser();
$flash = getFlash();
$notifCount = 0;
if ($me) {
    $s = db()->prepare("SELECT COUNT(*) FROM notifications WHERE target=? AND is_read=0");
    $s->execute([$me['id']]);
    $notifCount = (int)$s->fetchColumn();
} elseif (isAdmin()) {
    $s = db()->prepare("SELECT COUNT(*) FROM notifications WHERE target='admin' AND is_read=0");
    $s->execute();
    $notifCount = (int)$s->fetchColumn();
}
$pageTitle = $pageTitle ?? 'BALIGH+';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$navLabels = [
    'home'   => ['ar'=>'الرئيسية', 'fr'=>'Accueil',        'en'=>'Home'],
    'reports'=> ['ar'=>'البلاغات', 'fr'=>'Signalements',    'en'=>'Reports'],
    'map'    => ['ar'=>'الخريطة',  'fr'=>'Carte',           'en'=>'Map'],
    'new'    => ['ar'=>'بلاغ جديد','fr'=>'Nouveau',         'en'=>'New Report'],
    'mine'   => ['ar'=>'بلاغاتي',  'fr'=>'Mes signalements','en'=>'My Reports'],
    'panel'  => ['ar'=>'لوحة التحكم','fr'=>'Dashboard',     'en'=>'Dashboard'],
    'login'  => ['ar'=>'دخول',     'fr'=>'Connexion',       'en'=>'Sign In'],
    'reg'    => ['ar'=>'تسجيل',    'fr'=>"S'inscrire",      'en'=>'Register'],
    'logout' => ['ar'=>'خروج',     'fr'=>'Déconnexion',     'en'=>'Logout'],
    'profile'=> ['ar'=>'الملف الشخصي','fr'=>'Profil',       'en'=>'Profile'],
    'notifs' => ['ar'=>'الإشعارات','fr'=>'Notifications',   'en'=>'Notifications'],
    'markread'=>['ar'=>'تحديد كمقروء','fr'=>'Tout lire',    'en'=>'Mark all read'],
    'nonot'  => ['ar'=>'لا توجد إشعارات','fr'=>'Aucune notification','en'=>'No notifications'],
];
function nl(string $k, string $lang, array $labels): string {
    return $labels[$k][$lang] ?? $labels[$k]['ar'] ?? $k;
}
?>
<!DOCTYPE html>
<html lang="<?=h($lang)?>" dir="<?=h($dir)?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#1C6EF2">
<meta name="description" content="<?=$lang==='fr'?'Plateforme Intelligente de Signalement des Problèmes':($lang==='en'?'Smart Problem Reporting Platform':'منصة الإبلاغ الذكي عن المشاكل')?>">
<meta name="robots" content="index, follow">
<title><?=h($pageTitle)?> — BALIGH+</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%231C6EF2'/><text y='.9em' font-size='72' x='12'>🏘️</text></svg>">

<!-- Bootstrap 5.3 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<!-- Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css"/>
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css"/>
<!-- Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Outfit:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<!-- Custom CSS -->
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?=$isRTL?'rtl':''?>">

<!-- Page Loader -->
<div id="page-loader"></div>

<!-- ── NAVBAR ──────────────────────────────────────────────── -->
<nav class="balligh-nav" id="mainNav">
  <div class="balligh-nav-inner">

    <!-- Logo -->
    <a class="balligh-brand" href="index.php?lang=<?=h($lang)?>">
      <div class="balligh-brand-icon">🏘️</div>
      <span class="balligh-brand-name"><?=$lang==='ar'?'بلّغ+':($lang==='fr'?'BALIGH+':'BALIGH+')??'BALIGH+'?></span>
      <span class="balligh-brand-badge">v1.0</span>
    </a>

    <!-- Desktop Nav Links -->
    <div class="balligh-nav-links">
      <a href="index.php?lang=<?=h($lang)?>" class="balligh-nav-link <?=$currentPage==='index'?'active':''?>">
        <i class="bi bi-house"></i>
        <span><?=nl('home',$lang,$navLabels)?></span>
      </a>
      <a href="reports.php?lang=<?=h($lang)?>" class="balligh-nav-link <?=$currentPage==='reports'?'active':''?>">
        <i class="bi bi-clipboard-data"></i>
        <span><?=nl('reports',$lang,$navLabels)?></span>
      </a>
      <a href="map.php?lang=<?=h($lang)?>" class="balligh-nav-link <?=$currentPage==='map'?'active':''?>">
        <i class="bi bi-map"></i>
        <span><?=nl('map',$lang,$navLabels)?></span>
      </a>
      <?php if ($me): ?>
      <a href="create_report.php?lang=<?=h($lang)?>" class="balligh-nav-link balligh-nav-new <?=$currentPage==='create_report'?'active':''?>">
        <i class="bi bi-plus-circle-fill"></i>
        <span><?=nl('new',$lang,$navLabels)?></span>
      </a>
      <a href="my_reports.php?lang=<?=h($lang)?>" class="balligh-nav-link <?=$currentPage==='my_reports'?'active':''?>">
        <i class="bi bi-folder2-open"></i>
        <span><?=nl('mine',$lang,$navLabels)?></span>
      </a>
      <?php elseif (isAdmin()): ?>
      <a href="dashboard.php?lang=<?=h($lang)?>" class="balligh-nav-link <?=$currentPage==='dashboard'?'active':''?>">
        <i class="bi bi-shield-check"></i>
        <span><?=nl('panel',$lang,$navLabels)?></span>
      </a>
      <?php endif; ?>
    </div>

    <!-- Right side -->
    <div class="balligh-nav-right">

      <!-- Bell (desktop) -->
      <?php if ($me || isAdmin()): ?>
      <div class="balligh-bell-wrap d-none d-lg-block">
        <button class="balligh-bell <?=$notifCount>0?'has-notif':''?>" id="bellBtn" onclick="toggleNotif(event)">
          <i class="bi bi-bell<?=$notifCount>0?'-fill':''?>"></i>
          <?php if ($notifCount > 0): ?>
          <span class="balligh-bell-badge"><?=$notifCount > 9 ? '9+' : $notifCount?></span>
          <?php endif; ?>
        </button>
        <!-- Notif dropdown -->
        <div class="balligh-notif-panel" id="notifPanel">
          <div class="balligh-notif-head">
            <span class="fw-bold small"><?=nl('notifs',$lang,$navLabels)?></span>
            <button class="balligh-notif-mark" onclick="markAllRead()">
              <?=nl('markread',$lang,$navLabels)?>
            </button>
          </div>
          <div class="balligh-notif-list" id="notifList">
            <div class="balligh-notif-empty">
              <i class="bi bi-bell-slash"></i>
              <span><?=nl('nonot',$lang,$navLabels)?></span>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- User menu -->
      <?php if ($me): ?>
      <div class="dropdown">
        <button class="balligh-user-btn dropdown-toggle" data-bs-toggle="dropdown" data-bs-offset="0,8">
          <div class="balligh-avatar"><?=mb_substr($me['name'],0,1)?></div>
          <span class="d-none d-xl-inline"><?=h(explode(' ',$me['name'])[0])?></span>
          <i class="bi bi-chevron-down small opacity-50"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end balligh-dropdown shadow border-0 mt-1">
          <li class="px-3 py-2 border-bottom">
            <div class="fw-bold small"><?=h($me['name'])?></div>
            <div class="text-muted" style="font-size:11px;"><?=h($me['email'])?></div>
          </li>
          <li><a class="dropdown-item balligh-dd-item" href="profile.php?lang=<?=h($lang)?>">
            <i class="bi bi-person-circle"></i><?=nl('profile',$lang,$navLabels)?></a></li>
          <li><a class="dropdown-item balligh-dd-item" href="my_reports.php?lang=<?=h($lang)?>">
            <i class="bi bi-folder2-open"></i><?=nl('mine',$lang,$navLabels)?></a></li>
          <li><a class="dropdown-item balligh-dd-item" href="create_report.php?lang=<?=h($lang)?>">
            <i class="bi bi-plus-circle"></i><?=nl('new',$lang,$navLabels)?></a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item balligh-dd-item balligh-dd-logout" href="logout.php?lang=<?=h($lang)?>">
            <i class="bi bi-box-arrow-right"></i><?=nl('logout',$lang,$navLabels)?></a></li>
        </ul>
      </div>

      <?php elseif (isAdmin()): ?>
      <a href="dashboard.php?lang=<?=h($lang)?>" class="balligh-btn-outline">
        <i class="bi bi-shield-check"></i>
        <span class="d-none d-md-inline"><?=nl('panel',$lang,$navLabels)?></span>
      </a>
      <a href="logout.php?lang=<?=h($lang)?>" class="balligh-btn-danger">
        <i class="bi bi-box-arrow-right"></i>
      </a>

      <?php else: ?>
      <a href="login.php?lang=<?=h($lang)?>" class="balligh-btn-outline">
        <i class="bi bi-key"></i>
        <span><?=nl('login',$lang,$navLabels)?></span>
      </a>
      <a href="login.php?tab=register&lang=<?=h($lang)?>" class="balligh-btn-primary">
        <i class="bi bi-person-plus"></i>
        <span class="d-none d-md-inline"><?=nl('reg',$lang,$navLabels)?></span>
      </a>
      <?php endif; ?>

      <!-- Language switcher -->
      <div class="dropdown">
        <button class="balligh-lang-btn dropdown-toggle" data-bs-toggle="dropdown" data-bs-offset="0,8">
          <?=$lang==='ar'?'🇩🇿':($lang==='fr'?'🇫🇷':'🇬🇧')?>
          <span class="d-none d-sm-inline"><?=$lang==='ar'?'ع':($lang==='fr'?'FR':'EN')?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end balligh-dropdown shadow border-0 mt-1" style="min-width:150px;">
          <?php foreach(['ar'=>['🇩🇿','العربية','rtl'],'fr'=>['🇫🇷','Français','ltr'],'en'=>['🇬🇧','English','ltr']] as $code=>[$flag,$name,$d]): ?>
          <li>
            <a class="dropdown-item balligh-dd-item <?=$lang===$code?'balligh-dd-active':''?>"
               href="?<?=http_build_query(array_merge($_GET,['lang'=>$code]))?>">
              <span><?=$flag?></span>
              <span><?=$name?></span>
              <?php if($lang===$code): ?><i class="bi bi-check2 ms-auto text-primary"></i><?php endif; ?>
            </a>
          </li>
          <?php endforeach; ?>
          <li><hr class="dropdown-divider my-1"></li>
          <li>
            <a class="dropdown-item balligh-dd-item d-flex align-items-center gap-2"
               href="?<?=http_build_query(array_merge($_GET,['lang'=>'ar']))?>"
               title="Tamazight — يعمل بالعربية مؤقتاً">
              <span>🇩🇿</span>
              <span>Tamazight</span>
              <span class="ms-auto badge rounded-pill" style="background:#FEF3C7;color:#92400E;font-size:9px;font-weight:600;">قريباً</span>
            </a>
          </li>
        </ul>
      </div>

      <!-- Mobile toggle -->
      <button class="balligh-toggler d-lg-none" id="mobileToggler" onclick="toggleMobileNav()">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>

  <!-- Mobile Nav -->
  <div class="balligh-mobile-nav" id="mobileNav">
    <a href="index.php?lang=<?=h($lang)?>" class="balligh-mob-link <?=$currentPage==='index'?'active':''?>">
      <i class="bi bi-house-fill"></i><?=nl('home',$lang,$navLabels)?>
    </a>
    <a href="reports.php?lang=<?=h($lang)?>" class="balligh-mob-link <?=$currentPage==='reports'?'active':''?>">
      <i class="bi bi-clipboard-data-fill"></i><?=nl('reports',$lang,$navLabels)?>
    </a>
    <a href="map.php?lang=<?=h($lang)?>" class="balligh-mob-link <?=$currentPage==='map'?'active':''?>">
      <i class="bi bi-map-fill"></i><?=nl('map',$lang,$navLabels)?>
    </a>
    <?php if ($me): ?>
    <a href="create_report.php?lang=<?=h($lang)?>" class="balligh-mob-link balligh-mob-new <?=$currentPage==='create_report'?'active':''?>">
      <i class="bi bi-plus-circle-fill"></i><?=nl('new',$lang,$navLabels)?>
    </a>
    <a href="my_reports.php?lang=<?=h($lang)?>" class="balligh-mob-link <?=$currentPage==='my_reports'?'active':''?>">
      <i class="bi bi-folder2-open"></i><?=nl('mine',$lang,$navLabels)?>
    </a>
    <a href="profile.php?lang=<?=h($lang)?>" class="balligh-mob-link <?=$currentPage==='profile'?'active':''?>">
      <i class="bi bi-person-circle"></i><?=nl('profile',$lang,$navLabels)?>
    </a>
    <div class="balligh-mob-divider"></div>
    <?php if ($notifCount > 0): ?>
    <button class="balligh-mob-link" onclick="toggleNotif(event);toggleMobileNav();">
      <i class="bi bi-bell-fill text-warning"></i>
      <?=nl('notifs',$lang,$navLabels)?>
      <span class="balligh-bell-badge ms-auto"><?=$notifCount?></span>
    </button>
    <?php endif; ?>
    <a href="logout.php?lang=<?=h($lang)?>" class="balligh-mob-link balligh-mob-logout">
      <i class="bi bi-box-arrow-right"></i><?=nl('logout',$lang,$navLabels)?>
    </a>
    <?php elseif (isAdmin()): ?>
    <a href="dashboard.php?lang=<?=h($lang)?>" class="balligh-mob-link <?=$currentPage==='dashboard'?'active':''?>">
      <i class="bi bi-shield-check-fill"></i><?=nl('panel',$lang,$navLabels)?>
    </a>
    <div class="balligh-mob-divider"></div>
    <a href="logout.php?lang=<?=h($lang)?>" class="balligh-mob-link balligh-mob-logout">
      <i class="bi bi-box-arrow-right"></i><?=nl('logout',$lang,$navLabels)?>
    </a>
    <?php else: ?>
    <div class="balligh-mob-divider"></div>
    <a href="login.php?lang=<?=h($lang)?>" class="balligh-mob-link">
      <i class="bi bi-key-fill"></i><?=nl('login',$lang,$navLabels)?>
    </a>
    <a href="login.php?tab=register&lang=<?=h($lang)?>" class="balligh-mob-link balligh-mob-new">
      <i class="bi bi-person-plus-fill"></i><?=nl('reg',$lang,$navLabels)?>
    </a>
    <?php endif; ?>
    <!-- Mobile lang switcher -->
    <div class="balligh-mob-divider"></div>
    <div class="d-flex gap-2 px-3 pb-3">
      <?php foreach(['ar'=>['🇩🇿','ع'],'fr'=>['🇫🇷','FR'],'en'=>['🇬🇧','EN']] as $code=>[$flag,$lbl]): ?>
      <a href="?<?=http_build_query(array_merge($_GET,['lang'=>$code]))?>"
         class="flex-fill text-center py-2 rounded-3 small fw-bold text-decoration-none"
         style="background:<?=$lang===$code?'var(--bs-primary)':'#F0F4FA'?>;color:<?=$lang===$code?'white':'#64748B'?>;">
        <?=$flag?> <?=$lbl?>
      </a>
      <?php endforeach; ?>
      <a href="?<?=http_build_query(array_merge($_GET,['lang'=>'ar']))?>"
         class="flex-fill text-center py-2 rounded-3 small fw-bold text-decoration-none"
         style="background:#F0F4FA;color:#64748B;"
         title="Tamazight — يعمل بالعربية مؤقتاً">
        🇩🇿 TMZ
      </a>
    </div>
  </div>
</nav>
<!-- Nav backdrop -->
<div class="balligh-backdrop" id="navBackdrop" onclick="closeMobileNav()"></div>

<!-- Flash Message -->
<?php if ($flash): ?>
<div class="container-fluid px-3 px-lg-4 pt-3">
  <div class="alert alert-<?=$flash['type']==='success'?'success':($flash['type']==='error'?'danger':'info')?> alert-dismissible fade show rounded-3 shadow-sm border-0" role="alert">
    <div class="d-flex align-items-center gap-2">
      <?=$flash['type']==='success'?'<i class="bi bi-check-circle-fill text-success"></i>':($flash['type']==='error'?'<i class="bi bi-x-circle-fill text-danger"></i>':'<i class="bi bi-info-circle-fill text-info"></i>')?>
      <span><?=h($flash['msg'])?></span>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>
