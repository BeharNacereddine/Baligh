<?php
// ============================================================
//  BALLIGH+ v1.0 Final — config.php
//  PDO connection + all global helpers
// ============================================================

// ── Database ──────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'balligh_db');
define('DB_USER',    'root');
define('DB_PASS',    '');           // XAMPP default: empty
define('DB_CHARSET', 'utf8mb4');

// ── App ───────────────────────────────────────────────────────
define('APP_NAME',    'BALIGH+');
define('APP_VERSION', '1.0');
define('UPLOAD_DIR',  __DIR__ . '/uploads/');
define('UPLOAD_URL',  'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);   // 5 MB
define('MAX_IMAGES',  6);

// ── PDO Singleton ─────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(503);
        die('<div style="font-family:sans-serif;padding:48px;max-width:560px;margin:auto;text-align:center;">
              <h2 style="color:#EF4444;">⚠️ Database Error</h2>
              <p>Could not connect to MySQL. Check <code>config.php</code> settings.</p>
              <code style="background:#f3f4f6;padding:8px 14px;border-radius:8px;display:inline-block;margin-top:8px;">'
              .htmlspecialchars($e->getMessage()).'</code>
             </div>');
    }
    return $pdo;
}

// ── Session ───────────────────────────────────────────────────
function startSession(): void {
    if (session_status() !== PHP_SESSION_NONE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,      // set true on HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    // Timeout: 2 hours of inactivity
    if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 7200) {
        $savedLang = $_SESSION['lang'] ?? 'ar';
        session_destroy();
        session_start();
        $_SESSION['lang'] = $savedLang;
    }
    $_SESSION['last_active'] = time();
}

// ── Security Headers ──────────────────────────────────────────
function securityHeaders(): void {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ── Language ──────────────────────────────────────────────────
function initLang(): string {
    $lang = $_GET['lang'] ?? ($_SESSION['lang'] ?? 'ar');
    if (!in_array($lang, ['ar','fr','en'], true)) $lang = 'ar';
    if (isset($_GET['lang'])) $_SESSION['lang'] = $lang;
    return $lang;
}

// ── Auth helpers ──────────────────────────────────────────────
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $user = null;
    if ($user !== null) return $user;
    $stmt = db()->prepare('SELECT * FROM users WHERE id=? AND banned=0 AND role="citizen"');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    return $user;
}

function isAdmin(): bool {
    return !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function requireLogin(string $lang = 'ar'): void {
    if (!currentUser() && !isAdmin()) {
        $next = urlencode($_SERVER['REQUEST_URI'] ?? '');
        header('Location: login.php?lang='.$lang.($next?'&next='.$next:''));
        exit;
    }
}

function requireAdmin(string $lang = 'ar'): void {
    if (!isAdmin()) {
        header('Location: login.php?tab=admin&lang='.$lang);
        exit;
    }
}

// ── Flash messages ────────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── Output escape ─────────────────────────────────────────────
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── UUID v4 ───────────────────────────────────────────────────
function uuid(): string {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0,0xffff), mt_rand(0,0xffff),
        mt_rand(0,0xffff),
        mt_rand(0,0x0fff)|0x4000,
        mt_rand(0,0x3fff)|0x8000,
        mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff)
    );
}

// ── Reference number ─────────────────────────────────────────
function generateRefNum(string $wilaya, PDO $db): string {
    $codes = [
        'أدرار'=>'01','الشلف'=>'02','الأغواط'=>'03','أم البواقي'=>'04','باتنة'=>'05',
        'بجاية'=>'06','بسكرة'=>'07','بشار'=>'08','البليدة'=>'09','البويرة'=>'10',
        'تمنراست'=>'11','تبسة'=>'12','تلمسان'=>'13','تيارت'=>'14','تيزي وزو'=>'15',
        'الجزائر'=>'16','الجلفة'=>'17','جيجل'=>'18','سطيف'=>'19','سعيدة'=>'20',
        'سكيكدة'=>'21','سيدي بلعباس'=>'22','عنابة'=>'23','قالمة'=>'24','قسنطينة'=>'25',
        'المدية'=>'26','مستغانم'=>'27','المسيلة'=>'28','معسكر'=>'29','ورقلة'=>'30',
        'وهران'=>'31','البيض'=>'32','إليزي'=>'33','برج بوعريريج'=>'34','بومرداس'=>'35',
        'الطارف'=>'36','تندوف'=>'37','تيسمسيلت'=>'38','الوادي'=>'39','خنشلة'=>'40',
        'سوق أهراس'=>'41','تيبازة'=>'42','ميلة'=>'43','عين الدفلى'=>'44','النعامة'=>'45',
        'عين تموشنت'=>'46','غرداية'=>'47','غليزان'=>'48','تيميمون'=>'49',
        'برج باجي مختار'=>'50','أولاد جلال'=>'51','بني عباس'=>'52',
        'عين صالح'=>'53','عين قزام'=>'54','توقرت'=>'55','جانت'=>'56',
        'المغير'=>'57','المنيعة'=>'58',
    ];
    $code = $codes[$wilaya] ?? '00';
    $stmt = $db->prepare('SELECT COUNT(*) FROM reports WHERE wilaya=?');
    $stmt->execute([$wilaya]);
    $seq  = (int)$stmt->fetchColumn() + 1;
    return date('Y').'/'.$code.'/'.str_pad($seq, 4, '0', STR_PAD_LEFT);
}

// ── Upload images ─────────────────────────────────────────────
function uploadImages(array $files): array {
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $saved   = [];
    $allowed = ['jpg','jpeg','png','webp','gif'];
    $names   = $files['name']      ?? [];
    $tmps    = $files['tmp_name']  ?? [];
    $errors  = $files['error']     ?? [];
    $sizes   = $files['size']      ?? [];
    foreach ($tmps as $i => $tmp) {
        if (count($saved) >= MAX_IMAGES) break;
        if (!$tmp || ($errors[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        if (($sizes[$i] ?? 0) > MAX_FILE_SIZE) continue;
        $ext = strtolower(pathinfo($names[$i] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) continue;
        // Verify it's actually an image
        if (!@getimagesize($tmp)) continue;
        $fname = 'img_'.time().'_'.$i.'_'.bin2hex(random_bytes(4)).'.'.$ext;
        if (move_uploaded_file($tmp, UPLOAD_DIR.$fname)) {
            $saved[] = $fname;
        }
    }
    return $saved;
}

// ── Push notification ─────────────────────────────────────────
function pushNotif(string $target, string $type, string $title, string $body, ?string $reportId = null): void {
    try {
        db()->prepare('INSERT INTO notifications (target,type,title,body,report_id) VALUES (?,?,?,?,?)')
            ->execute([$target, $type, $title, $body, $reportId]);
    } catch (Exception $e) {
        // Non-blocking: log but don't crash
        error_log('pushNotif error: '.$e->getMessage());
    }
}

// ── Wilaya list (58 wilayas) ──────────────────────────────────
function getWilayat(): array {
    return [
        ['code'=>'01','name'=>'أدرار'],   ['code'=>'02','name'=>'الشلف'],
        ['code'=>'03','name'=>'الأغواط'], ['code'=>'04','name'=>'أم البواقي'],
        ['code'=>'05','name'=>'باتنة'],   ['code'=>'06','name'=>'بجاية'],
        ['code'=>'07','name'=>'بسكرة'],   ['code'=>'08','name'=>'بشار'],
        ['code'=>'09','name'=>'البليدة'], ['code'=>'10','name'=>'البويرة'],
        ['code'=>'11','name'=>'تمنراست'],['code'=>'12','name'=>'تبسة'],
        ['code'=>'13','name'=>'تلمسان'], ['code'=>'14','name'=>'تيارت'],
        ['code'=>'15','name'=>'تيزي وزو'],['code'=>'16','name'=>'الجزائر'],
        ['code'=>'17','name'=>'الجلفة'], ['code'=>'18','name'=>'جيجل'],
        ['code'=>'19','name'=>'سطيف'],   ['code'=>'20','name'=>'سعيدة'],
        ['code'=>'21','name'=>'سكيكدة'],['code'=>'22','name'=>'سيدي بلعباس'],
        ['code'=>'23','name'=>'عنابة'],  ['code'=>'24','name'=>'قالمة'],
        ['code'=>'25','name'=>'قسنطينة'],['code'=>'26','name'=>'المدية'],
        ['code'=>'27','name'=>'مستغانم'],['code'=>'28','name'=>'المسيلة'],
        ['code'=>'29','name'=>'معسكر'],  ['code'=>'30','name'=>'ورقلة'],
        ['code'=>'31','name'=>'وهران'],  ['code'=>'32','name'=>'البيض'],
        ['code'=>'33','name'=>'إليزي'],  ['code'=>'34','name'=>'برج بوعريريج'],
        ['code'=>'35','name'=>'بومرداس'],['code'=>'36','name'=>'الطارف'],
        ['code'=>'37','name'=>'تندوف'],  ['code'=>'38','name'=>'تيسمسيلت'],
        ['code'=>'39','name'=>'الوادي'],['code'=>'40','name'=>'خنشلة'],
        ['code'=>'41','name'=>'سوق أهراس'],['code'=>'42','name'=>'تيبازة'],
        ['code'=>'43','name'=>'ميلة'],   ['code'=>'44','name'=>'عين الدفلى'],
        ['code'=>'45','name'=>'النعامة'],['code'=>'46','name'=>'عين تموشنت'],
        ['code'=>'47','name'=>'غرداية'],['code'=>'48','name'=>'غليزان'],
        ['code'=>'49','name'=>'تيميمون'],['code'=>'50','name'=>'برج باجي مختار'],
        ['code'=>'51','name'=>'أولاد جلال'],['code'=>'52','name'=>'بني عباس'],
        ['code'=>'53','name'=>'عين صالح'],['code'=>'54','name'=>'عين قزام'],
        ['code'=>'55','name'=>'توقرت'],  ['code'=>'56','name'=>'جانت'],
        ['code'=>'57','name'=>'المغير'], ['code'=>'58','name'=>'المنيعة'],
    ];
}
