<?php
class Category
{
    public static function all(): array
    {
        return Database::all('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id=c.id) AS event_count FROM categories c ORDER BY c.name');
    }
    public static function find(int $id): ?array { return Database::one('SELECT * FROM categories WHERE id=?', [$id]); }
    public static function nameTaken(string $n, int $except = 0): bool { return (bool)Database::value('SELECT 1 FROM categories WHERE name=? AND id<>?', [$n, $except]); }
    public static function create(string $n, string $d): int { return Database::insert('INSERT INTO categories (name,description) VALUES (?,?)', [$n, $d ?: null]); }
    public static function update(int $id, string $n, string $d): void { Database::exec('UPDATE categories SET name=?, description=? WHERE id=?', [$n, $d ?: null, $id]); }
    public static function delete(int $id): void { Database::exec('DELETE FROM categories WHERE id=?', [$id]); }
}
