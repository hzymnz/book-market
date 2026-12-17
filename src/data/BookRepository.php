<?php
class BookRepository
{
    public static function find(int $id, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM Books WHERE book_id = ?' . ($forUpdate ? ' FOR UPDATE' : '');
        $row = Database::run($sql, [$id])->fetch();
        return $row ?: null;
    }

    public static function create(int $sellerId, array $d): int
    {
        Database::run(
            "INSERT INTO Books (seller_id, category_id, title, price, book_condition, status)
             VALUES (?, ?, ?, ?, ?, 'Available')",
            [$sellerId, $d['category_id'], $d['title'], $d['price'], $d['book_condition']]
        );
        return (int) Database::get()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        Database::run(
            'UPDATE Books SET category_id = ?, title = ?, price = ?, book_condition = ? WHERE book_id = ?',
            [$d['category_id'], $d['title'], $d['price'], $d['book_condition'], $id]
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE Books SET status = ? WHERE book_id = ?', [$status, $id]);
    }

    public static function search(string $title, ?int $categoryId, int $limit = 100): array
    {
        $sql = "SELECT b.*, c.name AS category_name, u.name AS seller_name
                FROM Books b
                JOIN Categories c ON c.category_id = b.category_id
                JOIN Users u ON u.user_id = b.seller_id
                WHERE b.status IN ('Available', 'Reserved')";
        $params = [];
        if ($title !== '') {
            $sql .= " AND b.title LIKE ?";
            $params[] = '%' . addcslashes($title, '%_\\') . '%';
        }
        if ($categoryId) {
            $sql .= ' AND b.category_id = ?';
            $params[] = $categoryId;
        }
        $sql .= ' ORDER BY b.book_id DESC LIMIT ' . (int) $limit;
        return Database::run($sql, $params)->fetchAll();
    }

    public static function bySeller(int $sellerId): array
    {
        return Database::run(
            "SELECT b.*, c.name AS category_name FROM Books b
             JOIN Categories c ON c.category_id = b.category_id
             WHERE b.seller_id = ? AND b.status <> 'Removed'
             ORDER BY b.book_id DESC",
            [$sellerId]
        )->fetchAll();
    }

    public static function allListed(): array
    {
        return Database::run(
            "SELECT b.*, u.name AS seller_name, c.name AS category_name FROM Books b
             JOIN Users u ON u.user_id = b.seller_id
             JOIN Categories c ON c.category_id = b.category_id
             WHERE b.status <> 'Removed' ORDER BY b.book_id DESC"
        )->fetchAll();
    }

    public static function countListed(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM Books WHERE status <> 'Removed'")->fetchColumn();
    }

    public static function countByStatus(string $status): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM Books WHERE status = ?', [$status])->fetchColumn();
    }
}
