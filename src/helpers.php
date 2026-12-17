<?php

function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    $user = AuthService::userFromSession($id ? (int) $id : null);
    if ($id && !$user) {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        flash('error', 'انتهت جلستك: هذا الحساب موقوف. تواصل مع إدارة النظام.');
    }
    return $user;
}

function require_page_role(string $role): array
{
    $user = current_user();
    if (!$user) {
        if (!isset($_SESSION['flash'])) {
            flash('error', 'سجّل الدخول أولًا.');
        }
        redirect('login.php');
    }
    if ($user['role'] !== $role) {
        flash('error', 'ليس لديك صلاحية لفتح هذه الصفحة.');
        redirect(home_page($user));
    }
    return $user;
}

function home_page(array $user): string
{
    return $user['role'] === 'Admin' ? 'admin.php' : 'books.php';
}

function handle_post(callable $action, string $back): void
{
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        flash('error', 'انتهت صلاحية النموذج، أعد المحاولة.');
        redirect($back);
    }
    try {
        $message = $action();
        flash('success', $message);
    } catch (AppException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect($back);
}

function icon(string $name, int $size = 18): string
{
    $paths = [
        'book'     => '<path d="M5 4.5h10.5a3 3 0 0 1 3 3V20H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h10.5"/>',
        'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
        'shelf'    => '<path d="M4 20h16"/><path d="M6 20V6h3v14"/><path d="M11 20V4h3v16"/><path d="M15.5 8.5l2.8-.8 2.2 12.3"/>',
        'inbox'    => '<path d="M4 13.5L6.5 6h11L20 13.5V19H4z"/><path d="M4 13.5h4.5l1.2 2.2h4.6l1.2-2.2H20"/>',
        'shield'   => '<path d="M12 3.5l7 2.8v5.4c0 4.3-2.9 7.3-7 8.8-4.1-1.5-7-4.5-7-8.8V6.3z"/><path d="M9 12l2.2 2.2L15.5 10"/>',
        'logout'   => '<path d="M14 4.5h3.5a1.5 1.5 0 0 1 1.5 1.5v12a1.5 1.5 0 0 1-1.5 1.5H14"/><path d="M9.5 8l-4 4 4 4"/><path d="M5.5 12H15"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'alert'    => '<path d="M12 4.2l8.5 15H3.5z"/><path d="M12 10v4"/><path d="M12 16.8v.2"/>',
        'plus'     => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'edit'     => '<path d="M4.5 19.5h4l10-10-4-4-10 10z"/><path d="M13 7l4 4"/>',
        'trash'    => '<path d="M5 7h14"/><path d="M10 7V4.5h4V7"/><path d="M7 7l1 12.5h8L17 7"/>',
        'users'    => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3.5 19.5c.4-3 2.7-5 5.5-5s5.1 2 5.5 5"/><path d="M15.5 5.5a3 3 0 0 1 0 6"/><path d="M17.5 14.8c1.7.6 2.8 2.3 3 4.7"/>',
        'bookmark' => '<path d="M7 4h10v16l-5-3.8L7 20z"/>',
        'send'     => '<path d="M20 4L4 11l6.5 2.5L13 20z"/><path d="M20 4l-9.5 9.5"/>',
        'close'    => '<path d="M6.5 6.5l11 11"/><path d="M17.5 6.5l-11 11"/>',
        'mail'     => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
        'clock'    => '<circle cx="12" cy="12" r="8"/><path d="M12 7.5V12l3 2"/>',
        'tag'      => '<path d="M4 4h7l9 9-7 7-9-9z"/><circle cx="8" cy="8" r="1.3"/>',
        'sold'     => '<circle cx="12" cy="12" r="8"/><path d="M8.5 12.2l2.4 2.4 4.6-4.8"/>',
        'home'     => '<path d="M4 11l8-6.5 8 6.5"/><path d="M6.5 9.5V19.5h11V9.5"/><path d="M10 19.5v-5h4v5"/>',
        'arrow'    => '<path d="M19 12H5"/><path d="M10 7l-5 5 5 5"/>',
        'user'     => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 19.5c.6-3.6 3.4-6 7-6s6.4 2.4 7 6"/>',
        'phone'    => '<path d="M6.5 4h3l1.5 4-2 1.3a10 10 0 0 0 5.7 5.7L16 13l4 1.5v3a2 2 0 0 1-2 2A15 15 0 0 1 4.5 6a2 2 0 0 1 2-2z"/>',
        'undo'     => '<path d="M9 7L5 11l4 4"/><path d="M5 11h9a5 5 0 0 1 0 10h-2"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}

function avatar(string $name, string $class = ''): string
{
    $letter = mb_substr(trim($name), 0, 1);
    $hue = abs(crc32($name)) % 6;
    return '<span class="avatar avatar-' . $hue . ' ' . e($class) . '" aria-hidden="true">' . e($letter) . '</span>';
}

function book_cover(array $book, string $size = ''): string
{
    $tone = ((int) $book['category_id']) % 6;
    $category = $book['category_name'] ?? '';
    return '<div class="cover cover-' . $tone . ' ' . e($size) . '" aria-hidden="true">'
        . '<span class="cover-cat">' . e($category) . '</span>'
        . '<span class="cover-title">' . e($book['title']) . '</span>'
        . '<span class="cover-rule"></span></div>';
}

function nav_link(string $href, string $label, string $iconName): string
{
    $active = basename($_SERVER['SCRIPT_NAME'] ?? '') === $href ? ' active' : '';
    return '<a class="nav-link' . $active . '" href="' . e($href) . '">' . icon($iconName, 17) . '<span>' . e($label) . '</span></a>';
}

function condition_label(string $c): string
{
    return ['New' => 'جديد', 'Good' => 'جيد', 'Acceptable' => 'مقبول'][$c] ?? $c;
}

function book_status_label(string $s): string
{
    return ['Available' => 'متاح', 'Reserved' => 'محجوز', 'Sold' => 'مباع', 'Removed' => 'محذوف'][$s] ?? $s;
}

function request_status_label(string $s): string
{
    return ['Pending' => 'معلّق', 'Accepted' => 'مقبول', 'Rejected' => 'مرفوض', 'Cancelled' => 'ملغى'][$s] ?? $s;
}
