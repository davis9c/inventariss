<?php

namespace App\Filters;

use App\Models\ApiKeyModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiKeyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $plainKey = trim($request->getHeaderLine('X-API-Key'));

        if ($plainKey === '') {
            return $this->deny('API Key wajib dikirim melalui header X-API-Key.');
        }

        $requiredScopes = [];
        foreach ((array) $arguments as $argument) {
            foreach (explode(',', (string) $argument) as $scope) {
                $scope = trim($scope);
                if ($scope !== '') {
                    $requiredScopes[] = $scope;
                }
            }
        }

        $db = db_connect();
        $db->transBegin();

        try {
            // Kunci baris key supaya cek limit/quota dan increment tidak balapan.
            $sql = $db->table('api_keys')
                ->where('key_hash', ApiKeyModel::hashKey($plainKey))
                ->getCompiledSelect() . ' FOR UPDATE';
            $key = $db->query($sql)->getRowArray();

            if (! $key) {
                $db->transRollback();

                return $this->deny('API Key tidak valid.');
            }

            if (! (int) $key['is_active']) {
                $db->transRollback();

                return $this->deny('API Key tidak aktif.');
            }

            $now = date('Y-m-d H:i:s');
            if ($key['expires_at'] < $now) {
                $db->transRollback();

                return $this->deny('API Key sudah kedaluwarsa.');
            }

            $keyScopes = ApiKeyModel::parseScopes($key['scopes']);
            if (array_diff($requiredScopes, $keyScopes) !== []) {
                $db->transRollback();

                return $this->deny('API Key tidak memiliki scope untuk endpoint ini.', 403);
            }

            if ($key['request_quota'] !== null
                && (int) $key['request_count'] >= (int) $key['request_quota']) {
                $db->transRollback();

                return $this->deny('Kuota request API Key sudah habis.', 429);
            }

            $limit = (int) ($key['rate_limit_per_minute'] ?? ApiKeyModel::DEFAULT_RATE_LIMIT);
            $windowStart = $key['rate_window_start'];
            $windowTs = $windowStart !== null ? strtotime($windowStart) : false;
            $resetWindow = $windowTs === false || ($windowTs + 60) <= time();

            $windowTs = $resetWindow ? time() : $windowTs;
            $windowCount = $resetWindow ? 0 : (int) $key['rate_count'];

            if (! $resetWindow && $windowCount >= $limit) {
                $retryAfter = max(1, ($windowTs + 60) - time());
                $db->transRollback();

                return $this->deny(
                    'Rate limit terlampaui. Maksimal ' . $limit . ' request per menit.',
                    429,
                    ['Retry-After' => (string) $retryAfter]
                );
            }

            $db->table('api_keys')
                ->where('id', $key['id'])
                ->update([
                    'request_count'     => (int) $key['request_count'] + 1,
                    'last_used_at'      => $now,
                    'rate_window_start' => $resetWindow ? $now : $windowStart,
                    'rate_count'        => $windowCount + 1,
                ]);

            $db->transCommit();

            return null;
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[ApiKeyFilter] ' . $e->getMessage());

            return $this->deny('Gagal memproses API Key.', 500);
        }
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
    }

    private function deny(
        string $message,
        int $status = 401,
        array $headers = []
    ): ResponseInterface {
        $response = service('response')
            ->setStatusCode($status)
            ->setJSON([
                'status'  => false,
                'message' => $message,
            ]);

        foreach ($headers as $name => $value) {
            $response->setHeader($name, $value);
        }

        return $response;
    }
}
