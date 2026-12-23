<?php

namespace App\Models;

use CodeIgniter\Model;

class ApiKeyModel extends Model
{
    public const KEY_PREFIX = 'inv_live_';

    public const SCOPE_ASSETS_READ      = 'assets.read';
    public const SCOPE_ASSETS_CONDITION = 'assets.condition';

    /** Scope yang dapat diberikan ke key beserta labelnya di UI. */
    public const SCOPES = [
        self::SCOPE_ASSETS_READ      => 'Lihat daftar aset',
        self::SCOPE_ASSETS_CONDITION => 'Ubah kondisi aset',
    ];

    public const DEFAULT_RATE_LIMIT = 60;

    protected $table      = 'api_keys';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'name',
        'scopes',
        'key_prefix',
        'key_hash',
        'is_active',
        'expires_at',
        'rate_limit_per_minute',
        'request_quota',
        'rate_window_start',
        'rate_count',
        'request_count',
        'last_used_at',
    ];

    protected $useTimestamps = true;

    public static function parseScopes(?string $csv): array
    {
        if ($csv === null || trim($csv) === '') {
            return [];
        }

        $scopes = array_map('trim', explode(',', $csv));

        return array_values(array_unique(array_filter(
            $scopes,
            static fn (string $scope): bool => isset(self::SCOPES[$scope])
        )));
    }

    /**
     * @param list<string> $scopes
     */
    public static function normalizeScopes(array $scopes): string
    {
        $valid = array_values(array_unique(array_filter(
            $scopes,
            static fn ($scope): bool => is_string($scope) && isset(self::SCOPES[$scope])
        )));

        return implode(',', $valid);
    }

    public static function hashKey(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    /**
     * Buat pasangan key asli + prefix + hash. Key asli hanya dikembalikan
     * sekali ke pemanggil dan tidak pernah disimpan.
     *
     * @return array{plain:string, prefix:string, hash:string}
     */
    public static function makeKey(): array
    {
        $plain = self::KEY_PREFIX . bin2hex(random_bytes(20));

        return [
            'plain'  => $plain,
            'prefix' => substr($plain, 0, strlen(self::KEY_PREFIX) + 2),
            'hash'   => self::hashKey($plain),
        ];
    }
}
