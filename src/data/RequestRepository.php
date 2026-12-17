<?php
class RequestRepository
{
    public static function find(int $id, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM PurchaseRequests WHERE request_id = ?' . ($forUpdate ? ' FOR UPDATE' : '');
        $row = Database::run($sql, [$id])->fetch();
        return $row ?: null;
    }

    public static function create(int $buyerId, int $bookId): int
    {
        Database::run("INSERT INTO PurchaseRequests (buyer_id, book_id, status) VALUES (?, ?, 'Pending')", [$buyerId, $bookId]);
        return (int) Database::get()->lastInsertId();
    }

    public static function hasPending(int $buyerId, int $bookId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM PurchaseRequests WHERE buyer_id = ? AND book_id = ? AND status = 'Pending'",
            [$buyerId, $bookId]
        )->fetchColumn();
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE PurchaseRequests SET status = ? WHERE request_id = ?', [$status, $id]);
    }

    public static function rejectOtherPending(int $bookId, int $exceptRequestId): int
    {
        return Database::run(
            "UPDATE PurchaseRequests SET status = 'Rejected'
             WHERE book_id = ? AND status = 'Pending' AND request_id <> ?",
            [$bookId, $exceptRequestId]
        )->rowCount();
    }

    public static function changeForBook(int $bookId, string $from, string $to): int
    {
        return Database::run(
            'UPDATE PurchaseRequests SET status = ? WHERE book_id = ? AND status = ?',
            [$to, $bookId, $from]
        )->rowCount();
    }

    public static function incoming(int $sellerId): array
    {
        return Database::run(
            "SELECT r.*, b.title, b.price, b.status AS book_status,
                    u.name AS other_name, u.email AS other_email
             FROM PurchaseRequests r
             JOIN Books b ON b.book_id = r.book_id
             JOIN Users u ON u.user_id = r.buyer_id
             WHERE b.seller_id = ?
             ORDER BY r.request_id DESC",
            [$sellerId]
        )->fetchAll();
    }

    public static function outgoing(int $buyerId): array
    {
        return Database::run(
            "SELECT r.*, b.title, b.price, b.status AS book_status,
                    u.name AS other_name, u.email AS other_email
             FROM PurchaseRequests r
             JOIN Books b ON b.book_id = r.book_id
             JOIN Users u ON u.user_id = b.seller_id
             WHERE r.buyer_id = ?
             ORDER BY r.request_id DESC",
            [$buyerId]
        )->fetchAll();
    }
}
