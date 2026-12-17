<?php
class BookService
{
    public const CONDITIONS = ['New', 'Good', 'Acceptable'];

    private static function clean(array $d): array
    {
        $title = trim((string) ($d['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 150) {
            throw new AppException('عنوان الكتاب مطلوب (150 حرفًا كحد أقصى).');
        }
        $price = $d['price'] ?? '';
        if (!is_numeric($price) || $price < 0 || $price > 9999.99) {
            throw new AppException('السعر يجب أن يكون رقمًا بين 0 و 9999.99.');
        }
        $condition = (string) ($d['book_condition'] ?? '');
        if (!in_array($condition, self::CONDITIONS, true)) {
            throw new AppException('اختر حالة الكتاب.');
        }
        $categoryId = (int) ($d['category_id'] ?? 0);
        if (!CategoryRepository::exists($categoryId)) {
            throw new AppException('اختر تصنيفًا صحيحًا.');
        }
        return [
            'title' => $title,
            'price' => round((float) $price, 2),
            'book_condition' => $condition,
            'category_id' => $categoryId,
        ];
    }

    private static function ownBook(array $user, int $bookId, bool $forUpdate = false): array
    {
        $book = BookRepository::find($bookId, $forUpdate);
        if (!$book || $book['status'] === 'Removed') {
            throw new AppException('الكتاب غير موجود.');
        }
        if ((int) $book['seller_id'] !== (int) $user['user_id']) {
            throw new AppException('لا يمكنك تعديل أو حذف إعلان طالب آخر.');
        }
        return $book;
    }

    public static function add(?array $user, array $data): int
    {
        AuthService::requireStudent($user);
        return BookRepository::create((int) $user['user_id'], self::clean($data));
    }

    public static function update(?array $user, int $bookId, array $data): void
    {
        AuthService::requireStudent($user);
        $clean = self::clean($data);
        $book = self::ownBook($user, $bookId);
        if ($book['status'] !== 'Available') {
            throw new AppException('لا يمكن تعديل كتاب محجوز أو مباع. ألغِ الحجز أولًا.');
        }
        BookRepository::update($bookId, $clean);
    }

    public static function remove(?array $user, int $bookId): void
    {
        AuthService::requireStudent($user);
        Database::transaction(function () use ($user, $bookId) {
            $book = self::ownBook($user, $bookId, true);
            if ($book['status'] !== 'Available') {
                throw new AppException('لا يمكن حذف كتاب محجوز أو مباع. ألغِ الحجز أولًا.');
            }
            BookRepository::setStatus($bookId, 'Removed');
            RequestRepository::changeForBook($bookId, 'Pending', 'Rejected');
        });
    }

    public static function markSold(?array $user, int $bookId): void
    {
        AuthService::requireStudent($user);
        Database::transaction(function () use ($user, $bookId) {
            $book = self::ownBook($user, $bookId, true);
            if ($book['status'] !== 'Reserved') {
                throw new AppException('يمكن تأكيد البيع للكتاب المحجوز فقط.');
            }
            BookRepository::setStatus($bookId, 'Sold');
        });
    }

    public static function cancelReservation(?array $user, int $bookId): void
    {
        AuthService::requireStudent($user);
        Database::transaction(function () use ($user, $bookId) {
            $book = self::ownBook($user, $bookId, true);
            if ($book['status'] !== 'Reserved') {
                throw new AppException('هذا الكتاب غير محجوز.');
            }
            BookRepository::setStatus($bookId, 'Available');
            RequestRepository::changeForBook($bookId, 'Accepted', 'Cancelled');
        });
    }

    public static function search(string $title, ?int $categoryId): array
    {
        return BookRepository::search(trim($title), $categoryId ?: null);
    }

    public static function myBooks(array $user): array
    {
        return BookRepository::bySeller((int) $user['user_id']);
    }
}
