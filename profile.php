<?php
require_once 'config.php';
startSession(); securityHeaders();
$lang=initLang(); $isRTL=$lang==='ar'; $dir=$isRTL?'rtl':'ltr';
requireLogin($lang); $me=currentUser();

$st=db()->prepare("SELECT COUNT(*) total,SUM(status='resolved') resolved FROM reports WHERE user_id=?");
$st->execute([$me['id']]); $stats=$st->fetch();
$cmtStmt=db()->prepare("SELECT COUNT(*) FROM comments WHERE user_id=?");
$cmtStmt->execute([$me['id']]); $cmtCount=(int)$cmtStmt->fetchColumn();

$err=$ok='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['do_password'])){
    $old=$_POST['old_pass']??''; $new=$_POST['new_pass']??''; $new2=$_POST['new_pass2']??'';
    if(!password_verify($old,$me['password'])) $err=$lang==='fr'?'Mot de passe actuel incorrect.':($lang==='en'?'Current password incorrect.':'كلمة المرور الحالية غير صحيحة.');
    elseif($new!==$new2) $err=$lang==='fr'?'Les mots de passe ne correspondent pas.':($lang==='en'?'Passwords do not match.':'كلمتا المرور غير متطابقتين.');
    elseif(strlen($new)<8) $err=$lang==='fr'?'Minimum 8 caractères.':($lang==='en'?'Min 8 characters.':'8 أحرف على الأقل.');
    else{
        db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$me['id']]);
        setFlash('success',$lang==='fr'?'Mot de passe modifié !':($lang==='en'?'Password changed!':'تم تغيير كلمة المرور!'));
        header('Location: profile.php?lang='.$lang); exit;
    }
}

$pageTitle=$lang==='fr'?'Profil':($lang==='en'?'Profile':'الملف الشخصي');
require_once 'header.php';
?>
<div class="py-4">
<div class="container" style="max-width:620px;">

  <!-- Profile card -->
  <div class="card border-0 shadow-sm mb-4 text-center fade-up" style="border-radius:16px!important;overflow:hidden;">
    <div class="p-5" style="background:linear-gradient(135deg,#0D1B3E,#0D47A1);">
      <div class="avatar-lg mb-3"><?=mb_substr($me['name'],0,1)?></div>
      <h4 class="text-white fw-bold mb-1"><?=h($me['name'])?></h4>
      <div class="text-white-50 small mb-1"><?=h($me['email'])?></div>
      <div class="text-white-50 small mb-4">
        <?=$lang==='fr'?'Membre depuis':($lang==='en'?'Member since':'عضو منذ')?>
        <?=h(date('d/m/Y',strtotime($me['joined'])))?>
      </div>
      <!-- Stats bar -->
      <div class="d-flex justify-content-center gap-0 rounded-3 overflow-hidden"
           style="background:rgba(255,255,255,.1);">
        <?php foreach([[
            (int)$stats['total'],
            $lang==='fr'?'Signalements':($lang==='en'?'Reports':'بلاغ'),
            ''
        ],[
            (int)$stats['resolved'],
            $lang==='fr'?'Résolus':($lang==='en'?'Resolved':'محلول'),
            'color:#6EE7B7;'
        ],[
            $cmtCount,
            $lang==='fr'?'Commentaires':($lang==='en'?'Comments':'تعليق'),
            'color:#93C5FD;'
        ]] as $i=>[$n,$l,$s]): ?>
        <div class="px-4 py-3 flex-fill <?=$i<2?'border-end':''?>" style="border-color:rgba(255,255,255,.15)!important;">
          <div class="fw-900 text-white" style="font-size:22px;font-family:'Outfit',sans-serif;<?=$s?>"><?=$n?></div>
          <div class="text-white-50 small"><?=$l?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Quick links -->
  <div class="row g-3 mb-4">
    <div class="col-6">
      <a href="my_reports.php?lang=<?=h($lang)?>" class="card border-0 shadow-sm p-3 text-center text-decoration-none card-flat h-100" style="border-radius:12px!important;">
        <div style="font-size:28px;margin-bottom:6px;">📋</div>
        <div class="fw-semibold small"><?=$lang==='fr'?'Mes signalements':($lang==='en'?'My Reports':'بلاغاتي')?></div>
      </a>
    </div>
    <div class="col-6">
      <a href="create_report.php?lang=<?=h($lang)?>" class="card border-0 shadow-sm p-3 text-center text-decoration-none card-flat h-100" style="border-radius:12px!important;">
        <div style="font-size:28px;margin-bottom:6px;">➕</div>
        <div class="fw-semibold small"><?=$lang==='fr'?'Nouveau signalement':($lang==='en'?'New Report':'بلاغ جديد')?></div>
      </a>
    </div>
  </div>

  <!-- Change password -->
  <div class="card border-0 shadow-sm fade-up" style="border-radius:14px!important;">
    <div class="card-body p-4">
      <h6 class="fw-bold mb-4">🔒 <?=$lang==='fr'?'Changer le mot de passe':($lang==='en'?'Change Password':'تغيير كلمة المرور')?></h6>
      <?php if($err): ?>
      <div class="alert alert-danger border-0 py-2 small">❌ <?=h($err)?></div>
      <?php endif; ?>
      <form method="POST" action="profile.php?lang=<?=h($lang)?>">
        <input type="hidden" name="do_password" value="1">
        <div class="mb-3">
          <label class="form-label fw-semibold small text-muted"><?=$lang==='fr'?'Mot de passe actuel':($lang==='en'?'Current Password':'كلمة المرور الحالية')?></label>
          <div class="input-group">
            <input type="password" name="old_pass" id="oldPass" class="form-control" required placeholder="••••••••">
            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('oldPass',this)"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold small text-muted"><?=$lang==='fr'?'Nouveau mot de passe':($lang==='en'?'New Password':'كلمة المرور الجديدة')?></label>
          <div class="input-group">
            <input type="password" name="new_pass" id="newPass" class="form-control" required minlength="8" placeholder="<?=$lang==='fr'?'Min 8 car.':($lang==='en'?'Min 8 chars':'8 أحرف+')?>">
            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('newPass',this)"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold small text-muted"><?=$lang==='fr'?'Confirmer':($lang==='en'?'Confirm':'تأكيد')?></label>
          <input type="password" name="new_pass2" class="form-control" required minlength="8" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary fw-bold w-100">
          🔒 <?=$lang==='fr'?'Enregistrer':($lang==='en'?'Save Password':'حفظ كلمة المرور')?>
        </button>
      </form>
    </div>
  </div>

</div>
</div>
<script>
function togglePass(id,btn){
  var i=document.getElementById(id);
  if(i.type==='password'){i.type='text';btn.innerHTML='<i class="bi bi-eye-slash"></i>';}
  else{i.type='password';btn.innerHTML='<i class="bi bi-eye"></i>';}
}
</script>
<?php require_once 'footer.php'; ?>
