<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang=$_lang=initLang(); $isRTL=$lang==='ar'; $dir=$isRTL?'rtl':'ltr';
$me=currentUser();

$filterStatus=$_GET['status']??'all';
$filterCat   =$_GET['cat']   ??'all';
$search      =trim($_GET['q']??'');
$pg          =max(1,(int)($_GET['p']??1));
$perPage     =9;
$offset      =($pg-1)*$perPage;

$where=['1=1']; $params=[];
if($filterStatus!=='all'){$where[]='r.status=?';$params[]=$filterStatus;}
if($filterCat!=='all')   {$where[]='r.category=?';$params[]=$filterCat;}
if($search!==''){$where[]='(r.title LIKE ? OR r.commune LIKE ? OR r.wilaya LIKE ?)';$s="%$search%";$params[]=$s;$params[]=$s;$params[]=$s;}
$wSQL=implode(' AND ',$where);

$cntStmt=db()->prepare("SELECT COUNT(*) FROM reports r WHERE $wSQL");
$cntStmt->execute($params); $total=(int)$cntStmt->fetchColumn();
$totalPages=max(1,(int)ceil($total/$perPage));

$stmt=db()->prepare("SELECT r.*,u.name author_name,
  (SELECT filename FROM report_images ri WHERE ri.report_id=r.id LIMIT 1) first_img,
  (SELECT COUNT(*) FROM comments c WHERE c.report_id=r.id) comment_count,
  EXISTS(SELECT 1 FROM report_votes rv WHERE rv.report_id=r.id AND rv.user_id=?) user_voted
  FROM reports r LEFT JOIN users u ON u.id=r.user_id
  WHERE $wSQL ORDER BY r.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute(array_merge([$me['id']??null],$params));
$reports=$stmt->fetchAll();

$categories=['road'=>['ar'=>'حفر وطرق','fr'=>'Routes','en'=>'Roads','icon'=>'🛣️','color'=>'#FF6B35'],'lighting'=>['ar'=>'إنارة معطلة','fr'=>'Éclairage','en'=>'Lighting','icon'=>'💡','color'=>'#F5A623'],'waste'=>['ar'=>'نفايات','fr'=>'Déchets','en'=>'Waste','icon'=>'🗑️','color'=>'#4CAF50'],'water'=>['ar'=>'تسرب مياه','fr'=>"Fuite d'eau",'en'=>'Water','icon'=>'💧','color'=>'#2196F3'],'other'=>['ar'=>'أخرى','fr'=>'Autre','en'=>'Other','icon'=>'📋','color'=>'#9C27B0']];
$statusLabels=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending','bg'=>'#FFFBEB','color'=>'#92400E'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress','bg'=>'#EFF6FF','color'=>'#1E40AF'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved','bg'=>'#ECFDF5','color'=>'#065F46']];
$priorityMap=['urgent'=>['bg'=>'#FEF2F2','color'=>'#991B1B','icon'=>'🔴'],'normal'=>['bg'=>'#FFFBEB','color'=>'#92400E','icon'=>'🟡'],'low'=>['bg'=>'#ECFDF5','color'=>'#065F46','icon'=>'🟢']];
function cl(array $c,string $l):string{return $c[$l]??$c['ar'];}
function pUrl(int $p):string{$ps=$_GET;$ps['p']=$p;return '?'.http_build_query($ps);}

$pageTitle=$lang==='fr'?'Signalements':($lang==='en'?'Reports':'البلاغات');
require_once 'header.php';
?>
<div class="py-4">
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
      <h1 class="fw-800 mb-1" style="font-size:22px;"><?=h($pageTitle)?></h1>
      <p class="text-muted small mb-0"><?=$total?> <?=$lang==='fr'?'résultats':($lang==='en'?'results':'نتيجة')?></p>
    </div>
    <?php if($me): ?>
    <a href="create_report.php?lang=<?=h($lang)?>" class="btn btn-primary fw-bold">
      <i class="bi bi-plus-circle me-1"></i><?=$lang==='fr'?'Nouveau':($lang==='en'?'New Report':'بلاغ جديد')?>
    </a>
    <?php endif; ?>
  </div>

  <!-- Filters -->
  <div class="card border-0 shadow-sm mb-4 card-flat" style="border-radius:14px!important;">
    <div class="card-body p-3">
      <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="lang" value="<?=h($lang)?>">
        <div class="col-12 col-sm-auto flex-fill">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="q" class="form-control border-start-0"
                   placeholder="<?=$lang==='fr'?'Rechercher...':($lang==='en'?'Search...':'ابحث...')?>"
                   value="<?=h($search)?>">
          </div>
        </div>
        <div class="col-6 col-sm-auto">
          <select name="status" class="form-select">
            <option value="all" <?=$filterStatus==='all'?'selected':''?>><?=$lang==='fr'?'Tous statuts':($lang==='en'?'All':'الكل')?></option>
            <option value="pending"    <?=$filterStatus==='pending'   ?'selected':''?>>⏳ <?=$statusLabels['pending'][$lang]?></option>
            <option value="processing" <?=$filterStatus==='processing'?'selected':''?>>⚙️ <?=$statusLabels['processing'][$lang]?></option>
            <option value="resolved"   <?=$filterStatus==='resolved'  ?'selected':''?>>✅ <?=$statusLabels['resolved'][$lang]?></option>
          </select>
        </div>
        <div class="col-6 col-sm-auto">
          <select name="cat" class="form-select">
            <option value="all" <?=$filterCat==='all'?'selected':''?>><?=$lang==='fr'?'Tous types':($lang==='en'?'All types':'الكل')?></option>
            <?php foreach($categories as $k=>$c): ?>
            <option value="<?=h($k)?>" <?=$filterCat===$k?'selected':''?>><?=$c['icon']?> <?=h(cl($c,$lang))?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto d-flex gap-1">
          <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i></button>
          <?php if($search||$filterStatus!=='all'||$filterCat!=='all'): ?>
          <a href="reports.php?lang=<?=h($lang)?>" class="btn btn-outline-secondary">✕</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Results -->
  <?php if(empty($reports)): ?>
  <div class="text-center py-5">
    <div style="font-size:56px;opacity:.4;margin-bottom:14px;">🔍</div>
    <h5 class="text-muted"><?=$lang==='fr'?'Aucun résultat':($lang==='en'?'No reports found':'لا توجد بلاغات')?></h5>
  </div>
  <?php else: ?>
  <div class="row g-4 mb-4">
    <?php foreach($reports as $r):
      $cat=$categories[$r['category']]??$categories['other'];
      $st=$statusLabels[$r['status']]??$statusLabels['pending'];
      $pri=$priorityMap[$r['priority']??'normal']??$priorityMap['normal'];
    ?>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card h-100" style="border-radius:14px!important;">
        <?php if($r['first_img']): ?>
        <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>">
          <img src="uploads/<?=h($r['first_img'])?>" loading="lazy" class="card-img-top" style="height:160px;object-fit:cover;border-radius:14px 14px 0 0;">
        </a>
        <?php endif; ?>
        <div class="card-body p-4 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
              <div style="width:38px;height:38px;background:<?=$cat['color']?>18;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;"><?=$cat['icon']?></div>
              <div>
                <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>"
                   class="fw-bold text-dark text-decoration-none d-block stretched-link" style="font-size:14px;line-height:1.3;">
                  <?=h(mb_substr($r['title'],0,46))?><?=mb_strlen($r['title'])>46?'...':''?>
                </a>
                <div class="text-muted" style="font-size:11px;">📍 <?=h($r['wilaya'])?> – <?=h($r['commune'])?></div>
              </div>
            </div>
            <span class="badge rounded-pill flex-shrink-0" style="background:<?=$st['bg']?>;color:<?=$st['color']?>;font-size:11px;"><?=$st[$lang]?></span>
          </div>
          <p class="text-muted small mb-3"><?=h(mb_substr($r['description'],0,110))?>...</p>
          <?php if(($r['priority']??'normal')==='urgent'): ?>
          <div class="mb-2"><span class="badge rounded-pill" style="background:<?=$pri['bg']?>;color:<?=$pri['color']?>;font-size:10px;"><?=$pri['icon']?> Urgent</span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-auto">
            <div class="d-flex align-items-center gap-2">
              <span class="text-muted small">📅 <?=h(date('d/m/Y',strtotime($r['created_at'])))?></span>
              <?php if($r['comment_count']>0): ?><span class="text-muted small">💬 <?=(int)$r['comment_count']?></span><?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-2 position-relative" style="z-index:2;">
              <?php if(!empty($r['ref_num'])): ?>
              <span class="badge bg-primary bg-opacity-10 text-primary" style="font-family:monospace;font-size:10px;">#<?=h($r['ref_num'])?></span>
              <?php endif; ?>
              <?php if($me): ?>
              <button onclick="voteReport('<?=h($r['id'])?>',this)" <?=$r['user_voted']?'disabled':''?>
                      class="btn btn-sm py-1 px-2"
                      style="background:<?=$r['user_voted']?'#EBF2FF':'var(--bs-light)'?>;color:<?=$r['user_voted']?'#1C6EF2':'inherit'?>;font-size:12px;border-radius:99px;border:none;"
                      data-voted="<?=$r['user_voted']?'1':'0'?>">
                👍 <span class="vote-count"><?=(int)$r['votes']?></span>
              </button>
              <?php else: ?>
              <span class="text-muted small">👍 <?=(int)$r['votes']?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if($totalPages>1): ?>
  <nav class="d-flex justify-content-center">
    <ul class="pagination gap-1">
      <li class="page-item <?=$pg<=1?'disabled':''?>">
        <a class="page-link rounded-3" href="<?=pUrl($pg-1)?>"><i class="bi bi-chevron-<?=$isRTL?'right':'left'?>"></i></a>
      </li>
      <?php for($p=1;$p<=$totalPages;$p++):
        if($totalPages>7&&abs($p-$pg)>2&&$p!==1&&$p!==$totalPages){if($p===2||$p===$totalPages-1)echo '<li class="page-item disabled"><span class="page-link">…</span></li>';continue;}
      ?>
      <li class="page-item <?=$p===$pg?'active':''?>">
        <a class="page-link rounded-3" href="<?=pUrl($p)?>"><?=$p?></a>
      </li>
      <?php endfor; ?>
      <li class="page-item <?=$pg>=$totalPages?'disabled':''?>">
        <a class="page-link rounded-3" href="<?=pUrl($pg+1)?>"><i class="bi bi-chevron-<?=$isRTL?'left':'right'?>"></i></a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
</div>
</div>

<script>
function voteReport(rid,btn){
  if(btn.dataset.voted==='1') return;
  fetch('api.php?action=vote',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'report_id='+encodeURIComponent(rid)})
  .then(r=>r.json()).then(d=>{
    if(d.ok){btn.querySelector('.vote-count').textContent=d.votes;btn.dataset.voted='1';btn.style.background='#EBF2FF';btn.style.color='#1C6EF2';btn.disabled=true;showToast('<?=$lang==="fr"?"Vote enregistré !":($lang==="en"?"Vote registered!":"تم التصويت!")?>','success');}
    else if(d.error==='already_voted') showToast('<?=$lang==="fr"?"Déjà voté":($lang==="en"?"Already voted":"صوّتت بالفعل")?>','info');
  });
}
</script>
<?php require_once 'footer.php'; ?>
