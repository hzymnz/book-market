<?php
class AuthService
{
    public static function register(string $name, string $email, string $password): int
    {
        $name  = trim($name);
        $email = strtolower(trim($email));
        $domain = Database::config()['email_domain'];

        if ($name === '' || mb_strlen($name) > 100) {
            throw new AppException('الاسم مطلوب (100 حرف كحد أقصى).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new AppException('صيغة البريد الإلكتروني غير صحيحة.');
        }
        if (!str_ends_with($email, '@' . $domain)) {
            throw new AppException(self::domainMessage());
        }
        if (strlen($password) < 6) {
            throw new AppException('كلمة المرور يجب أن تكون 6 أحرف على الأقل.');
        }
        if (UserRepository::findByEmail($email)) {
            throw new AppException('هذا البريد الإلكتروني مسجّل مسبقًا.');
        }
        return UserRepository::createStudent($name, $email, password_hash($password, PASSWORD_DEFAULT));
    }

    public static function domainMessage(): string
    {
        $domain = Database::config()['email_domain'];
        return "التسجيل متاح بالإيميل الجامعي فقط، مثل: \u{2066}name@{$domain}\u{2069}";
    }

    public static function login(string $email, string $password): array
    {
        $user = UserRepository::findByEmail(strtolower(trim($email)));
        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new AppException('البريد الإلكتروني أو كلمة المرور غير صحيحة.');
        }
        if ($user['status'] === 'Suspended') {
            throw new AppException('هذا الحساب موقوف. تواصل مع إدارة النظام.');
        }
        return $user;
    }

    public static function adminContact(): array
    {
        return [
            'email' => UserRepository::adminEmail() ?? '',
            'phone' => (string) (Database::config()['admin_phone'] ?? ''),
        ];
    }

    public static function userFromSession(?int $userId): ?array
    {
        if (!$userId) {
            return null;
        }
        $user = UserRepository::findById($userId);
        if (!$user || $user['status'] !== 'Active') {
            return null;
        }
        return $user;
    }

    public static function requireStudent(?array $user): void
    {
        if (!$user || $user['role'] !== 'Student' || $user['status'] !== 'Active') {
            throw new AppException('هذه العملية متاحة للطلاب فقط.');
        }
    }

    public static function requireAdmin(?array $user): void
    {
        if (!$user || $user['role'] !== 'Admin' || $user['status'] !== 'Active') {
            throw new AppException('هذه العملية متاحة لمدير النظام فقط.');
        }
    }
}
