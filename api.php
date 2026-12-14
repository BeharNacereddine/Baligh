<?php
require_once 'config.php';
startSession();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$lang   = initLang();
$action = $_GET['action'] ?? '';
$communes = [
        'أدرار'=>['أدرار','رقان','تيمياوين','أولف','تيمقطن','شروين','فنوغيل','زاوية كنتة'],
        'الشلف'=>['الشلف','تنس','أم الدروع','بني حواء','الكريمية','بوقادير','الحجاج','حرشون','بوزغاية','الهرانفة','مصطفى بن إبراهيم'],
        'الأغواط'=>['الأغواط','حاسي الرمل','قصر الحيران','عين ماضي','آفلو','سيدي مخلوف','الحاج المشري','سبقاق'],
        'أم البواقي'=>['أم البواقي','عين البيضاء','عين مليلة','عين الفكرون','سوق نعمان','ضلعة','بريش','عين بابوش'],
        'باتنة'=>['باتنة','عين توتة','تيمقاد','مروانة','بريكة','أريس','نقاوس','لمباركية','سريانة','آزل عبد القادر','ثنية العابد'],
        'بجاية'=>['بجاية','أميزور','سيدي عيش','البرج','أقبو','الفلاي','تاوريرت','شميني','خراطة','ملالو','سوق الإثنين'],
        'بسكرة'=>['بسكرة','سيدي عقبة','زريبة الوادي','طولقة','أوماش','الحاجب','مشونش','لوطاية','القنطرة','برانيس'],
        'بشار'=>['بشار','تاغيت','بني عباس','العبادلة','كنادسة','مرمول','إقلي','QL Abadla'],
        'البليدة'=>['البليدة','الأربعاء','بوفاريك','بني مراد','شريعة','موزاية','بوينان','مفتاح','الأفرون','شابو','وادي جر','سوهان'],
        'البويرة'=>['البويرة','عين بسام','سور الغزلان','أقبيل','الأخضرية','حيزر','أعمر','بكيرة','قادرية','ورديا','ثنية الحد'],
        'تمنراست'=>['تمنراست','عين صالح','إن گر','عين قزام','فوقرت','إيدلس'],
        'تبسة'=>['تبسة','الشريعة','بئر العاتر','بئر مقدم','الونزة','العقلة','المزرعة','القلتة','أم علي','تليجان'],
        'تلمسان'=>['تلمسان','مغنية','الغزوات','سبدو','بني صاف','حمام بوغرارة','رمشي','بن سكران','سبعين','منصورة','صبرة','فلاوسن'],
        'تيارت'=>['تيارت','سوق إثنين','فرندة','قصر الشلالة','رحوية','مشرة الصفاء','تخمارت','وادي ليلى','السوقر','مهدية'],
        'تيزي وزو'=>['تيزي وزو','عزازقة','درع الميزان','بني دوالة','الأربعاء نايث إراثن','عين الحمام','ماكودة','إيغيل علي','ذراع البلعيون','واقنون','بوجيمة'],
        'الجزائر'=>['باب الوادي','القصبة','الحراش','بابا حسن','بوزريعة','الدار البيضاء','حيدرة','بن عكنون','العاشور','دراريا','برج الكيفان','المحمدية','الرويبة','رغاية','الحامة','بوروبة','القبة','حسين داي','المدنية','سيدي مهمد','برج البحري'],
        'الجلفة'=>['الجلفة','عين وسارة','مسعد','حاسي بحبح','بنهار','الإدريسية','القطارة','زكار','مجبارة','سيدي لعجال'],
        'جيجل'=>['جيجل','الميلية','تكسنة','الشقفة','عين مابا','قاوس','القنار','الطاهير','سيدي مزغيش','الأمير عبد القادر'],
        'سطيف'=>['سطيف','عين أزال','بوقاعة','العلمة','عين الكبيرة','قجال','برج زمورة','أيت نواس','بني عزيز','عين ولمان','قصر الأبطال','بئر العرش'],
        'سعيدة'=>['سعيدة','عين الحجر','يوب','سيدي أحمد','مولاي لرباح','عين سلطان','تيرين','هونت','حساسنة'],
        'سكيكدة'=>['سكيكدة','القل','عزابة','فيلفيلة','أم الطوب','بن عزوز','زردازة','الحدائق','تلاغمة','كركرة','كولو'],
        'سيدي بلعباس'=>['سيدي بلعباس','تلاغ','رأس الماء','مشرية','سيدي علي بوسيدي','معمونة','حاسي زهانة','سفيزف','بن باديس','عين تريد'],
        'عنابة'=>['عنابة','سرايدي','البوني','برحال','الشطايبي','عين الباردة','عين صفرة','وادي العنب'],
        'قالمة'=>['قالمة','بوشقوف','النشيمة','عين أرنات','الروم','بلخير','هيليوبوليس','بوحمدان','عين مخلوف','خزارة'],
        'قسنطينة'=>['قسنطينة','المنصورة','عين عبيد','حامة بوزيان','ديدوش مراد','الخروب','عين سمارة','بني حميدان','زيغود يوسف'],
        'المدية'=>['المدية','كافور','بني سليمان','بوعيش','شنيور','عزيزة','الأربعاء','تاجنانت','عين الله','الصالحية','سيدي نعمان','درمون'],
        'مستغانم'=>['مستغانم','عين تادلس','حاجادج','سيدي علي','مزغران','عشعاشة','خضرة','سيق','أولاد ماعل','صافية'],
        'المسيلة'=>['المسيلة','بوسعادة','سيدي عيسى','عين الملح','مقرة','برهوم','سيدي عامر','الحمامة','مجدل','خبانة'],
        'معسكر'=>['معسكر','بوهني','غريس','سيق','المحمدية','تيزي','فروحة','غدير الجوامع','نسمو','زهانة'],
        'ورقلة'=>['ورقلة','حاسي مسعود','النقوسة','تقرت','الرويسات','سيدي خويلد','تماسين','بلدة عمر','المقارين','الحجيرة'],
        'وهران'=>['وهران','عين الترك','السانيا','أرزيو','بطيوة','مرسى الحجاج','الكرمة','بئر الجير','الحسيان','خميستي','سيدي الشحمي','بوتليليس'],
        'البيض'=>['البيض','العبيدية','بوعلام','الأبيض سيدي الشيخ','الشلالة','قصيبة','غاسول','ستيتن','برزك'],
        'إليزي'=>['إليزي','دبدب','إن أميناس','برج عمر إدريس','جانت'],
        'برج بوعريريج'=>['برج بوعريريج','رأس الوادي','المنصورة','مناعة','القصور','الشعيبة','حرازة','غيلاسة','دمار'],
        'بومرداس'=>['بومرداس','الثنية','خميس الخشنة','دلس','إسيقن','بودواو','تيجلابين','زموري','عمروش','لقاطة'],
        'الطارف'=>['الطارف','بن مهيدي','عين الأسل','الذرعان','شط مالح','الشريعة','شيحة','ليلى','بوثلجة'],
        'تندوف'=>['تندوف','أم العسل'],
        'تيسمسيلت'=>['تيسمسيلت','برهوم','الأيسر','الأربعاء','لازرو','بني شعيب','برج الأمير عبد القادر','سيدي سليمان'],
        'الوادي'=>['الوادي','الطالب العربي','ورماس','الرباح','البياضة','المقرن','حساني عبدالكريم','الدبيلة','ورماس','قمار','النخلة'],
        'خنشلة'=>['خنشلة','بغاي','شلية','قايس','المحمل','طامزة','بابار','عين الطويلة'],
        'سوق أهراس'=>['سوق أهراس','تاورة','مداوروش','سدراتة','الحنانشة','عين زانة','أولاد إدريس','خميسة','هنتة'],
        'تيبازة'=>['تيبازة','الشرفة','بواسماعيل','القليعة','شرشال','تيبازة','حاجوت','بوهارون','أقبالو','القلعة'],
        'ميلة'=>['ميلة','سيدي مروان','فرجيوة','تسالة','تاجنانت','أحمد راشدي','أولاد خلوف','الشيقة','بني يلمان'],
        'عين الدفلى'=>['عين الدفلى','العطاف','الجمعة','خميس مليانة','الدمنة','تاشتة','حمام ريغة','مليانة','المخاطرية','بورحيل'],
        'النعامة'=>['النعامة','عين صفراء','المشرية','قصيبة','تيوت','جنين بورزق','صفيصيفة','مكمن بن عمار'],
        'عين تموشنت'=>['عين تموشنت','حمام بوحجر','بني صاف','العقيد لطفي','أولاد كيحل','سيدي بن عدة','الأمير عبد القادر','شنتوف','بوزدجار'],
        'غرداية'=>['غرداية','مليكة','العطف','بنورة','بريان','المنيعة','القرارة','زلفانة','أوقروت','الشارف','حاسي الفحل','سبسب'],
        'غليزان'=>['غليزان','عين تادلس','رحوية','المصلحة','واد رهيو','بلعسل','سيدي خطاب','مازونة','جيدية','داراو'],
        'تيميمون'=>['تيميمون','أولف','أوقروت','شروين','تلمين','قصر قدور','اوقروت','زاوية دبانات','متارفة'],
        'برج باجي مختار'=>['برج باجي مختار','عين غرارة','تيمياوين'],
        'أولاد جلال'=>['أولاد جلال','البسباس','الدوسن','سيدي خالد','راس الميعاد'],
        'بني عباس'=>['بني عباس','كنادسة','العبادلة','تاموس','إقلي'],
        'عين صالح'=>['عين صالح','مرتجن','فوقرت','إن گر','تيميمون'],
        'عين قزام'=>['عين قزام','تاسيلي','تين زاواتن','بورج موختار'],
        'توقرت'=>['توقرت','المقارين','النزلة','تماسين','بهيمة','الزاوية العابدية','الرويسات','تبسبست'],
        'جانت'=>['جانت','إن أمقل','إن قزام'],
        'المغير'=>['المغير','الريان','جامعة','سيدي خليل','سطيل','ورماس'],
        'المنيعة'=>['المنيعة','حاسي الفحل','القرارة','بريان','منصورة'],
    ];
if ($action === 'communes') {
    $wilaya = htmlspecialchars(trim($_GET['wilaya'] ?? ''), ENT_QUOTES, 'UTF-8');
    $result = $communes[$wilaya] ?? [];
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Notifications ─────────────────────────────────────────────
if ($action === 'notifs') {
    $me     = currentUser();
    $target = isAdmin() ? 'admin' : ($me ? $me['id'] : null);
    if (!$target) { echo json_encode([]); exit; }
    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE target=? ORDER BY created_at DESC LIMIT 30'
    );
    $stmt->execute([$target]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Mark all read ─────────────────────────────────────────────
if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $me     = currentUser();
    $target = isAdmin() ? 'admin' : ($me ? $me['id'] : null);
    if ($target) {
        db()->prepare('UPDATE notifications SET is_read=1 WHERE target=?')->execute([$target]);
    }
    echo json_encode(['ok' => true]);
    exit;
}

// ── Vote ──────────────────────────────────────────────────────
if ($action === 'vote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $me = currentUser();
    if (!$me) { echo json_encode(['error'=>'unauthenticated']); exit; }
    $rid = trim($_POST['report_id'] ?? '');
    if (!$rid) { echo json_encode(['error'=>'missing_id']); exit; }
    // Already voted?
    $chk = db()->prepare('SELECT 1 FROM report_votes WHERE report_id=? AND user_id=?');
    $chk->execute([$rid, $me['id']]);
    if ($chk->fetch()) { echo json_encode(['error'=>'already_voted']); exit; }
    db()->prepare('INSERT INTO report_votes (report_id,user_id) VALUES (?,?)')->execute([$rid,$me['id']]);
    db()->prepare('UPDATE reports SET votes=votes+1 WHERE id=?')->execute([$rid]);
    $r = db()->prepare('SELECT title,user_id FROM reports WHERE id=?');
    $r->execute([$rid]); $rpt = $r->fetch();
    if ($rpt) pushNotif($rpt['user_id'],'vote','👍 Vote',"Vote sur \"{$rpt['title']}\"",$rid);
    $cnt = db()->prepare('SELECT votes FROM reports WHERE id=?');
    $cnt->execute([$rid]);
    echo json_encode(['ok'=>true,'votes'=>(int)$cnt->fetchColumn()]);
    exit;
}

// ── Stats ─────────────────────────────────────────────────────
if ($action === 'stats') {
    if (!isAdmin()) { http_response_code(403); echo json_encode(['error'=>'forbidden']); exit; }
    $monthly = db()->query(
        "SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) n FROM reports
         WHERE created_at >= DATE_SUB(NOW(),INTERVAL 6 MONTH)
         GROUP BY m ORDER BY m ASC"
    )->fetchAll();
    $byCat  = db()->query("SELECT category, COUNT(*) n FROM reports GROUP BY category")->fetchAll();
    echo json_encode(compact('monthly','byCat'), JSON_UNESCAPED_UNICODE);
    exit;
}

// ── CSV Export ────────────────────────────────────────────────
if ($action === 'export_csv') {
    if (!isAdmin()) { http_response_code(403); exit; }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="balligh_'.date('Y-m-d').'.csv"');
    echo "\xEF\xBB\xBF";
    $rows = db()->query(
        "SELECT r.id,r.ref_num,r.title,r.category,r.wilaya,r.commune,
                r.status,r.priority,r.votes,r.created_at,u.name AS author
         FROM reports r LEFT JOIN users u ON u.id=r.user_id
         ORDER BY r.created_at DESC"
    )->fetchAll();
    echo implode(',',['ID','Ref','Titre','Catégorie','Wilaya','Commune','Statut','Priorité','Votes','Date','Auteur'])."\n";
    foreach ($rows as $row) {
        echo implode(',', [
            '"'.$row['id'].'"',
            '"'.($row['ref_num']??'').'"',
            '"'.str_replace('"','""',$row['title']).'"',
            '"'.$row['category'].'"',
            '"'.str_replace('"','""',$row['wilaya']).'"',
            '"'.str_replace('"','""',$row['commune']).'"',
            '"'.$row['status'].'"',
            '"'.$row['priority'].'"',
            $row['votes'],
            '"'.$row['created_at'].'"',
            '"'.str_replace('"','""',$row['author']??'').'"',
        ])."\n";
    }
    exit;
}

// ── Search ────────────────────────────────────────────────────
if ($action === 'search') {
    $q = '%'.trim($_GET['q'] ?? '').'%';
    $stmt = db()->prepare(
        "SELECT id,title,wilaya,commune,status,category FROM reports
         WHERE title LIKE ? OR commune LIKE ? LIMIT 8"
    );
    $stmt->execute([$q,$q]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['error'=>'unknown_action']);

// ── Notifications ─────────────────────────────────────────────
if ($action === 'notifs') {
    $me     = currentUser();
    $target = isAdmin() ? 'admin' : ($me ? $me['id'] : null);
    if (!$target) { echo json_encode([]); exit; }
    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE target=? ORDER BY created_at DESC LIMIT 30'
    );
    $stmt->execute([$target]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Mark all read ─────────────────────────────────────────────
if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $me     = currentUser();
    $target = isAdmin() ? 'admin' : ($me ? $me['id'] : null);
    if ($target) {
        db()->prepare('UPDATE notifications SET is_read=1 WHERE target=?')->execute([$target]);
    }
    echo json_encode(['ok' => true]);
    exit;
}

// ── Vote ──────────────────────────────────────────────────────
if ($action === 'vote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $me = currentUser();
    if (!$me) { echo json_encode(['error'=>'unauthenticated']); exit; }
    $rid = trim($_POST['report_id'] ?? '');
    if (!$rid) { echo json_encode(['error'=>'missing_id']); exit; }
    // Already voted?
    $chk = db()->prepare('SELECT 1 FROM report_votes WHERE report_id=? AND user_id=?');
    $chk->execute([$rid, $me['id']]);
    if ($chk->fetch()) { echo json_encode(['error'=>'already_voted']); exit; }
    db()->prepare('INSERT INTO report_votes (report_id,user_id) VALUES (?,?)')->execute([$rid,$me['id']]);
    db()->prepare('UPDATE reports SET votes=votes+1 WHERE id=?')->execute([$rid]);
    $r = db()->prepare('SELECT title,user_id FROM reports WHERE id=?');
    $r->execute([$rid]); $rpt = $r->fetch();
    if ($rpt) pushNotif($rpt['user_id'],'vote','👍 Vote',"Vote sur \"{$rpt['title']}\"",$rid);
    $cnt = db()->prepare('SELECT votes FROM reports WHERE id=?');
    $cnt->execute([$rid]);
    echo json_encode(['ok'=>true,'votes'=>(int)$cnt->fetchColumn()]);
    exit;
}

// ── Stats ─────────────────────────────────────────────────────
if ($action === 'stats') {
    if (!isAdmin()) { http_response_code(403); echo json_encode(['error'=>'forbidden']); exit; }
    $monthly = db()->query(
        "SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) n FROM reports
         WHERE created_at >= DATE_SUB(NOW(),INTERVAL 6 MONTH)
         GROUP BY m ORDER BY m ASC"
    )->fetchAll();
    $byCat  = db()->query("SELECT category, COUNT(*) n FROM reports GROUP BY category")->fetchAll();
    echo json_encode(compact('monthly','byCat'), JSON_UNESCAPED_UNICODE);
    exit;
}

// ── CSV Export ────────────────────────────────────────────────
if ($action === 'export_csv') {
    if (!isAdmin()) { http_response_code(403); exit; }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="balligh_'.date('Y-m-d').'.csv"');
    echo "\xEF\xBB\xBF";
    $rows = db()->query(
        "SELECT r.id,r.ref_num,r.title,r.category,r.wilaya,r.commune,
                r.status,r.priority,r.votes,r.created_at,u.name AS author
         FROM reports r LEFT JOIN users u ON u.id=r.user_id
         ORDER BY r.created_at DESC"
    )->fetchAll();
    echo implode(',',['ID','Ref','Titre','Catégorie','Wilaya','Commune','Statut','Priorité','Votes','Date','Auteur'])."\n";
    foreach ($rows as $row) {
        echo implode(',', [
            '"'.$row['id'].'"',
            '"'.($row['ref_num']??'').'"',
            '"'.str_replace('"','""',$row['title']).'"',
            '"'.$row['category'].'"',
            '"'.str_replace('"','""',$row['wilaya']).'"',
            '"'.str_replace('"','""',$row['commune']).'"',
            '"'.$row['status'].'"',
            '"'.$row['priority'].'"',
            $row['votes'],
            '"'.$row['created_at'].'"',
            '"'.str_replace('"','""',$row['author']??'').'"',
        ])."\n";
    }
    exit;
}

// ── Search ────────────────────────────────────────────────────
if ($action === 'search') {
    $q = '%'.trim($_GET['q'] ?? '').'%';
    $stmt = db()->prepare(
        "SELECT id,title,wilaya,commune,status,category FROM reports
         WHERE title LIKE ? OR commune LIKE ? LIMIT 8"
    );
    $stmt->execute([$q,$q]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['error'=>'unknown_action']);
