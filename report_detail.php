<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang=initLang(); $isRTL=$lang==='ar'; $dir=$isRTL?'rtl':'ltr';
$me=currentUser();

$id=trim($_GET['id']??'');
if(!$id){header('Location: reports.php?lang='.$lang);exit;}

$stmt=db()->prepare("SELECT r.*,u.name author_name FROM reports r LEFT JOIN users u ON u.id=r.user_id WHERE r.id=?");
$stmt->execute([$id]); $r=$stmt->fetch();
if(!$r){http_response_code(404);die('<div style="padding:60px;text-align:center;font-family:sans-serif;"><h2>404</h2><a href="reports.php">← Back</a></div>');}

$imgs=db()->prepare('SELECT filename FROM report_images WHERE report_id=? ORDER BY id');
$imgs->execute([$id]); $images=$imgs->fetchAll(PDO::FETCH_COLUMN);

$cmts=db()->prepare('SELECT * FROM comments WHERE report_id=? ORDER BY created_at ASC');
$cmts->execute([$id]); $comments=$cmts->fetchAll();

$hist=db()->prepare('SELECT * FROM report_history WHERE report_id=? ORDER BY changed_at ASC');
$hist->execute([$id]); $history=$hist->fetchAll();

$voted=false;
if($me){$vs=db()->prepare('SELECT 1 FROM report_votes WHERE report_id=? AND user_id=?');$vs->execute([$id,$me['id']]);$voted=(bool)$vs->fetchColumn();}

// Vote
if(isset($_GET['vote'])&&$me&&!$voted){
    db()->prepare('INSERT INTO report_votes (report_id,user_id) VALUES (?,?)')->execute([$id,$me['id']]);
    db()->prepare('UPDATE reports SET votes=votes+1 WHERE id=?')->execute([$id]);
    pushNotif($r['user_id'],'vote','👍 Vote',"Vote sur \"{$r['title']}\"",$id);
    header("Location: report_detail.php?id=$id&lang=$lang#"); exit;
}

// Add comment
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['do_comment'])){
    $txt=trim($_POST['comment_text']??'');
    if($txt&&($me||isAdmin())){
        $isAdm=isAdmin()?1:0;
        $author=isAdmin()?($lang==='fr'?'Administrateur':($lang==='en'?'Administrator':'المسؤول')):$me['name'];
        $uid=$me?$me['id']:null;
        db()->prepare('INSERT INTO comments (report_id,user_id,is_admin,author_name,text) VALUES (?,?,?,?,?)')->execute([$id,$uid,$isAdm,$author,htmlspecialchars($txt)]);
        if($isAdm) pushNotif($r['user_id'],'comment','💬 Réponse officielle',"Admin a commenté \"{$r['title']}\"",$id);
        else pushNotif('admin','comment','💬 Nouveau commentaire',"{$me['name']}: {$r['title']}",$id);
        setFlash('success',$lang==='fr'?'Commentaire ajouté.':($lang==='en'?'Comment added.':'تم إضافة التعليق.'));
        header("Location: report_detail.php?id=$id&lang=$lang#comments"); exit;
    }
}

$categories=['road'=>['ar'=>'حفر وطرق','fr'=>'Routes','en'=>'Roads','icon'=>'🛣️','color'=>'#FF6B35'],'lighting'=>['ar'=>'إنارة معطلة','fr'=>'Éclairage','en'=>'Lighting','icon'=>'💡','color'=>'#F5A623'],'waste'=>['ar'=>'نفايات','fr'=>'Déchets','en'=>'Waste','icon'=>'🗑️','color'=>'#4CAF50'],'water'=>['ar'=>'تسرب مياه','fr'=>"Fuite d'eau",'en'=>'Water','icon'=>'💧','color'=>'#2196F3'],'other'=>['ar'=>'أخرى','fr'=>'Autre','en'=>'Other','icon'=>'📋','color'=>'#9C27B0']];
$statusLabels=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending','bg'=>'#FFFBEB','color'=>'#92400E'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress','bg'=>'#EFF6FF','color'=>'#1E40AF'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved','bg'=>'#ECFDF5','color'=>'#065F46']];
$stColors=['pending'=>['#FFFBEB','#92400E'],'processing'=>['#EFF6FF','#1E40AF'],'resolved'=>['#ECFDF5','#065F46']];
$stNames=['pending'=>['ar'=>'قيد الانتظار','fr'=>'En attente','en'=>'Pending'],'processing'=>['ar'=>'قيد المعالجة','fr'=>'En traitement','en'=>'In Progress'],'resolved'=>['ar'=>'محلولة','fr'=>'Résolue','en'=>'Resolved']];
$cat=$categories[$r['category']]??$categories['other'];
$st=$statusLabels[$r['status']]??$statusLabels['pending'];
function cl(array $c,string $l):string{return $c[$l]??$c['ar'];}

$pageTitle=mb_substr($r['title'],0,50);
require_once 'header.php';
?>
<div class="py-4">
<div class="container" style="max-width:900px;">

  <div class="mb-4">
    <a href="reports.php?lang=<?=h($lang)?>" class="btn btn-outline-secondary btn-sm rounded-3">
      <i class="bi bi-arrow-<?=$isRTL?'right':'left'?>"></i>
      <?=$lang==='fr'?'Retour':($lang==='en'?'Back':'العودة')?>
    </a>
  </div>

  <!-- Main card -->
  <div class="card border-0 shadow-sm mb-4" style="border-radius:16px!important;overflow:hidden;">
    <div class="p-4" style="background:linear-gradient(135deg,#0D1B3E,#0D47A1);color:white;">
      <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
          <div class="d-flex align-items-center gap-2 mb-2">
            <span style="font-size:22px;"><?=$cat['icon']?></span>
            <span class="badge rounded-pill" style="background:<?=$cat['color']?>30;color:white;border:1px solid <?=$cat['color']?>60;font-size:12px;"><?=h(cl($cat,$lang))?></span>
          </div>
          <h1 class="fw-bold text-white mb-2" style="font-size:clamp(18px,3vw,24px);"><?=h($r['title'])?></h1>
          <div class="d-flex gap-3 flex-wrap" style="font-size:13px;opacity:.8;">
            <span>📍 <?=h($r['wilaya'])?> – <?=h($r['commune'])?></span>
            <span>📅 <?=h(date('d/m/Y',strtotime($r['created_at'])))?></span>
            <span>👍 <?=(int)$r['votes']?></span>
            <span>💬 <?=count($comments)?></span>
            <?php if(!empty($r['ref_num'])): ?><span style="font-family:monospace;background:rgba(255,255,255,.15);padding:1px 8px;border-radius:6px;">#<?=h($r['ref_num'])?></span><?php endif; ?>
          </div>
        </div>
        <span class="badge rounded-pill px-3 py-2 flex-shrink-0" style="background:<?=$st['bg']?>;color:<?=$st['color']?>;font-size:13px;font-weight:700;"><?=$st[$lang]?></span>
      </div>
    </div>
    <div class="card-body p-4">
      <!-- Images -->
      <?php if(!empty($images)): ?>
      <div class="report-gallery mb-4">
        <?php foreach(array_slice($images,0,6) as $i=>$img): ?>
        <img src="uploads/<?=h($img)?>" loading="lazy"
             onclick="lbOpen(<?=json_encode(array_map(fn($f)=>'uploads/'.$f,$images))?>,<?=$i?>)" alt="">
        <?php endforeach; ?>
        <?php if(count($images)>6): ?>
        <div class="gallery-more" onclick="lbOpen(<?=json_encode(array_map(fn($f)=>'uploads/'.$f,$images))?>,6)">+<?=count($images)-6?></div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Description -->
      <h6 class="fw-bold mb-2">📋 <?=$lang==='fr'?'Description':($lang==='en'?'Description':'الوصف')?></h6>
      <p class="text-muted mb-4" style="line-height:1.8;white-space:pre-wrap;"><?=h($r['description'])?></p>

      <!-- Info row -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="text-muted small mb-1"><?=$lang==='fr'?'Wilaya':($lang==='en'?'Wilaya':'الولاية')?></div>
          <div class="fw-bold small"><?=h($r['wilaya'])?></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="text-muted small mb-1"><?=$lang==='fr'?'Commune':($lang==='en'?'Commune':'البلدية')?></div>
          <div class="fw-bold small"><?=h($r['commune'])?></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="text-muted small mb-1"><?=$lang==='fr'?'Priorité':($lang==='en'?'Priority':'الأولوية')?></div>
          <?php $pri=$r['priority']??'normal';$priMap=['urgent'=>['#FEF2F2','#991B1B','🔴'],'normal'=>['#FFFBEB','#92400E','🟡'],'low'=>['#ECFDF5','#065F46','🟢']];[$pB,$pC,$pI]=$priMap[$pri]??$priMap['normal']; ?>
          <span class="badge rounded-pill small" style="background:<?=$pB?>;color:<?=$pC?>;"><?=$pI?> <?=$lang==='fr'?($pri==='urgent'?'Urgent':($pri==='low'?'Faible':'Normal')):($lang==='en'?ucfirst($pri):($pri==='urgent'?'عاجل':($pri==='low'?'منخفض':'عادي')))?></span>
        </div>
        <div class="col-6 col-md-3">
          <div class="text-muted small mb-1"><?=$lang==='fr'?'Signalé par':($lang==='en'?'By':'بلّغ به')?></div>
          <?php if($r['is_anonymous'] && !isAdmin()): ?>
          <div class="fw-bold small d-flex align-items-center gap-1">
            <span>🕵️</span>
            <span class="text-muted fst-italic"><?=$lang==='fr'?'Anonyme':($lang==='en'?'Anonymous':'مجهول')?></span>
          </div>
          <?php elseif($r['is_anonymous'] && isAdmin()): ?>
          <div class="fw-bold small">
            <?=h($r['author_name']??'—')?>
            <span class="badge ms-1 rounded-pill" style="background:#fff3cd;color:#856404;font-size:10px;">🕵️ <?=$lang==='fr'?'Anonyme':($lang==='en'?'Anonymous':'مجهول')?></span>
          </div>
          <?php else: ?>
          <div class="fw-bold small"><?=h($r['author_name']??'—')?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Vote -->
      <?php if($me&&!$voted): ?>
      <a href="report_detail.php?id=<?=h($id)?>&vote=1&lang=<?=h($lang)?>" class="btn btn-outline-primary rounded-pill px-4">
        👍 <?=$lang==='fr'?'Je rencontre ce problème':($lang==='en'?'I face this too':'أواجه نفس المشكلة')?>
        <span class="badge bg-primary ms-1"><?=(int)$r['votes']?></span>
      </a>
      <?php elseif($voted): ?>
      <span class="btn btn-outline-success rounded-pill px-4 disabled">
        ✅ <?=$lang==='fr'?'Déjà voté':($lang==='en'?'Already voted':'صوّتت بالفعل')?>
        <span class="badge bg-success ms-1"><?=(int)$r['votes']?></span>
      </span>
      <?php else: ?>
      <span class="badge rounded-pill px-3 py-2" style="background:#F7F9FC;color:#94A3B8;">👍 <?=(int)$r['votes']?></span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Map -->
  <?php if(!empty($r['lat'])&&$r['lat']!=0): ?>
  <div class="card border-0 shadow-sm mb-4" style="border-radius:14px!important;overflow:hidden;">
    <div id="map" style="height:260px;"></div>
  </div>
  <?php endif; ?>

  <!-- History -->
  <?php if(!empty($history)): ?>
  <div class="card border-0 shadow-sm mb-4" style="border-radius:14px!important;">
    <div class="card-body p-4">
      <h6 class="fw-bold mb-4">📜 <?=$lang==='fr'?'Historique':($lang==='en'?'History':'سجل التغييرات')?></h6>
      <div class="timeline">
        <?php foreach(array_reverse($history) as $h2):
          [$hBg,$hCo]=$stColors[$h2['to_status']]??['#F7F9FC','#94A3B8'];
          $toName=($stNames[$h2['to_status']]??['ar'=>$h2['to_status'],'fr'=>$h2['to_status'],'en'=>$h2['to_status']])[$lang];
        ?>
        <div class="timeline-item">
          <div class="timeline-dot" style="background:<?=$hCo?>;box-shadow:0 0 0 3px <?=$hCo?>30;"></div>
          <div class="rounded-3 p-3" style="background:<?=$hBg?>;border:1px solid <?=$hCo?>25;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
              <span class="fw-bold small" style="color:<?=$hCo?>;"><?=$toName?></span>
              <span class="text-muted" style="font-size:11px;">🕐 <?=h(date('d/m/Y H:i',strtotime($h2['changed_at'])))?></span>
            </div>
            <?php if($h2['from_status']): $fn=($stNames[$h2['from_status']]??['ar'=>$h2['from_status'],'fr'=>$h2['from_status'],'en'=>$h2['from_status']])[$lang]; ?>
            <div class="text-muted" style="font-size:12px;"><?=$lang==='fr'?'De':($lang==='en'?'From':'من')?> <strong><?=$fn?></strong> → <strong><?=$toName?></strong></div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Comments -->
  <div class="card border-0 shadow-sm mb-4" style="border-radius:14px!important;" id="comments">
    <div class="card-body p-4">
      <h6 class="fw-bold mb-4">💬 <?=$lang==='fr'?'Commentaires':($lang==='en'?'Comments':'التعليقات')?> (<?=count($comments)?>)</h6>
      <?php if(empty($comments)): ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-chat-dots" style="font-size:32px;display:block;margin-bottom:8px;opacity:.4;"></i>
        <?=$lang==='fr'?'Aucun commentaire.':($lang==='en'?'No comments yet.':'لا توجد تعليقات بعد.')?>
      </div>
      <?php else: ?>
      <div class="d-flex flex-column gap-3 mb-4">
        <?php foreach($comments as $c): ?>
        <div class="comment-item <?=$c['is_admin']?'admin-comment':''?>">
          <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
            <div class="avatar-sm" style="<?=$c['is_admin']?'background:linear-gradient(135deg,#0D1B3E,#1E3A5F);':''?>">
              <?=$c['is_admin']?'🛡':mb_substr($c['author_name'],0,1)?>
            </div>
            <strong class="small"><?=h($c['author_name'])?></strong>
            <?php if($c['is_admin']): ?>
            <span class="badge ms-1" style="background:#FFFBEB;color:#F59E0B;font-size:10px;">
              <?=$lang==='fr'?'Réponse officielle 🛡️':($lang==='en'?'Official Reply 🛡️':'رد رسمي 🛡️')?>
            </span>
            <?php endif; ?>
            <span class="text-muted ms-auto" style="font-size:11px;"><?=h(date('d/m/Y H:i',strtotime($c['created_at'])))?></span>
          </div>
          <p class="mb-0 small" style="line-height:1.7;"><?=h($c['text'])?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if($me||isAdmin()): ?>
      <form method="POST" action="report_detail.php?id=<?=h($id)?>&lang=<?=h($lang)?>#comments">
        <input type="hidden" name="do_comment" value="1">
        <div class="mb-3">
          <label class="form-label fw-semibold small">
            <?=$lang==='fr'?'Ajouter un commentaire':($lang==='en'?'Add a comment':'أضف تعليقاً')?>
            <?php if(isAdmin()): ?><span class="badge ms-1" style="background:#FFFBEB;color:#F59E0B;font-size:10px;"><?=$lang==='fr'?'(Officiel)':($lang==='en'?'(Official)':'(رسمي)')?></span><?php endif; ?>
          </label>
          <textarea name="comment_text" class="form-control" rows="3"
                    placeholder="<?=$lang==='fr'?'Votre commentaire...':($lang==='en'?'Your comment...':'اكتب تعليقك...')?>"
                    required></textarea>
        </div>
        <button type="submit" class="btn btn-primary fw-bold">
          <i class="bi bi-send me-2"></i><?=$lang==='fr'?'Envoyer':($lang==='en'?'Post':'إرسال')?>
        </button>
      </form>
      <?php else: ?>
      <div class="alert alert-light border rounded-3 small">
        ℹ️ <a href="login.php?lang=<?=h($lang)?>&next=<?=urlencode($_SERVER['REQUEST_URI']??'')?>" class="fw-bold text-primary"><?=$lang==='fr'?'Connectez-vous':($lang==='en'?'Log in':'سجّل الدخول')?></a>
        <?=$lang==='fr'?'pour commenter.':($lang==='en'?'to comment.':'للإضافة تعليق.')?>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>
</div>

<?php if(!empty($r['lat'])&&$r['lat']!=0): ?>
<script>
document.addEventListener('DOMContentLoaded',function(){
  initMapView('map',<?=(float)$r['lat']?>,<?=(float)$r['lng']?>,'<?=addslashes(h($r['title']))?>');
});
</script>
<?php endif; ?>
<?php require_once 'footer.php'; ?>
