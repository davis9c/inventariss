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

        $key = (new ApiKeyModel())
            ->where('key_hash', ApiKeyModel::hashKey($plainKey))
            ->first();

        if (! $key) {
            return $this->deny('API Key tidak valid.');
        }

        if (! (int) $key['is_active']) {
            return $this->deny('API Key tidak aktif.');
        }

        $now = date('Y-m-d H:i:s');
        if ($key['expires_at'] < $now) {
            return $this->deny('API Key sudah kedaluwarsa.');
        }

        // Counter atomik supaya request paralel tidak saling menimpa.
        db_connect()->table('api_keys')
            ->where('id', $key['id'])
            ->set('request_count', 'request_count + 1', false)
            ->set('last_used_at', $now)
            ->update();

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
    }

    private function deny(string $message): ResponseInterface
    {
        return service('response')
            ->setStatusCode(401)
            ->setJSON([
                'status'  => false,
                'message' => $message,
            ]);
    }
}
