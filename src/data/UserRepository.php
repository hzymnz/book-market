<?php
class UserRepository
{
    public static function findByEmail(string $email): ?array
    {
        $row = Database::run('SELECT * FROM Users WHERE email = ?', [$email])->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $row = Database::run('SELECT * FROM Users WHERE user_id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public static function createStudent(string $name, string $email, string $hash): int
    {
        Database::run(
            "INSERT INTO Users (name, email, password_hash, role, status) VALUES (?, ?, ?, 'Student', 'Active')",
            [$name, $email, $hash]
        );
        return (int) Database::get()->lastInsertId();
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE Users SET status = ? WHERE user_id = ?', [$status, $id]);
    }

    public static function all(): array
    {
        return Database::run('SELECT user_id, name, email, role, status FROM Users ORDER BY user_id')->fetchAll();
    }

    public static function count(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM Users')->fetchColumn();
    }

    public static function adminEmail(): ?string
    {
        $email = Database::run("SELECT email FROM Users WHERE role = 'Admin' ORDER BY user_id LIMIT 1")->fetchColumn();
        return $email ?: null;
    }
}
