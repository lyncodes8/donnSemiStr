<?php
// مسار ملف الـ XML
$xmlFile = 'club.xml';

// التحقق من وجود الملف وتحميله
if (!file_exists($xmlFile)) {
    die("خطأ: ملف club.xml غير موجود في المسار المحدد.");
}
$xml = simplexml_load_file($xmlFile);

// إعداد مصفوفة لربط معرف الفئة باسمها لتسهيل العرض
$categoriesOpt = [];
foreach ($xml->categories->categorie as $cat) {
    $categoriesOpt[(string)$cat['id']] = (string)$cat['libelle'];
}

// إعداد مصفوفة لأسماء الأعضاء
$membresOpt = [];
foreach ($xml->membres->membre as $m) {
    $membresOpt[(string)$m['id']] = (string)$m['prenom'] . " " . (string)$m['nom'];
}

// --- معالجة نموذج التسجيل (Page 2) ---
$msg = "";
if (isset($_POST['inscrire'])) {
    $idConcours = $_POST['concours_id'];
    $idMembre = $_POST['membre_id'];
    $complexite = intval($_POST['complexite']);
    $temps = intval($_POST['temps']);

    // البحث عن المسابقة المطلوبة لإضافة المشارك
    $foundConcours = null;
    foreach ($xml->concours->concours as $c) {
        if ((string)$c['id'] == $idConcours) {
            $foundConcours = $c;
            break;
        }
    }

    if ($foundConcours) {
        // التحقق من عدم تسجيل العضو مسبقاً في نفس المسابقة
        $dejaInscrit = false;
        foreach ($foundConcours->participants->participant as $part) {
            if ((string)$part['membreRef'] == $idMembre) {
                $dejaInscrit = true;
                break;
            }
        }

        if ($dejaInscrit) {
            $msg = "<div class='alert error'>هذا العضو مسجل بالفعل في هذه المسابقة!</div>";
        } else {
            // إضافة المشارك الجديد وتخزينه (Serialization)
            $newParticipant = $foundConcours->participants->addChild('participant');
            $newParticipant->addAttribute('membreRef', $idMembre);
            $newParticipant->addChild('complexite', $complexite);
            $newParticipant->addChild('tempsExecution', $temps);

            // حفظ التعديلات في الملف
            $xml->asXML($xmlFile);
            $msg = "<div class='alert success'>تم تسجيل المشارك بنجاح وحفظ البيانات في XML!</div>";
            // إعادة تحميل البيانات المحدثة
            $xml = simplexml_load_file($xmlFile);
        }
    }
}

// --- معالجة استعلامات XQuery الحرة (Page 4) ---
$xqResult = "";
if (isset($_POST['run_xquery'])) {
    $qNum = $_POST['query_num'];
    // محاكاة بسيطة لتشغيل الاستعلامات الحرة أو الجاهزة عبر SimpleXML و XPath
    if ($qNum == "1") {
        $xqResult .= "<h3>أعضاء نادي Info_Tech:</h3><ul>";
        foreach ($xml->membres->membre as $m) {
            $cLib = $categoriesOpt[(string)$m['categorieRef']] ?? 'غير معروف';
            $xqResult .= "<li><b>" . $m->prenom . " " . $m->nom . "</b> ({$cLib}) - " . $m->email . "</li>";
        }
        $xqResult .= "</ul>";
    } elseif ($qNum == "2") {
        $xqResult .= "<h3>المسابقات المتاحة:</h3><ul>";
        foreach ($xml->concours->concours as $c) {
            $xqResult .= "<li>" . $c->titre . " (تاريخ: " . $c['date'] . ")</li>";
        }
        $xqResult .= "</ul>";
    } else {
        $xqResult = "<p>الرجاء اختيار استعلام صحيح لتنفيذه.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم نادِ Info_Tech</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>لوحة إدارة نظام وثائق XML - نادِ Info_Tech</h1>
        <p>جامعة سكيكدة - قسم الإعلام الآلي (L3 ISIL)</p>
    </header>

    <main class="container">
        
        <?php echo $msg; ?>
        
        <section class="card">
            <h2>🏆 الصفحة 1: قائمة المسابقات المنظمة</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>المسابقة</th>
                            <th>التاريخ</th>
                            <th>الفئة التكنولوجية</th>
                            <th>المعامل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($xml->concours->concours as $c): ?>
                            <?php $catLib = $categoriesOpt[(string)$c['categorieRef']] ?? 'عام'; ?>
                            <tr>
                                <td><strong><?php echo $c->titre; ?></strong></td>
                                <td><?php echo $c['date']; ?></td>
                                <td><span class="badge"><?php echo $catLib; ?></span></td>
                                <td><?php echo $c['coefficient']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid-2">
            <section class="card">
                <h2>📝 الصفحة 2: تسجيل عضو في مسابقة</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>اختر المسابقة:</label>
                        <select name="concours_id" required>
                            <?php foreach ($xml->concours->concours as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $c->titre; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>اختر العضو المشارك:</label>
                        <select name="membre_id" required>
                            <?php foreach ($xml->membres->membre as $m): ?>
                                <option value="<?php echo $m['id']; ?>"><?php echo $m->prenom . " " . $m->nom; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>درجة تعقيد الخوارزمية (0 - 100):</label>
                        <input type="number" name="complexite" min="0" max="100" required value="80">
                    </div>
                    <div class="form-group">
                        <label>زمن التنفيذ (بالملي ثانية):</label>
                        <input type="number" name="temps" min="1" required value="120">
                    </div>
                    <button type="submit" name="inscrire" class="btn">حفظ التسجيل في XML</button>
                </form>
            </section>

            <section class="card">
                <h2>📊 الصفحة 3: نتائج وحساب مجموع النقاط</h2>
                <form method="GET" action="">
                    <div class="form-group inline-form">
                        <label>اختر مسابقة لعرض نتائجها:</label>
                        <select name="view_concours">
                            <?php foreach ($xml->concours->concours as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php if(isset($_GET['view_concours']) && $_GET['view_concours'] == $c['id']) echo 'selected'; ?>><?php echo $c->titre; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-sm">عرض</button>
                    </div>
                </form>

                <?php
                $selectedConcoursId = $_GET['view_concours'] ?? (string)$xml->concours->concours[0]['id'];
                $selectedConcours = null;
                foreach ($xml->concours->concours as $c) {
                    if ((string)$c['id'] == $selectedConcoursId) {
                        $selectedConcours = $c;
                        break;
                    }
                }
                
                if ($selectedConcours):
                    $coef = floatval($selectedConcours['coefficient']);
                    $participantsData = [];
                    $maxScore = -1;
                    
                    // حساب النقاط وتحديد الفائز
                    foreach ($selectedConcours->participants->participant as $p) {
                        $mId = (string)$p['membreRef'];
                        $comp = intval($p->complexite);
                        $tExec = intval($p->tempsExecution);
                        $score = ($comp + $tExec) * $coef;
                        
                        if ($score > $maxScore) {
                            $maxScore = $score;
                        }

                        $participantsData[] = [
                            'name' => $membresOpt[$mId] ?? 'عضو مجهول',
                            'score' => round($score, 2)
                        ];
                    }
                ?>
                    <ul class="results-list">
                        <?php foreach ($participantsData as $pData): ?>
                            <?php $isWinner = ($pData['score'] == $maxScore && $maxScore > 0); ?>
                            <li class="<?php echo $isWinner ? 'winner' : ''; ?>">
                                <span><?php echo $pData['name']; ?></span>
                                <strong><?php echo $pData['score']; ?> نقطة <?php echo $isWinner ? '👑 (الفائز!)' : ''; ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <section class="card">
            <h2>🔍 الصفحة 4: محاكاة تنفيذ استعلامات XQuery المباشرة</h2>
            <p class="subtitle">قم باختيار المعلومات المراد استخراجها  XML:</p>
            <form method="POST" action="">
                <div class="form-group">
                    <select name="query_num" class="select-full">
                        <option value="1">(: Q1 سماء المشاركين :)</option>
                        <option value="2">(: Q2 قائمة المسابقات حسب التاريخ :)</option>
                    </select>
                </div>
                <button type="submit" name="run_xquery" class="btn btn-secondary">تنفيذ الاستعلام عبر المحرك</button>
            </form>

            <?php if (!empty($xqResult)): ?>
                <div class="xquery-output">
                    <?php echo $xqResult; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>
   <footer>
        <p><b>F.A R.L.S</b> © 2026</p>
    </footer>
</body>
</html>