# دليل المناقشة العملية للمشروع (Discussion Guide) — مشروع Expense Tracker (Spendly)

هذا الدليل محدّث بالكامل ليعكس **الكود الواضح خطوة بخطوة (Traditional Step-by-Step PHP Style)** والمعدّ خصيصاً للمناقشة الفردية في مقرر هندسة البرمجيات.

---

## 1. أوامر تشغيل التطبيق والاختبارات وبيانات الدخول التجريبية

افتح الطرفية (PowerShell) داخل مجلد المشروع ثم نفّذ:

```powershell
# تشغيل السيرفر المحلي للتطبيق
php artisan serve
```

بعد ذلك افتح المتصفح على الرابط:
- `http://127.0.0.1:8000` (سيحوّلك تلقائياً إلى `/login`)

**بيانات حساب العرض التجريبي (Demo Account):**
- **اسم المستخدم (Username):** `demo@example.com`
- **كلمة المرور (Password):** `password123`

**أوامر تشغيل الاختبارات أمام المقيّم:**
```powershell
# تشغيل جميع الاختبارات (45 اختباراً / 127 Assertion)
php artisan test

# تشغيل اختبارات الوحدة فقط (13 اختباراً)
php artisan test --group=unit

# تشغيل اختبارات الميزات فقط (32 اختباراً)
php artisan test --group=feature

# تشغيل الاختبارات المتقدمة (16 اختباراً: Hooks & Datasets)
php artisan test --group=advanced

# تشغيل اختبارات دالة محددة بالاسم (3 اختبارات)
php artisan test --filter="Unit Test 1"
```

---

## 2. سيناريو العرض الحي خلال دقيقتين (2-Minute Live Demo)

1. **صفحة تسجيل الدخول (`/login`) — 20 ثانية:**
   - افتح `http://127.0.0.1:8000` — يظهر تحويل تلقائي إلى `/login`.
   - أدخل `demo@example.com` في **Username** و `password123` في **Password** واضغط **Log In**.
2. **لوحة التحكم (`/`) — 35 ثانية:**
   - استعرض بطاقة مصروفات الشهر، قائمة العمليات الـ 7 الجاهزة من `DemoSeeder`، والرسم البياني.
   - أشر إلى الشريط الإحصائي: **Avg** (متوسط المصروف)، **Remaining** (المتبقي من الميزانية)، و **Budget Used** (نسبة الاستهلاك) المحسوبة في `DashboardController::index` عبر `ExpenseCalculatorService`.
3. **إضافة وتعديل وحذف مصروف (`/add-expense` و `/expense/{id}`) — 40 ثانية:**
   - افتح **Add Expense** وأضف مصروفاً (مثل `Lab Supplies` بمبلغ `75`).
   - اضغط على المصروف من القائمة لفتح التعديل، غيّر المبلغ إلى `90` واضغط **Edit Expense**، ثم ادخل عليه مرة أخرى واضغط **Delete**.
4. **صفحة التحليلات والبحث (`/analytics`) — 25 ثانية:**
   - افتح **Analytics** وجرّب البحث بكلمة `Groceries` لتوضيح أن البحث يرجع معاملات المستخدم المسجل فقط.

---

## 3. ترتيب فتح الملفات أثناء المناقشة (File Walkthrough Order)

1. **طبقة منطق الأعمال النقي (Unit Code):**
   - `app/Services/ExpenseCalculatorService.php` (`calculateTotal`, `calculateRemainingBudget`, `calculateBudgetUsagePercentage`, `applyDiscount`, `calculateAverageExpense`)
2. **المسارات والمتحكمات (Routes & Feature Controllers):**
   - `routes/web.php` (كل مسار يوجّه مباشرة إلى دالة واضحة ومسمّاة بدون Closures طويلة)
   - `app/Http/Controllers/DashboardController.php` (`index`, `analytics`, `reports`)
   - `app/Http/Controllers/loginController.php` (`showLoginForm`, `login`, `logout`)
   - `app/Http/Controllers/addUserController.php` (`showRegisterForm`, `register`)
   - `app/Http/Controllers/addExpenseController.php` (`create`, `store`)
   - `app/Http/Controllers/editExpenseController.php` (`edit`, `editExpense`, `destroy`)
   - `app/Http/Controllers/PostController.php` (`search`)
   - `app/Http/Controllers/PDFController.php` (`generatePDF`)
   - `app/Http/Controllers/settingsController.php` (`index`, `update`)
3. **بيئة الاختبار والإعداد (Testing Setup):**
   - `composer.json` (`pestphp/pest` v3.8.7 و `pestphp/pest-plugin-laravel` v3.2.0)
   - `phpunit.xml` (`DB_CONNECTION=sqlite` و `DB_DATABASE=:memory:` و `suffix=".php"`)
   - `tests/Pest.php` (تفعيل `RefreshDatabase` تلقائياً لمجلد `Feature`)
   - `database/factories/UserFactory.php` و `database/factories/TransactionFactory.php` و `database/seeders/DemoSeeder.php`
4. **ملفات الاختبارات (Test Suites — مكتوبة بأسلوب Arrange → Act → Assert الصريح):**
   - `tests/Unit/ExpenseCalculatorServiceTest.php` (**13 اختباراً مستقلاً** تغطي Unit Test 1–5)
   - `tests/Feature/AuthAndDashboardTest.php` (**5 اختبارات مستقلة** لـ Feature Test 1)
   - `tests/Feature/ExpenseCrudTest.php` (**3 اختبارات مستقلة** لـ Feature Test 2)
   - `tests/Feature/ExpenseSecurityAndValidationTest.php` (**8 اختبارات مستقلة** لـ Feature Test 3)
   - `tests/Feature/AdvancedExpenseTests.php` (**16 اختباراً** لبند 12 باستخدام `beforeEach` و `Datasets` و `Groups`)

---

## 4. شرح مبسط لكل اختبار في المشروع

جميع الاختبارات مكتوبة بصيغة `test('...', function () { ... })` وبثلاث خطوات واضحة: `// 1. التجهيز` ثم `// 2. التنفيذ` ثم `// 3. التحقق`.

### أ. اختبارات الوحدة (`tests/Unit/ExpenseCalculatorServiceTest.php` — 13 اختباراً)
كل اختبار هنا مستقل تماماً (بدون `describe` وبدون `beforeEach`) ويختبر سيناريو واحداً محدداً:

- **Unit Test 1 (`calculateTotal`) — 3 اختبارات:**
  1. جمع مبالغ عشرية مع التقريب لمنزلتين (`[10.115, 20.224, 5.10]` -> `35.44`).
  2. الحالة الحدية للمصفوفة الفارغة (`[]` -> `0.0`).
  3. حالة الخطأ برمي `InvalidArgumentException` عند وجود مبلغ سالب (`[50, -10]`).
- **Unit Test 2 (`calculateRemainingBudget`) — 3 اختبارات:**
  1. حساب الفائض الموجب عند عدم تجاوز الميزانية (`1000.0 - 349.55 = 650.45`).
  2. حساب العجز السالب عند تجاوز الميزانية (`500.0 - 625.75 = -125.75`).
  3. رفض الميزانية السالبة (`-100.0`) برمي `InvalidArgumentException`.
- **Unit Test 3 (`calculateBudgetUsagePercentage`) — اختباران:**
  1. حساب النسبة المئوية لاستهلاك الميزانية بدقة منزلتين (`333.33 / 1000.0 * 100 = 33.33`).
  2. منع القسمة على صفر برمي `InvalidArgumentException` عندما تكون الميزانية `0.0`.
- **Unit Test 4 (`applyDiscount`) — 3 اختبارات:**
  1. تطبيق خصم `15%` على `199.99` -> `169.99`.
  2. الحدود `0%` (`100.0`) و `100%` (`0.0`).
  3. رفض نسبة خصم خارج النطاق (`105.0`) برمي `InvalidArgumentException`.
- **Unit Test 5 (`calculateAverageExpense`) — اختباران:**
  1. حساب متوسط `[100, 200, 350]` مع التقريب -> `216.67`.
  2. الحالة الحدية للمصفوفة الفارغة `[]` -> `0.0` بدون قسمة على صفر.

---

### ب. اختبارات الميزات (`tests/Feature/`)

- **Feature Test 1 (`tests/Feature/AuthAndDashboardTest.php` — 5 اختبارات مستقلة):**
  1. تحويل الزائر إلى `/login` عند طلب `/`.
  2. تحويل الزائر إلى `/login` عند طلب المسارات المحمية (`/add-expense`, `/analytics`, `/reports`, `/settings`).
  3. فتح صفحة `/login` بنجاح (`200 OK` وظهور `Log In`).
  4. تسجيل دخول مستخدم صحيح وتخزين `username` في الجلسة وعرض لوحة التحكم ومصروفه.
  5. فشل الدخول بكلمة مرور خاطئة مع رسالة خطأ وبقاء `/` محمياً.

- **Feature Test 2 (`tests/Feature/ExpenseCrudTest.php` — 3 اختبارات مستقلة):**
  1. إنشاء مصروف عبر `POST /transactions` والتحقق عبر `assertDatabaseHas`.
  2. تعديل مصروف عبر `POST /edit-expense/{id}` والتحقق من تحديث القيم في القاعدة.
  3. حذف مصروف عبر `GET /delete-expense/{id}` والتحقق عبر `assertDatabaseMissing`.

- **Feature Test 3 (`tests/Feature/ExpenseSecurityAndValidationTest.php` — 8 اختبارات مستقلة):**
  1. رفض الحقول المطلوبة الفارغة (`expense`, `total`, `date`) عبر `assertSessionHasErrors`.
  2. رفض المبلغ السالب (`-50`).
  3. رفض المبلغ الصفري (`0`).
  4. رفض المبلغ غير الرقمي (`not-a-number`).
  5. منع المستخدم من عرض صفحة تعديل مصروف مستخدم آخر (`403 Forbidden`).
  6. منع المستخدم من تعديل مصروف مستخدم آخر (`403 Forbidden`) وبقاء السجل سليماً.
  7. منع المستخدم من حذف مصروف مستخدم آخر (`403 Forbidden`) وبقاء السجل سليماً.
  8. إرجاع `404 Not Found` عند طلب أو حذف مصروف غير موجود (`99999`).

---

### ج. الاختبارات الإضافية والمتقدمة (`tests/Feature/AdvancedExpenseTests.php` — 16 اختباراً، بند 12)
يحتوي هذا الملف وحده على ميزات Pest المتقدمة:
- **`beforeEach()` Hook:** تجهيز المستخدم المسجل ومصروفين (`200` و `100`) تلقائياً قبل كل اختبار.
- **تكامل الخدمة مع لوحة التحكم:** التحقق من ظهور `Avg: 150.00`, `Remaining: 1,700.00`, `Budget Used: 15.00%`.
- **Datasets للمدخلات الخاطئة (5 حالات):** اختبار رفض 5 حمولات غير صالحة تلقائياً.
- **Datasets للمدخلات الصالحة (3 حالات):** إنشاء 3 مصروفات مختلفة والتحقق من حفظها.
- **عزل البحث AJAX (`/search`):** إرجاع معاملات المستخدم الحالي فقط.
- **Datasets لحسابات الخدمة (6 حالات):** 3 حالات للميزانية و 3 حالات للخصم عبر `->with([...])`.

---

## 5. خدعة إثبات أن الاختبارات تكتشف الأخطاء الحقيقية

1. افتح `app/Services/ExpenseCalculatorService.php` في دالة `calculateRemainingBudget`.
2. غيّر مؤقتاً:
   ```php
   $remainingBudget = $budget - $totalSpent;
   ```
   إلى:
   ```php
   $remainingBudget = $budget + $totalSpent;
   ```
3. شغّل `php artisan test --filter="Unit Test 2"` — سيفشل الاختبار فوراً (`FAIL`).
4. أرجع الإشارة إلى `-` وأعد تشغيل `php artisan test` ليعود **45 passed**.

---

## 6. أهم 10 أسئلة متوقعة من المقيّم وإجاباتها

1. **ما الفرق بين Unit Test و Feature Test في مشروعك؟**
   - *الإجابة:* Unit Test يختبر منطق PHP نقي في `ExpenseCalculatorService` بدون قاعدة بيانات أو HTTP، بينما Feature Test يختبر دورة الطلب كاملة من Route إلى Controller إلى Database ثم Response.
2. **لماذا عزلتم قاعدة البيانات في `phpunit.xml` إلى `:memory:` SQLite؟**
   - *الإجابة:* حتى لا تتأثر بيانات التطوير الحقيقية في `database/database.sqlite`، ولأن قاعدة الذاكرة أسرع بكثير وتُحذف مع انتهاء التشغيل.
3. **ما فائدة `RefreshDatabase` في `tests/Pest.php`؟**
   - *الإجابة:* يعيد تهيئة الجداول قبل كل Feature Test فيبدأ كل اختبار بقاعدة نظيفة مستقلة تماماً.
4. **لماذا فصلنا الكود إلى `DashboardController` و `ExpenseCalculatorService`؟**
   - *الإجابة:* لتجنب كتابة منطق معقد داخل `routes/web.php` ولتطبيق فصل المسؤوليات بحيث يكون الكود منظماً وسهل القراءة والاختبار.
5. **لماذا لم نضع `beforeEach` و `describe` في ملفات الاختبارات الأساسية؟**
   - *الإجابة:* ليكون كل اختبار مستقلاً تماماً وواضحاً من أول سطر إلى آخر سطر وفق خطوات Arrange → Act → Assert، بينما جمعنا `beforeEach` و `Datasets` في ملف `AdvancedExpenseTests.php` الخاص بالبند 12.
6. **ما الثغرات التي تم إصلاحها في المستودع الأصلي؟**
   - *الإجابة:* أضفنا Validation على إضافة وتعديل المصروفات، وأضفنا Authorization (`403`) لمنع تعديل أو حذف مصروفات الآخرين، وأصلحنا استعلام البحث في `PostController` وحصرناه بالمستخدم الحالي، وأصلحنا `UserFactory`.
7. **كيف تختبر الاستثناءات (Exceptions) في Pest بدون Arrow Functions؟**
   - *الإجابة:* نضع الاستدعاء داخل Closure صريح (`$action = function () use (...) { ... };`) ثم نتحقق بـ `expect($action)->toThrow(InvalidArgumentException::class);`.
8. **كيف تشغّل اختبارات الوحدات أو الميزات أو المتقدمة منفردة؟**
   - *الإجابة:* عبر المجموعات: `--group=unit` و `--group=feature` و `--group=advanced`، أو بالاسم عبر `--filter=...`.
9. **لماذا استخدمنا Model Factories في الاختبارات؟**
   - *الإجابة:* لتوليد مستخدمين ومصروفات اختبارية بسرعة عبر `User::factory()->create()` و `Transaction::factory()->create()` داخل بيئة `:memory:`.
10. **هل كل اختبار مستقل عن ترتيب التشغيل؟**
    - *الإجابة:* نعم 100%، لأن كل اختبار في الملفات الأساسية يجهّز بياناته بنفسه ويجري داخل قاعدة `:memory:` مع `RefreshDatabase`.
