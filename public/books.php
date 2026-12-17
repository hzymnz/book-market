<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();
$user = require_page_role('Student');

$q   = trim((string) ($_GET['q'] ?? ''));
$cat = (int) ($_GET['cat'] ?? 0);
$back = 'books.php?' . http_build_query(['q' => $q, 'cat' => $cat]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post(function () use ($user) {
        RequestService::send($user, (int) ($_POST['book_id'] ?? 0));
        return 'تم إرسال طلب الشراء، تابع حالته في صفحة الطلبات.';
    }, $back);
}

$books = BookService::search($q, $cat);
$categories = CategoryRepository::all();
$myPending = [];
foreach (RequestService::outgoing($user) as $r) {
    if ($r['status'] === 'Pending') {
        $myPending[$r['book_id']] = true;
    }
}

$pageTitle = 'تصفح الكتب';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <span class="eyebrow">كتابي</span>
        <h1>تصفح الكتب والبحث</h1>
        <p><?= count($books) ?> كتاب<?= $q !== '' || $cat ? ' مطابق لبحثك' : ' معروض الآن' ?></p>
    </div>
</div>

<form method="get" class="search-panel">
    <div class="input-icon"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="ابحث بعنوان الكتاب..." aria-label="عنوان الكتاب"></div>
    <select name="cat" aria-label="التصنيف">
        <option value="0">كل التصنيفات</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['category_id'] ?>" <?= $cat === (int) $c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-navy" type="submit">بحث</button>
</form>

<?php if (!$books): ?>
    <div class="card"><div class="empty">
        <span class="empty-icon"><?= icon('search', 26) ?></span>
        <strong>لا توجد كتب مطابقة.</strong>
        جرّب كلمة أخرى أو اختر "كل التصنيفات".
    </div></div>
<?php endif; ?>

<div class="book-grid">
    <?php foreach ($books as $i => $b): ?>
        <article class="book-card" style="--i:<?= min($i, 12) ?>">
            <div class="book-shelf"><?= book_cover($b) ?></div>
            <div class="book-body">
                <h2 class="book-title"><?= e($b['title']) ?></h2>
                <div class="book-meta">
                    <span class="chip"><?= e($b['category_name']) ?></span>
                    <span class="chip"><?= e(condition_label($b['book_condition'])) ?></span>
                </div>
                <div class="seller"><?= avatar($b['seller_name'], 'sm') ?> <span>البائع: <?= e($b['seller_name']) ?></span></div>
                <div class="book-foot">
                    <span class="price"><?= e(number_format((float) $b['price'], 2)) ?><small>دينار</small></span>
                    <span class="badge badge-<?= e($b['status']) ?>"><?= e(book_status_label($b['status'])) ?></span>
                </div>
                <div class="book-cta">
                    <?php if ((int) $b['seller_id'] === (int) $user['user_id']): ?>
                        <span class="tag-note"><?= icon('tag', 15) ?>كتابك</span>
                    <?php elseif (isset($myPending[$b['book_id']])): ?>
                        <span class="tag-note"><?= icon('clock', 15) ?>طلبك معلّق</span>
                    <?php elseif ($b['status'] === 'Available'): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                            <button class="btn btn-primary btn-sm btn-wide" type="submit"><?= icon('send', 15) ?>طلب الكتاب</button>
                        </form>
                    <?php else: ?>
                        <span class="tag-note"><?= icon('bookmark', 15) ?>محجوز لمشترٍ آخر</span>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
