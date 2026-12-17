<?php

const TEST_DB = 'book_market_test';
const PORT = 8765;
putenv('BM_DB_NAME=' . TEST_DB);

require __DIR__ . '/../src/bootstrap.php';

$PHP = PHP_BINARY;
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
        return $this->request('POST', '/login.php', [
            'csrf' => $token,
            'action' => 'login',
            'email' => $email,
            'password' => $password,
        ]);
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

fresh_db();
$valid = ['title' => 'شبكات الحاسوب', 'price' => '10', 'book_condition' => 'Good', 'category_id' => '1'];
check('T02', 'FR-2', 'إضافة كتاب صحيح', 'شبكات الحاسوب، 10، Good، تصنيف 1', 'Available/seller=2', function () use ($valid) {
    $id = BookService::add(user(2), $valid);
    $b = BookRepository::find($id);
    return $b['status'] . '/seller=' . $b['seller_id'];
});

fresh_db();
check('T03', 'FR-3', 'البحث بجزء من العنوان', 'q = "هياكل"', 'هياكل البيانات', fn() =>
    implode(',', array_column(BookService::search('هياكل', null), 'title')));

fresh_db();
check('T04', 'FR-4', 'إرسال طلب على كتاب متاح', 'عمر يطلب كتاب 4', 'Pending', fn() =>
    req_status(RequestService::send(user(4), 4)));

fresh_db();
check('T05', 'FR-4', 'القبول يحجز الكتاب ويرفض الطلبات الأخرى', 'أحمد يقبل طلب 1 على كتاب 1', 'req1=Accepted, book1=Reserved, req2=Rejected', function () {
    RequestService::accept(user(2), 1);
    return 'req1=' . req_status(1) . ', book1=' . book_status(1) . ', req2=' . req_status(2);
});

fresh_db();
check('T06', 'FR-4', 'تأكيد البيع لكتاب محجوز', 'سارة: تم البيع لكتاب 3', 'Sold/Accepted', function () {
    BookService::markSold(user(3), 3);
    return book_status(3) . '/' . req_status(3);
});

fresh_db();
check('T07', 'FR-5', 'إحصائيات لوحة المدير', 'seed data', 'users=5, books=8, reserved=1', function () {
    $s = AdminService::stats(user(1));
    return "users={$s['users']}, books={$s['books']}, reserved={$s['reserved']}";
});

fresh_db();
check('T08', 'NFR-4', 'التراجع الكامل عند فشل جزء من المعاملة', 'تحديث كتاب 1 ثم خطأ', 'Available', function () {
    try {
        Database::transaction(function () {
            BookRepository::setStatus(1, 'Reserved');
            throw new RuntimeException('خطأ مصطنع');
        });
    } catch (RuntimeException $e) {
    }
    return book_status(1);
});

$env = getenv();
$env['BM_DB_NAME'] = TEST_DB;
$server = proc_open([$PHP, '-S', '127.0.0.1:' . PORT, '-t', $ROOT . '\\public'], [
    1 => ['file', 'NUL', 'w'],
    2 => ['file', 'NUL', 'w'],
], $sp, $ROOT, $env);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', PORT); $i++) {
    usleep(100000);
}

fresh_db();
check('T09', 'FR-1', 'الدخول عبر الصفحة يحوّل الطالب لصفحة الكتب', 'POST login.php (ahmad)', '302 books.php', function () {
    $r = (new Http())->login('ahmad@st.aabu.edu.jo', 'Student@123');
    return $r['status'] . ' ' . $r['location'];
});

fresh_db();
check('T10', 'NFR-3', 'رفض طلب شراء بدون رمز CSRF صحيح', 'POST books.php بطلب شراء بدون csrf', 'rejected, requests=5', function () {
    $h = new Http();
    $h->login('omar@st.aabu.edu.jo', 'Student@123');
    $h->request('POST', '/books.php', ['book_id' => 4, 'csrf' => 'fake']);
    $n = (int) Database::run('SELECT COUNT(*) FROM PurchaseRequests')->fetchColumn();
    $body = $h->request('GET', '/books.php')['body'];
    return (str_contains($body, 'انتهت صلاحية النموذج') ? 'rejected' : 'accepted') . ", requests=$n";
});

proc_terminate($server);
proc_close($server);

$passed = count(array_filter($results, fn($r) => $r['pass']));
$totalTests = count($results);
$summary = sprintf("النتيجة: %d/%d ناجح | %s",
    $passed, $totalTests, date('Y-m-d H:i:s'));

$txt = "نتائج الاختبارات الآلية - نظام سوق الكتب الجامعية\n";
$txt .= 'PHP ' . PHP_VERSION . ' | قاعدة الاختبار: ' . TEST_DB . "\n$summary\n\n";
foreach ($results as $r) {
    $txt .= sprintf("[%s] %s | %s | %s\n    المدخل: %s\n    المتوقع: %s\n    الفعلي: %s\n",
        $r['pass'] ? 'PASS' : 'FAIL', $r['id'], $r['req'], $r['desc'], $r['input'], $r['expected'], $r['actual']);
}
file_put_contents(__DIR__ . '/results.txt', $txt);

echo "\n$summary\n";
exit($passed === $totalTests ? 0 : 1);
