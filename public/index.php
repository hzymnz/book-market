<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();

$user = current_user();
$latest = array_slice(BookService::search('', null), 0, 4);
$categories = CategoryRepository::all();
$other = array_values(array_filter($categories, fn ($c) => $c['name'] === 'أخرى'));
$main = array_values(array_filter($categories, fn ($c) => $c['name'] !== 'أخرى'));
$homeCategories = array_merge(array_slice($main, 0, 4), $other);

if (!$user) {
    $mainBtn = ['login.php?tab=register', 'أنشئ حسابك مجانًا'];
    $altBtn  = ['login.php', 'لديّ حساب، دخول'];
} elseif ($user['role'] === 'Admin') {
    $mainBtn = ['admin.php', 'لوحة الإدارة'];
    $altBtn  = null;
} else {
    $mainBtn = ['books.php', 'تصفح الكتب'];
    $altBtn  = ['my_books.php', 'اعرض كتابًا للبيع'];
}

$slides = [
    ['img' => 'slide-1.jpg', 'eyebrow' => 'منصة كتابي', 'verse' => true,
     'title' => '﴿وَتَعَاوَنُوا عَلَى الْبِرِّ وَالتَّقْوَىٰ ۖ وَلَا تَعَاوَنُوا عَلَى الْإِثْمِ وَالْعُدْوَانِ﴾',
     'ref'   => '[المائدة: 2]',
     'text'  => 'منصة لطلاب آل البيت لبيع الكتب الجامعية المستعملة وشرائها بسعر أقل وخطوات أبسط.'],
    ['img' => 'slide-2.jpg', 'eyebrow' => 'للبائع',
     'title' => 'أنهيت المساق؟ دع كتابك يكمل رحلته.',
     'text'  => 'عنوان، تصنيف، حالة، وسعر… وإعلانك جاهز في أقل من دقيقة.'],
    ['img' => 'slide-3.jpg', 'eyebrow' => 'للمشتري',
     'title' => 'ليش تشتريه جديد؟ أنت أولى بالفرق.',
     'text'  => 'ابحث، اطلب، وبمجرد موافقة البائع يُحجز الكتاب باسمك.'],
    ['img' => 'slide-4.jpg', 'eyebrow' => 'مجتمع موثوق',
     'title' => 'من الطلاب… وإلى الطلاب فقط.',
     'text'  => 'التسجيل بالبريد الجامعي، والإدارة تتابع كل إعلان.'],
];

$pageTitle = 'الرئيسية';
$mainClass = 'landing';
$bodyClass = 'has-hero';
require __DIR__ . '/partials/header.php';
?>

<section class="hero" data-slider aria-roledescription="carousel" aria-label="تعريف بالمنصة">
    <?php foreach ($slides as $i => $s): ?>
        <div class="slide<?= $i === 0 ? ' is-active' : '' ?>" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
            <div class="slide-img" style="background-image:url('assets/img/<?= e($s['img']) ?>')"></div>
            <div class="slide-inner">
                <span class="slide-eyebrow"><?= e($s['eyebrow']) ?></span>
                <h2 class="slide-title<?= !empty($s['verse']) ? ' verse' : '' ?>"><?= e($s['title']) ?></h2>
                <?php if (!empty($s['ref'])): ?><span class="slide-ref"><?= e($s['ref']) ?></span><?php endif; ?>
                <p class="slide-text"><?= e($s['text']) ?></p>
                <div class="slide-cta">
                    <a class="btn btn-primary btn-lg" href="<?= e($mainBtn[0]) ?>"><?= e($mainBtn[1]) ?> <?= icon('arrow') ?></a>
                    <?php if ($altBtn): ?>
                        <a class="btn btn-glass btn-lg" href="<?= e($altBtn[0]) ?>"><?= e($altBtn[1]) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <button class="hero-arrow prev" type="button" aria-label="الشريحة السابقة"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 6l6 6-6 6"/></svg></button>
    <button class="hero-arrow next" type="button" aria-label="الشريحة التالية"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"/></svg></button>

    <div class="hero-dots" role="tablist">
        <?php foreach ($slides as $i => $s): ?>
            <button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" aria-label="الشريحة <?= $i + 1 ?>"><span></span></button>
        <?php endforeach; ?>
    </div>

    <a class="hero-scroll" href="#how" aria-label="انزل للمزيد"><span></span></a>
</section>

<section class="section" id="how">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow">كيف تعمل المنصة</span>
            <h2>لا وسيط ولا تعقيد… من طالب لطالب</h2>
        </div>
        <div class="steps">
            <div class="step reveal" style="--i:0">
                <span class="step-icon"><?= icon('user', 26) ?></span>
                <h3>سجّل</h3>
                <p>ببريدك الجامعي، وبحساب واحد تبيع وتشتري.</p>
            </div>
            <div class="step reveal" style="--i:1">
                <span class="step-icon"><?= icon('plus', 26) ?></span>
                <h3>اعرض</h3>
                <p>أضف كتابك بسعره وحالته، ويظهر فورًا لكل الطلاب.</p>
            </div>
            <div class="step reveal" style="--i:2">
                <span class="step-icon"><?= icon('send', 26) ?></span>
                <h3>اطلب</h3>
                <p>ابحث عن كتاب مساقك واطلبه، وعند قبول البائع يُحجز لك ويظهر بريده للتواصل.</p>
            </div>
        </div>
    </div>
</section>

<section class="section feature">
    <div class="wrap feature-grid">
        <div class="feature-photo reveal">
            <img src="assets/img/section-study.jpg" alt="طلاب في قاعة دراسة" loading="lazy">
            <div class="feature-badge"><?= icon('bookmark', 20) ?> يُحجز الكتاب لمشترٍ واحد فقط</div>
        </div>
        <div class="feature-text reveal" style="--i:1">
            <span class="eyebrow">لماذا كتابي؟</span>
            <h2>ليش تخلّيه عندك؟… غيرك محتاجه</h2>
            <ul class="ticks">
                <li><?= icon('check') ?><span><b>أوفر للمشتري:</b> كتب مستعملة بحالة جيدة بسعر يحدده زميلك.</span></li>
                <li><?= icon('check') ?><span><b>أسهل للبائع:</b> تصلك الطلبات في صفحة واحدة، تقبل منها ما يناسبك.</span></li>
                <li><?= icon('check') ?><span><b>بلا فوضى:</b> قبول طلب واحد يحجز الكتاب ويرفض بقية الطلبات تلقائيًا.</span></li>
                <li><?= icon('check') ?><span><b>خصوصية:</b> البريد لا يظهر إلا بعد قبول الطلب.</span></li>
            </ul>
        </div>
    </div>
</section>

<?php if ($latest): ?>
<section class="section section-alt">
    <div class="wrap">
        <div class="section-head row reveal">
            <div>
                <span class="eyebrow">وصل حديثًا</span>
                <h2>أحدث الكتب المعروضة</h2>
            </div>
            <a class="link-more" href="books.php">كل الكتب <?= icon('arrow', 16) ?></a>
        </div>
        <div class="book-grid">
            <?php foreach ($latest as $i => $b): ?>
                <article class="book-card reveal" style="--i:<?= $i ?>">
                    <div class="book-shelf"><?= book_cover($b) ?></div>
                    <div class="book-body">
                        <h3 class="book-title"><?= e($b['title']) ?></h3>
                        <div class="book-meta">
                            <span class="chip"><?= e($b['category_name']) ?></span>
                            <span class="chip"><?= e(condition_label($b['book_condition'])) ?></span>
                        </div>
                        <div class="book-foot">
                            <span class="price"><?= e(number_format((float) $b['price'], 2)) ?><small>د.أ</small></span>
                            <span class="badge badge-<?= e($b['status']) ?>"><?= e(book_status_label($b['status'])) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" id="cats">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow">التصنيفات</span>
            <h2>تصفح حسب تخصصك</h2>
        </div>
        <div class="cat-grid">
            <?php foreach ($homeCategories as $i => $c): ?>
                <a class="cat-card cover-<?= ((int) $c['category_id']) % 6 ?> reveal" style="--i:<?= $i ?>" href="books.php?cat=<?= (int) $c['category_id'] ?>">
                    <?= icon('book', 24) ?>
                    <span><?= e($c['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-band" style="background-image:url('assets/img/slide-2.jpg')">
    <div class="wrap reveal">
        <h2>كتب الفصل الماضي؟</h2>
        <p>شخص ما يبحث عنها الآن.</p>
        <a class="btn btn-primary btn-lg" href="<?= $user ? e($mainBtn[0]) : 'login.php?tab=register' ?>"><?= $user ? e($mainBtn[1]) : 'ابدأ الآن' ?> <?= icon('arrow') ?></a>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
