<?php
$xml_path = '../club.xml';
$message = "";
$message_type = "";

if (!file_exists($xml_path)) {
    die("خطأ: ملف club.xml غير موجود في المسار المحدد.");
}

// تحميل ملف XML
$xml = simplexml_load_file($xml_path);

// --- إدارة العمليات الشاملة (POST Actions) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // 1. إضافة عضو جديد
    if ($_POST['action'] === 'add_membre') {
        $next_num = count($xml->membres->membre) + 1;
        $id = "M" . str_pad($next_num, 3, "0", STR_PAD_LEFT); // M001, M002...
        
        $new_m = $xml->membres->addChild('membre');
        $new_m->addAttribute('id', $id);
        $new_m->addChild('nom', htmlspecialchars($_POST['nom']));
        $new_m->addChild('prenom', htmlspecialchars($_POST['prenom']));
        $new_m->addChild('email', htmlspecialchars($_POST['email']));
        
        $message = "تم إضافة العضو الجديد بنجاح بالمعرف ($id)!";
        $message_type = "success";
    }
    
    // 2. حذف عضو نهائياً
    if ($_POST['action'] === 'delete_membre') {
        $membre_id = $_POST['membre_id'];
        
        // حذف العضو من قائمة الأعضاء
        $dom = dom_import_simplexml($xml);
        $xpath = new DOMXPath($dom->ownerDocument);
        $membre_entries = $xpath->query("//membre[@id='$membre_id']");
        foreach ($membre_entries as $entry) {
            $entry->parentNode->removeChild($entry);
        }
        
        // تنظيف وحذف مشاركات هذا العضو من المسابقات لحماية سلامة الملف
        $participant_entries = $xpath->query("//participant[@membreRef='$membre_id']");
        foreach ($participant_entries as $entry) {
            $entry->parentNode->removeChild($entry);
        }
        
        $message = "تم حذف العضو وكافة مشاركاته بنجاح من لوحة التحكم!";
        $message_type = "danger";
    }
    
    // 3. إضافة مسابقة جديدة
    if ($_POST['action'] === 'add_concours') {
        $id = "CO" . (count($xml->concours->concours) + 1); // CO1, CO2...
        
        $new_c = $xml->concours->addChild('concours');
        $new_c->addAttribute('id', $id);
        $new_c->addChild('titre', htmlspecialchars($_POST['titre']));
        $new_c->addChild('date', $_POST['date']);
        $new_c->addChild('categorieRef', $_POST['categorie']);
        $new_c->addChild('coefficient', $_POST['coefficient']);
        $new_c->addChild('participants'); // عقدة فارغة للمشاركين الجدد
        
        $message = "تم إضافة المسابقة الجديدة بنجاح بالمعرف ($id)!";
        $message_type = "success";
    }

    // 4. تعديل تاريخ ووقت المسابقة
    if ($_POST['action'] === 'update_concours_date') {
        $concours_id = $_POST['concours_id'];
        $new_date = $_POST['new_date'];
        
        foreach ($xml->concours->concours as $c) {
            if ((string)$c['id'] === $concours_id) {
                $c->date = $new_date;
                break;
            }
        }
        $message = "تم تحديث تاريخ ووقت المسابقة بنجاح!";
        $message_type = "success";
    }

    // 5. حذف مسابقة نهائياً
    if ($_POST['action'] === 'delete_concours') {
        $concours_id = $_POST['concours_id'];
        
        $dom = dom_import_simplexml($xml);
        $xpath = new DOMXPath($dom->ownerDocument);
        $concours_entries = $xpath->query("//concours[@id='$concours_id']");
        foreach ($concours_entries as $entry) {
            $entry->parentNode->removeChild($entry);
        }
        
        $message = "تم حذف المسابقة بنجاح من النظام.";
        $message_type = "danger";
    }

    // --- حفظ التغييرات الفعلية في ملف XML في كل العمليات ---
    $dom_save = dom_import_simplexml($xml)->ownerDocument;
    $dom_save->formatOutput = true;
    $dom_save->save($xml_path);
    
    // إعادة قراءة الملف لرؤية التحديثات فوراً في الجداول
    $xml = simplexml_load_file($xml_path);
}

// حساب الإحصائيات الحالية للوحة التحكم
$total_membres = count($xml->membres->membre);
$total_concours = count($xml->concours->concours);
$total_categories = count($xml->categories->categorie);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة التحكم الشاملة - نادي Info_Tech</title>
    <link rel="stylesheet" href="admin_style.css">
    <style>
        /* كود تنسيق إضافي لضمان مرونة استمارة التعديل السريع والتنقل */
        .inline-edit-form { display: flex; gap: 8px; align-items: center; }
        .inline-edit-form input[type="date"] { padding: 6px; font-size: 0.9rem; width: auto; background-color: #1e1e2f; color: white; border: 1px solid #344675; border-radius: 6px; }
        html { scroll-behavior: smooth; }
    </style>
</head>
<body>

<div class="admin-container">
    <aside class="sidebar">
        <h2>لوحة التحكم الشاملة 🛠️</h2>
        <ul>
            <li><a href="#stats">📊 الإحصائيات العامة</a></li>
            <li><a href="#section-membres">👥 إدارة الأعضاء (إضافة/حذف)</a></li>
            <li><a href="#section-concours">🏆 إدارة المسابقات (إضافة/تعديل/حذف)</a></li>
            <li><a href="index.php" target="_blank">🌐 فتح الموقع العام</a></li>
        </ul>
    </aside>

    <main class="admin-main">
        <header class="main-header">
            <h1>النظام الشامل لإدارة بيانات النادي </h1>
        </header>

        <?php if($message): ?>
            <div class="alert alert-<?= $message_type ?>"><?= $message ?></div>
        <?php endif; ?>

        <section id="stats" class="stats-grid">
            <div class="stat-card blue">
                <h3>الأعضاء الحاليين</h3>
                <p class="number"><?= $total_membres ?></p>
            </div>
            <div class="stat-card purple">
                <h3>المسابقات النشطة</h3>
                <p class="number"><?= $total_concours ?></p>
            </div>
            <div class="stat-card green">
                <h3>تصنيفات الـ XML</h3>
                <p class="number"><?= $total_categories ?></p>
            </div>
        </section>

        <div id="section-membres" style="margin-top: 50px; border-top: 2px solid #344675; padding-top: 20px;">
            <h1 style="color: var(--accent-blue); font-weight: 400;">👥 إدارة شؤون الأعضاء</h1>
            
            <section class="card">
                <h2>➕ تسجيل عضو جديد في النادي</h2>
                <form method="POST" action="admin.php#section-membres">
                    <input type="hidden" name="action" value="add_membre">
                    <div class="form-row">
                        <div class="form-group">
                            <label>اللقب (Nom):</label>
                            <input type="text" name="nom" required placeholder="مثال: Benali">
                        </div>
                        <div class="form-group">
                            <label>الاسم (Prénom):</label>
                            <input type="text" name="prenom" required placeholder="مثال: Karim">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>البريد الإلكتروني:</label>
                        <input type="email" name="email" required placeholder="karim@example.com">
                    </div>
                    <button type="submit" class="btn btn-success">إضافة وحفظ العضو الجديد</button>
                </form>
            </section>

            <section class="card">
                <h2>🏅 قائمة الأعضاء المسجلين حالياً والتحكم بها</h2>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>المعرف (ID)</th>
                            <th>الاسم واللقب</th>
                            <th>البريد الإلكتروني</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($total_membres > 0): ?>
                            <?php foreach($xml->membres->membre as $m): ?>
                            <tr>
                                <td><code><?= $m['id'] ?></code></td>
                                <td><?= $m->nom ?> <?= $m->prenom ?></td>
                                <td><?= $m->email ?></td>
                                <td>
                                    <form method="POST" action="admin.php#section-membres" onsubmit="return confirm('هل أنت متأكد من حذف هذا العضو نهائياً؟ سيتم حذفه من المسابقات المشترك بها أيضاً.');">
                                        <input type="hidden" name="action" value="delete_membre">
                                        <input type="hidden" name="membre_id" value="<?= $m['id'] ?>">
                                        <button type="submit" class="btn btn-danger">حذف العضو 🗑️</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">لا يوجد أعضاء مسجلين حالياً.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </div>


        <div id="section-concours" style="margin-top: 50px; border-top: 2px solid #344675; padding-top: 20px;">
            <h1 style="color: var(--accent-purple); font-weight: 400;">🏆 إدارة وتنظيم المسابقات</h1>

            <section class="card">
                <h2>➕ إنشاء مسابقة جديدة في الملف</h2>
                <form method="POST" action="admin.php#section-concours">
                    <input type="hidden" name="action" value="add_concours">
                    <div class="form-group">
                        <label>عنوان المسابقة أو التحدي:</label>
                        <input type="text" name="titre" required placeholder="مثال: مسابقة البرمجة والذكاء الاصطناعي">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>التاريخ والوقت:</label>
                            <input type="date" name="date" required>
                        </div>
                        <div class="form-group">
                            <label>معامل الصعوبة (Coefficient):</label>
                            <input type="number" name="coefficient" step="0.1" min="1" max="3" required placeholder="1.5">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>التصنيف المتاح:</label>
                        <select name="categorie" required>
                            <?php foreach($xml->categories->categorie as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= $cat['libelle'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success">إنشاء وحفظ المسابقة</button>
                </form>
            </section>

            <section class="card">
                <h2>🏅 لوحة تعديل وحذف المسابقات الحالية</h2>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>المعرف (ID)</th>
                            <th>عنوان المسابقة</th>
                            <th>تعديل وقت وتاريخ المسابقة</th>
                            <th>إجراءات الحذف النهائي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($total_concours > 0): ?>
                            <?php foreach($xml->concours->concours as $c): ?>
                            <tr>
                                <td><code><?= $c['id'] ?></code></td>
                                <td><strong><?= $c->titre ?></strong></td>
                                <td>
                                    <form method="POST" action="admin.php#section-concours" class="inline-edit-form">
                                        <input type="hidden" name="action" value="update_concours_date">
                                        <input type="hidden" name="concours_id" value="<?= $c['id'] ?>">
                                        <input type="date" name="new_date" value="<?= $c->date ?>" required>
                                        <button type="submit" class="btn btn-warning">تحديث الوقت 🔄</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="admin.php#section-concours" onsubmit="return confirm('هل أنت متأكد من حذف هذه المسابقة نهائياً؟');">
                                        <input type="hidden" name="action" value="delete_concours">
                                        <input type="hidden" name="concours_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-danger">حذف المسابقة 🗑️</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">لا توجد مسابقات حالياً في ملف XML.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </div>

    </main>
</div>

</body>
</html>