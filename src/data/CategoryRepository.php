<?php
class CategoryRepository
{
    public static function all(): array
    {
        return Database::run('SELECT category_id, name FROM Categories ORDER BY category_id')->fetchAll();
    }

    public static function exists(int $id): bool
    {
        return (bool) Database::run('SELECT 1 FROM Categories WHERE category_id = ?', [$id])->fetchColumn();
    }
}
