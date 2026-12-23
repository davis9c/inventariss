<?php

namespace App\Models;

use CodeIgniter\Model;

class ApiKeyModel extends Model
{
    public const KEY_PREFIX = 'inv_live_';

    protected $table      = 'api_keys';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'name',
        'key_prefix',
        'key_hash',
        'is_active',
        'expires_at',
        'request_count',
        'last_used_at',
    ];

    protected $useTimestamps = true;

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
