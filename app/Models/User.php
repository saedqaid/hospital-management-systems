<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Database;
use PDO;
use PDOStatement;

class User extends Model
{
    /**
     * Database table associated with the model
     */
    protected string $table = 'users';

    /**
     * Helper to get PDO instance
     */
    protected function getPdo(): PDO
    {
        $db = $this->db ?? Database::getInstance();

        if (method_exists($db, 'getConnection')) {
            $conn = $db->getConnection();
            if ($conn instanceof PDO) {
                return $conn;
            }
        }

        if (method_exists($db, 'getPdo')) {
            $conn = $db->getPdo();
            if ($conn instanceof PDO) {
                return $conn;
            }
        }

        if ($db instanceof PDO) {
            return $db;
        }

        if (isset($db->pdo) && $db->pdo instanceof PDO) {
            return $db->pdo;
        }

        if (isset($db->connection) && $db->connection instanceof PDO) {
            return $db->connection;
        }

        return $db;
    }

    /**
     * Find user(s) along with their role details
     *
     * @param int|null $id When null, returns all users with roles; otherwise returns single user
     * @return array|null
     */
    public function findWithRole(?int $id = null)
    {
        $sql = "SELECT u.*, 
                       r.name AS role_name, 
                       r.display_name AS role_display_name, 
                       r.description AS role_description
                FROM {$this->table} u
                LEFT JOIN roles r ON u.role_id = r.id";

        if ($id !== null) {
            $sql .= " WHERE u.id = :id LIMIT 1";
            $pdo = $this->getPdo();
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user !== false ? $user : null;
        }

        $sql .= " ORDER BY u.id DESC";
        $pdo = $this->getPdo();
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a user by email, optionally excluding a specific user ID
     */
    public function findByEmail(string $email, ?int $excludeId = null): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email";
        $params = ['email' => $email];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $sql .= " LIMIT 1";
        $pdo = $this->getPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user !== false ? $user : null;
    }

    /**
     * Get all available system roles
     */
    public function getAllRoles(): array
    {
        $pdo = $this->getPdo();
        $stmt = $pdo->query("SELECT * FROM roles ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Insert a new user into the database
     */
    public function createUser(array $data): int
    {
        $pdo = $this->getPdo();
        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ":{$f}", $fields);

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->table,
            implode(', ', $fields),
            implode(', ', $placeholders)
        );

        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing user in the database
     */
    public function updateUser(int $id, array $data): bool
    {
        $pdo = $this->getPdo();
        $setClauses = [];
        $params = ['id' => $id];

        foreach ($data as $field => $value) {
            $setClauses[] = "{$field} = :{$field}";
            $params[$field] = $value;
        }

        $sql = sprintf(
            "UPDATE %s SET %s WHERE id = :id",
            $this->table,
            implode(', ', $setClauses)
        );

        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }
}
