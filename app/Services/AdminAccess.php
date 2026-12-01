<?php
namespace App\Services;

/** Explicit server-side permissions, shared with navigation. */
class AdminAccess
{
    public const ROLES = [
        'super_admin' => 'Super administrator',
        'administrator' => 'Administrator',
        'editor' => 'Content editor',
        'media_editor' => 'Media editor',
        'seo_manager' => 'SEO manager',
        'operations' => 'Import & operations manager',
    ];

    public static function allows($user, string $path): bool
    {
        if (!$user || !$user->is_admin || !$user->admin_active) return false;
        $path = trim($path, '/');
        $parts = explode('/', $path);
        if (($parts[0] ?? '') !== 'admin') return false;
        $module = $parts[1] ?? '';
        $role = $user->admin_role;
        if (!isset(self::ROLES[$role ?? ''])) return false;
        if (in_array($module, ['', 'logout', 'account'], true)) return true;
        if ($role === 'super_admin') return true;
        if ($role === 'administrator') return $module !== 'users';
        return in_array($module, match ($role) {
            'editor' => ['content','entries','entries-bulk','entries-export','content-health','media','submissions','categories','guides','missions'],
            'media_editor' => ['media'],
            'seo_manager' => ['seo','seo-audit','health'],
            'operations' => ['sources','imports'],
            default => [],
        }, true);
    }
}
