<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang=initLang(); $isRTL=$lang==='ar'; $dir=$isRTL?'rtl':'ltr';
requireAdmin($lang);

// ═══ ACTIONS ═══════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD']==="POST" && isset($_POST['update_report'])) {
    $rid=$_POST['report_id']??''; $ns=$_POST['status']??''; $np=$_POST['priority']??'normal';
    if ($rid && in_array($ns,['pending','processing','resolved'])) {
        $old=db()->prepare('SELECT status,user_id,title FROM reports WHERE id=?');
        $old->execute([$rid]); $rpt=$old->fetch();
        if ($rpt) {
            db()->prepare('UPDATE reports SET status=?,priority=?,updated_at=NOW() WHERE id=?')->execute([$ns,$np,$rid]);
            if ($rpt['status']!==$ns) {
                db()->prepare('INSERT INTO report_history (report_id,from_status,to_status,changed_by) VALUES (?,?,?,?)')->execute([$rid,$rpt['status'],$ns,'admin']);
                pushNotif($rpt['user_id'],'status_update','🔄 Mise à jour',"\"{$rpt['title']}\" → $ns",$rid);
            }
            setFlash('success',$lang==='fr'?'Mis à jour.':($lang==='en'?'Updated.':'تم التحديث.'));
        }
    }
    header('Location: dashboard.php?lang='.$lang.'&tab=reports'); exit;
}
if (isset($_GET['delete_report'])) {
    db()->prepare('DELETE FROM reports WHERE id=?')->execute([$_GET['delete_report']]);
    setFlash('success',$lang==='fr'?'Supprimé.':($lang==='en'?'Deleted.':'تم الحذف.'));
    header('Location: dashboard.php?lang='.$lang.'&tab=reports'); exit;
}
if ($_SERVER['REQUEST_METHOD']==="POST" && isset($_POST['toggle_ban'])) {
    $uid=$_POST['user_id']??'';
    $cur=db()->prepare('SELECT banned FROM users WHERE id=?'); $cur->execute([$uid]); $u=$cur->fetch();
    if ($u) { db()->prepare('UPDATE users SET banned=? WHERE id=?')->execute([$u['banned']?0:1,$uid]); }
    header('Location: dashboard.php?lang='.$lang.'&tab=users'); exit;
}
if (isset($_GET['delete_user'])) {
    db()->prepare('DELETE FROM users WHERE id=? AND role!="admin"')->execute([$_GET['delete_user']]);
    setFlash('success',$lang==='fr'?'Utilisateur supprimé.':($lang==='en'?'User deleted.':'تم الحذف.'));
    header('Location: dashboard.php?lang='.$lang.'&tab=users'); exit;
}
if (isset($_GET['delete_comment'])) {
    db()->prepare('DELETE FROM comments WHERE id=?')->execute([$_GET['delete_comment']]);
    setFlash('success',$lang==='fr'?'Commentaire supprimé.':($lang==='en'?'Deleted.':'تم الحذف.'));
    header('Location: dashboard.php?lang='.$lang.'&tab=comments'); exit;
}

// ═══ DATA ═══════════════════════════════════════════════════════
$overall   = db()->query("SELECT COUNT(*) total,SUM(status='pending') pending,SUM(status='processing') processing,SUM(status='resolved') resolved FROM reports")->fetch();
$totalUsers= (int)db()->query("SELECT COUNT(*) FROM users WHERE role='citizen'")->fetchColumn();
$newToday  = (int)db()->query("SELECT COUNT(*) FROM reports WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$resolvePct= $overall['total']>0 ? round($overall['resolved']/$overall['total']*100) : 0;
$tab       = $_GET['tab'] ?? 'reports';

// Reports
$fSt=$_GET['status']??'all'; $fCat=$_GET['cat']??'all'; $sch=trim($_GET['q']??'');
$where=['1=1']; $params=[];
if($fSt!=='all'){$where[]='r.status=?';$params[]=$fSt;}
if($fCat!=='all'){$where[]='r.category=?';$params[]=$fCat;}
if($sch!==''){$where[]='(r.title LIKE ? OR r.commune LIKE ? OR r.wilaya LIKE ?)';$s="%$sch%";$params[]=$s;$params[]=$s;$params[]=$s;}
$wSQL=implode(' AND ',$where);
$cntS=db()->prepare("SELECT COUNT(*) FROM reports r WHERE $wSQL"); $cntS->execute($params); $fc=(int)$cntS->fetchColumn();
$rS=db()->prepare("SELECT r.*,u.name author_name,(SELECT COUNT(*) FROM comments c WHERE c.report_id=r.id) cc FROM reports r LEFT JOIN users u ON u.id=r.user_id WHERE $wSQL ORDER BY r.created_at DESC LIMIT 60");
$rS->execute($params); $reports=$rS->fetchAll();

// Users
$users=db()->query("SELECT u.*,COUNT(r.id) rc FROM users u LEFT JOIN reports r ON r.user_id=u.id WHERE u.role='citizen' GROUP BY u.id ORDER BY u.joined DESC")->fetchAll();

// Comments
$cq=trim($_GET['cq']??'');
$cW=$cq?'WHERE (c.text LIKE ? OR c.author_name LIKE ?)':'';
$cP=$cq?["%$cq%","%$cq%"]:[];
$cS=db()->prepare("SELECT c.*,r.title rt FROM comments c LEFT JOIN reports r ON r.id=c.report_id $cW ORDER BY c.created_at DESC LIMIT 100");
$cS->execute($cP); $comments=$cS->fetchAll();

// Charts data
$monthly=db()->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m,COUNT(*) n FROM reports WHERE created_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY m ORDER BY m ASC")->fetchAll();
$byCat  =db()->query("SELECT category,COUNT(*) n FROM reports GROUP BY category")->fetchAll();

$cats=['road'=>['ar'=>'حفر وطرق','fr'=>'Routes','en'=>'Roads','icon'=>'🛣️','color'=>'#FF6B35'],'lighting'=>['ar'=>'إنارة معطلة','fr'=>'Éclairage','en'=>'Lighting','icon'=>'💡','color'=>'#F5A623'],'waste'=>['ar'=>'نفايات','fr'=>'Déchets','en'=>'Waste','icon'=>'🗑️','color'=>'#4CAF50'],'water'=>['ar'=>'تسرب مياه','fr'=>"Fuite d'eau",'en'=>'Water','icon'=>'💧','color'=>'#2196F3'],'other'=>['ar'=>'أخرى','fr'=>'Autre','en'=>'Other','icon'=>'📋','color'=>'#9C27B0']];
$stL=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved']];
function cl(array $c,string $l):string{return $c[$l]??$c['ar'];}
$L=fn($ar,$fr,$en)=>$lang==='fr'?$fr:($lang==='en'?$en:$ar);

$pageTitle=$L('لوحة التحكم','Tableau de bord','Dashboard');
require_once 'header.php';
?>

<!-- ═══ TOPBAR ══════════════════════════════════════════════════ -->
<div class="admin-topbar">
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3">
      <div style="width:44px;height:44px;background:rgba(255,255,255,.12);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;border:1px solid rgba(255,255,255,.18);">🛡️</div>
      <div>
        <div class="fw-bold text-white" style="font-size:18px;font-family:'<?=$isRTL?'Tajawal':'Outfit'?>',sans-serif;"><?=h($pageTitle)?></div>
        <div style="font-size:12px;color:rgba(255,255,255,.55);">
          v1.0 &nbsp;·&nbsp;
          <span style="color:#6EE7B7;"><?=$totalUsers?> <?=$L('مواطن','citoyens','citizens')?></span>
          &nbsp;·&nbsp;
          <span style="color:#93C5FD;"><?=(int)$overall['total']?> <?=$L('بلاغ','signalements','reports')?></span>
          <?php if($newToday>0): ?>&nbsp;·&nbsp;<span style="color:#FCD34D;">+<?=$newToday?> <?=$L('اليوم','auj.','today')?></span><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="index.php?lang=<?=h($lang)?>" class="btn btn-sm" style="background:rgba(255,255,255,.1);color:white;border:1px solid rgba(255,255,255,.2);">🏠 <?=$L('الرئيسية','Accueil','Home')?></a>
      <a href="map.php?lang=<?=h($lang)?>"   class="btn btn-sm" style="background:rgba(255,255,255,.1);color:white;border:1px solid rgba(255,255,255,.2);">🗺️ <?=$L('الخريطة','Carte','Map')?></a>
      <a href="api.php?action=export_csv"    class="btn btn-sm" style="background:rgba(255,255,255,.1);color:white;border:1px solid rgba(255,255,255,.2);">⬇️ CSV</a>
      <a href="logout.php?lang=<?=h($lang)?>" class="btn btn-sm" style="background:rgba(239,68,68,.18);color:#FCA5A5;border:1px solid rgba(239,68,68,.28);">
        <i class="bi bi-box-arrow-right me-1"></i><?=$L('خروج','Déconnexion','Logout')?>
      </a>
    </div>
  </div>
</div>

<div style="max-width:1400px;margin:0 auto;padding:24px 24px;">

<!-- KPI CARDS -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:24px;">
<?php
$kpis=[
  ['total',    '#1C6EF2','#EBF2FF','📊', $L('إجمالي البلاغات','Total','Total reports'),   ''],
  ['pending',  '#F59E0B','#FFFBEB','⏳', $L('قيد الانتظار','En attente','Pending'),        ''],
  ['processing','#3B82F6','#EFF6FF','⚙️',$L('قيد المعالجة','En traitement','In progress'), ''],
  ['resolved', '#10B981','#ECFDF5','✅', $L('محلولة','Résolus','Resolved'),                $resolvePct.'%'],
];
foreach($kpis as [$key,$col,$bg,$ic,$lbl,$badge]):
  $val=(int)$overall[$key]; $pct=$overall['total']>0?round($val/$overall['total']*100):0;
?>
<div style="background:white;border-radius:14px;padding:20px;border:1.5px solid #E2E8F0;border-top:3px solid <?=$col?>;box-shadow:0 2px 10px rgba(15,23,42,.05);">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div style="width:42px;height:42px;background:<?=$bg?>;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:21px;"><?=$ic?></div>
    <?php if($badge): ?><span style="background:<?=$bg?>;color:<?=$col?>;border-radius:99px;padding:3px 10px;font-size:12px;font-weight:700;"><?=$badge?></span>
    <?php elseif($key==='total'&&$newToday>0): ?><span style="background:<?=$bg?>;color:<?=$col?>;border-radius:99px;padding:3px 10px;font-size:12px;font-weight:700;">+<?=$newToday?></span>
    <?php endif; ?>
  </div>
  <div style="font-size:30px;font-weight:900;color:<?=$col?>;font-family:'Outfit','Tajawal',sans-serif;line-height:1;margin-bottom:4px;"><?=$val?></div>
  <div style="font-size:13px;color:#64748B;margin-bottom:12px;"><?=$lbl?></div>
  <div style="height:4px;background:#F1F5F9;border-radius:99px;overflow:hidden;">
    <div style="height:100%;width:<?=$pct?>%;background:<?=$col?>;border-radius:99px;transition:width 1.2s;"></div>
  </div>
</div>
<?php endforeach; ?>
<!-- Users card -->
<div style="background:white;border-radius:14px;padding:20px;border:1.5px solid #E2E8F0;border-top:3px solid #8B5CF6;box-shadow:0 2px 10px rgba(15,23,42,.05);">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div style="width:42px;height:42px;background:#F5F3FF;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:21px;">👥</div>
  </div>
  <div style="font-size:30px;font-weight:900;color:#8B5CF6;font-family:'Outfit','Tajawal',sans-serif;line-height:1;margin-bottom:4px;"><?=$totalUsers?></div>
  <div style="font-size:13px;color:#64748B;margin-bottom:12px;"><?=$L('المواطنون','Citoyens','Citizens')?></div>
  <div style="height:4px;background:#F1F5F9;border-radius:99px;overflow:hidden;"><div style="height:100%;width:100%;background:#8B5CF6;border-radius:99px;"></div></div>
</div>
</div>

<!-- CHARTS ROW -->
<div style="display:grid;grid-template-columns:1.2fr 1fr 0.8fr;gap:16px;margin-bottom:24px;">

<div style="background:white;border-radius:14px;padding:22px;border:1.5px solid #E2E8F0;box-shadow:0 2px 10px rgba(15,23,42,.05);">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <span style="font-weight:700;font-size:14px;">📈 <?=$L('البلاغات حسب الشهر','Par mois','By month')?></span>
    <span style="font-size:11px;color:#94A3B8;background:#F7F9FC;padding:3px 10px;border-radius:99px;"><?=$L('آخر 6 أشهر','6 derniers mois','Last 6 months')?></span>
  </div>
  <div style="height:200px;"><canvas id="chartMonths"></canvas></div>
</div>

<div style="background:white;border-radius:14px;padding:22px;border:1.5px solid #E2E8F0;box-shadow:0 2px 10px rgba(15,23,42,.05);">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <span style="font-weight:700;font-size:14px;">🥧 <?=$L('حسب النوع','Par type','By type')?></span>
    <span style="font-size:11px;color:#94A3B8;background:#F7F9FC;padding:3px 10px;border-radius:99px;"><?=(int)$overall['total']?> <?=$L('بلاغ','total','total')?></span>
  </div>
  <div style="height:200px;"><canvas id="chartCats"></canvas></div>
</div>

<div style="background:white;border-radius:14px;padding:22px;border:1.5px solid #E2E8F0;box-shadow:0 2px 10px rgba(15,23,42,.05);">
  <div style="font-weight:700;font-size:14px;margin-bottom:8px;">📊 <?=$L('معدل الحل','Résolution','Resolution')?></div>
  <div style="text-align:center;margin:10px 0 18px;">
    <div style="font-size:44px;font-weight:900;color:#10B981;font-family:'Outfit','Tajawal',sans-serif;line-height:1;"><?=$resolvePct?>%</div>
    <div style="color:#94A3B8;font-size:12px;margin-top:4px;"><?=(int)$overall['resolved']?> / <?=(int)$overall['total']?></div>
  </div>
  <?php foreach(['pending'=>['#F59E0B','⏳'],'processing'=>['#3B82F6','⚙️'],'resolved'=>['#10B981','✅']] as $s=>[$col,$ic]):
    $val=(int)$overall[$s]; $pct=$overall['total']>0?round($val/$overall['total']*100):0;
  ?>
  <div style="margin-bottom:10px;">
    <div class="d-flex justify-content-between small mb-1">
      <span style="color:#64748B;"><?=$ic?> <?=$stL[$s][$lang]?></span>
      <strong style="color:<?=$col?>;"><?=$val?> <span style="color:#94A3B8;font-weight:400;">(<?=$pct?>%)</span></strong>
    </div>
    <div style="height:6px;background:#F1F5F9;border-radius:99px;overflow:hidden;">
      <div style="height:100%;width:<?=$pct?>%;background:<?=$col?>;border-radius:99px;transition:width 1s;"></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
</div>

<!-- TABS -->
<div class="d-flex gap-1" style="margin-bottom:-1px;">
<?php foreach([['reports','📋',$L('البلاغات','Signalements','Reports'),$fc],['users','👥',$L('المستخدمون','Utilisateurs','Users'),count($users)],['comments','💬',$L('التعليقات','Commentaires','Comments'),count($comments)]] as [$t,$ic,$lb,$cnt]): ?>
<a href="?lang=<?=h($lang)?>&tab=<?=$t?>"
   style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:10px 10px 0 0;font-size:14px;font-weight:600;text-decoration:none;border:1.5px solid #E2E8F0;border-bottom:none;
          <?=$tab===$t?'background:white;color:#1C6EF2;':'background:#F7F9FC;color:#64748B;'?>">
  <?=$ic?> <?=$lb?> <span style="border-radius:99px;padding:1px 9px;font-size:11px;font-weight:700;<?=$tab===$t?'background:#1C6EF2;color:white;':'background:#CBD5E1;color:white;'?>"><?=$cnt?></span>
</a>
<?php endforeach; ?>
</div>

<!-- TAB CONTENT -->
<div style="background:white;border-radius:0 14px 14px 14px;border:1.5px solid #E2E8F0;box-shadow:0 2px 10px rgba(15,23,42,.05);overflow:hidden;">

<?php if($tab==='reports'): ?>
<!-- FILTER BAR -->
<div style="padding:14px 20px;border-bottom:1px solid #F1F5F9;background:#FAFBFC;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
  <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
    <input type="hidden" name="lang" value="<?=h($lang)?>">
    <input type="hidden" name="tab"  value="reports">
    <div class="input-group input-group-sm">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
      <input type="text" name="q" class="form-control border-start-0" value="<?=h($sch)?>" placeholder="<?=$L('ابحث...','Rechercher...','Search...')?>" style="min-width:170px;">
    </div>
    <select name="status" class="form-select form-select-sm" style="width:auto;">
      <option value="all" <?=$fSt==='all'?'selected':''?>><?=$L('كل الحالات','Tous','All')?></option>
      <option value="pending"    <?=$fSt==='pending'   ?'selected':''?>>⏳ <?=$stL['pending'][$lang]?></option>
      <option value="processing" <?=$fSt==='processing'?'selected':''?>>⚙️ <?=$stL['processing'][$lang]?></option>
      <option value="resolved"   <?=$fSt==='resolved'  ?'selected':''?>>✅ <?=$stL['resolved'][$lang]?></option>
    </select>
    <select name="cat" class="form-select form-select-sm" style="width:auto;">
      <option value="all" <?=$fCat==='all'?'selected':''?>><?=$L('كل الأنواع','Tous','All types')?></option>
      <?php foreach($cats as $k=>$c): ?><option value="<?=$k?>" <?=$fCat===$k?'selected':''?>><?=$c['icon']?> <?=h(cl($c,$lang))?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel"></i></button>
    <?php if($sch||$fSt!=='all'||$fCat!=='all'): ?>
    <a href="?lang=<?=h($lang)?>&tab=reports" class="btn btn-outline-secondary btn-sm">✕</a>
    <?php endif; ?>
  </form>
  <span style="font-size:12px;color:#94A3B8;"><?=$fc?> <?=$L('نتيجة','résultats','results')?></span>
</div>

<!-- REPORTS TABLE -->
<?php if(empty($reports)): ?>
<div style="text-align:center;padding:60px 24px;color:#94A3B8;">
  <div style="font-size:52px;margin-bottom:12px;opacity:.4;">🔍</div>
  <p style="font-size:15px;"><?=$L('لا توجد نتائج','Aucun résultat','No results')?></p>
</div>
<?php else: ?>
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:13px;">
  <thead>
    <tr style="background:#F8FAFC;">
      <?php
      $ths=[$L('البلاغ','Signalement','Report'),$L('المواطن','Citoyen','Citizen'),$L('النوع','Type','Type'),$L('الموقع','Localisation','Location'),'👍',$L('الحالة','Statut','Status'),''];
      foreach($ths as $th): ?>
      <th style="padding:11px 16px;text-align:<?=$isRTL?'right':'left'?>;font-size:11px;font-weight:700;color:#94A3B8;letter-spacing:.5px;text-transform:uppercase;border-bottom:2px solid #E2E8F0;white-space:nowrap;"><?=$th?></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
  <?php foreach($reports as $r):
    $cat=$cats[$r['category']]??$cats['other'];
    $st =$stL[$r['status']]??$stL['pending'];
    $stBg=['pending'=>'#FFFBEB','processing'=>'#EFF6FF','resolved'=>'#ECFDF5'][$r['status']]??'#F7F9FC';
    $stCo=['pending'=>'#92400E','processing'=>'#1E40AF','resolved'=>'#065F46'][$r['status']]??'#94A3B8';
    $priMap=['urgent'=>['🔴','#FEF2F2','#991B1B'],'normal'=>['🟡','#FFFBEB','#92400E'],'low'=>['🟢','#ECFDF5','#065F46']];
    [$pIc,$pBg,$pCo]=$priMap[$r['priority']??'normal']??$priMap['normal'];
  ?>
  <tr style="border-bottom:1px solid #F1F5F9;transition:background .15s;" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
    <!-- Title -->
    <td style="padding:13px 16px;min-width:200px;">
      <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>"
         style="font-weight:700;font-size:14px;color:#0F172A;display:block;margin-bottom:3px;text-decoration:none;"
         onmouseover="this.style.color='#1C6EF2'" onmouseout="this.style.color='#0F172A'">
        <?=h(mb_substr($r['title'],0,42))?><?=mb_strlen($r['title'])>42?'…':''?>
      </a>
      <div style="font-size:11px;color:#94A3B8;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <span>📅 <?=h(date('d/m/Y',strtotime($r['created_at'])))?></span>
        <?php if(!empty($r['ref_num'])): ?><span style="font-family:monospace;color:#1C6EF2;background:#EBF2FF;padding:1px 7px;border-radius:5px;">#<?=h($r['ref_num'])?></span><?php endif; ?>
        <?php if($r['cc']>0): ?><span>💬 <?=(int)$r['cc']?></span><?php endif; ?>
      </div>
    </td>
    <!-- Citizen -->
    <td style="padding:13px 16px;min-width:130px;">
      <div style="display:flex;align-items:center;gap:8px;">
        <div style="width:28px;height:28px;border-radius:50%;background:<?=($r['is_anonymous']??0)?'linear-gradient(135deg,#6B7280,#9CA3AF)':'linear-gradient(135deg,#1C6EF2,#4D94FF)'?>;color:white;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><?=($r['is_anonymous']??0)?'🕵':''.mb_substr($r['author_name']??'?',0,1)?></div>
        <div>
          <span style="color:#475569;"><?=h(mb_substr($r['author_name']??'—',0,18))?></span>
          <?php if($r['is_anonymous']??0): ?>
          <div style="font-size:10px;color:#D97706;font-weight:600;">🕵️ <?=$lang==='fr'?'Anonyme':($lang==='en'?'Anonymous':'مجهول')?></div>
          <?php endif; ?>
        </div>
      </div>
    </td>
    <!-- Category -->
    <td style="padding:13px 16px;">
      <span style="background:<?=$cat['color']?>15;color:<?=$cat['color']?>;border:1px solid <?=$cat['color']?>30;border-radius:99px;padding:4px 12px;font-size:12px;font-weight:600;white-space:nowrap;">
        <?=$cat['icon']?> <?=h(cl($cat,$lang))?>
      </span>
    </td>
    <!-- Location -->
    <td style="padding:13px 16px;font-size:12px;">
      <div style="font-weight:600;color:#334155;"><?=h($r['wilaya'])?></div>
      <div style="color:#94A3B8;"><?=h($r['commune'])?></div>
    </td>
    <!-- Votes -->
    <td style="padding:13px 16px;text-align:center;font-weight:700;font-size:15px;color:#1C6EF2;"><?=(int)$r['votes']?></td>
    <!-- Status selects -->
    <td style="padding:13px 16px;min-width:150px;">
      <form method="POST" style="display:flex;flex-direction:column;gap:5px;">
        <input type="hidden" name="update_report" value="1">
        <input type="hidden" name="report_id"     value="<?=h($r['id'])?>">
        <select name="status" class="form-select form-select-sm" style="font-size:12px;" onchange="this.form.submit()">
          <option value="pending"    <?=$r['status']==='pending'   ?'selected':''?>>⏳ <?=$stL['pending'][$lang]?></option>
          <option value="processing" <?=$r['status']==='processing'?'selected':''?>>⚙️ <?=$stL['processing'][$lang]?></option>
          <option value="resolved"   <?=$r['status']==='resolved'  ?'selected':''?>>✅ <?=$stL['resolved'][$lang]?></option>
        </select>
        <select name="priority" class="form-select form-select-sm" style="font-size:12px;" onchange="this.form.submit()">
          <option value="urgent" <?=($r['priority']??'normal')==='urgent'?'selected':''?>>🔴 <?=$L('عاجل','Urgent','Urgent')?></option>
          <option value="normal" <?=($r['priority']??'normal')==='normal'?'selected':''?>>🟡 <?=$L('عادي','Normal','Normal')?></option>
          <option value="low"    <?=($r['priority']??'normal')==='low'   ?'selected':''?>>🟢 <?=$L('منخفض','Faible','Low')?></option>
        </select>
      </form>
    </td>
    <!-- Actions -->
    <td style="padding:13px 16px;">
      <div style="display:flex;gap:5px;">
        <a href="report_detail.php?id=<?=h($r['id'])?>&lang=<?=h($lang)?>"
           style="width:30px;height:30px;border-radius:7px;background:#EBF2FF;color:#1C6EF2;border:1px solid rgba(28,110,242,.2);display:inline-flex;align-items:center;justify-content:center;font-size:14px;transition:all .15s;text-decoration:none;"
           onmouseover="this.style.background='#1C6EF2';this.style.color='white'"
           onmouseout="this.style.background='#EBF2FF';this.style.color='#1C6EF2'">👁</a>
        <a href="?delete_report=<?=h($r['id'])?>&lang=<?=h($lang)?>&tab=reports"
           style="width:30px;height:30px;border-radius:7px;background:#FEF2F2;color:#EF4444;border:1px solid rgba(239,68,68,.2);display:inline-flex;align-items:center;justify-content:center;font-size:14px;transition:all .15s;text-decoration:none;"
           onmouseover="this.style.background='#EF4444';this.style.color='white'"
           onmouseout="this.style.background='#FEF2F2';this.style.color='#EF4444'"
           onclick="return confirm('<?=$L('حذف هذا البلاغ نهائياً؟','Supprimer définitivement ?','Delete permanently?')?>')">🗑</a>
      </div>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>

<?php elseif($tab==='users'): ?>
<!-- USERS TABLE -->
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:13px;">
  <thead>
    <tr style="background:#F8FAFC;">
      <?php foreach([$L('المستخدم','Utilisateur','User'),'Email',$L('البلاغات','Signalements','Reports'),$L('الانضمام','Inscrit','Joined'),$L('الحالة','Statut','Status'),''] as $th): ?>
      <th style="padding:11px 16px;text-align:<?=$isRTL?'right':'left'?>;font-size:11px;font-weight:700;color:#94A3B8;letter-spacing:.5px;text-transform:uppercase;border-bottom:2px solid #E2E8F0;"><?=$th?></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
  <?php foreach($users as $u): ?>
  <tr style="border-bottom:1px solid #F1F5F9;transition:background .15s;" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
    <td style="padding:14px 16px;min-width:180px;">
      <div style="display:flex;align-items:center;gap:10px;">
        <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#1C6EF2,#4D94FF);color:white;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;<?=$u['banned']?'opacity:.35;filter:grayscale(1);':''?>">
          <?=mb_substr($u['name'],0,1)?>
        </div>
        <div>
          <div style="font-weight:700;font-size:14px;<?=$u['banned']?'text-decoration:line-through;color:#94A3B8;':''?>"><?=h($u['name'])?></div>
          <div style="font-size:11px;color:#CBD5E1;">ID: <?=h(substr($u['id'],0,8))?>…</div>
        </div>
      </div>
    </td>
    <td style="padding:14px 16px;font-size:13px;color:#64748B;"><?=h($u['email'])?></td>
    <td style="padding:14px 16px;text-align:center;font-weight:700;font-size:15px;color:#1C6EF2;"><?=(int)$u['rc']?></td>
    <td style="padding:14px 16px;font-size:12px;color:#94A3B8;">📅 <?=h(date('d/m/Y',strtotime($u['joined'])))?></td>
    <td style="padding:14px 16px;">
      <?php if($u['banned']): ?>
      <span style="background:#FEF2F2;color:#991B1B;border-radius:99px;padding:4px 12px;font-size:12px;font-weight:600;">🚫 <?=$L('موقوف','Suspendu','Suspended')?></span>
      <?php else: ?>
      <span style="background:#ECFDF5;color:#065F46;border-radius:99px;padding:4px 12px;font-size:12px;font-weight:600;">✅ <?=$L('نشط','Actif','Active')?></span>
      <?php endif; ?>
    </td>
    <td style="padding:14px 16px;">
      <div style="display:flex;gap:5px;">
        <form method="POST" style="display:inline;">
          <input type="hidden" name="toggle_ban" value="1">
          <input type="hidden" name="user_id"   value="<?=h($u['id'])?>">
          <button type="submit"
                  onclick="return confirm('<?=$u['banned']?$L('إعادة تفعيل الحساب؟','Réactiver ?','Reactivate?'):$L('تعليق هذا الحساب؟','Suspendre ?','Suspend?')?>')"
                  style="height:30px;padding:0 10px;border-radius:7px;font-size:12px;font-weight:600;cursor:pointer;border:1px solid;transition:all .15s;font-family:inherit;
                         <?=$u['banned']?'background:#EBF2FF;color:#1C6EF2;border-color:rgba(28,110,242,.25);':'background:#FEF2F2;color:#EF4444;border-color:rgba(239,68,68,.25);'?>">
            <?=$u['banned']?'🔓 '.$L('تفعيل','Activer','Activate'):'🚫 '.$L('تعليق','Suspendre','Suspend')?>
          </button>
        </form>
        <a href="?delete_user=<?=h($u['id'])?>&lang=<?=h($lang)?>&tab=users"
           style="width:30px;height:30px;border-radius:7px;background:#FEF2F2;color:#EF4444;border:1px solid rgba(239,68,68,.25);display:inline-flex;align-items:center;justify-content:center;font-size:14px;transition:all .15s;text-decoration:none;"
           onmouseover="this.style.background='#EF4444';this.style.color='white'"
           onmouseout="this.style.background='#FEF2F2';this.style.color='#EF4444'"
           onclick="return confirm('<?=$L('حذف المستخدم وجميع بلاغاته نهائياً؟','Supprimer l\'utilisateur et ses signalements ?','Delete user and all their reports?')?>')">🗑</a>
      </div>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<?php elseif($tab==='comments'): ?>
<!-- COMMENTS SEARCH + TABLE -->
<div style="padding:14px 20px;border-bottom:1px solid #F1F5F9;background:#FAFBFC;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
  <form method="GET" class="d-flex gap-2 align-items-center">
    <input type="hidden" name="lang" value="<?=h($lang)?>">
    <input type="hidden" name="tab"  value="comments">
    <div class="input-group input-group-sm">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
      <input type="text" name="cq" class="form-control border-start-0" value="<?=h($cq)?>" placeholder="<?=$L('ابحث في التعليقات...','Rechercher...','Search comments...')?>" style="min-width:200px;">
    </div>
    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i></button>
    <?php if($cq): ?><a href="?lang=<?=h($lang)?>&tab=comments" class="btn btn-outline-secondary btn-sm">✕</a><?php endif; ?>
  </form>
  <span style="font-size:12px;color:#94A3B8;"><?=count($comments)?> <?=$L('تعليق','commentaires','comments')?></span>
</div>

<?php if(empty($comments)): ?>
<div style="text-align:center;padding:60px 24px;color:#94A3B8;">
  <div style="font-size:52px;margin-bottom:12px;opacity:.4;">💬</div>
  <p style="font-size:15px;"><?=$L('لا توجد تعليقات','Aucun commentaire','No comments')?></p>
</div>
<?php else: ?>
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:13px;">
  <thead>
    <tr style="background:#F8FAFC;">
      <?php foreach([$L('الكاتب','Auteur','Author'),$L('التعليق','Commentaire','Comment'),$L('البلاغ','Signalement','Report'),'Date',''] as $th): ?>
      <th style="padding:11px 16px;text-align:<?=$isRTL?'right':'left'?>;font-size:11px;font-weight:700;color:#94A3B8;letter-spacing:.5px;text-transform:uppercase;border-bottom:2px solid #E2E8F0;"><?=$th?></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
  <?php foreach($comments as $c): ?>
  <tr style="border-bottom:1px solid #F1F5F9;transition:background .15s;" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
    <td style="padding:13px 16px;min-width:160px;">
      <div style="display:flex;align-items:center;gap:8px;">
        <div style="width:28px;height:28px;border-radius:50%;<?=$c['is_admin']?'background:linear-gradient(135deg,#0D1B3E,#1E3A5F);':'background:linear-gradient(135deg,#1C6EF2,#4D94FF);'?>color:white;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <?=$c['is_admin']?'🛡':mb_substr($c['author_name'],0,1)?>
        </div>
        <div>
          <div style="font-weight:600;font-size:13px;"><?=h(mb_substr($c['author_name'],0,22))?></div>
          <?php if($c['is_admin']): ?><div style="font-size:10px;background:#FFFBEB;color:#F59E0B;padding:1px 6px;border-radius:4px;display:inline-block;margin-top:2px;">🛡 <?=$L('رسمي','Officiel','Official')?></div><?php endif; ?>
        </div>
      </div>
    </td>
    <td style="padding:13px 16px;max-width:280px;">
      <div style="font-size:13px;color:#475569;line-height:1.55;word-break:break-word;"><?=h(mb_substr($c['text'],0,120))?><?=mb_strlen($c['text'])>120?'…':''?></div>
    </td>
    <td style="padding:13px 16px;max-width:180px;">
      <?php if($c['rt']): ?>
      <a href="report_detail.php?id=<?=h($c['report_id'])?>&lang=<?=h($lang)?>"
         style="font-size:13px;color:#1C6EF2;font-weight:600;text-decoration:none;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
        <?=h(mb_substr($c['rt'],0,38))?>…
      </a>
      <?php else: ?><span style="color:#CBD5E1;">—</span><?php endif; ?>
    </td>
    <td style="padding:13px 16px;font-size:12px;color:#94A3B8;white-space:nowrap;">
      <?=h(date('d/m/Y H:i',strtotime($c['created_at'])))?>
    </td>
    <td style="padding:13px 16px;">
      <a href="?delete_comment=<?=h($c['id'])?>&lang=<?=h($lang)?>&tab=comments"
         style="width:30px;height:30px;border-radius:7px;background:#FEF2F2;color:#EF4444;border:1px solid rgba(239,68,68,.25);display:inline-flex;align-items:center;justify-content:center;font-size:14px;transition:all .15s;text-decoration:none;"
         onmouseover="this.style.background='#EF4444';this.style.color='white'"
         onmouseout="this.style.background='#FEF2F2';this.style.color='#EF4444'"
         onclick="return confirm('<?=$L('حذف هذا التعليق؟','Supprimer ce commentaire ?','Delete this comment?')?>')">🗑</a>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php endif; ?>

</div><!-- end tab content -->
</div><!-- end container -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function(){
  var font = '<?=$isRTL?'Tajawal':'Outfit'?>';
  var mData   = <?=json_encode(array_map(fn($r)=>(int)$r['n'],$monthly))?>;
  var mLabels = <?=json_encode(array_column($monthly,'m'))?>;
  if (document.getElementById('chartMonths') && mData.length) {
    new Chart(document.getElementById('chartMonths'), {
      type: 'bar',
      data: { labels: mLabels, datasets: [{ data: mData, backgroundColor: 'rgba(28,110,242,.75)', hoverBackgroundColor: '#1C6EF2', borderRadius: 7, borderSkipped: false }] },
      options: { responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1, color: '#94A3B8', font: { family: font, size: 11 } }, grid: { color: '#F1F5F9' }, border: { display: false } },
          x: { ticks: { color: '#94A3B8', font: { family: font, size: 11 } }, grid: { display: false }, border: { display: false } }
        }
      }
    });
  }
  <?php
  $cLabels=[]; $cData=[]; $cColors=[];
  foreach($byCat as $row){ $c=$cats[$row['category']]??$cats['other']; $cLabels[]=cl($c,$lang); $cData[]=(int)$row['n']; $cColors[]=$c['color']; }
  ?>
  var cLabels = <?=json_encode($cLabels,JSON_UNESCAPED_UNICODE)?>;
  var cData   = <?=json_encode($cData)?>;
  var cColors = <?=json_encode($cColors)?>;
  if (document.getElementById('chartCats') && cData.length) {
    new Chart(document.getElementById('chartCats'), {
      type: 'doughnut',
      data: { labels: cLabels, datasets: [{ data: cData, backgroundColor: cColors, borderWidth: 4, borderColor: 'white', hoverOffset: 8 }] },
      options: { responsive: true, maintainAspectRatio: false, cutout: '66%',
        plugins: {
          legend: { position: 'bottom', labels: { font: { family: font, size: 11 }, padding: 12, usePointStyle: true, pointStyleWidth: 9, color: '#475569' } },
          tooltip: { callbacks: { label: function(ctx) {
            var t = ctx.dataset.data.reduce(function(a,b){return a+b;},0);
            return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + (t>0?Math.round(ctx.parsed/t*100):0) + '%)';
          }}}
        }
      }
    });
  }
})();
</script>

<style>
@media(max-width:1100px){
  div[style*="grid-template-columns:1.2fr 1fr 0.8fr"]{grid-template-columns:1fr!important;}
  div[style*="grid-template-columns:repeat(auto-fill,minmax(190px"]{grid-template-columns:repeat(2,1fr)!important;}
}
@media(max-width:640px){
  div[style*="max-width:1400px;margin:0 auto;padding"]{padding:16px 12px!important;}
  div[style*="grid-template-columns:repeat(auto-fill,minmax(190px"]{grid-template-columns:repeat(2,1fr)!important;}
}
</style>

<?php require_once 'footer.php'; ?>
