<?php
class AdminService
{
    public static function stats(?array $admin): array
    {
        AuthService::requireAdmin($admin);
        return [
            'users'    => UserRepository::count(),
            'books'    => BookRepository::countListed(),
            'reserved' => BookRepository::countByStatus('Reserved'),
        ];
    }

    public static function users(?array $admin): array
    {
        AuthService::requireAdmin($admin);
        return UserRepository::all();
    }

    public static function books(?array $admin): array
    {
        AuthService::requireAdmin($admin);
        return BookRepository::allListed();
    }

    public static function setUserStatus(?array $admin, int $userId, string $status): void
    {
        AuthService::requireAdmin($admin);
        if (!in_array($status, ['Active', 'Suspended'], true)) {
            throw new AppException('حالة غير صحيحة.');
        }
        $target = UserRepository::findById($userId);
        if (!$target) {
            throw new AppException('المستخدم غير موجود.');
        }
        if ($target['role'] === 'Admin') {
            throw new AppException('لا يمكن تعديل حالة حساب مدير.');
        }
        UserRepository::setStatus($userId, $status);
    }

    public static function removeBook(?array $admin, int $bookId): void
    {
        AuthService::requireAdmin($admin);
        Database::transaction(function () use ($bookId) {
            $book = BookRepository::find($bookId, true);
            if (!$book || $book['status'] === 'Removed') {
                throw new AppException('الإعلان غير موجود.');
            }
            BookRepository::setStatus($bookId, 'Removed');
            RequestRepository::changeForBook($bookId, 'Pending', 'Rejected');
            RequestRepository::changeForBook($bookId, 'Accepted', 'Cancelled');
        });
    }
}
