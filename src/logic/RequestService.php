<?php
class RequestService
{
    public static int $testDelayMs = 0;

    public static function send(?array $user, int $bookId): int
    {
        AuthService::requireStudent($user);
        return Database::transaction(function () use ($user, $bookId) {
            $book = BookRepository::find($bookId, true);
            if (!$book || $book['status'] === 'Removed') {
                throw new AppException('الكتاب غير موجود.');
            }
            if ((int) $book['seller_id'] === (int) $user['user_id']) {
                throw new AppException('لا يمكنك طلب شراء كتابك.');
            }
            if ($book['status'] !== 'Available') {
                throw new AppException('هذا الكتاب غير متاح للطلب.');
            }
            if (RequestRepository::hasPending((int) $user['user_id'], $bookId)) {
                throw new AppException('لديك طلب معلّق على هذا الكتاب مسبقًا.');
            }
            return RequestRepository::create((int) $user['user_id'], $bookId);
        });
    }

    public static function accept(?array $user, int $requestId): void
    {
        AuthService::requireStudent($user);
        Database::transaction(function () use ($user, $requestId) {
            $request = RequestRepository::find($requestId);
            if (!$request) {
                throw new AppException('الطلب غير موجود.');
            }
            $book = BookRepository::find((int) $request['book_id'], true);
            if ((int) $book['seller_id'] !== (int) $user['user_id']) {
                throw new AppException('لا يمكنك الرد على طلب ليس على كتابك.');
            }
            if (self::$testDelayMs > 0) {
                usleep(self::$testDelayMs * 1000);
            }
            $request = RequestRepository::find($requestId, true);
            if ($request['status'] !== 'Pending') {
                throw new AppException('هذا الطلب لم يعد معلّقًا.');
            }
            if ($book['status'] !== 'Available') {
                throw new AppException('الكتاب محجوز مسبقًا لطلب آخر.');
            }
            RequestRepository::setStatus($requestId, 'Accepted');
            BookRepository::setStatus((int) $book['book_id'], 'Reserved');
            RequestRepository::rejectOtherPending((int) $book['book_id'], $requestId);
        });
    }

    public static function reject(?array $user, int $requestId): void
    {
        AuthService::requireStudent($user);
        Database::transaction(function () use ($user, $requestId) {
            $request = RequestRepository::find($requestId, true);
            if (!$request) {
                throw new AppException('الطلب غير موجود.');
            }
            $book = BookRepository::find((int) $request['book_id']);
            if ((int) $book['seller_id'] !== (int) $user['user_id']) {
                throw new AppException('لا يمكنك الرد على طلب ليس على كتابك.');
            }
            if ($request['status'] !== 'Pending') {
                throw new AppException('هذا الطلب لم يعد معلّقًا.');
            }
            RequestRepository::setStatus($requestId, 'Rejected');
        });
    }

    public static function cancel(?array $user, int $requestId): void
    {
        AuthService::requireStudent($user);
        Database::transaction(function () use ($user, $requestId) {
            $request = RequestRepository::find($requestId, true);
            if (!$request) {
                throw new AppException('الطلب غير موجود.');
            }
            if ((int) $request['buyer_id'] !== (int) $user['user_id']) {
                throw new AppException('لا يمكنك إلغاء طلب طالب آخر.');
            }
            if ($request['status'] !== 'Pending') {
                throw new AppException('يمكن إلغاء الطلبات المعلّقة فقط.');
            }
            RequestRepository::setStatus($requestId, 'Cancelled');
        });
    }

    public static function incoming(array $user): array
    {
        return self::hideEmails(RequestRepository::incoming((int) $user['user_id']));
    }

    public static function outgoing(array $user): array
    {
        return self::hideEmails(RequestRepository::outgoing((int) $user['user_id']));
    }

    private static function hideEmails(array $rows): array
    {
        foreach ($rows as &$row) {
            $row['contact_email'] = $row['status'] === 'Accepted' ? $row['other_email'] : null;
            unset($row['other_email']);
        }
        return $rows;
    }
}
