<?php
// create_report.php — Submit new report (Fixed communes + GPS)
require_once 'config.php';
startSession(); securityHeaders();
$lang  = initLang();
$isRTL = $lang === 'ar';
$dir   = $isRTL ? 'rtl' : 'ltr';
requireLogin($lang);
$me = currentUser();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title']       ?? '');
    $cat     = trim($_POST['category']    ?? '');
    $wilaya  = trim($_POST['wilaya']      ?? '');
    $commune = trim($_POST['commune']     ?? '');
    $desc    = trim($_POST['description'] ?? '');
    $lat     = $_POST['lat'] !== '' ? (float)$_POST['lat'] : null;
    $lng     = $_POST['lng'] !== '' ? (float)$_POST['lng'] : null;
    $isAnon  = isset($_POST['is_anonymous']) ? 1 : 0;

    if (!$title)   $errors[] = $lang==='fr'?'Le titre est obligatoire.':($lang==='en'?'Title required.':'العنوان مطلوب.');
    if (!in_array($cat,['road','lighting','waste','water','other']))
                   $errors[] = $lang==='fr'?'Choisissez un type.':($lang==='en'?'Choose a type.':'اختر نوع المشكلة.');
    if (!$wilaya)  $errors[] = $lang==='fr'?'Choisissez la wilaya.':($lang==='en'?'Choose wilaya.':'اختر الولاية.');
    if (!$commune) $errors[] = $lang==='fr'?'Choisissez la commune.':($lang==='en'?'Choose commune.':'اختر البلدية.');
    if (!$desc)    $errors[] = $lang==='fr'?'La description est obligatoire.':($lang==='en'?'Description required.':'الوصف مطلوب.');

    if (empty($errors)) {
        $db = db();
        $db->beginTransaction();
        try {
            $id     = uuid();
            $refNum = generateRefNum($wilaya, $db);
            $db->prepare(
                "INSERT INTO reports
                 (id,user_id,ref_num,title,description,category,wilaya,commune,lat,lng,status,priority,is_anonymous,created_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,'pending','normal',?,NOW())"
            )->execute([$id,$me['id'],$refNum,
                        htmlspecialchars($title),htmlspecialchars($desc),
                        $cat,htmlspecialchars($wilaya),htmlspecialchars($commune),
                        $lat,$lng,$isAnon]);

            if (!empty($_FILES['images']['name'][0])) {
                $imgs    = uploadImages($_FILES['images']);
                $imgStmt = $db->prepare('INSERT INTO report_images (report_id,filename) VALUES (?,?)');
                foreach ($imgs as $fn) $imgStmt->execute([$id,$fn]);
            }
            $db->prepare("INSERT INTO report_history (report_id,from_status,to_status,changed_by)
                          VALUES (?,NULL,'pending',?)")->execute([$id,$me['id']]);
            pushNotif('admin','new_report','📋 Nouveau signalement',
                $isAnon
                    ? ($lang==='fr'?"🕵️ Signalement anonyme: $title":($lang==='en'?"🕵️ Anonymous report: $title":"🕵️ بلاغ مجهول: $title"))
                    : "{$me['name']}: $title",
                $id);
            pushNotif($me['id'],'report_sent','✅ Signalement reçu',"\"$title\" a été soumis.",$id);
            $db->commit();
            setFlash('success',$lang==='fr'?'Signalement envoyé !':($lang==='en'?'Report submitted!':'تم إرسال البلاغ!'));
            header('Location: my_reports.php?lang='.$lang); exit;
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Erreur serveur. Réessayez.';
        }
    }
}

$wilayat   = getWilayat();
$pageTitle = $lang==='fr'?'Nouveau signalement':($lang==='en'?'New Report':'بلاغ جديد');
require_once 'header.php';
?>

<div class="py-4">
<div class="container" style="max-width:800px;">

  <!-- Header -->
  <div class="d-flex align-items-center gap-3 mb-4">
    <a href="reports.php?lang=<?=h($lang)?>"
       class="btn btn-outline-secondary btn-sm rounded-3">
      <i class="bi bi-arrow-<?=$isRTL?'right':'left'?>"></i>
      <?=$lang==='fr'?'Retour':($lang==='en'?'Back':'رجوع')?>
    </a>
    <div>
      <h1 class="mb-0 fw-800" style="font-size:22px;"><?=h($pageTitle)?></h1>
      <p class="text-muted small mb-0">
        <?=$lang==='fr'?'Remplissez le formulaire pour signaler un problème.':
          ($lang==='en'?'Fill in the form to report an issue.':
           'أملأ النموذج للإبلاغ عن مشكلة.')?>
      </p>
    </div>
  </div>

  <!-- Errors -->
  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 rounded-3 mb-4">
    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>
      <?=$lang==='fr'?'Corrigez les erreurs suivantes :':($lang==='en'?'Please fix:':'يرجى تصحيح التالي:')?>
    </div>
    <ul class="mb-0 ps-3 small">
      <?php foreach ($errors as $e): ?><li><?=h($e)?></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" id="reportForm" novalidate>

    <!-- ── STEP 1: Basic Info ── -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
      <div class="card-body p-4">
        <h6 class="fw-bold mb-4 d-flex align-items-center gap-2">
          <span class="badge rounded-circle bg-primary d-flex align-items-center justify-content-center"
                style="width:26px;height:26px;font-size:13px;">1</span>
          <?=$lang==='fr'?'Informations de base':($lang==='en'?'Basic info':'المعلومات الأساسية')?>
        </h6>

        <!-- Title -->
        <div class="mb-4">
          <label class="form-label fw-semibold small text-muted">
            📝 <?=$lang==='fr'?'Titre du problème *':($lang==='en'?'Issue title *':'عنوان المشكلة *')?>
          </label>
          <input type="text" name="title" class="form-control form-control-lg"
                 placeholder="<?=$lang==='fr'?'Ex: Nid-de-poule rue de l\'indépendance':
                   ($lang==='en'?'E.g: Large pothole on main street':
                    'مثال: حفرة كبيرة في شارع الاستقلال')?>"
                 value="<?=h($_POST['title']??'')?>" maxlength="255" required>
        </div>

        <!-- Category chips -->
        <div class="mb-4">
          <label class="form-label fw-semibold small text-muted">
            🏷️ <?=$lang==='fr'?'Type de problème *':($lang==='en'?'Issue type *':'نوع المشكلة *')?>
          </label>
          <div class="d-flex gap-2 flex-wrap" id="catChips">
            <?php
            $cats = [
              'road'     => ['🛣️',$lang==='fr'?'Routes':($lang==='en'?'Roads':'حفر وطرق'),    '#FF6B35'],
              'lighting' => ['💡',$lang==='fr'?'Éclairage':($lang==='en'?'Lighting':'إنارة'), '#F5A623'],
              'waste'    => ['🗑️',$lang==='fr'?'Déchets':($lang==='en'?'Waste':'نفايات'),     '#4CAF50'],
              'water'    => ['💧',$lang==='fr'?'Eau':($lang==='en'?'Water':'مياه'),            '#2196F3'],
              'other'    => ['📋',$lang==='fr'?'Autre':($lang==='en'?'Other':'أخرى'),         '#9C27B0'],
            ];
            foreach ($cats as $k=>[$ic,$lbl,$col]):
              $sel = ($_POST['category']??'')===$k;
            ?>
            <label class="cat-radio-label px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2"
                   style="cursor:pointer;border:1.5px solid;font-size:14px;font-weight:600;transition:all .2s;"
                   data-cat="<?=$k?>" for="cat_<?=$k?>">
              <input type="radio" name="category" id="cat_<?=$k?>"
                     value="<?=$k?>" style="display:none;" <?=$sel?'checked':''?>>
              <?=$ic?> <?=h($lbl)?>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Wilaya + Commune -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold small text-muted">
              🗺️ <?=$lang==='fr'?'Wilaya *':($lang==='en'?'Wilaya *':'الولاية *')?>
            </label>
            <select name="wilaya" id="wilayaSelect" class="form-select form-select-lg"
                    required onchange="loadCommunes(this.value)">
              <option value="">
                — <?=$lang==='fr'?'Sélectionner':($lang==='en'?'Select':'اختر')?> —
              </option>
              <?php foreach ($wilayat as $w): ?>
              <option value="<?=h($w['name'])?>"
                      <?=($_POST['wilaya']??'')===$w['name']?'selected':''?>>
                <?=h($w['code'])?> — <?=h($w['name'])?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold small text-muted">
              🏘️ <?=$lang==='fr'?'Commune *':($lang==='en'?'Commune *':'البلدية *')?>
            </label>
            <select name="commune" id="communeSelect" class="form-select form-select-lg"
                    required disabled>
              <option value="">
                — <?=$lang==='fr'?'Wilaya d\'abord':($lang==='en'?'Select wilaya first':'اختر الولاية أولاً')?> —
              </option>
            </select>
            <div class="form-text text-muted small" id="communeHint" style="display:none;">
              <i class="bi bi-check-circle-fill text-success me-1"></i>
              <?=$lang==='fr'?'Communes chargées avec succès':($lang==='en'?'Communes loaded':'تم تحميل البلديات')?>
            </div>
          </div>
        </div>

        <!-- Description -->
        <div>
          <label class="form-label fw-semibold small text-muted">
            📋 <?=$lang==='fr'?'Description *':($lang==='en'?'Description *':'وصف المشكلة *')?>
          </label>
          <textarea name="description" class="form-control" rows="4" required
                    placeholder="<?=$lang==='fr'?'Décrivez le problème: localisation précise, durée, gravité...':
                      ($lang==='en'?'Describe: exact location, duration, severity...':
                       'اشرح المشكلة: الموقع الدقيق، المدة، الخطورة...')?>"><?=h($_POST['description']??'')?></textarea>
        </div>
      </div>
    </div>

    <!-- ── STEP 2: Location ── -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
      <div class="card-body p-4">
        <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
          <span class="badge rounded-circle bg-primary d-flex align-items-center justify-content-center"
                style="width:26px;height:26px;font-size:13px;">2</span>
          <?=$lang==='fr'?'Localisation GPS (optionnel)':($lang==='en'?'GPS Location (optional)':'تحديد الموقع (اختياري)')?>
        </h6>

        <!-- GPS button -->
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
          <button type="button" class="btn btn-outline-primary" id="gpsBtn" onclick="gpsLocate()">
            <i class="bi bi-geo-alt-fill me-1"></i>
            <?=$lang==='fr'?'Utiliser ma position GPS':($lang==='en'?'Use my GPS location':'استخدم موقعي الحالي')?>
          </button>
          <span class="text-muted small">
            <?=$lang==='fr'?'— ou cliquez sur la carte ci-dessous':
              ($lang==='en'?'— or click on the map below':
               '— أو اضغط على الخريطة أدناه')?>
          </span>
        </div>

        <!-- Mobile GPS note -->
        <div class="alert alert-info border-0 py-2 px-3 mb-3 small d-none" id="gpsNote">
          <i class="bi bi-phone me-1"></i>
          <?=$lang==='fr'?'Sur mobile, autorisez la localisation quand le navigateur le demande.':
            ($lang==='en'?'On mobile, tap "Allow" when the browser asks for location permission.':
             'على الهاتف: اضغط "السماح" عند طلب إذن الموقع.')?>
        </div>

        <!-- Map -->
        <div id="map-picker"
             style="height:280px;border-radius:12px;border:1.5px solid var(--border);"></div>
        <div id="mapInfo" class="map-info-bar mt-2">
          🗺️ <?=$lang==='fr'?'Aucune position sélectionnée — cliquez sur la carte ou utilisez GPS.':
                ($lang==='en'?'No position selected — click the map or use GPS.':
                 'لم يُحدَّد موقع — اضغط على الخريطة أو استخدم GPS.')?>
        </div>

        <input type="hidden" name="lat" id="lat" value="<?=h($_POST['lat']??'')?>">
        <input type="hidden" name="lng" id="lng" value="<?=h($_POST['lng']??'')?>">
      </div>
    </div>

    <!-- ── STEP 3: Photos ── -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
      <div class="card-body p-4">
        <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
          <span class="badge rounded-circle bg-primary d-flex align-items-center justify-content-center"
                style="width:26px;height:26px;font-size:13px;">3</span>
          🖼️ <?=$lang==='fr'?'Photos (optionnel, max 6)':($lang==='en'?'Photos (optional, max 6)':'الصور (اختياري، حتى 6)')?>
        </h6>
        <div id="uploadZone" class="upload-zone">
          <i class="bi bi-cloud-upload"
             style="font-size:36px;display:block;margin-bottom:8px;color:var(--muted);"></i>
          <div class="fw-semibold text-muted mb-1">
            <?=$lang==='fr'?'Cliquez ou déposez vos photos ici':
              ($lang==='en'?'Click or drop photos here':'اضغط أو اسحب الصور هنا')?>
          </div>
          <div class="text-muted small">
            JPG · PNG · WEBP — max 5MB
            <?=$lang==='fr'?'par photo':($lang==='en'?'per photo':'للصورة')?>
          </div>
          <input type="file" id="imgInput" name="images[]" multiple accept="image/*"
                 style="display:none;">
        </div>
        <div id="imgPreviews" class="upload-previews"></div>
      </div>
    </div>

    <!-- Anonymous notice -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;background:linear-gradient(135deg,#f8f9ff,#eef2ff);">
      <div class="card-body p-3">
        <div class="d-flex align-items-start gap-3">
          <span style="font-size:24px;flex-shrink:0;">🕵️</span>
          <div>
            <div class="fw-bold small mb-1">
              <?=$lang==='fr'?'Signalement anonyme':($lang==='en'?'Anonymous report':'البلاغ المجهول')?>
            </div>
            <p class="text-muted small mb-0">
              <?=$lang==='fr'?'Vous pouvez envoyer ce signalement sans que votre nom apparaisse publiquement. Votre identité reste visible uniquement pour le administrateur.':
                ($lang==='en'?'You can submit this report without your name appearing publicly. Your identity remains visible only to the administrator.':
                 'يمكنك إرسال البلاغ دون ظهور اسمك للعامة. هويتك تبقى مرئية للمسؤول فقط.')?>
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Submit -->
    <div class="d-flex gap-3 justify-content-end flex-wrap">
      <a href="reports.php?lang=<?=h($lang)?>"
         class="btn btn-outline-secondary px-4">
        <?=$lang==='fr'?'Annuler':($lang==='en'?'Cancel':'إلغاء')?>
      </a>
      <button type="submit" name="is_anonymous" value="1"
              class="btn btn-outline-dark fw-bold px-4 py-2"
              title="<?=$lang==='fr'?'Votre nom ne sera pas affiché publiquement':($lang==='en'?'Your name will not be shown publicly':'لن يظهر اسمك للعامة')?>">
        🕵️
        <?=$lang==='fr'?'Envoyer anonymement':($lang==='en'?'Submit anonymously':'إرسال مجهول')?>
      </button>
      <button type="submit" class="btn btn-primary fw-bold px-5 py-2">
        <i class="bi bi-send-fill me-2"></i>
        <?=$lang==='fr'?'Envoyer le signalement':($lang==='en'?'Submit Report':'إرسال البلاغ')?>
      </button>
    </div>

  </form>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // ── Show GPS note on mobile ──────────────────────────────
  if (/Mobi|Android|iPhone|iPad/i.test(navigator.userAgent)) {
    var note = document.getElementById('gpsNote');
    if (note) note.classList.remove('d-none');
  }

  // ── Init map picker ──────────────────────────────────────
  initMapPicker('map-picker');

  // ── Init upload zone ─────────────────────────────────────
  initUploadZone('uploadZone', 'imgInput', 'imgPreviews');

  // ── Init category radios ─────────────────────────────────
  initCatRadios();

  <?php if (!empty($_POST['wilaya'])): ?>
  // ── Restore commune after validation error ───────────────
  var savedWilaya  = '<?=h(addslashes($_POST['wilaya']??''))?>';
  var savedCommune = '<?=h(addslashes($_POST['commune']??''))?>';
  if (savedWilaya) {
    // Temporarily override loadCommunes to also restore commune
    var _orig = loadCommunes;
    loadCommunes = function(w) {
      _orig(w);
      // Wait for AJAX then restore selection
      var attempts = 0;
      var check = setInterval(function() {
        var sel = document.getElementById('communeSelect');
        if (sel && !sel.disabled && sel.options.length > 1) {
          sel.value = savedCommune;
          clearInterval(check);
          loadCommunes = _orig; // restore original
        }
        if (++attempts > 20) clearInterval(check);
      }, 200);
    };
    loadCommunes(savedWilaya);
  }
  <?php endif; ?>
});

// ── Override loadCommunes to show success hint ──────────────
var _origLoadCommunes = window.loadCommunes;
window.loadCommunes = function(wilaya) {
  _origLoadCommunes(wilaya);
  // Show hint after load
  var hint = document.getElementById('communeHint');
  if (hint && wilaya) {
    setTimeout(function() {
      var sel = document.getElementById('communeSelect');
      if (sel && sel.options.length > 1) {
        hint.style.display = 'block';
        setTimeout(function() { hint.style.display = 'none'; }, 3000);
      }
    }, 800);
  }
};
</script>

<?php require_once 'footer.php'; ?>
