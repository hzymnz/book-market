<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();
$user = require_page_role('Student');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post(function () use ($user) {
        $id = (int) ($_POST['book_id'] ?? 0);
        switch ($_POST['action'] ?? '') {
            case 'add':
                BookService::add($user, $_POST);
                return 'تم نشر الإعلان بنجاح.';
            case 'update':
                BookService::update($user, $id, $_POST);
                return 'تم حفظ التعديلات.';
            case 'remove':
                BookService::remove($user, $id);
                return 'تم حذف الإعلان.';
            case 'sold':
                BookService::markSold($user, $id);
                return 'تم تسجيل الكتاب كمباع.';
            case 'unreserve':
                BookService::cancelReservation($user, $id);
                return 'تم إلغاء الحجز، والكتاب متاح مجددًا.';
        }
        throw new AppException('عملية غير معروفة.');
    }, 'my_books.php');
}

$books = BookService::myBooks($user);
$categories = CategoryRepository::all();

$edit = null;
$editId = (int) ($_GET['edit'] ?? 0);
foreach ($books as $b) {
    if ((int) $b['book_id'] === $editId && $b['status'] === 'Available') {
        $edit = $b;
    }
}

$pageTitle = 'كتبي';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <span class="eyebrow">البائع</span>
        <h1>كتبي</h1>
        <p>أضف إعلانًا جديدًا وتابع حالة كتبك المعروضة.</p>
    </div>
</div>

<div class="split">
    <div class="card sticky">
        <div class="card-head">
            <span class="head-icon"><?= icon($edit ? 'edit' : 'plus') ?></span>
            <h2><?= $edit ? 'تعديل إعلان الكتاب' : 'إضافة إعلان كتاب جديد' ?></h2>
        </div>
        <div class="card-body">
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
                <?php if ($edit): ?>
                    <input type="hidden" name="book_id" value="<?= (int) $edit['book_id'] ?>">
                <?php endif; ?>
                <div class="field">
                    <label for="title">عنوان الكتاب</label>
                    <input id="title" name="title" maxlength="150" required value="<?= e($edit['title'] ?? '') ?>" placeholder="مثال: هياكل البيانات">
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="price">السعر (دينار)</label>
                        <input id="price" name="price" type="number" step="0.01" min="0" max="9999.99" required value="<?= e($edit['price'] ?? '') ?>" placeholder="0.00">
                    </div>
                    <div class="field">
                        <label for="book_condition">حالة الكتاب</label>
                        <select id="book_condition" name="book_condition" required>
                            <option value="">اختر الحالة</option>
                            <?php foreach (BookService::CONDITIONS as $cond): ?>
                                <option value="<?= e($cond) ?>" <?= ($edit['book_condition'] ?? '') === $cond ? 'selected' : '' ?>><?= e(condition_label($cond)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="field" style="margin-top:14px">
                    <label for="category_id">التصنيف</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">اختر التصنيف</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['category_id'] ?>" <?= (int) ($edit['category_id'] ?? 0) === (int) $c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary btn-block" type="submit"><?= icon($edit ? 'check' : 'plus') ?><?= $edit ? 'حفظ التعديلات' : 'نشر الإعلان' ?></button>
                <?php if ($edit): ?>
                    <a class="btn btn-outline btn-block" href="my_books.php">إلغاء التعديل</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <span class="head-icon"><?= icon('shelf') ?></span>
            <h2>كتبي المعروضة</h2>
            <span class="count"><?= count($books) ?></span>
        </div>
        <?php if (!$books): ?>
            <div class="empty">
                <span class="empty-icon"><?= icon('book', 26) ?></span>
                <strong>لم تنشر أي كتاب بعد.</strong>
                استخدم النموذج لإضافة أول كتاب.
            </div>
        <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead><tr><th>الكتاب</th><th>السعر</th><th>الحالة</th><th>الإعلان</th><th>إجراءات</th></tr></thead>
                <tbody>
                <?php foreach ($books as $b): ?>
                    <tr>
                        <td><div class="cell-book"><?= book_cover($b, 'thumb') ?><div><strong><?= e($b['title']) ?></strong><span class="muted"><?= e($b['category_name']) ?></span></div></div></td>
                        <td class="nowrap"><b><?= e(number_format((float) $b['price'], 2)) ?></b> <span class="muted">دينار</span></td>
                        <td><?= e(condition_label($b['book_condition'])) ?></td>
                        <td><span class="badge badge-<?= e($b['status']) ?>"><?= e(book_status_label($b['status'])) ?></span></td>
                        <td>
                            <div class="actions">
                            <?php if ($b['status'] === 'Available'): ?>
                                <a class="btn btn-outline btn-sm" href="my_books.php?edit=<?= (int) $b['book_id'] ?>"><?= icon('edit', 15) ?>تعديل</a>
                                <form method="post" class="inline" onsubmit="return confirm('هل تريد حذف هذا الإعلان؟');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit"><?= icon('trash', 15) ?>حذف</button>
                                </form>
                            <?php elseif ($b['status'] === 'Reserved'): ?>
                                <form method="post" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="sold">
                                    <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('sold', 15) ?>تم البيع</button>
                                </form>
                                <form method="post" class="inline" onsubmit="return confirm('إلغاء الحجز يعيد الكتاب متاحًا ويلغي الطلب المقبول. متابعة؟');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="unreserve">
                                    <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit"><?= icon('undo', 15) ?>إلغاء الحجز</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
