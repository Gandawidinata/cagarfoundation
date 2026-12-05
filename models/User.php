<?php
final class User
{
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByUsername(string $username): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public static function all(): array
    {
        return db()->query('SELECT id, username, full_name, role, is_active, must_change_password, last_login_at, created_at FROM users ORDER BY role, username')->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO users (username, password_hash, full_name, role, must_change_password) VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([$data['username'], password_hash($data['password'], PASSWORD_DEFAULT), $data['full_name'], $data['role']]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = db()->prepare(
            "UPDATE users SET full_name = ?, role = ?, is_active = ?, updated_at = datetime('now','localtime') WHERE id = ?"
        );
        $stmt->execute([$data['full_name'], $data['role'], $data['is_active'], $id]);
    }

    public static function setPassword(int $id, string $password, bool $mustChange = false): void
    {
        $stmt = db()->prepare(
            "UPDATE users SET password_hash = ?, must_change_password = ?, updated_at = datetime('now','localtime') WHERE id = ?"
        );
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $mustChange ? 1 : 0, $id]);
    }

    public static function activeAdminCount(): int
    {
        return (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
    }

    /** Aturan kata sandi: minimal 10 karakter, memuat huruf dan angka. */
    public static function passwordError(string $password): string
    {
        if (strlen($password) < 10) {
            return 'Kata sandi minimal 10 karakter.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'Kata sandi harus memuat huruf dan angka.';
        }
        return '';
    }
}
