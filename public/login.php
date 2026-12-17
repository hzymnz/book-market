<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();

$user = current_user();
if ($user) {
    redirect(home_page($user));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        flash('error', 'انتهت صلاحية النموذج، أعد المحاولة.');
        redirect('login.php');
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'login') {
            $logged = AuthService::login($_POST['email'] ?? '', $_POST['password'] ?? '');
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $logged['user_id'];
            redirect(home_page($logged));
        }
        if ($action === 'register') {
            AuthService::register($_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '');
            flash('success', 'تم إنشاء الحساب بنجاح، سجّل الدخول الآن.');
            redirect('login.php');
        }
    } catch (AppException $ex) {
        flash('error', $ex->getMessage());
        redirect($action === 'register' ? 'login.php?tab=register' : 'login.php');
    }
    redirect('login.php');
}

$tab = ($_GET['tab'] ?? '') === 'register' ? 'register' : 'login';
$domain = Database::config()['email_domain'];
$pageTitle = $tab === 'register' ? 'إنشاء حساب' : 'تسجيل الدخول';
$mainClass = 'container auth-page';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
    <aside class="auth-art">
        <span class="eyebrow">منصة كتابي</span>
        <h1>كتب مساقاتك عند زملائك، وكتبك القديمة لها من يحتاجها.</h1>
        <p>منصة لطلاب جامعة آل البيت لبيع الكتب الجامعية المستعملة وشرائها.</p>
        <ul class="auth-points">
            <li><?= icon('shield') ?> التسجيل بالبريد الجامعي فقط</li>
            <li><?= icon('bookmark') ?> يُحجز الكتاب لك فور قبول طلبك</li>
            <li><?= icon('mail') ?> بريد البائع يظهر بعد القبول للتواصل</li>
        </ul>
        <div class="auth-illustration" aria-hidden="true">
            <svg viewBox="0 0 360 150" fill="none">
                <rect x="0" y="134" width="360" height="10" rx="3" fill="#0F2F38"/>
                <rect x="22" y="44" width="30" height="90" rx="3" fill="#D9B26F"/>
                <rect x="27" y="58" width="20" height="3" rx="1.5" fill="#143B47" opacity=".5"/>
                <rect x="56" y="30" width="26" height="104" rx="3" fill="#E9E1D0"/>
                <rect x="86" y="54" width="34" height="80" rx="3" fill="#A45A3B"/>
                <rect x="92" y="66" width="22" height="3" rx="1.5" fill="#fff" opacity=".5"/>
                <rect x="124" y="38" width="22" height="96" rx="3" fill="#66763A"/>
                <rect x="150" y="62" width="30" height="72" rx="3" fill="#2F5A8C"/>
                <g transform="rotate(-14 214 134)"><rect x="194" y="50" width="26" height="86" rx="3" fill="#6A4C7A"/></g>
                <rect x="246" y="102" width="92" height="16" rx="3" fill="#D9B26F"/>
                <rect x="252" y="86" width="80" height="16" rx="3" fill="#E9E1D0"/>
                <rect x="244" y="118" width="96" height="16" rx="3" fill="#A45A3B"/>
                <circle cx="300" cy="40" r="22" fill="#D9B26F" opacity=".18"/>
                <path d="M290 72c6-10 14-14 24-12" stroke="#D9B26F" stroke-width="2" stroke-linecap="round" opacity=".7"/>
            </svg>
        </div>
    </aside>

    <section class="auth-form">
        <h2><?= $tab === 'register' ? 'أنشئ حساب طالب' : 'أهلًا بعودتك' ?></h2>
        <p class="lead"><?= $tab === 'register' ? 'حساب واحد تبيع به وتشتري.' : 'سجّل دخولك لمتابعة كتبك وطلباتك.' ?></p>

        <div class="tabs">
            <a href="login.php" class="<?= $tab === 'login' ? 'active' : '' ?>">تسجيل الدخول</a>
            <a href="login.php?tab=register" class="<?= $tab === 'register' ? 'active' : '' ?>">إنشاء حساب</a>
        </div>

        <?php if ($tab === 'login'): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">
                <div class="field">
                    <label for="email">البريد الجامعي</label>
                    <div class="input-icon"><?= icon('mail') ?><input id="email" name="email" type="email" placeholder="name@<?= e($domain) ?>" dir="ltr" required></div>
                </div>
                <div class="field">
                    <label for="password">كلمة المرور</label>
                    <input id="password" name="password" type="password" placeholder="••••••••" required>
                </div>
                <button class="btn btn-primary btn-block" type="submit">دخول</button>
            </form>
            <p class="auth-help"><?= icon('mail', 16) ?>مشكلة في حسابك أو حسابك موقوف؟ <a href="contact.php">تواصل مع الإدارة</a></p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="register">
                <div class="field">
                    <label for="name">الاسم الكامل</label>
                    <input id="name" name="name" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="remail">البريد الجامعي</label>
                    <div class="input-icon"><?= icon('mail') ?><input id="remail" name="email" type="email" placeholder="name@<?= e($domain) ?>" dir="ltr" required></div>
                    <p class="field-hint">التسجيل متاح بالإيميل الجامعي فقط: <bdi dir="ltr">@<?= e($domain) ?></bdi></p>
                </div>
                <div class="field">
                    <label for="rpassword">كلمة المرور</label>
                    <input id="rpassword" name="password" type="password" minlength="6" required>
                    <p class="field-hint">6 أحرف على الأقل.</p>
                </div>
                <button class="btn btn-primary btn-block" type="submit">إنشاء حساب طالب</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
