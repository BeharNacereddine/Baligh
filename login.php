<?php
// login.php — Sign In / Register (v1.0 Final — no demo accounts)
require_once 'config.php';
startSession(); securityHeaders();
$lang  = initLang();
$isRTL = $lang === 'ar';
$dir   = $isRTL ? 'rtl' : 'ltr';

if (currentUser()) { header('Location: index.php?lang=' . $lang); exit; }
if (isAdmin())     { header('Location: dashboard.php?lang=' . $lang); exit; }

$err  = '';
$tab  = $_GET['tab'] ?? 'login';   // 'login' | 'register' | 'admin'
$next = $_GET['next'] ?? '';

// ── Login ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_login'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    if (!$email || !$pass) {
        $err = $lang==='fr'?'Remplissez tous les champs.':($lang==='en'?'Fill in all fields.':'يرجى ملء جميع الحقول.');
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($pass, $user['password'])) {
            $err = $lang==='fr'?'Email ou mot de passe incorrect.':($lang==='en'?'Incorrect email or password.':'البريد أو كلمة المرور غير صحيحة.');
        } elseif ($user['banned']) {
            $err = $lang==='fr'?'Ce compte est suspendu. Contactez l\'administrateur.':
                  ($lang==='en'?'This account is suspended. Contact the administrator.':
                   'هذا الحساب موقوف. تواصل مع المسؤول.');
        } else {
            $_SESSION['user_id'] = $user['id'];
            session_regenerate_id(true);
            $redirect = $next ?: 'index.php?lang=' . $lang;
            header('Location: ' . $redirect); exit;
        }
    }
    $tab = 'login';
}

// ── Register ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_register'])) {
    $name  = trim($_POST['name']    ?? '');
    $email = strtolower(trim($_POST['email']  ?? ''));
    $pass  = $_POST['password']  ?? '';
    $pass2 = $_POST['password2'] ?? '';
    if (!$name || !$email || !$pass) {
        $err = $lang==='fr'?'Tous les champs sont obligatoires.':($lang==='en'?'All fields are required.':'جميع الحقول مطلوبة.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = $lang==='fr'?'Adresse email invalide.':($lang==='en'?'Invalid email address.':'بريد إلكتروني غير صحيح.');
    } elseif ($pass !== $pass2) {
        $err = $lang==='fr'?'Les mots de passe ne correspondent pas.':($lang==='en'?'Passwords do not match.':'كلمتا المرور غير متطابقتين.');
    } elseif (strlen($pass) < 8) {
        $err = $lang==='fr'?'Minimum 8 caractères.':($lang==='en'?'Minimum 8 characters.':'8 أحرف على الأقل.');
    } else {
        $chk = db()->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $err = $lang==='fr'?'Cet email est déjà utilisé.':($lang==='en'?'Email already in use.':'البريد مستخدم بالفعل.');
        } else {
            $id = uuid();
            db()->prepare('INSERT INTO users (id,name,email,password,role,joined) VALUES (?,?,?,?,?,CURDATE())')
               ->execute([$id, htmlspecialchars($name), $email, password_hash($pass, PASSWORD_DEFAULT), 'citizen']);
            pushNotif('admin', 'new_user', '👤 New user', "New citizen: {$name}");
            $_SESSION['user_id'] = $id;
            session_regenerate_id(true);
            header('Location: index.php?lang=' . $lang . '&welcome=1'); exit;
        }
    }
    $tab = 'register';
}

// ── Admin Login ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_admin'])) {
    $email = strtolower(trim($_POST['admin_email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $stmt  = db()->prepare("SELECT * FROM users WHERE email=? AND role='admin'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($pass, $admin['password'])) {
        $err = $lang==='fr'?'Identifiants administrateur incorrects.':
              ($lang==='en'?'Invalid administrator credentials.':'بيانات المسؤول غير صحيحة.');
    } else {
        $_SESSION['is_admin'] = true;
        $_SESSION['user_id']  = $admin['id'];
        session_regenerate_id(true);
        header('Location: dashboard.php?lang=' . $lang); exit;
    }
    $tab = 'admin';
}

$pageTitle = $lang==='fr'?'Connexion':($lang==='en'?'Sign In':'تسجيل الدخول');
require_once 'header.php';
?>

<div class="auth-page">
<div class="auth-card card border-0 shadow-lg p-4 p-md-5 fade-up" style="border-radius:20px !important;">

  <!-- Logo -->
  <div class="text-center mb-4">
    <div class="balligh-brand-icon mx-auto mb-3" style="width:56px;height:56px;font-size:26px;">🏘️</div>
    <h2 class="fw-800 mb-1" style="font-size:22px;"><?=$lang==='ar'?'بلّغ+':($lang==='fr'?'BALIGH+':'BALIGH+')??'BALIGH+'?></h2>
    <p class="text-muted small">
      <?=$lang==='fr'?'Bienvenue sur la plateforme de signalement':
        ($lang==='en'?'Welcome to the reporting platform':
         'مرحباً بك في منصة الإبلاغ')?>
    </p>
  </div>

  <!-- Tabs -->
  <ul class="nav auth-tabs mb-4" role="tablist">
    <li class="nav-item flex-fill"><button class="nav-link w-100 <?=$tab==='login'?'active':''?>"   data-bs-toggle="tab" data-bs-target="#tabLogin"   type="button"><i class="bi bi-key me-2"></i><?=$lang==='fr'?'Connexion':($lang==='en'?'Sign In':'دخول')?></button></li>
    <li class="nav-item flex-fill"><button class="nav-link w-100 <?=$tab==='register'?'active':''?>" data-bs-toggle="tab" data-bs-target="#tabRegister" type="button"><i class="bi bi-person-plus me-2"></i><?=$lang==='fr'?"S'inscrire":($lang==='en'?'Register':'تسجيل')?></button></li>
    <li class="nav-item flex-fill"><button class="nav-link w-100 <?=$tab==='admin'?'active':''?>"   data-bs-toggle="tab" data-bs-target="#tabAdmin"   type="button"><i class="bi bi-shield-check me-2"></i>Admin</button></li>
  </ul>

  <!-- Error alert -->
  <?php if ($err): ?>
  <div class="alert alert-danger py-2 mb-3 border-0 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-exclamation-circle-fill"></i> <?=h($err)?>
  </div>
  <?php endif; ?>

  <!-- Next page hint -->
  <?php if ($next): ?>
  <div class="alert alert-info py-2 mb-3 border-0 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <?=$lang==='fr'?'Connectez-vous pour continuer.':($lang==='en'?'Sign in to continue.':'سجّل الدخول للمتابعة.')?>
  </div>
  <?php endif; ?>

  <div class="tab-content">

    <!-- ── LOGIN TAB ── -->
    <div class="tab-pane fade <?=$tab==='login'?'show active':''?>" id="tabLogin">
      <form method="POST" autocomplete="on">
        <input type="hidden" name="do_login" value="1">
        <?php if ($next): ?><input type="hidden" name="next" value="<?=h($next)?>"> <?php endif; ?>
        <div class="mb-3">
          <label class="form-label fw-semibold small text-muted">
            <i class="bi bi-envelope me-1"></i>
            <?=$lang==='fr'?'Adresse email':($lang==='en'?'Email address':'البريد الإلكتروني')?>
          </label>
          <input type="email" name="email" class="form-control form-control-lg"
                 placeholder="votre@email.com" dir="ltr"
                 value="<?=h($_POST['email']??'')?>" autocomplete="email" required>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold small text-muted">
            <i class="bi bi-lock me-1"></i>
            <?=$lang==='fr'?'Mot de passe':($lang==='en'?'Password':'كلمة المرور')?>
          </label>
          <div class="input-group">
            <input type="password" name="password" id="loginPass" class="form-control form-control-lg"
                   placeholder="••••••••" autocomplete="current-password" required>
            <button class="btn btn-outline-secondary px-3" type="button" onclick="togglePass('loginPass',this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold" style="font-size:16px;border-radius:var(--radius);">
          <i class="bi bi-box-arrow-in-right me-2"></i>
          <?=$lang==='fr'?'Se connecter':($lang==='en'?'Sign In':'دخول')?>
        </button>
        <p class="text-center text-muted small mt-4 mb-0">
          <?=$lang==='fr'?'Pas encore de compte ?':($lang==='en'?"Don't have an account?":'ليس لديك حساب؟')?>
          <button type="button" class="btn btn-link btn-sm p-0 fw-bold"
                  onclick="switchAuthTab('tabRegister')" style="font-size:inherit;">
            <?=$lang==='fr'?"S'inscrire":($lang==='en'?'Register':'سجّل الآن')?>
          </button>
        </p>
      </form>
    </div>

    <!-- ── REGISTER TAB ── -->
    <div class="tab-pane fade <?=$tab==='register'?'show active':''?>" id="tabRegister">
      <form method="POST" autocomplete="on">
        <input type="hidden" name="do_register" value="1">
        <div class="mb-3">
          <label class="form-label fw-semibold small text-muted">
            <i class="bi bi-person me-1"></i>
            <?=$lang==='fr'?'Nom complet *':($lang==='en'?'Full name *':'الاسم الكامل *')?>
          </label>
          <input type="text" name="name" class="form-control form-control-lg"
                 placeholder="<?=$lang==='fr'?'Votre nom':($lang==='en'?'Your name':'الاسم الكامل')?>"
                 value="<?=h($_POST['name']??'')?>" autocomplete="name" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold small text-muted">
            <i class="bi bi-envelope me-1"></i>
            <?=$lang==='fr'?'Adresse email *':($lang==='en'?'Email address *':'البريد الإلكتروني *')?>
          </label>
          <input type="email" name="email" class="form-control form-control-lg"
                 placeholder="votre@email.com" dir="ltr"
                 value="<?=h($_POST['email']??'')?>" autocomplete="email" required>
        </div>
        <div class="row g-2 mb-4">
          <div class="col-6">
            <label class="form-label fw-semibold small text-muted">
              <?=$lang==='fr'?'Mot de passe *':($lang==='en'?'Password *':'كلمة المرور *')?>
            </label>
            <div class="input-group">
              <input type="password" name="password" id="regPass" class="form-control"
                     placeholder="<?=$lang==='fr'?'Min 8 car.':($lang==='en'?'Min 8 chars':'8 أحرف+')?>"
                     autocomplete="new-password" required minlength="8">
              <button class="btn btn-outline-secondary" type="button" onclick="togglePass('regPass',this)">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>
          <div class="col-6">
            <label class="form-label fw-semibold small text-muted">
              <?=$lang==='fr'?'Confirmer *':($lang==='en'?'Confirm *':'تأكيد *')?>
            </label>
            <input type="password" name="password2" class="form-control"
                   placeholder="••••••••" autocomplete="new-password" required minlength="8">
          </div>
        </div>
        <button type="submit" class="btn btn-success w-100 py-3 fw-bold" style="font-size:16px;border-radius:var(--radius);">
          <i class="bi bi-person-plus me-2"></i>
          <?=$lang==='fr'?'Créer mon compte':($lang==='en'?'Create account':'إنشاء حساب')?>
        </button>
        <p class="text-center text-muted small mt-4 mb-0">
          <?=$lang==='fr'?'Déjà inscrit ?':($lang==='en'?'Already registered?':'لديك حساب؟')?>
          <button type="button" class="btn btn-link btn-sm p-0 fw-bold"
                  onclick="switchAuthTab('tabLogin')" style="font-size:inherit;">
            <?=$lang==='fr'?'Se connecter':($lang==='en'?'Sign in':'دخول')?>
          </button>
        </p>
      </form>
    </div>

    <!-- ── ADMIN TAB ── -->
    <div class="tab-pane fade <?=$tab==='admin'?'show active':''?>" id="tabAdmin">
      <!-- Admin banner -->
      <div class="d-flex align-items-center gap-3 rounded-3 p-3 mb-4"
           style="background:linear-gradient(135deg,#0D1B3E,#1E3A5F);">
        <div style="width:44px;height:44px;background:rgba(255,255,255,.1);border-radius:12px;
                    display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">🛡️</div>
        <div>
          <div class="text-white fw-bold">
            <?=$lang==='fr'?'Accès Administrateur':($lang==='en'?'Administrator Access':'دخول المسؤول')?>
          </div>
          <div class="text-white-50 small">
            <?=$lang==='fr'?'Tableau de bord de gestion':($lang==='en'?'Management dashboard':'لوحة إدارة المنصة')?>
          </div>
        </div>
      </div>
      <form method="POST" autocomplete="off">
        <input type="hidden" name="do_admin" value="1">
        <div class="mb-3">
          <label class="form-label fw-semibold small text-muted">
            <i class="bi bi-envelope me-1"></i> Email Admin
          </label>
          <input type="email" name="admin_email" class="form-control form-control-lg"
                 placeholder="admin@balligh.dz" dir="ltr" required autocomplete="off">
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold small text-muted">
            <i class="bi bi-lock me-1"></i>
            <?=$lang==='fr'?'Mot de passe':($lang==='en'?'Password':'كلمة المرور')?>
          </label>
          <div class="input-group">
            <input type="password" name="password" id="adminPass" class="form-control form-control-lg"
                   placeholder="••••••••" required autocomplete="off"
                   style="text-align:center;letter-spacing:5px;font-size:20px;">
            <button class="btn btn-outline-secondary px-3" type="button" onclick="togglePass('adminPass',this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn w-100 py-3 fw-bold text-white" style="font-size:16px;border-radius:var(--radius);background:linear-gradient(135deg,#0D1B3E,#1E3A5F);">
          <i class="bi bi-shield-check me-2"></i>
          <?=$lang==='fr'?'Accès Admin':($lang==='en'?'Admin Access':'دخول المسؤول')?>
        </button>
      </form>
    </div>

  </div><!-- end tab-content -->
</div><!-- end auth-card -->
</div><!-- end auth-page -->

<script>
function togglePass(id, btn) {
  const inp = document.getElementById(id);
  const isHidden = inp.type === 'password';
  inp.type = isHidden ? 'text' : 'password';
  btn.innerHTML = isHidden ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
}
function switchAuthTab(targetId) {
  const tab = document.querySelector('[data-bs-target="#'+targetId+'"]');
  if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
}
</script>

<?php require_once 'footer.php'; ?>
