<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang=initLang(); $isRTL=$lang==='ar'; $dir=$isRTL?'rtl':'ltr';
requireLogin($lang); $me=currentUser();

$statsRow=db()->prepare("SELECT COUNT(*) total,SUM(status='pending') pending,SUM(status='processing') processing,SUM(status='resolved') resolved FROM reports WHERE user_id=?");
$statsRow->execute([$me['id']]); $stats=$statsRow->fetch();

$stmt=db()->prepare("SELECT r.*,(SELECT filename FROM report_images ri WHERE ri.report_id=r.id LIMIT 1) first_img,(SELECT COUNT(*) FROM comments c WHERE c.report_id=r.id) comment_count FROM reports r WHERE r.user_id=? ORDER BY r.created_at DESC");
$stmt->execute([$me['id']]); $reports=$stmt->fetchAll();

$categories=['road'=>['ar'=>'حفر وطرق','fr'=>'Routes','en'=>'Roads','icon'=>'🛣️','color'=>'#FF6B35'],'lighting'=>['ar'=>'إنارة معطلة','fr'=>'Éclairage','en'=>'Lighting','icon'=>'💡','color'=>'#F5A623'],'waste'=>['ar'=>'نفايات','fr'=>'Déchets','en'=>'Waste','icon'=>'🗑️','color'=>'#4CAF50'],'water'=>['ar'=>'تسرب مياه','fr'=>"Fuite d'eau",'en'=>'Water','icon'=>'💧','color'=>'#2196F3'],'other'=>['ar'=>'أخرى','fr'=>'Autre','en'=>'Other','icon'=>'📋','color'=>'#9C27B0']];
$statusLabels=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending','bg'=>'#FFFBEB','color'=>'#92400E'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress','bg'=>'#EFF6FF','color'=>'#1E40AF'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved','bg'=>'#ECFDF5','color'=>'#065F46']];
function cl(array $c,string $l):string{return $c[$l]??$c['ar'];}

$pageTitle=$lang==='fr'?'Mes signalements':($lang==='en'?'My Reports':'بلاغاتي');
require_once 'header.php';
?>
<div class="py-4">
<div class="container">

  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
      <h1 class="fw-800 mb-1" style="font-size:22px;"><?=h($pageTitle)?></h1>
      <p class="text-muted small mb-0"><?=$lang==='fr'?'Vos signalements envoyés':($lang==='en'?'Your submitted reports':'بلاغاتك المرسلة')?> — <strong><?=h($me['name'])?></strong></p>
    </div>
    <a href="create_report.php?lang=<?=h($lang)?>" class="btn btn-primary fw-bold">
      <i class="bi bi-plus-circle me-1"></i><?=$lang==='fr'?'Nouveau':($lang==='en'?'New Report':'بلاغ جديد')?>
    </a>
  </div>

  <!-- KPIs -->
  <div class="row g-3 mb-4">
    <?php foreach([['total','#1C6EF2','#EBF2FF','📊',$lang==='fr'?'Total':($lang==='en'?'Total':'إجمالي')],['pending','#F59E0B','#FFFBEB','⏳',$lang==='fr'?'En attente':($lang==='en'?'Pending':'انتظار')],['processing','#3B82F6','#EFF6FF','⚙️',$lang==='fr'?'En cours':($lang==='en'?'In Progress':'معالجة')],['resolved','#10B981','#ECFDF5','✅',$lang==='fr'?'Résolus':($lang==='en'?'Resolved':'محلول')]] as [$key,$col,$bg,$ic,$lbl]): ?>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm h-100 card-flat" style="border-radius:12px!important;border-top:3px solid <?=$col?>!important;">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <div style="width:42px;height:42px;background:<?=$bg?>;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;"><?=$ic?></div>
          <div>
            <div class="fw-900" style="font-size:24px;color:<?=$col?>;font-family:'Outfit','Tajawal',sans-serif;line-height:1;"><?=(int)$stats[$key]?></div>
            <div class="text-muted small"><?=$lbl?></div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Reports -->
  <?php if(empty($reports)): ?>
  <div class="text-center py-5">
    <div style="font-size:60px;opacity:.4;margin-bottom:16px;">📭</div>
    <h5 class="text-muted mb-3"><?=$lang==='fr'?'Aucun signalement envoyé.':($lang==='en'?'No reports yet.':'لم ترسل أي بلاغ بعد.')?></h5>
    <a href="create_report.php?lang=<?=h($lang)?>" class="btn btn-primary px-4">
      <i class="bi bi-plus-circle me-2"></i><?=$lang==='fr'?'Envoyer mon premier signalement':($lang==='en'?'Send first report':'أرسل أول بلاغ')?>
    </a>
  </div>
  <?php else: ?>
  <div class="row g-4">
    <?php foreach($reports as $r):
      $cat=$categories[$r['category']]??$categories['other'];
      $st=$statusLabels[$r['status']]??$statusLabels['pending'];
      $pri=$r['priority']??'normal';
      $priMap=['urgent'=>['#FEF2F2','#991B1B','🔴'],'normal'=>['#FFFBEB','#92400E','🟡'],'low'=>['#ECFDF5','#065F46','🟢']];
      [$pBg,$pCo,$pIc]=$priMap[$pri]??$priMap['normal'];
    ?>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card h-100" style="border-radius:14px!important;">
        <?php if($r['first_img']): ?>
        <img src="uploads/<?=h($r['first_img'])?>" loading="lazy" class="card-img-top" style="height:145px;object-fit:cover;border-radius:14px 14px 0 0;">
        <?php endif; ?>
        <div class="card-body p-4 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
              <div style="width:36px;height:36px;background:<?=$cat['color']?>18;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><?=$cat['icon']?></div>
              <div>
                <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>" class="fw-bold text-dark text-decoration-none d-block" style="font-size:14px;line-height:1.3;">
                  <?=h(mb_substr($r['title'],0,44))?><?=mb_strlen($r['title'])>44?'...':''?>
                </a>
                <div class="text-muted" style="font-size:11px;">📍 <?=h($r['wilaya'])?> – <?=h($r['commune'])?></div>
              </div>
            </div>
            <span class="badge rounded-pill flex-shrink-0" style="background:<?=$st['bg']?>;color:<?=$st['color']?>;font-size:11px;"><?=$st[$lang]?></span>
          </div>
          <p class="text-muted small mb-3"><?=h(mb_substr($r['description'],0,100))?>...</p>
          <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">
            <div class="d-flex align-items-center gap-2">
              <span class="text-muted small">📅 <?=h(date('d/m/Y',strtotime($r['created_at'])))?></span>
              <?php if($r['comment_count']>0): ?><span class="text-muted small">💬 <?=(int)$r['comment_count']?></span><?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-2">
              <?php if($pri==='urgent'): ?><span class="badge rounded-pill" style="background:<?=$pBg?>;color:<?=$pCo?>;font-size:10px;"><?=$pIc?></span><?php endif; ?>
              <?php if($r['is_anonymous']??0): ?><span class="badge rounded-pill" style="background:#FEF9C3;color:#854D0E;font-size:10px;">🕵️ <?=$lang==='fr'?'Anonyme':($lang==='en'?'Anonymous':'مجهول')?></span><?php endif; ?>
              <?php if(!empty($r['ref_num'])): ?><span class="badge bg-primary bg-opacity-10 text-primary" style="font-family:monospace;font-size:10px;">#<?=h($r['ref_num'])?></span><?php endif; ?>
              <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>" class="btn btn-sm btn-primary px-3 py-1" style="font-size:12px;border-radius:8px;"><?=$lang==='fr'?'Détails':($lang==='en'?'Details':'تفاصيل')?></a>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>
</div>
<?php require_once 'footer.php'; ?>
