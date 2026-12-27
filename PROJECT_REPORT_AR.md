# تقرير مشروع اختبار البرمجيات — نظام تتبع المصروفات (Expense Tracker / Spendly)

## 1. معلومات المشروع الأساسية

| البند | التفاصيل |
| :--- | :--- |
| **اسم المشروع** | نظام تتبع المصروفات الشخصية (Expense Tracker — Spendly) |
| **لغة البرمجة** | PHP 8.5.12 |
| **إطار العمل (Framework)** | Laravel 11 (`laravel/framework` v11.57.2) |
| **مكتبات الاختبار (Testing Stack)** | Pest PHP (`pestphp/pest` v3.8.7)، `pestphp/pest-plugin-laravel` v3.2.0، PHPUnit 11.5.56 |
| **قاعدة بيانات التطوير** | SQLite (`database/database.sqlite`) مع بيانات تجريبية عبر `DemoSeeder` |
| **قاعدة بيانات الاختبارات** | SQLite في الذاكرة (`:memory:`) معزولة عبر `phpunit.xml` و `RefreshDatabase` |
| **الواجهة الأمامية (Frontend)** | Blade Templates + Tailwind CSS + Vite 5 + CanvasJS |

---

## 2. نظرة عامة على معمارية المشروع والاختبارات (Architecture Overview)

تم تنظيم الكود والاختبارات بأسلوب **واضح ومتسلسل خطوة بخطوة (Traditional Step-by-Step Style)** مع فصل تام للمسؤوليات:

1. **طبقة منطق الأعمال النقي (Unit Layer — `app/Services/ExpenseCalculatorService.php`):**
   - تحتوي على 5 دوال حسابية نقية (Pure PHP) بدون أي اتصال بقاعدة البيانات أو طلبات HTTP:
     - `calculateTotal(array $amounts): float`
     - `calculateRemainingBudget(float $budget, float $totalSpent): float`
     - `calculateBudgetUsagePercentage(float $budget, float $totalSpent): float`
     - `applyDiscount(float $amount, float $percent): float`
     - `calculateAverageExpense(array $amounts): float`
   - يتم اختبارها في `tests/Unit/ExpenseCalculatorServiceTest.php` (`--group=unit`) عبر **13 اختباراً مستقلاً** بنمط Arrange → Act → Assert.

2. **طبقة المسارات والمتحكمات والميزات (Feature Layer — `routes/web.php` و `app/Http/Controllers/`):**
   - جميع المسارات في `routes/web.php` موجّهة إلى دوال واضحة داخل المتحكمات:
     - `DashboardController` (`index`, `analytics`, `reports`) — يربط `ExpenseCalculatorService` بلوحة التحكم.
     - `loginController` (`showLoginForm`, `login`, `logout`) و `addUserController` (`showRegisterForm`, `register`).
     - `addExpenseController` (`create`, `store`) و `editExpenseController` (`edit`, `editExpense`, `destroy`).
     - `PostController` (`search`) و `PDFController` (`generatePDF`) و `settingsController` (`index`, `update`).
   - تعتمد اختبارات الميزات على قاعدة بيانات SQLite في الذاكرة (`:memory:`) وتفعيل `RefreshDatabase` في `tests/Pest.php`، مع `UserFactory` و `TransactionFactory`.

---

## 3. جدول تفصيلي لجميع الاختبارات المنفّذة

### أ. اختبارات الوحدة (Unit Tests — `tests/Unit/ExpenseCalculatorServiceTest.php` — 13 اختباراً)

| التصنيف / الاختبار | الدالة المختبرة | المدخلات (Inputs) | المخرج المتوقع (Expected Output) | الحالة |
| :--- | :--- | :--- | :--- | :---: |
| **Unit Test 1 (Rounding)** | `calculateTotal()` | `[10.115, 20.224, 5.10]` | `35.44` | **PASS** |
| **Unit Test 1 (Edge Case)** | `calculateTotal()` | `[]` | `0.0` | **PASS** |
| **Unit Test 1 (Validation)** | `calculateTotal()` | `[50, -10]` | رمي `InvalidArgumentException` | **PASS** |
| **Unit Test 2 (Under Budget)** | `calculateRemainingBudget()` | `(1000.0, 349.55)` | `650.45` | **PASS** |
| **Unit Test 2 (Over Budget)** | `calculateRemainingBudget()` | `(500.0, 625.75)` | `-125.75` | **PASS** |
| **Unit Test 2 (Validation)** | `calculateRemainingBudget()` | `(-100.0, 50.0)` | رمي `InvalidArgumentException` | **PASS** |
| **Unit Test 3 (Percentage)** | `calculateBudgetUsagePercentage()` | `(1000.0, 333.33)` | `33.33` | **PASS** |
| **Unit Test 3 (Validation)** | `calculateBudgetUsagePercentage()` | `(0.0, 100.0)` | رمي `InvalidArgumentException` | **PASS** |
| **Unit Test 4 (Discount)** | `applyDiscount()` | `(199.99, 15.0)` | `169.99` | **PASS** |
| **Unit Test 4 (Boundaries)** | `applyDiscount()` | `(100.0, 0.0)` و `(100.0, 100.0)` | `100.0` و `0.0` | **PASS** |
| **Unit Test 4 (Validation)** | `applyDiscount()` | `(100.0, 105.0)` | رمي `InvalidArgumentException` | **PASS** |
| **Unit Test 5 (Average)** | `calculateAverageExpense()` | `[100, 200, 350]` | `216.67` | **PASS** |
| **Unit Test 5 (Edge Case)** | `calculateAverageExpense()` | `[]` | `0.0` | **PASS** |

---

### ب. اختبارات الميزات (Feature Tests — `tests/Feature/` — 16 اختباراً أساسياً)

| رقم / ملف الاختبار | الاختبار المستقل | الإجراء / المدخلات | التحققات (Assertions) | الحالة |
| :--- | :--- | :--- | :--- | :---: |
| **Feature Test 1** (`AuthAndDashboardTest.php`) | منع الزائر من دخول لوحة التحكم | `GET /` بدون جلسة | `$response->assertRedirect('/login')` | **PASS** |
| **Feature Test 1** (`AuthAndDashboardTest.php`) | منع الزائر من دخول الصفحات المحمية | `GET` إلى `/add-expense`, `/analytics`, `/reports`, `/settings` | `assertRedirect('/login')` لكل مسار | **PASS** |
| **Feature Test 1** (`AuthAndDashboardTest.php`) | عرض صفحة تسجيل الدخول | `GET /login` | `assertOk()`, `assertSee('Log In')` | **PASS** |
| **Feature Test 1** (`AuthAndDashboardTest.php`) | تسجيل دخول صحيح وعرض لوحة التحكم | `POST /login` ثم `GET /` | `assertSessionHas('username')`, `assertOk()`, `assertSee('Campus Coffee')` | **PASS** |
| **Feature Test 1** (`AuthAndDashboardTest.php`) | فشل الدخول بكلمة مرور خاطئة | `POST /login` بكلمة مرور خطأ | `assertSessionHas('error')`, `assertSessionMissing('username')`, بقاء `/` محمياً | **PASS** |
| **Feature Test 2** (`ExpenseCrudTest.php`) | إنشاء مصروف جديد (Create) | `POST /transactions` ببيانات صالحة | `assertRedirect('/')`, `assertDatabaseHas('transactions', ...)` | **PASS** |
| **Feature Test 2** (`ExpenseCrudTest.php`) | تعديل مصروف حالي (Update) | `POST /edit-expense/{id}` بقيم محدثة | `assertRedirect('/')`, `assertDatabaseHas('transactions', ...)` | **PASS** |
| **Feature Test 2** (`ExpenseCrudTest.php`) | حذف مصروف (Delete) | `GET /delete-expense/{id}` | `assertRedirect('/')`, `assertDatabaseMissing('transactions', ...)` | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | رفض الحقول المطلوبة الفارغة | `POST /transactions` بمصفوفة فارغة | `assertSessionHasErrors(['expense', 'total', 'date'])` | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | رفض المبلغ السالب | `POST /transactions` بمبلغ `-50` | `assertSessionHasErrors(['total'])`, `assertDatabaseCount('transactions', 0)` | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | رفض المبلغ الصفري | `POST /transactions` بمبلغ `0` | `assertSessionHasErrors(['total'])`, `assertDatabaseCount('transactions', 0)` | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | رفض المبلغ غير الرقمي | `POST /transactions` بمبلغ `'not-a-number'` | `assertSessionHasErrors(['total'])`, `assertDatabaseCount('transactions', 0)` | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | منع عرض مصروف مستخدم آخر | `GET /expense/{id}` من `intruder_user` | `assertForbidden()` (`403`) | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | منع تعديل مصروف مستخدم آخر | `POST /edit-expense/{id}` من `intruder_user` | `assertForbidden()` وبقاء البيانات سليمة | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | منع حذف مصروف مستخدم آخر | `GET /delete-expense/{id}` من `intruder_user` | `assertForbidden()` وبقاء البيانات سليمة | **PASS** |
| **Feature Test 3** (`ExpenseSecurityAndValidationTest.php`) | التعامل مع السجلات غير الموجودة | `GET /expense/99999` و `GET /delete-expense/99999` | `assertNotFound()` (`404`) | **PASS** |

---

### ج. الاختبارات الإضافية والمتقدمة (`tests/Feature/AdvancedExpenseTests.php` — 16 اختباراً، بند 12)

| الميزة المتقدمة (Pest) | وصف الاختبار | التفاصيل والنتيجة | الحالة |
| :--- | :--- | :--- | :---: |
| **`beforeEach()` + Service Integration** | التحقق من عرض حسابات الخدمة على لوحة التحكم | عرض `Avg: 150.00`, `Remaining: 1,700.00`, `Budget Used: 15.00%` بـ `200 OK` | **PASS** |
| **Datasets (Invalid Payloads — 5 حالات)** | رفض 5 حمولات إدخال خاطئة تلقائياً | اسم فارغ، سالب، صفر، نص، تاريخ غير صالح — مرفوضة بـ `assertSessionHasErrors` | **PASS** |
| **Datasets (Valid Payloads — 3 حالات)** | إنشاء 3 مصروفات صالحة تلقائياً | `Campus Lunch`, `Lab Printing`, `Cloud Server` — محفوظة في القاعدة | **PASS** |
| **AJAX Search Scoping (`beforeEach`)** | عزل نتائج البحث للمستخدم الحالي | إرجاع `Groceries` فقط وعدم إرجاع `Groceries Secret` لمستخدم آخر | **PASS** |
| **Datasets (Remaining Budget — 3 حالات)** | حساب المتبقي من الميزانية عبر `->with([...])` | `under budget` (`1327.0`), `exact budget` (`0.0`), `over budget` (`-150.25`) | **PASS** |
| **Datasets (Discounts — 3 حالات)** | حساب الخصومات عبر `->with([...])` | `10% off 250` (`225.0`), `25% off 80` (`60.0`), `33.33% off 100` (`66.67`) | **PASS** |

---

## 4. ملخص تنفيذ الاختبارات الفعلي (Test Execution Summary)

تم تنفيذ كامل مجموعة الاختبارات بعد آخر تعديل عبر `php artisan test`:

```text
   PASS  Tests\Unit\ExpenseCalculatorServiceTest
  ✓ Unit Test 1: calculateTotal sums decimal expense amounts with 2-decimal rounding
  ✓ Unit Test 1 (edge case): calculateTotal returns zero for an empty array
  ✓ Unit Test 1 (validation): calculateTotal throws InvalidArgumentException for negative amount
  ✓ Unit Test 2: calculateRemainingBudget returns positive remaining budget when under budget
  ✓ Unit Test 2 (over budget): calculateRemainingBudget returns negative value when over budget
  ✓ Unit Test 2 (validation): calculateRemainingBudget throws InvalidArgumentException for negative budget
  ✓ Unit Test 3: calculateBudgetUsagePercentage calculates rounded usage percentage
  ✓ Unit Test 3 (validation): calculateBudgetUsagePercentage throws InvalidArgumentException when budget is zero
  ✓ Unit Test 4: applyDiscount applies percentage discount accurately with 2-decimal rounding
  ✓ Unit Test 4 (boundaries): applyDiscount handles zero and full 100 percent discounts
  ✓ Unit Test 4 (validation): applyDiscount throws InvalidArgumentException when percentage is out of range
  ✓ Unit Test 5: calculateAverageExpense returns average expense rounded to 2 decimals
  ✓ Unit Test 5 (edge case): calculateAverageExpense returns zero for an empty array

   PASS  Tests\Feature\AdvancedExpenseTests
  ✓ Advanced Test (Hook): dashboard displays integrated ExpenseCalculatorService metrics
  ✓ Advanced Test (Dataset): validation rejects multiple invalid expense payloads (5 datasets)
  ✓ Advanced Test (Dataset): authenticated user creates multiple valid expenses (3 datasets)
  ✓ Advanced Test (Hook): AJAX search results are scoped only to the authenticated user
  ✓ Advanced Test (Dataset): calculator computes remaining budget across multiple cases (3 datasets)
  ✓ Advanced Test (Dataset): calculator applies discounts accurately across multiple cases (3 datasets)

   PASS  Tests\Feature\AuthAndDashboardTest
  ✓ Feature Test 1: guest is redirected to login when accessing dashboard
  ✓ Feature Test 1: guest is redirected to login when accessing protected pages
  ✓ Feature Test 1: user can view the login page
  ✓ Feature Test 1: authenticated user can log in and access the dashboard
  ✓ Feature Test 1: login fails with invalid credentials and blocks dashboard access

   PASS  Tests\Feature\ExpenseCrudTest
  ✓ Feature Test 2: authenticated user can create an expense and store it in the database
  ✓ Feature Test 2: authenticated user can update an existing expense
  ✓ Feature Test 2: authenticated user can delete an expense

   PASS  Tests\Feature\ExpenseSecurityAndValidationTest
  ✓ Feature Test 3: validation rejects missing required fields when creating an expense
  ✓ Feature Test 3: validation rejects negative expense amount
  ✓ Feature Test 3: validation rejects zero expense amount
  ✓ Feature Test 3: validation rejects non-numeric expense amount
  ✓ Feature Test 3: user cannot view another user expense
  ✓ Feature Test 3: user cannot update another user expense
  ✓ Feature Test 3: user cannot delete another user expense
  ✓ Feature Test 3: accessing or deleting a non-existent expense returns 404

  Tests:    45 passed (127 assertions)
  Duration: 1.20s
```

### التحقق من التصفية والمجموعات (Groups & Filters):
- `php artisan test --group=unit` → **13 passed (14 assertions)**
- `php artisan test --group=feature` → **32 passed (113 assertions)**
- `php artisan test --group=advanced` → **16 passed (48 assertions)**
- `php artisan test --filter="Unit Test 1"` → **3 passed (3 assertions)**
