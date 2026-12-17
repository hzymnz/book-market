<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();
$user = current_user();

$contact = AuthService::adminContact();
$subject = rawurlencode('كتابي: مشكلة في حسابي');
$telLink = preg_replace('/[^0-9+]/', '', $contact['phone']);

$pageTitle = 'تواصل معنا';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <span class="eyebrow">الدعم</span>
        <h1>تواصل مع الإدارة</h1>
        <p>عندك مشكلة في حسابك، أو أُوقف حسابك، أو مشكلة في إعلان أو طلب؟ تواصل مع إدارة النظام مباشرة.</p>
    </div>
</div>

<div class="contact-grid">
    <div class="card contact-box">
        <span class="contact-icon"><?= icon('mail', 28) ?></span>
        <h2>البريد الإلكتروني</h2>
        <p class="contact-value" dir="ltr"><?= e($contact['email']) ?></p>
        <a class="btn btn-primary" href="mailto:<?= e($contact['email']) ?>?subject=<?= $subject ?>"><?= icon('send', 16) ?>راسل الإدارة</a>
    </div>

    <div class="card contact-box">
        <span class="contact-icon phone"><?= icon('phone', 28) ?></span>
        <h2>رقم الهاتف</h2>
        <p class="contact-value" dir="ltr"><?= e($contact['phone']) ?></p>
        <a class="btn btn-navy" href="tel:<?= e($telLink) ?>"><?= icon('phone', 16) ?>اتصل الآن</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <ul class="ticks">
            <li><?= icon('check') ?><span>عند المراسلة اكتب <b>إيميل حسابك الجامعي</b> ووصفًا واضحًا للمشكلة حتى تتمكن الإدارة من مراجعتها.</span></li>
            <li><?= icon('check') ?><span>إذا أُوقف حسابك لن تستطيع تسجيل الدخول، لكن هذه الصفحة متاحة لك دائمًا.</span></li>
            <li><?= icon('check') ?><span>مدير النظام هو من يستطيع إعادة تفعيل الحساب أو مراجعة الإعلانات المخالفة.</span></li>
        </ul>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
