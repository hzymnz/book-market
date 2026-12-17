<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();
$user = require_page_role('Student');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post(function () use ($user) {
        $id = (int) ($_POST['request_id'] ?? 0);
        switch ($_POST['action'] ?? '') {
            case 'accept':
                RequestService::accept($user, $id);
                return 'تم قبول الطلب: الكتاب محجوز الآن ورُفضت باقي الطلبات المعلّقة.';
            case 'reject':
                RequestService::reject($user, $id);
                return 'تم رفض الطلب.';
            case 'cancel':
                RequestService::cancel($user, $id);
                return 'تم إلغاء طلبك.';
        }
        throw new AppException('عملية غير معروفة.');
    }, 'requests.php');
}

$incoming = RequestService::incoming($user);
$outgoing = RequestService::outgoing($user);

function request_button(int $id, string $action, string $label, string $class, string $iconName = ''): string
{
    return '<form method="post" class="inline">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="request_id" value="' . $id . '">'
        . '<button class="btn btn-sm ' . e($class) . '" type="submit">' . ($iconName ? icon($iconName, 15) : '') . e($label) . '</button></form>';
}

function request_book_cell(array $r): string
{
    $cover = book_cover(['category_id' => $r['book_id'], 'title' => $r['title']], 'thumb');
    return '<div class="cell-book">' . $cover . '<div><strong>' . e($r['title']) . '</strong>'
        . '<span class="muted">' . e(number_format((float) $r['price'], 2)) . ' دينار</span></div></div>';
}
function request_contact_cell(array $r): string
{
    return $r['contact_email']
        ? '<span class="contact">' . icon('mail', 15) . e($r['contact_email']) . '</span>'
        : '<span class="locked">' . icon('clock', 15) . 'يظهر بعد القبول</span>';
}

$pageTitle = 'طلبات الشراء';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <span class="eyebrow">البيع والشراء</span>
        <h1>طلبات الشراء</h1>
        <p>الطلبات التي وصلتك على كتبك، والطلبات التي أرسلتها لغيرك.</p>
    </div>
</div>

<div class="note">
    <?= icon('check') ?>
    <span>قبول الطلب يحجز الكتاب ويرفض باقي الطلبات المعلّقة عليه تلقائيًا، ويظهر إيميل الطرفين للتواصل.</span>
</div>

<div class="card">
    <div class="card-head">
        <span class="head-icon"><?= icon('inbox') ?></span>
        <h2>الطلبات الواردة (كبائع)</h2>
        <span class="count"><?= count($incoming) ?></span>
    </div>
    <?php if (!$incoming): ?>
        <div class="empty">
            <span class="empty-icon"><?= icon('inbox', 26) ?></span>
            <strong>لا توجد طلبات على كتبك.</strong>
            عندما يطلب أحد الطلاب كتابك سيظهر طلبه هنا.
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>الكتاب</th><th>المشتري</th><th>التاريخ</th><th>الحالة</th><th>التواصل</th><th>إجراءات</th></tr></thead>
            <tbody>
            <?php foreach ($incoming as $r): ?>
                <tr>
                    <td><?= request_book_cell($r) ?></td>
                    <td><div class="cell-person"><?= avatar($r['other_name'], 'sm') ?><?= e($r['other_name']) ?></div></td>
                    <td class="muted nowrap"><?= e($r['created_at']) ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(request_status_label($r['status'])) ?></span></td>
                    <td><?= request_contact_cell($r) ?></td>
                    <td>
                        <div class="actions">
                        <?php if ($r['status'] === 'Pending' && $r['book_status'] === 'Available'): ?>
                            <?= request_button((int) $r['request_id'], 'accept', 'قبول (حجز الكتاب)', 'btn-primary', 'check') ?>
                            <?= request_button((int) $r['request_id'], 'reject', 'رفض', 'btn-danger', 'close') ?>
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

<div class="card">
    <div class="card-head">
        <span class="head-icon"><?= icon('send') ?></span>
        <h2>طلباتي الصادرة (كمشتري)</h2>
        <span class="count"><?= count($outgoing) ?></span>
    </div>
    <?php if (!$outgoing): ?>
        <div class="empty">
            <span class="empty-icon"><?= icon('send', 26) ?></span>
            <strong>لم ترسل أي طلب بعد.</strong>
            <a href="books.php">تصفح الكتب</a> واطلب ما تحتاجه.
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>الكتاب</th><th>البائع</th><th>التاريخ</th><th>الحالة</th><th>التواصل</th><th>إجراءات</th></tr></thead>
            <tbody>
            <?php foreach ($outgoing as $r): ?>
                <tr>
                    <td><?= request_book_cell($r) ?></td>
                    <td><div class="cell-person"><?= avatar($r['other_name'], 'sm') ?><?= e($r['other_name']) ?></div></td>
                    <td class="muted nowrap"><?= e($r['created_at']) ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(request_status_label($r['status'])) ?></span></td>
                    <td><?= request_contact_cell($r) ?></td>
                    <td>
                        <div class="actions">
                        <?php if ($r['status'] === 'Pending'): ?>
                            <?= request_button((int) $r['request_id'], 'cancel', 'إلغاء الطلب', 'btn-outline', 'undo') ?>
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
<?php require __DIR__ . '/partials/footer.php'; ?>
