<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang  = initLang(); $isRTL = $lang==='ar'; $dir = $isRTL?'rtl':'ltr';
$me    = currentUser();

$stats = db()->query("SELECT COUNT(*) total,SUM(status='pending') pending,SUM(status='processing') processing,SUM(status='resolved') resolved FROM reports")->fetch();
$userCount  = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='citizen'")->fetchColumn();
$resolvePct = $stats['total']>0 ? round($stats['resolved']/$stats['total']*100) : 0;

$latest = db()->query(
    "SELECT r.*,u.name author_name,
     (SELECT filename FROM report_images ri WHERE ri.report_id=r.id LIMIT 1) first_img
     FROM reports r LEFT JOIN users u ON u.id=r.user_id
     ORDER BY r.created_at DESC LIMIT 3"
)->fetchAll();

$catCounts = [];
foreach(db()->query("SELECT category,COUNT(*) cnt FROM reports GROUP BY category")->fetchAll() as $r)
    $catCounts[$r['category']] = (int)$r['cnt'];

$categories = [
    'road'     =>['ar'=>'حفر وطرق',   'fr'=>'Routes',      'en'=>'Roads',    'icon'=>'🛣️','color'=>'#FF6B35'],
    'lighting' =>['ar'=>'إنارة معطلة','fr'=>'Éclairage',   'en'=>'Lighting', 'icon'=>'💡','color'=>'#F5A623'],
    'waste'    =>['ar'=>'نفايات',      'fr'=>'Déchets',     'en'=>'Waste',    'icon'=>'🗑️','color'=>'#4CAF50'],
    'water'    =>['ar'=>'تسرب مياه',   'fr'=>"Fuite d'eau", 'en'=>'Water',    'icon'=>'💧','color'=>'#2196F3'],
    'other'    =>['ar'=>'أخرى',        'fr'=>'Autre',       'en'=>'Other',    'icon'=>'📋','color'=>'#9C27B0'],
];
$statusLabels=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending','bg'=>'#FFFBEB','color'=>'#92400E'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress','bg'=>'#EFF6FF','color'=>'#1E40AF'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved','bg'=>'#ECFDF5','color'=>'#065F46']];
function cl(array $c,string $l):string{return $c[$l]??$c['ar'];}

$pageTitle = $lang==='fr'?'Accueil':($lang==='en'?'Home':'الرئيسية');
require_once 'header.php';
?>

<!-- HERO -->
<section class="hero-section py-5 py-lg-0" style="min-height:480px;display:flex;align-items:center;">
  <div class="container position-relative py-5" style="z-index:1;">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <?php if(isset($_GET['welcome'])): ?>
        <div class="alert alert-success border-0 rounded-3 mb-4">🎉
          <?=$lang==='fr'?'Bienvenue sur BALIGH+ !':($lang==='en'?'Welcome to BALIGH+!':'مرحباً بك في بلّغ+!')?>
        </div>
        <?php endif; ?>
        <div class="hero-badge mb-3">
          <span class="hero-badge-dot"></span>
          <?=$lang==='fr'?'Plateforme officielle de signalement':($lang==='en'?'Official reporting platform':'المنصة الرسمية للإبلاغ')?>
        </div>
        <h1 class="fw-900 text-white mb-3" style="font-size:clamp(28px,4.5vw,52px);line-height:1.18;font-family:'<?=$isRTL?'Tajawal':'Outfit'?>',sans-serif;">
          <?=$lang==='fr'?'Plateforme Intelligente de Signalement des Problèmes':($lang==='en'?'Smart Problem Reporting Platform':'منصة الإبلاغ الذكي عن المشاكل')?>
        </h1>
        <p class="mb-4" style="font-size:17px;color:rgba(255,255,255,.78);line-height:1.8;max-width:480px;">
          <?=$lang==='fr'?'Signalez un problème en un clic et suivez sa résolution.':($lang==='en'?'Report an issue in one click and track its resolution.':'أبلغ عن مشكلة في حيّك بضغطة واحدة وتابع حلّها.')?>
        </p>
        <div class="d-flex gap-3 flex-wrap mb-4">
          <?php if($me): ?>
          <a href="create_report.php?lang=<?=h($lang)?>" class="btn btn-success btn-lg fw-bold px-4">
            <i class="bi bi-plus-circle-fill me-2"></i><?=$lang==='fr'?'Nouveau signalement':($lang==='en'?'New Report':'بلاغ جديد')?>
          </a>
          <a href="my_reports.php?lang=<?=h($lang)?>" class="btn btn-lg fw-bold px-4"
             style="background:rgba(255,255,255,.12);color:white;border:1px solid rgba(255,255,255,.25);">
            <i class="bi bi-folder2-open me-2"></i><?=$lang==='fr'?'Mes signalements':($lang==='en'?'My Reports':'بلاغاتي')?>
          </a>
          <?php else: ?>
          <a href="login.php?tab=register&lang=<?=h($lang)?>" class="btn btn-success btn-lg fw-bold px-4">
            <i class="bi bi-person-plus-fill me-2"></i><?=$lang==='fr'?"S'inscrire gratuitement":($lang==='en'?'Sign Up Free':'سجّل الآن — مجاناً')?>
          </a>
          <a href="reports.php?lang=<?=h($lang)?>" class="btn btn-lg fw-bold px-4"
             style="background:rgba(255,255,255,.12);color:white;border:1px solid rgba(255,255,255,.25);">
            <i class="bi bi-clipboard-data me-2"></i><?=$lang==='fr'?'Voir les signalements':($lang==='en'?'Browse Reports':'عرض البلاغات')?>
          </a>
          <?php endif; ?>
        </div>
        <!-- Mini stats -->
        <div class="hero-stat-bar d-flex">
          <?php foreach([[(int)$stats['total'],$lang==='fr'?'Total':($lang==='en'?'Total':'إجمالي')],[(int)$stats['resolved'],$lang==='fr'?'Résolus':($lang==='en'?'Resolved':'محلول')],[$userCount,$lang==='fr'?'Citoyens':($lang==='en'?'Citizens':'مواطن')],[$resolvePct.'%',$lang==='fr'?'Taux':($lang==='en'?'Rate':'معدل')]] as $i=>[$num,$lbl]):?>
          <?php if($i>0):?><div class="hero-stat-divider"></div><?php endif;?>
          <div class="hero-stat-item">
            <strong><?=$num?></strong>
            <span><?=$lbl?></span>
          </div>
          <?php endforeach;?>
        </div>
      </div>
      <!-- Floating cards -->
      <div class="col-lg-6 d-none d-lg-block position-relative" style="height:320px;">
        <div class="card p-3 shadow-lg" style="position:absolute;top:0;right:0;width:230px;animation:floatCard 4s ease-in-out infinite;">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div style="width:34px;height:34px;background:#FF6B3515;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px;">🛣️</div>
            <div><div class="fw-bold small"><?=$lang==='fr'?'Route endommagée':($lang==='en'?'Road damage':'حفرة في الطريق')?></div>
            <div class="text-muted" style="font-size:11px;">📍 <?=$lang==='fr'?'Alger':'الجزائر'?></div></div>
          </div>
          <span class="badge rounded-pill" style="background:#ECFDF5;color:#065F46;font-size:11px;">✅ <?=$statusLabels['resolved'][$lang]?></span>
        </div>
        <div class="card p-3 shadow-lg" style="position:absolute;top:110px;left:0;width:220px;animation:floatCard 4s ease-in-out infinite 1.5s;">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div style="width:34px;height:34px;background:#F5A62315;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px;">💡</div>
            <div><div class="fw-bold small"><?=$lang==='fr'?'Éclairage défaillant':($lang==='en'?'Broken light':'إنارة معطلة')?></div>
            <div class="text-muted" style="font-size:11px;">📍 <?=$lang==='fr'?'Oran':'وهران'?></div></div>
          </div>
          <span class="badge rounded-pill" style="background:#EFF6FF;color:#1E40AF;font-size:11px;">⚙️ <?=$statusLabels['processing'][$lang]?></span>
        </div>
        <div class="card p-3 shadow" style="position:absolute;bottom:30px;right:20px;min-width:140px;animation:floatCard 4s ease-in-out infinite 2s;">
          <div class="fw-900 text-success" style="font-size:26px;font-family:'Outfit',sans-serif;line-height:1;"><?=$resolvePct?>%</div>
          <div class="text-muted" style="font-size:11px;"><?=$lang==='fr'?'Résolu':($lang==='en'?'Resolved':'معدل الحل')?></div>
          <div class="mt-2" style="height:5px;background:#E2E8F0;border-radius:99px;overflow:hidden;">
            <div style="height:100%;width:<?=$resolvePct?>%;background:linear-gradient(90deg,#10B981,#34D399);border-radius:99px;"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<style>@keyframes floatCard{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}} .fw-900{font-weight:900!important;}</style>

<!-- HOW IT WORKS -->
<section class="py-5 bg-white">
  <div class="container">
    <h2 class="text-center fw-800 mb-5" style="font-family:'<?=$isRTL?'Tajawal':'Outfit'?>',sans-serif;">
      <?=$lang==='fr'?'Comment ça marche ?':($lang==='en'?'How It Works':'كيف تعمل المنصة؟')?>
    </h2>
    <div class="row g-4">
      <?php foreach([
        ['🔐',$lang==='fr'?'Créez votre compte':($lang==='en'?'Create Account':'سجّل حسابك'),$lang==='fr'?'Inscription gratuite':($lang==='en'?'Free sign-up':'إنشاء حساب مجاني'),'#1C6EF2','#EBF2FF'],
        ['📍',$lang==='fr'?'Localisez':($lang==='en'?'Locate it':'حدد الموقع'),$lang==='fr'?'Carte ou GPS':($lang==='en'?'Map or GPS':'خريطة أو GPS'),'#10B981','#ECFDF5'],
        ['🔔',$lang==='fr'?'Suivez':($lang==='en'?'Track it':'تابع'),$lang==='fr'?'Notifications en temps réel':($lang==='en'?'Real-time notifications':'إشعارات فورية'),'#F59E0B','#FFFBEB'],
        ['🏛️',$lang==='fr'?'Résolution':($lang==='en'?'Resolution':'الحل'),$lang==='fr'?'Transmis aux autorités':($lang==='en'?'Forwarded to authorities':'يصل للجهة المعنية'),'#8B5CF6','#F5F3FF'],
      ] as $i=>[$ic,$t,$d,$col,$bg]): ?>
      <div class="col-6 col-lg-3 reveal">
        <div class="card h-100 p-4 text-center border-0" style="border-radius:14px!important;">
          <div style="width:56px;height:56px;background:<?=$bg?>;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 14px;position:relative;">
            <?=$ic?>
            <div style="position:absolute;top:-6px;right:-6px;width:22px;height:22px;border-radius:50%;background:<?=$col?>;color:white;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;"><?=$i+1?></div>
          </div>
          <h6 class="fw-bold mb-1"><?=h($t)?></h6>
          <p class="text-muted small mb-0"><?=h($d)?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="py-5">
  <div class="container">
    <h2 class="text-center fw-800 mb-4" style="font-family:'<?=$isRTL?'Tajawal':'Outfit'?>',sans-serif;">
      <?=$lang==='fr'?'Types de signalements':($lang==='en'?'Report Types':'أنواع البلاغات')?>
    </h2>
    <div class="row g-3">
      <?php foreach($categories as $key=>$cat):
        $cnt=$catCounts[$key]??0; $pct=$stats['total']>0?round($cnt/$stats['total']*100):0;
      ?>
      <div class="col-6 col-md-4 col-lg reveal">
        <a href="reports.php?lang=<?=h($lang)?>&cat=<?=h($key)?>"
           class="card p-3 text-center text-decoration-none h-100"
           style="border-radius:14px!important;border-color:var(--border)!important;transition:all .22s!important;">
          <div style="width:50px;height:50px;border-radius:12px;background:<?=$cat['color']?>18;border:1.5px solid <?=$cat['color']?>30;display:flex;align-items:center;justify-content:center;font-size:24px;margin:0 auto 10px;"><?=$cat['icon']?></div>
          <div class="fw-bold small"><?=h(cl($cat,$lang))?></div>
          <div class="small mt-1 fw-semibold" style="color:<?=$cat['color']?>"><?=$cnt?></div>
          <div class="mt-2" style="height:4px;background:<?=$cat['color']?>20;border-radius:99px;overflow:hidden;">
            <div style="height:100%;width:<?=$pct?>%;background:<?=$cat['color']?>;border-radius:99px;"></div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- LATEST REPORTS -->
<?php if(!empty($latest)): ?>
<section class="py-5 bg-white">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-800 mb-0" style="font-family:'<?=$isRTL?'Tajawal':'Outfit'?>',sans-serif;">
        <?=$lang==='fr'?'Derniers signalements':($lang==='en'?'Latest Reports':'آخر البلاغات')?>
      </h2>
      <a href="reports.php?lang=<?=h($lang)?>" class="btn btn-outline-primary btn-sm rounded-3">
        <?=$lang==='fr'?'Voir tout':($lang==='en'?'View all':'الكل')?> →
      </a>
    </div>
    <div class="row g-4">
      <?php foreach($latest as $r):
        $cat=$categories[$r['category']]??$categories['other'];
        $st=$statusLabels[$r['status']]??$statusLabels['pending'];
      ?>
      <div class="col-12 col-md-6 col-lg-4 reveal">
        <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>"
           class="card p-4 text-decoration-none h-100"
           style="border-radius:14px!important;border-color:var(--border)!important;">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
              <div style="width:38px;height:38px;border-radius:10px;background:<?=$cat['color']?>15;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;"><?=$cat['icon']?></div>
              <div>
                <div class="fw-bold text-dark" style="font-size:14px;line-height:1.3;"><?=h(mb_substr($r['title'],0,44))?><?=mb_strlen($r['title'])>44?'...':''?></div>
                <div class="text-muted" style="font-size:11px;">📍 <?=h($r['wilaya'])?> – <?=h($r['commune'])?></div>
              </div>
            </div>
            <span class="badge rounded-pill flex-shrink-0" style="background:<?=$st['bg']?>;color:<?=$st['color']?>;font-size:11px;"><?=$st[$lang]?></span>
          </div>
          <p class="text-muted small mb-3"><?=h(mb_substr($r['description'],0,100))?>...</p>
          <?php if($r['first_img']): ?>
          <img src="uploads/<?=h($r['first_img'])?>" loading="lazy" class="rounded-3 w-100 mb-3" style="height:130px;object-fit:cover;">
          <?php endif; ?>
          <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">
            <span class="text-muted small">📅 <?=h(date('d/m/Y',strtotime($r['created_at'])))?></span>
            <span class="text-muted small">👍 <?=(int)$r['votes']?></span>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="py-5">
  <div class="container">
    <div class="rounded-4 p-4 p-md-5 text-white position-relative overflow-hidden"
         style="background:linear-gradient(135deg,#0D1B3E,#0D47A1 55%,#1565C0);">
      <div style="position:absolute;inset:0;background:radial-gradient(ellipse at 30% 50%,rgba(77,148,255,.2),transparent 55%);"></div>
      <div class="row align-items-center g-4 position-relative">
        <div class="col-lg-7">
          <h2 class="fw-900 mb-3" style="font-family:'<?=$isRTL?'Tajawal':'Outfit'?>',sans-serif;font-size:clamp(22px,4vw,32px);">
            <?=$lang==='fr'?'Prêt à améliorer votre quartier ?':($lang==='en'?'Ready to improve your neighborhood?':'جاهز لتحسين حيّك؟')?>
          </h2>
          <p class="mb-4" style="opacity:.8;">
            <?=$lang==='fr'?'Rejoignez des citoyens engagés pour une ville meilleure.':($lang==='en'?'Join engaged citizens for a better city.':'انضم لمواطنين يبنون مدينة أفضل.')?>
          </p>
          <div class="d-flex gap-3 flex-wrap">
            <?php if(!$me&&!isAdmin()): ?>
            <a href="login.php?tab=register&lang=<?=h($lang)?>" class="btn btn-success btn-lg fw-bold px-4">
              📝 <?=$lang==='fr'?'Rejoindre':($lang==='en'?'Join Now':'انضم الآن')?>
            </a>
            <?php else: ?>
            <a href="create_report.php?lang=<?=h($lang)?>" class="btn btn-success btn-lg fw-bold px-4">
              ➕ <?=$lang==='fr'?'Nouveau signalement':($lang==='en'?'New Report':'بلاغ جديد')?>
            </a>
            <?php endif; ?>
            <a href="map.php?lang=<?=h($lang)?>" class="btn btn-lg fw-bold px-4"
               style="background:rgba(255,255,255,.12);color:white;border:1px solid rgba(255,255,255,.25);">
              🗺️ <?=$lang==='fr'?'Voir la carte':($lang==='en'?'View Map':'الخريطة')?>
            </a>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="row g-3">
            <?php foreach([['📊',(int)$stats['total'],$lang==='fr'?'Signalements':($lang==='en'?'Reports':'بلاغ')],['✅',(int)$stats['resolved'],$lang==='fr'?'Résolus':($lang==='en'?'Resolved':'محلول')],['👥',$userCount,$lang==='fr'?'Citoyens':($lang==='en'?'Citizens':'مواطن')],['⭐',$resolvePct.'%',$lang==='fr'?'Taux':($lang==='en'?'Rate':'معدل')]] as [$ic,$n,$l]): ?>
            <div class="col-6">
              <div class="d-flex align-items-center gap-3 rounded-3 p-3"
                   style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);">
                <span style="font-size:22px;"><?=$ic?></span>
                <div>
                  <div class="fw-900 text-white" style="font-size:20px;font-family:'Outfit',sans-serif;line-height:1;"><?=$n?></div>
                  <div style="font-size:11px;color:rgba(255,255,255,.6);"><?=$l?></div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once 'footer.php'; ?>
