<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * Authentication and Role-Based Access Control.
 */
class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT u.*, r.name AS role_name, r.display_name AS role_display
             FROM users u JOIN roles r ON u.role_id = r.id
             WHERE u.email = ? AND u.status = 'Active' LIMIT 1",
            [$email]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Logger::warning('Login failed', ['email' => $email]);
            return false;
        }

        // Regenerate session ID to prevent fixation
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user_email', $user['email']);
        Session::set('user_name', $user['first_name'] . ' ' . $user['last_name']);
        Session::set('user_role', $user['role_name']);
        Session::set('user_role_id', $user['role_id']);
        Session::set('user_role_display', $user['role_display']);

        // Load and cache role permissions in session
        $permissions = $db->fetchAll(
            "SELECT p.slug FROM role_permissions rp
             JOIN permissions p ON rp.permission_id = p.id
             WHERE rp.role_id = ?",
            [$user['role_id']]
        );
        Session::set('user_permissions', array_column($permissions, 'slug'));

        // Update last login
        $db->execute("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

        Logger::info('Login successful', ['user_id' => $user['id'], 'email' => $email]);
        return true;
    }

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id'           => Session::get('user_id'),
            'email'        => Session::get('user_email'),
            'name'         => Session::get('user_name'),
            'role'         => Session::get('user_role'),
            'role_id'      => Session::get('user_role_id'),
            'role_display' => Session::get('user_role_display'),
        ];
    }

    public static function id(): ?int
    {
        return Session::get('user_id');
    }

    public static function role(): ?string
    {
        return Session::get('user_role');
    }

    public static function hasRole(array|string $roles): bool
    {
        $roles = (array) $roles;
        $currentRole = self::role();
        if ($currentRole === 'super_admin') {
            return true;
        }
        return in_array($currentRole, $roles, true);
    }

    public static function isAdmin(): bool
    {
        return self::hasRole(['admin', 'super_admin']);
    }

    /**
     * Primary RBAC check for granular permissions.
     */
    public static function can(string $permissionSlug): bool
    {
        if (!self::check()) {
            return false;
        }

        $currentRole = self::role();
        if ($currentRole === 'super_admin') {
            return true;
        }

        $cachedPerms = Session::get('user_permissions');
        if (is_array($cachedPerms)) {
            return in_array($permissionSlug, $cachedPerms, true);
        }

        $roleId = Session::get('user_role_id');
        if (!$roleId) {
            return false;
        }

        $db = Database::getInstance();
        $perms = $db->fetchAll(
            "SELECT p.slug FROM role_permissions rp
             JOIN permissions p ON rp.permission_id = p.id
             WHERE rp.role_id = ?",
            [$roleId]
        );
        $permSlugs = array_column($perms, 'slug');
        Session::set('user_permissions', $permSlugs);

        return in_array($permissionSlug, $permSlugs, true);
    }

    public static function canAny(array $permissionSlugs): bool
    {
        foreach ($permissionSlugs as $slug) {
            if (self::can($slug)) {
                return true;
            }
        }
        return false;
    }

    public static function canAll(array $permissionSlugs): bool
    {
        foreach ($permissionSlugs as $slug) {
            if (!self::can($slug)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Invalidate and refresh cached permissions from the database.
     */
    public static function refreshPermissions(?int $userId = null): void
    {
        $targetUserId = $userId ?? self::id();
        if (!$targetUserId) {
            return;
        }

        $db = Database::getInstance();
        $user = $db->fetchOne(
            "SELECT u.role_id, r.name AS role_name, r.display_name AS role_display
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.id = ?",
            [$targetUserId]
        );

        if (!$user) {
            return;
        }

        if ($targetUserId === self::id()) {
            Session::set('user_role', $user['role_name']);
            Session::set('user_role_id', $user['role_id']);
            Session::set('user_role_display', $user['role_display']);

            $permissions = $db->fetchAll(
                "SELECT p.slug FROM role_permissions rp
                 JOIN permissions p ON rp.permission_id = p.id
                 WHERE rp.role_id = ?",
                [$user['role_id']]
            );
            Session::set('user_permissions', array_column($permissions, 'slug'));
        }
    }

    /**
     * Clear cached permissions in current session so next can() forces re-fetch.
     */
    public static function clearPermissionCache(): void
    {
        Session::remove('user_permissions');
    }

    public static function logout(): void
    {
        Logger::info('User logged out', ['user_id' => self::id()]);
        Session::destroy();
    }
}

