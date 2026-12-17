<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();
$user = require_page_role('Admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post(function () use ($user) {
        switch ($_POST['action'] ?? '') {
            case 'suspend':
                AdminService::setUserStatus($user, (int) $_POST['user_id'], 'Suspended');
                return 'تم إيقاف الحساب.';
            case 'activate':
                AdminService::setUserStatus($user, (int) $_POST['user_id'], 'Active');
                return 'تم تفعيل الحساب.';
            case 'remove_book':
                AdminService::removeBook($user, (int) $_POST['book_id']);
                return 'تمت إزالة الإعلان.';
        }
        throw new AppException('عملية غير معروفة.');
    }, 'admin.php');
}

$stats = AdminService::stats($user);
$users = AdminService::users($user);
$books = AdminService::books($user);

$pageTitle = 'لوحة الإدارة';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <span class="eyebrow">مدير النظام</span>
        <h1>لوحة الإدارة</h1>
        <p>متابعة الحسابات والإعلانات المنشورة في المنصة.</p>
    </div>
</div>

<div class="stats">
    <div class="stat" style="--i:0"><span class="stat-icon users"><?= icon('users', 22) ?></span><div><div class="num"><?= (int) $stats['users'] ?></div><div class="label">المستخدمون</div></div></div>
    <div class="stat" style="--i:1"><span class="stat-icon books"><?= icon('book', 22) ?></span><div><div class="num"><?= (int) $stats['books'] ?></div><div class="label">الكتب المعروضة</div></div></div>
    <div class="stat" style="--i:2"><span class="stat-icon reserved"><?= icon('bookmark', 22) ?></span><div><div class="num"><?= (int) $stats['reserved'] ?></div><div class="label">الكتب المحجوزة</div></div></div>
</div>

<div class="card">
    <div class="card-head">
        <span class="head-icon"><?= icon('users') ?></span>
        <h2>إدارة الحسابات</h2>
        <span class="count"><?= count($users) ?></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>المستخدم</th><th>البريد</th><th>الدور</th><th>الحالة</th><th>إجراء</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="muted"><?= (int) $u['user_id'] ?></td>
                    <td><div class="cell-person"><?= avatar($u['name'], 'sm') ?><?= e($u['name']) ?></div></td>
                    <td dir="ltr" class="email-cell"><?= e($u['email']) ?></td>
                    <td><span class="chip"><?= $u['role'] === 'Admin' ? 'مدير' : 'طالب' ?></span></td>
                    <td><span class="badge badge-<?= e($u['status']) ?>"><?= $u['status'] === 'Active' ? 'نشط' : 'موقوف' ?></span></td>
                    <td>
                        <?php if ($u['role'] === 'Student'): ?>
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                <?php if ($u['status'] === 'Active'): ?>
                                    <input type="hidden" name="action" value="suspend">
                                    <button class="btn btn-warning btn-sm" type="submit"><?= icon('alert', 15) ?>إيقاف المستخدم</button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="activate">
                                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('check', 15) ?>تفعيل</button>
                                <?php endif; ?>
                            </form>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <span class="head-icon"><?= icon('shelf') ?></span>
        <h2>إدارة الإعلانات</h2>
        <span class="count"><?= count($books) ?></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>الكتاب</th><th>البائع</th><th>السعر</th><th>الحالة</th><th>إجراء</th></tr></thead>
            <tbody>
            <?php foreach ($books as $b): ?>
                <tr>
                    <td class="muted"><?= (int) $b['book_id'] ?></td>
                    <td><div class="cell-book"><?= book_cover(['category_id' => $b['category_id'] ?? $b['book_id'], 'title' => $b['title']], 'thumb') ?><strong><?= e($b['title']) ?></strong></div></td>
                    <td><div class="cell-person"><?= avatar($b['seller_name'], 'sm') ?><?= e($b['seller_name']) ?></div></td>
                    <td class="nowrap"><b><?= e(number_format((float) $b['price'], 2)) ?></b> <span class="muted">دينار</span></td>
                    <td><span class="badge badge-<?= e($b['status']) ?>"><?= e(book_status_label($b['status'])) ?></span></td>
                    <td>
                        <form method="post" class="inline" onsubmit="return confirm('إزالة هذا الإعلان؟');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove_book">
                            <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                            <button class="btn btn-outline-danger btn-sm" type="submit"><?= icon('trash', 15) ?>إزالة الإعلان</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="note"><?= icon('shield') ?><span>هذه الصفحة محمية في طبقة المنطق: كل عملية تتحقق أن الدور = Admin.</span></p>
<?php require __DIR__ . '/partials/footer.php'; ?>
