<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

class SettingModel
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = Database::fetchAll('SELECT setting_key, setting_value FROM system_settings');
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        self::$cache = $map;
        return $map;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, ?string $value): void
    {
        Database::execute(
            'INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [$key, $value]
        );
        self::$cache = null;
    }

    public static function setMany(array $pairs): void
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            foreach ($pairs as $key => $value) {
                $stmt->execute([(string) $key, $value !== null ? (string) $value : null]);
            }
            $pdo->commit();
            self::$cache = null;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
