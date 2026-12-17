<?php

const TEST_DB = 'book_market_test';
const PORT = 8765;
putenv('BM_DB_NAME=' . TEST_DB);

require __DIR__ . '/../src/bootstrap.php';

$PHP  = PHP_BINARY;
$ROOT = realpath(__DIR__ . '/..');
$results = [];

function fresh_db(): void
{
    static $admin = null;
    $c = Database::config();
    if ($admin === null) {
        $admin = new PDO("mysql:host={$c['db_host']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $admin->exec('DROP DATABASE IF EXISTS ' . TEST_DB);
        $admin->exec('CREATE DATABASE ' . TEST_DB . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $admin->exec('USE ' . TEST_DB);
    }
    $admin->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    $admin->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
}

function user(int $id): array
{
    return UserRepository::findById($id);
}

function book_status(int $id): string
{
    return BookRepository::find($id)['status'];
}

function req_status(int $id): string
{
    return RequestRepository::find($id)['status'];
}

function err(callable $fn): string
{
    try {
        $fn();
        return 'لا يوجد خطأ';
    } catch (AppException $e) {
        return $e->getMessage();
    }
}

function check(string $id, string $req, string $desc, string $input, string $expected, callable $fn): void
{
    global $results;
    $start = microtime(true);
    try {
        $actual = (string) $fn();
    } catch (Throwable $e) {
        $actual = 'EXCEPTION: ' . $e->getMessage();
    }
    $pass = $actual === $expected;
    $results[] = compact('id', 'req', 'desc', 'input', 'expected', 'actual', 'pass');
    printf("[%s] %-4s %-10s %s\n", $pass ? 'PASS' : 'FAIL', $id, $req, $desc);
    if (!$pass) {
        echo "       المتوقع: $expected\n       الفعلي : $actual\n";
    }
}

class Http
{
    private array $cookies = [];

    public function request(string $method, string $path, ?array $data = null): array
    {
        $headers = '';
        if ($this->cookies) {
            $pairs = [];
            foreach ($this->cookies as $k => $v) {
                $pairs[] = "$k=$v";
            }
            $headers .= 'Cookie: ' . implode('; ', $pairs) . "\r\n";
        }
        $opts = ['http' => ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'header' => $headers]];
        if ($data !== null) {
            $opts['http']['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
            $opts['http']['content'] = http_build_query($data);
        }
        $body = @file_get_contents('http://127.0.0.1:' . PORT . $path, false, stream_context_create($opts));
        $status = 0;
        $location = '';
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) {
                $status = (int) $m[1];
            } elseif (stripos($h, 'Set-Cookie:') === 0) {
                [$kv] = explode(';', trim(substr($h, 11)));
                [$k, $v] = explode('=', $kv, 2);
                $this->cookies[$k] = $v;
            } elseif (stripos($h, 'Location:') === 0) {
                $location = trim(substr($h, 9));
            }
        }
        return ['status' => $status, 'body' => (string) $body, 'location' => $location];
    }

    public function csrf(string $path): string
    {
        $r = $this->request('GET', $path);
        preg_match('/name="csrf" value="([^"]+)"/', $r['body'], $m);
        return $m[1] ?? '';
    }

    public function login(string $email, string $password): array
    {
        $token = $this->csrf('/login.php');
        return $this->request('POST', '/login.php', ['csrf' => $token, 'action' => 'login', 'email' => $email, 'password' => $password]);
    }
}

echo "=== اختبارات نظام سوق الكتب الجامعية ===\n";
echo 'قاعدة الاختبار: ' . TEST_DB . ' | PHP ' . PHP_VERSION . "\n\n";

fresh_db();
check('T01', 'FR-1', 'تسجيل طالب بإيميل جامعي صحيح', 'ali@st.aabu.edu.jo / pass123', 'Student/Active', function () {
    $id = AuthService::register('علي', 'ali@st.aabu.edu.jo', 'pass123');
    $u = user($id);
    return $u['role'] . '/' . $u['status'];
});
check('T02', 'FR-1', 'رفض التسجيل بإيميل غير جامعي', 'ali@gmail.com', AuthService::domainMessage(), fn() =>
    err(fn() => AuthService::register('علي', 'ali@gmail.com', 'pass123')));
check('T03', 'FR-1', 'رفض نطاق مشابه مزيف', 'x@fakest.aabu.edu.jo.com', AuthService::domainMessage(), fn() =>
    err(fn() => AuthService::register('علي', 'x@fakest.aabu.edu.jo.com', 'pass123')));
check('T04', 'FR-1', 'رفض إيميل مسجّل مسبقًا', 'ahmad@st.aabu.edu.jo', 'هذا البريد الإلكتروني مسجّل مسبقًا.', fn() =>
    err(fn() => AuthService::register('مكرر', 'ahmad@st.aabu.edu.jo', 'pass123')));
check('T05', 'FR-1', 'رفض كلمة مرور قصيرة', 'كلمة مرور 123', 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.', fn() =>
    err(fn() => AuthService::register('علي', 'new@st.aabu.edu.jo', '123')));
check('T06', 'FR-1', 'رفض اسم فارغ', 'name = ""', 'الاسم مطلوب (100 حرف كحد أقصى).', fn() =>
    err(fn() => AuthService::register('  ', 'new@st.aabu.edu.jo', 'pass123')));
check('T07', 'FR-1', 'دخول طالب ببيانات صحيحة', 'ahmad@st.aabu.edu.jo / Student@123', 'أحمد علي', fn() =>
    AuthService::login('ahmad@st.aabu.edu.jo', 'Student@123')['name']);
check('T08', 'FR-1', 'دخول المدير المجهّز مسبقًا', 'admin@st.aabu.edu.jo / Admin@123', 'Admin', fn() =>
    AuthService::login('admin@st.aabu.edu.jo', 'Admin@123')['role']);
check('T09', 'FR-1', 'رفض كلمة مرور خاطئة', 'ahmad / wrong', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.', fn() =>
    err(fn() => AuthService::login('ahmad@st.aabu.edu.jo', 'wrong')));
check('T10', 'FR-1', 'رفض إيميل غير موجود', 'nobody@st.aabu.edu.jo', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.', fn() =>
    err(fn() => AuthService::login('nobody@st.aabu.edu.jo', 'Student@123')));
check('T11', 'FR-1', 'رفض دخول حساب موقوف', 'blocked@st.aabu.edu.jo', 'هذا الحساب موقوف. تواصل مع إدارة النظام.', fn() =>
    err(fn() => AuthService::login('blocked@st.aabu.edu.jo', 'Student@123')));

check('T12', 'NFR-3', 'كلمة المرور مخزنة مجزأة (password_hash)', 'pass123', 'hashed+verified', function () {
    $id = AuthService::register('هاش', 'hash@st.aabu.edu.jo', 'pass123');
    $h = user($id)['password_hash'];
    return ($h !== 'pass123' && str_starts_with($h, '$2y$') && password_verify('pass123', $h)) ? 'hashed+verified' : 'plain';
});
check('T13', 'NFR-3', 'محاولة SQL Injection في الدخول', "' OR '1'='1", 'البريد الإلكتروني أو كلمة المرور غير صحيحة.', fn() =>
    err(fn() => AuthService::login("' OR '1'='1", "' OR '1'='1")));
check('T14', 'NFR-3', 'محاولة SQL Injection في البحث', "' OR 1=1 --", '0', fn() =>
    count(BookService::search("' OR 1=1 --", null)));

fresh_db();
$valid = ['title' => 'شبكات الحاسوب', 'price' => '10', 'book_condition' => 'Good', 'category_id' => '1'];
check('T15', 'FR-2', 'إضافة كتاب صحيح', 'شبكات الحاسوب، 10، Good، تصنيف 1', 'Available/seller=2', function () use ($valid) {
    $id = BookService::add(user(2), $valid);
    $b = BookRepository::find($id);
    return $b['status'] . '/seller=' . $b['seller_id'];
});
check('T16', 'FR-2', 'رفض سعر سالب', 'price = -5', 'السعر يجب أن يكون رقمًا بين 0 و 9999.99.', fn() =>
    err(fn() => BookService::add(user(2), ['price' => '-5'] + $valid)));
check('T17', 'FR-2', 'رفض سعر غير رقمي', 'price = abc', 'السعر يجب أن يكون رقمًا بين 0 و 9999.99.', fn() =>
    err(fn() => BookService::add(user(2), ['price' => 'abc'] + $valid)));
check('T18', 'FR-2', 'رفض عنوان فارغ', 'title = ""', 'عنوان الكتاب مطلوب (150 حرفًا كحد أقصى).', fn() =>
    err(fn() => BookService::add(user(2), ['title' => ''] + $valid)));
check('T19', 'FR-2', 'رفض حالة كتاب غير معروفة', 'book_condition = Broken', 'اختر حالة الكتاب.', fn() =>
    err(fn() => BookService::add(user(2), ['book_condition' => 'Broken'] + $valid)));
check('T20', 'FR-2', 'رفض تصنيف غير موجود', 'category_id = 999', 'اختر تصنيفًا صحيحًا.', fn() =>
    err(fn() => BookService::add(user(2), ['category_id' => '999'] + $valid)));
check('T21', 'FR-2', 'تعديل البائع لكتابه', 'أحمد يعدّل كتاب 2', 'قواعد البيانات - طبعة جديدة', function () use ($valid) {
    BookService::update(user(2), 2, ['title' => 'قواعد البيانات - طبعة جديدة'] + $valid);
    return BookRepository::find(2)['title'];
});
check('T22', 'FR-2', 'منع تعديل إعلان طالب آخر', 'سارة تعدّل كتاب أحمد 2', 'لا يمكنك تعديل أو حذف إعلان طالب آخر.', fn() =>
    err(fn() => BookService::update(user(3), 2, $valid)));
check('T23', 'FR-2', 'منع حذف إعلان طالب آخر', 'سارة تحذف كتاب أحمد 2', 'لا يمكنك تعديل أو حذف إعلان طالب آخر.', fn() =>
    err(fn() => BookService::remove(user(3), 2)));
check('T24', 'FR-2', 'المدير لا ينشر كتبًا (دور الطالب فقط)', 'admin يضيف كتابًا', 'هذه العملية متاحة للطلاب فقط.', fn() =>
    err(fn() => BookService::add(user(1), $valid)));
check('T25', 'FR-2', 'عرض كتب البائع فقط', 'كتبي لأحمد', '1,2,7,9', function () {
    $ids = array_column(BookService::myBooks(user(2)), 'book_id');
    sort($ids);
    return implode(',', $ids);
});

fresh_db();
check('T26', 'إصلاح 7', 'الحذف يغيّر الحالة إلى Removed ويُبقي الصف', 'أحمد يحذف كتاب 1', 'Removed/row-exists', function () {
    BookService::remove(user(2), 1);
    return book_status(1) . '/' . (BookRepository::find(1) ? 'row-exists' : 'deleted');
});
check('T27', 'إصلاح 7', 'طلبات الكتاب المحذوف تبقى وتُرفض المعلّقة', 'طلبات كتاب 1 بعد حذفه', 'Rejected,Rejected', fn() =>
    req_status(1) . ',' . req_status(2));
check('T28', 'إصلاح 7', 'الكتاب المحذوف لا يظهر في البحث ولا في كتبي', 'بحث "هندسة"', '0/0', function () {
    $mine = array_filter(BookService::myBooks(user(2)), fn($b) => (int) $b['book_id'] === 1);
    return count(BookService::search('هندسة', null)) . '/' . count($mine);
});
check('T29', 'إصلاح 7', 'منع تعديل كتاب محجوز', 'سارة تعدّل كتاب 3 المحجوز', 'لا يمكن تعديل كتاب محجوز أو مباع. ألغِ الحجز أولًا.', fn() =>
    err(fn() => BookService::update(user(3), 3, ['title' => 'x', 'price' => 1, 'book_condition' => 'Good', 'category_id' => 2])));
check('T30', 'إصلاح 7', 'منع حذف كتاب محجوز', 'سارة تحذف كتاب 3 المحجوز', 'لا يمكن حذف كتاب محجوز أو مباع. ألغِ الحجز أولًا.', fn() =>
    err(fn() => BookService::remove(user(3), 3)));
check('T31', 'إصلاح 7', 'القاعدة تمنع الحذف الفعلي لكتاب له طلبات (FK)', 'DELETE FROM Books WHERE book_id=3', 'FK-blocked', function () {
    try {
        Database::run('DELETE FROM Books WHERE book_id = 3');
        return 'deleted';
    } catch (PDOException $e) {
        return $e->getCode() === '23000' ? 'FK-blocked' : $e->getMessage();
    }
});

fresh_db();
check('T32', 'FR-3', 'البحث بجزء من العنوان', 'q = "هياكل"', 'هياكل البيانات', fn() =>
    implode(',', array_column(BookService::search('هياكل', null), 'title')));
check('T33', 'FR-3', 'الفلترة بالتصنيف', 'تصنيف الرياضيات (2)', '3,5', function () {
    $ids = array_column(BookService::search('', 2), 'book_id');
    sort($ids);
    return implode(',', $ids);
});
check('T34', 'FR-3', 'البحث بالعنوان والتصنيف معًا', 'q="أنظمة" + تصنيف 1', '2', function () {
    return implode(',', array_column(BookService::search('أنظمة قواعد', 1), 'book_id'));
});
check('T35', 'FR-3', 'التصفح يعرض المتاح والمحجوز فقط', 'بدون فلتر', '8 كتب، منها محجوز: 3', function () {
    $all = BookService::search('', null);
    $reserved = array_column(array_filter($all, fn($b) => $b['status'] === 'Reserved'), 'book_id');
    return count($all) . ' كتب، منها محجوز: ' . implode(',', $reserved);
});
check('T36', 'FR-3', 'رمز % يُعامل كنص وليس كحرف بدل', 'q = "%"', '0', fn() =>
    count(BookService::search('%', null)));
check('T37', 'FR-3', 'بحث بلا نتائج', 'q = "كيمياء عضوية"', '0', fn() =>
    count(BookService::search('كيمياء عضوية', null)));

fresh_db();
check('T38', 'FR-4', 'إرسال طلب على كتاب متاح', 'عمر يطلب كتاب 4', 'Pending', fn() =>
    req_status(RequestService::send(user(4), 4)));
check('T39', 'FR-4', 'منع الطالب من طلب كتابه (DES-5)', 'أحمد يطلب كتابه 2', 'لا يمكنك طلب شراء كتابك.', fn() =>
    err(fn() => RequestService::send(user(2), 2)));
check('T40', 'FR-4', 'منع الطلب على كتاب محجوز', 'عمر يطلب كتاب 3 المحجوز', 'هذا الكتاب غير متاح للطلب.', fn() =>
    err(fn() => RequestService::send(user(4), 3)));
check('T41', 'FR-4', 'منع الطلب على كتاب غير موجود', 'book_id = 999', 'الكتاب غير موجود.', fn() =>
    err(fn() => RequestService::send(user(4), 999)));
check('T42', 'FR-4', 'المدير لا يرسل طلبات شراء', 'admin يطلب كتاب 4', 'هذه العملية متاحة للطلاب فقط.', fn() =>
    err(fn() => RequestService::send(user(1), 4)));
check('T43', 'FR-4', 'رفض البائع لطلب', 'أحمد يرفض طلب 1', 'Rejected/Available', function () {
    RequestService::reject(user(2), 1);
    return req_status(1) . '/' . book_status(1);
});
check('T44', 'FR-4', 'منع رفض طلب على كتاب طالب آخر', 'عمر يرفض طلب 2 (كتاب أحمد)', 'لا يمكنك الرد على طلب ليس على كتابك.', fn() =>
    err(fn() => RequestService::reject(user(4), 2)));
check('T45', 'FR-4', 'منع قبول طلب على كتاب طالب آخر', 'سارة تقبل طلب 2 (كتاب أحمد)', 'لا يمكنك الرد على طلب ليس على كتابك.|Pending/Available', function () {
    $msg = err(fn() => RequestService::accept(user(3), 2));
    return $msg . '|' . req_status(2) . '/' . book_status(1);
});

fresh_db();
check('T46', 'FR-4', 'القبول ذري: الطلب Accepted والكتاب Reserved والباقي Rejected', 'أحمد يقبل طلب 1 على كتاب 1', 'req1=Accepted, book1=Reserved, req2=Rejected', function () {
    RequestService::accept(user(2), 1);
    return 'req1=' . req_status(1) . ', book1=' . book_status(1) . ', req2=' . req_status(2);
});
check('T47', 'FR-4', 'منع قبول طلب ثانٍ لنفس الكتاب بعد القبول', 'أحمد يقبل طلب 2 بعد قبول 1', 'هذا الطلب لم يعد معلّقًا.', fn() =>
    err(fn() => RequestService::accept(user(2), 2)));

fresh_db();
check('T48', 'إصلاح 3', 'منع طلب معلّق ثانٍ لنفس الكتاب', 'سارة تطلب كتاب 1 مرة ثانية', 'لديك طلب معلّق على هذا الكتاب مسبقًا.', fn() =>
    err(fn() => RequestService::send(user(3), 1)));
check('T49', 'إصلاح 3', 'السماح بطلب جديد بعد إلغاء المعلّق', 'سارة تلغي طلب 1 ثم تطلب مجددًا', 'Pending', function () {
    RequestService::cancel(user(3), 1);
    return req_status(RequestService::send(user(3), 1));
});

fresh_db();
check('T50', 'إصلاح 6', 'المشتري يلغي طلبه المعلّق', 'عمر يلغي طلب 2', 'Cancelled', function () {
    RequestService::cancel(user(4), 2);
    return req_status(2);
});
check('T51', 'إصلاح 6', 'منع إلغاء طلب طالب آخر', 'عمر يلغي طلب سارة 1', 'لا يمكنك إلغاء طلب طالب آخر.', fn() =>
    err(fn() => RequestService::cancel(user(4), 1)));
check('T52', 'إصلاح 6', 'منع إلغاء طلب غير معلّق', 'أحمد يلغي طلب 3 المقبول', 'يمكن إلغاء الطلبات المعلّقة فقط.', fn() =>
    err(fn() => RequestService::cancel(user(2), 3)));

fresh_db();
check('T53', 'إصلاح 4', 'الإيميل مخفي قبل القبول', 'طلب 1 المعلّق (بائع ومشتري)', 'NULL/NULL', function () {
    $in  = array_values(array_filter(RequestService::incoming(user(2)), fn($r) => (int) $r['request_id'] === 1))[0];
    $out = array_values(array_filter(RequestService::outgoing(user(3)), fn($r) => (int) $r['request_id'] === 1))[0];
    return var_export($in['contact_email'], true) . '/' . var_export($out['contact_email'], true);
});
check('T54', 'إصلاح 4', 'الإيميل يظهر للطرفين بعد القبول', 'أحمد يقبل طلب 1', 'sara@st.aabu.edu.jo/ahmad@st.aabu.edu.jo', function () {
    RequestService::accept(user(2), 1);
    $in  = array_values(array_filter(RequestService::incoming(user(2)), fn($r) => (int) $r['request_id'] === 1))[0];
    $out = array_values(array_filter(RequestService::outgoing(user(3)), fn($r) => (int) $r['request_id'] === 1))[0];
    return $in['contact_email'] . '/' . $out['contact_email'];
});
check('T55', 'إصلاح 4', 'الطلب المرفوض لا يكشف الإيميل', 'طلب 2 (رُفض تلقائيًا)', 'NULL', function () {
    $out = array_values(array_filter(RequestService::outgoing(user(4)), fn($r) => (int) $r['request_id'] === 2))[0];
    return var_export($out['contact_email'], true);
});

fresh_db();
check('T56', 'إصلاح 2', 'تأكيد البيع لكتاب محجوز', 'سارة: تم البيع لكتاب 3', 'Sold/Accepted', function () {
    BookService::markSold(user(3), 3);
    return book_status(3) . '/' . req_status(3);
});
check('T57', 'إصلاح 2', 'الكتاب المباع لا يظهر في البحث', 'بحث "التفاضل"', '0', fn() =>
    count(BookService::search('التفاضل', null)));
check('T58', 'إصلاح 2', 'منع تأكيد بيع كتاب غير محجوز', 'أحمد: تم البيع لكتاب 1 المتاح', 'يمكن تأكيد البيع للكتاب المحجوز فقط.', fn() =>
    err(fn() => BookService::markSold(user(2), 1)));
fresh_db();
check('T59', 'إصلاح 2', 'إلغاء الحجز يعيد الكتاب Available والطلب Cancelled', 'سارة: إلغاء حجز كتاب 3', 'Available/Cancelled', function () {
    BookService::cancelReservation(user(3), 3);
    return book_status(3) . '/' . req_status(3);
});
check('T60', 'إصلاح 2', 'بعد إلغاء الحجز يمكن طلب الكتاب مجددًا', 'عمر يطلب كتاب 3', 'Pending', fn() =>
    req_status(RequestService::send(user(4), 3)));
check('T61', 'إصلاح 2', 'منع إلغاء حجز كتاب طالب آخر', 'أحمد يلغي حجز كتاب سارة', 'لا يمكنك تعديل أو حذف إعلان طالب آخر.', function () {
    fresh_db();
    return err(fn() => BookService::cancelReservation(user(2), 3));
});

check('T62', 'إصلاح 1', 'الحقل book_condition موجود ولا يوجد condition', 'SHOW COLUMNS FROM Books', 'book_condition=yes, condition=no', function () {
    $cols = array_column(Database::run('SHOW COLUMNS FROM Books')->fetchAll(), 'Field');
    return 'book_condition=' . (in_array('book_condition', $cols) ? 'yes' : 'no') . ', condition=' . (in_array('condition', $cols) ? 'yes' : 'no');
});
check('T63', 'إصلاح 2', 'حالات الكتاب تشمل Sold', 'SHOW COLUMNS status', "enum('Available','Reserved','Sold','Removed')", fn() =>
    Database::run("SHOW COLUMNS FROM Books LIKE 'status'")->fetch()['Type']);

fresh_db();
check('T64', 'FR-5', 'إحصائيات لوحة المدير', 'seed data', 'users=5, books=8, reserved=1', function () {
    $s = AdminService::stats(user(1));
    return "users={$s['users']}, books={$s['books']}, reserved={$s['reserved']}";
});
check('T65', 'FR-5', 'المدير يوقف حساب طالب', 'إيقاف عمر (4)', 'Suspended', function () {
    AdminService::setUserStatus(user(1), 4, 'Suspended');
    return user(4)['status'];
});
check('T66', 'FR-5', 'جلسة الحساب الموقوف تتوقف', 'userFromSession(4) بعد الإيقاف', 'NULL', fn() =>
    var_export(AuthService::userFromSession(4), true));
check('T67', 'FR-5', 'المدير يعيد تفعيل الحساب', 'تفعيل عمر (4)', 'Active', function () {
    AdminService::setUserStatus(user(1), 4, 'Active');
    return user(4)['status'];
});
check('T68', 'FR-5', 'منع إيقاف حساب مدير', 'إيقاف المدير (1)', 'لا يمكن تعديل حالة حساب مدير.', fn() =>
    err(fn() => AdminService::setUserStatus(user(1), 1, 'Suspended')));
check('T69', 'FR-5', 'الطالب لا يستطيع إيقاف الحسابات', 'أحمد يوقف سارة', 'هذه العملية متاحة لمدير النظام فقط.|Active', function () {
    $msg = err(fn() => AdminService::setUserStatus(user(2), 3, 'Suspended'));
    return $msg . '|' . user(3)['status'];
});
check('T70', 'FR-5', 'الطالب لا يستطيع رؤية الإحصائيات', 'أحمد يطلب stats', 'هذه العملية متاحة لمدير النظام فقط.', fn() =>
    err(fn() => AdminService::stats(user(2))));
check('T71', 'FR-5', 'المدير يزيل إعلانًا مخالفًا', 'إزالة كتاب 1 (عليه طلبان معلّقان)', 'Removed/Rejected,Rejected', function () {
    AdminService::removeBook(user(1), 1);
    return book_status(1) . '/' . req_status(1) . ',' . req_status(2);
});
check('T72', 'FR-5', 'إزالة إعلان محجوز تلغي الطلب المقبول', 'إزالة كتاب 3 المحجوز', 'Removed/Cancelled', function () {
    AdminService::removeBook(user(1), 3);
    return book_status(3) . '/' . req_status(3);
});
check('T73', 'FR-5', 'الطالب لا يستطيع إزالة إعلانات غيره عبر خدمة المدير', 'سارة تزيل كتاب 5', 'هذه العملية متاحة لمدير النظام فقط.|Available', function () {
    $msg = err(fn() => AdminService::removeBook(user(3), 5));
    return $msg . '|' . book_status(5);
});

fresh_db();
check('T74', 'NFR-4', 'التراجع الكامل عند فشل جزء من المعاملة', 'تحديث كتاب 1 ثم خطأ', 'Available', function () {
    try {
        Database::transaction(function () {
            BookRepository::setStatus(1, 'Reserved');
            throw new RuntimeException('خطأ مصطنع');
        });
    } catch (RuntimeException $e) {
    }
    return book_status(1);
});
check('T75', 'NFR-4', 'قيد FK يمنع طلبًا لكتاب غير موجود', 'INSERT book_id=999', 'FK-blocked', function () {
    try {
        Database::run("INSERT INTO PurchaseRequests (buyer_id, book_id) VALUES (2, 999)");
        return 'inserted';
    } catch (PDOException $e) {
        return $e->getCode() === '23000' ? 'FK-blocked' : $e->getMessage();
    }
});
check('T76', 'NFR-4', 'قيد CHECK يمنع السعر السالب في القاعدة', 'INSERT price=-1', 'CHECK-blocked', function () {
    try {
        Database::run("INSERT INTO Books (seller_id, category_id, title, price, book_condition) VALUES (2, 1, 'x', -1, 'New')");
        return 'inserted';
    } catch (PDOException $e) {
        return str_contains($e->getMessage(), 'chk_price') ? 'CHECK-blocked' : $e->getMessage();
    }
});

check('T77', 'NFR-4', 'قبول طلبين متزامنين لنفس الكتاب (10 جولات)', 'عمليتان PHP تقبلان طلبين مختلفين في نفس اللحظة', '10/10 جولات صحيحة: قبول واحد ورفض الآخر برسالة واضحة', function () use ($PHP) {
    $ok = 0;
    $rounds = 10;
    $env = getenv();
    $env['BM_DB_NAME'] = TEST_DB;
    for ($i = 0; $i < $rounds; $i++) {
        $bookId = BookService::add(user(2), ['title' => "كتاب تزامن $i", 'price' => 5, 'book_condition' => 'Good', 'category_id' => 1]);
        $r1 = RequestService::send(user(3), $bookId);
        $r2 = RequestService::send(user(4), $bookId);
        $startAt = sprintf('%.3f', microtime(true) + 1.0);
        $procs = [];
        foreach ([$r1, $r2] as $rid) {
            $cmd = [$PHP, __DIR__ . '/accept_worker.php', (string) $rid, '2', $startAt, '300'];
            $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
            $procs[] = [$p, $pipes];
        }
        $outs = [];
        foreach ($procs as [$p, $pipes]) {
            $outs[] = trim(stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]));
            proc_close($p);
        }
        $okCount = count(array_filter($outs, fn($o) => $o === 'OK'));
        $cleanFail = count(array_filter($outs, fn($o) => $o === 'FAIL: هذا الطلب لم يعد معلّقًا.' || $o === 'FAIL: الكتاب محجوز مسبقًا لطلب آخر.'));
        $states = [req_status($r1), req_status($r2)];
        sort($states);
        if ($okCount === 1 && $cleanFail === 1 && $states === ['Accepted', 'Rejected'] && book_status($bookId) === 'Reserved') {
            $ok++;
        } else {
            echo "       جولة $i: " . implode(' | ', $outs) . ' | ' . implode(',', $states) . "\n";
        }
    }
    return "$ok/$rounds جولات صحيحة: قبول واحد ورفض الآخر برسالة واضحة";
});

check('T78', 'إصلاح 5', 'سكربت النسخ الاحتياطي ينشئ ملف SQL كاملًا', 'scripts\\backup.bat book_market_test', 'file-ok: 4 tables + data', function () use ($ROOT) {
    $out = [];
    exec('cmd /c "' . $ROOT . '\\scripts\\backup.bat" ' . TEST_DB, $out, $code);
    $file = trim(end($out));
    if ($code !== 0 || !is_file($file)) {
        return "failed (code $code): " . implode(' ', $out);
    }
    $sql = file_get_contents($file);
    $tables = 0;
    foreach (['users', 'categories', 'books', 'purchaserequests'] as $t) {
        $tables += (int) (stripos($sql, "CREATE TABLE `$t`") !== false);
    }
    $hasData = stripos($sql, 'INSERT INTO `books`') !== false;
    unlink($file);
    return $tables === 4 && $hasData ? 'file-ok: 4 tables + data' : "tables=$tables data=" . ($hasData ? 'yes' : 'no');
});

fresh_db();
$pdo = Database::get();
$titles = ['هندسة البرمجيات', 'قواعد البيانات', 'التفاضل', 'الفيزياء', 'الشبكات', 'الذكاء الاصطناعي', 'الإحصاء', 'المحاسبة'];
for ($batch = 0; $batch < 10; $batch++) {
    $rows = [];
    $params = [];
    for ($i = 0; $i < 500; $i++) {
        $n = $batch * 500 + $i;
        $rows[] = '(?, ?, ?, ?, ?, ?)';
        array_push($params, [2, 3, 4][$n % 3], $n % 5 + 1, $titles[$n % 8] . ' ' . $n, ($n % 40) + 1,
            ['New', 'Good', 'Acceptable'][$n % 3], $n % 10 === 0 ? 'Reserved' : 'Available');
    }
    $pdo->prepare('INSERT INTO Books (seller_id, category_id, title, price, book_condition, status) VALUES ' . implode(',', $rows))->execute($params);
}
$total = (int) Database::run('SELECT COUNT(*) FROM Books')->fetchColumn();

check('T79', 'NFR-2', "زمن البحث في طبقة المنطق ($total كتاب)", 'بحث بالعنوان، وبالتصنيف، وبكليهما، وبدون فلتر', 'أقل من 3 ثوانٍ', function () {
    $max = 0;
    foreach ([['هندسة', null], ['', 3], ['قواعد', 2], ['', null], ['غير موجود', null]] as [$q, $c]) {
        $t = microtime(true);
        BookService::search($q, $c);
        $max = max($max, microtime(true) - $t);
    }
    $GLOBALS['perf_logic'] = $max;
    return $max < 3 ? 'أقل من 3 ثوانٍ' : sprintf('%.3f ثانية', $max);
});

$env = getenv();
$env['BM_DB_NAME'] = TEST_DB;
$server = proc_open([$PHP, '-S', '127.0.0.1:' . PORT, '-t', $ROOT . '\\public'], [1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']], $sp, $ROOT, $env);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', PORT); $i++) {
    usleep(100000);
}

check('T80', 'NFR-2', "زمن صفحة البحث كاملة عبر HTTP ($total كتاب)", 'GET books.php?q=هندسة', 'أقل من 3 ثوانٍ', function () {
    $h = new Http();
    $h->login('omar@st.aabu.edu.jo', 'Student@123');
    $t = microtime(true);
    $r = $h->request('GET', '/books.php?q=' . urlencode('هندسة') . '&cat=0');
    $sec = microtime(true) - $t;
    $GLOBALS['perf_http'] = $sec;
    if ($r['status'] !== 200 || !str_contains($r['body'], 'هندسة البرمجيات')) {
        return 'page-error ' . $r['status'];
    }
    return $sec < 3 ? 'أقل من 3 ثوانٍ' : sprintf('%.3f ثانية', $sec);
});

fresh_db();
check('T81', 'NFR-1', 'الصفحة عربية RTL ومتجاوبة مع الهاتف', 'GET index.php', 'rtl+viewport+media', function () use ($ROOT) {
    $body = (new Http())->request('GET', '/index.php')['body'];
    $css = file_get_contents($ROOT . '/public/assets/style.css');
    $ok = str_contains($body, '<html lang="ar" dir="rtl">')
        && str_contains($body, 'name="viewport"')
        && str_contains($css, '@media (max-width: 640px)');
    return $ok ? 'rtl+viewport+media' : 'missing';
});
check('T82', 'FR-1', 'الدخول عبر الصفحة يحوّل الطالب لصفحة الكتب', 'POST login.php (ahmad)', '302 books.php', function () {
    $r = (new Http())->login('ahmad@st.aabu.edu.jo', 'Student@123');
    return $r['status'] . ' ' . $r['location'];
});
check('T83', 'FR-1', 'الدخول عبر الصفحة يحوّل المدير للوحة الإدارة', 'POST login.php (admin)', '302 admin.php', function () {
    $r = (new Http())->login('admin@st.aabu.edu.jo', 'Admin@123');
    return $r['status'] . ' ' . $r['location'];
});
check('T84', 'NFR-1', 'شريط أحمر لبيانات خاطئة', 'POST login.php كلمة مرور خاطئة', 'alert-error: البريد الإلكتروني أو كلمة المرور غير صحيحة.', function () {
    $h = new Http();
    $h->login('ahmad@st.aabu.edu.jo', 'bad');
    $body = $h->request('GET', '/login.php')['body'];
    return preg_match('#class="alert alert-error"[^>]*>.*?<span class="alert-text">([^<]+)</span>#su', $body, $m) ? 'alert-error: ' . trim($m[1]) : 'no-banner';
});
check('T85', 'NFR-1', 'شريط أحمر للحساب الموقوف', 'POST login.php (blocked)', 'alert-error: هذا الحساب موقوف. تواصل مع إدارة النظام.', function () {
    $h = new Http();
    $h->login('blocked@st.aabu.edu.jo', 'Student@123');
    $body = $h->request('GET', '/login.php')['body'];
    return preg_match('#class="alert alert-error"[^>]*>.*?<span class="alert-text">([^<]+)</span>#su', $body, $m) ? 'alert-error: ' . trim($m[1]) : 'no-banner';
});
check('T86', 'FR-1', 'التسجيل عبر الصفحة بإيميل غير جامعي يظهر رسالة واضحة', 'POST register x@yahoo.com', AuthService::domainMessage(), function () {
    $h = new Http();
    $t = $h->csrf('/login.php?tab=register');
    $h->request('POST', '/login.php', ['csrf' => $t, 'action' => 'register', 'name' => 'س', 'email' => 'x@yahoo.com', 'password' => 'pass123']);
    $body = $h->request('GET', '/login.php?tab=register')['body'];
    return preg_match('#class="alert alert-error"[^>]*>.*?<span class="alert-text">([^<]+)</span>#su', $body, $m) ? trim($m[1]) : 'no-banner';
});
check('T87', 'NFR-3', 'صفحة تحتاج دخولًا تحوّل الزائر', 'GET books.php بدون جلسة', '302 login.php', function () {
    $r = (new Http())->request('GET', '/books.php');
    return $r['status'] . ' ' . $r['location'];
});
check('T88', 'NFR-3', 'الطالب لا يفتح لوحة المدير', 'GET admin.php كطالب', '302 books.php', function () {
    $h = new Http();
    $h->login('ahmad@st.aabu.edu.jo', 'Student@123');
    $r = $h->request('GET', '/admin.php');
    return $r['status'] . ' ' . $r['location'];
});
check('T89', 'NFR-3', 'الطالب لا ينفّذ عملية مدير بإرسال POST مباشر', 'POST admin.php action=suspend user 3', '302 books.php|Active', function () {
    $h = new Http();
    $h->login('ahmad@st.aabu.edu.jo', 'Student@123');
    $t = $h->csrf('/books.php');
    $r = $h->request('POST', '/admin.php', ['csrf' => $t, 'action' => 'suspend', 'user_id' => 3]);
    return $r['status'] . ' ' . $r['location'] . '|' . user(3)['status'];
});
check('T90', 'NFR-3', 'حماية CSRF: رفض نموذج بدون رمز صحيح', 'POST books.php بطلب شراء بدون csrf', 'rejected, requests=5', function () {
    $h = new Http();
    $h->login('omar@st.aabu.edu.jo', 'Student@123');
    $h->request('POST', '/books.php', ['book_id' => 4, 'csrf' => 'fake']);
    $n = (int) Database::run('SELECT COUNT(*) FROM PurchaseRequests')->fetchColumn();
    $body = $h->request('GET', '/books.php')['body'];
    return (str_contains($body, 'انتهت صلاحية النموذج') ? 'rejected' : 'accepted') . ", requests=$n";
});
check('T91', 'NFR-3', 'حماية XSS: عنوان كتاب فيه سكربت يُعرض كنص', 'title = <script>alert(1)</script>', 'escaped', function () {
    BookService::add(user(2), ['title' => '<script>alert(1)</script>', 'price' => 1, 'book_condition' => 'Good', 'category_id' => 1]);
    $h = new Http();
    $h->login('omar@st.aabu.edu.jo', 'Student@123');
    $body = $h->request('GET', '/books.php')['body'];
    return (!str_contains($body, '<script>alert(1)</script>') && str_contains($body, '&lt;script&gt;alert(1)&lt;/script&gt;')) ? 'escaped' : 'NOT escaped';
});
fresh_db();
check('T92', 'FR-3', 'زر الطلب للكتاب المتاح فقط وشارة "محجوز" للمحجوز', 'GET books.php كعمر', 'buttons=4, reserved-badge=yes', function () {
    $h = new Http();
    $h->login('omar@st.aabu.edu.jo', 'Student@123');
    $body = $h->request('GET', '/books.php')['body'];
    $buttons = substr_count($body, '>طلب الكتاب</button>');
    $badge = str_contains($body, 'badge badge-Reserved">محجوز');
    return "buttons=$buttons, reserved-badge=" . ($badge ? 'yes' : 'no');
});
check('T93', 'FR-4', 'إرسال طلب عبر الصفحة مع CSRF صحيح', 'POST books.php book_id=4 كعمر', 'Pending', function () {
    $h = new Http();
    $h->login('omar@st.aabu.edu.jo', 'Student@123');
    $t = $h->csrf('/books.php');
    $h->request('POST', '/books.php', ['csrf' => $t, 'book_id' => 4]);
    return (string) Database::run('SELECT status FROM PurchaseRequests WHERE buyer_id = 4 AND book_id = 4')->fetchColumn();
});
check('T94', 'FR-4', 'الطالب لا يطلب كتابه عبر POST مباشر', 'POST books.php book_id=2 كأحمد', 'لا يمكنك طلب شراء كتابك.', function () {
    $h = new Http();
    $h->login('ahmad@st.aabu.edu.jo', 'Student@123');
    $t = $h->csrf('/books.php');
    $h->request('POST', '/books.php', ['csrf' => $t, 'book_id' => 2]);
    $body = $h->request('GET', '/books.php')['body'];
    return preg_match('#class="alert alert-error"[^>]*>.*?<span class="alert-text">([^<]+)</span>#su', $body, $m) ? trim($m[1]) : 'no-error';
});
check('T95', 'FR-2', 'الطالب لا يحذف كتاب غيره عبر POST مباشر', 'POST my_books.php remove book 4 كأحمد', 'لا يمكنك تعديل أو حذف إعلان طالب آخر.|Available', function () {
    $h = new Http();
    $h->login('ahmad@st.aabu.edu.jo', 'Student@123');
    $t = $h->csrf('/my_books.php');
    $h->request('POST', '/my_books.php', ['csrf' => $t, 'action' => 'remove', 'book_id' => 4]);
    $body = $h->request('GET', '/my_books.php')['body'];
    $msg = preg_match('#class="alert alert-error"[^>]*>.*?<span class="alert-text">([^<]+)</span>#su', $body, $m) ? trim($m[1]) : 'no-error';
    return $msg . '|' . book_status(4);
});
check('T96', 'FR-1', 'إيقاف الحساب ينهي جلسته المفتوحة فورًا', 'سارة مسجلة دخول، ثم المدير يوقفها', '302 login.php|موقوف', function () {
    $h = new Http();
    $h->login('sara@st.aabu.edu.jo', 'Student@123');
    $before = $h->request('GET', '/books.php')['status'];
    AdminService::setUserStatus(user(1), 3, 'Suspended');
    $r = $h->request('GET', '/books.php');
    $body = $h->request('GET', '/login.php')['body'];
    return ($before === 200 ? '' : "before=$before ") . $r['status'] . ' ' . $r['location'] . '|' . (str_contains($body, 'موقوف') ? 'موقوف' : 'no-msg');
});

check('T97', 'تواصل', 'صفحة التواصل تعرض إيميل الإدارة ورقم الهاتف للزائر', 'GET contact.php بدون جلسة', '200|email|phone', function () {
    $r = (new Http())->request('GET', '/contact.php');
    $phone = Database::config()['admin_phone'];
    return $r['status'] . '|' . (str_contains($r['body'], 'mailto:admin@st.aabu.edu.jo') ? 'email' : 'no-email')
        . '|' . (str_contains($r['body'], e($phone)) ? 'phone' : 'no-phone');
});
check('T98', 'تواصل', 'صاحب الحساب الموقوف يصل لصفحة التواصل من صفحة الدخول', 'POST login (blocked) ثم GET login.php', 'link|contact 200', function () {
    $h = new Http();
    $h->login('blocked@st.aabu.edu.jo', 'Student@123');
    $body = $h->request('GET', '/login.php')['body'];
    $link = str_contains($body, 'href="contact.php"') ? 'link' : 'no-link';
    return $link . '|contact ' . $h->request('GET', '/contact.php')['status'];
});
check('T99', 'تواصل', 'قاعدة البيانات بقيت أربعة جداول كما في المرحلة الثانية', 'SHOW TABLES', 'books,categories,purchaserequests,users', function () {
    $t = array_map('strtolower', Database::run('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    sort($t);
    return implode(',', $t);
});

proc_terminate($server);
proc_close($server);

$passed = count(array_filter($results, fn($r) => $r['pass']));
$totalTests = count($results);
$summary = sprintf("النتيجة: %d/%d ناجح | زمن البحث (منطق): %.4f ث | زمن صفحة البحث (HTTP): %.4f ث | %s",
    $passed, $totalTests, $GLOBALS['perf_logic'] ?? -1, $GLOBALS['perf_http'] ?? -1, date('Y-m-d H:i:s'));

$txt = "نتائج الاختبارات الآلية - نظام سوق الكتب الجامعية\n";
$txt .= 'PHP ' . PHP_VERSION . ' | قاعدة الاختبار: ' . TEST_DB . "\n$summary\n\n";
foreach ($results as $r) {
    $txt .= sprintf("[%s] %s | %s | %s\n    المدخل: %s\n    المتوقع: %s\n    الفعلي: %s\n",
        $r['pass'] ? 'PASS' : 'FAIL', $r['id'], $r['req'], $r['desc'], $r['input'], $r['expected'], $r['actual']);
}
file_put_contents(__DIR__ . '/results.txt', $txt);

echo "\n$summary\n";
exit($passed === $totalTests ? 0 : 1);
