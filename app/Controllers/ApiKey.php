<?php

namespace App\Controllers;

use App\Models\ApiKeyModel;

/**
 * Manajemen API Key — khusus Super Admin.
 * Key asli hanya ditampilkan sekali saat dibuat; database menyimpan hash.
 */
class ApiKey extends BaseController
{
    protected ApiKeyModel $apiKeyModel;

    public function __construct()
    {
        $this->apiKeyModel = new ApiKeyModel();
    }

    public function index()
    {
        if ($this->request->getGet('format') === 'json') {
            if ($denied = $this->requireSuperAdmin()) {
                return $denied;
            }

            return $this->respondAjax($this->datatableResponse(
                'api_keys',
                static fn ($b) => $b->select('id, name, scopes, key_prefix, is_active, expires_at, rate_limit_per_minute, request_quota, request_count, last_used_at, created_at'),
                ['name', 'key_prefix', 'scopes'],
                [
                    0 => 'name',
                    1 => 'key_prefix',
                    2 => 'scopes',
                    3 => 'rate_limit_per_minute',
                    4 => 'request_count',
                    5 => 'is_active',
                    6 => 'expires_at',
                    7 => 'last_used_at',
                ],
                'created_at',
                'DESC'
            ));
        }

        if ($denied = $this->requireSuperAdmin()) {
            return $denied;
        }

        return view('api_keys/index', [
            'title' => 'API Key',
        ]);
    }

    public function store()
    {
        if ($denied = $this->requireSuperAdmin()) {
            return $denied;
        }

        $isAjax = $this->request->isAJAX();
        $data   = $this->validatedInput();

        if (is_array($data['errors'] ?? null) && $data['errors'] !== []) {
            if ($isAjax) {
                return $this->respondErrors('Data tidak valid.', $data['errors']);
            }

            return redirect()->back()->withInput()->with('errors', $data['errors']);
        }

        $key = ApiKeyModel::makeKey();

        $this->apiKeyModel->insert([
            'name'                  => $data['name'],
            'scopes'                => $data['scopes'],
            'key_prefix'            => $key['prefix'],
            'key_hash'              => $key['hash'],
            'is_active'             => 1,
            'expires_at'            => $data['expires_at'],
            'rate_limit_per_minute' => $data['rate_limit_per_minute'],
            'request_quota'         => $data['request_quota'],
            'rate_count'            => 0,
            'request_count'         => 0,
        ]);

        if ($isAjax) {
            return $this->respondSuccess('API Key berhasil dibuat. Salin key sekarang — nilainya tidak akan ditampilkan lagi.', [
                'id'         => $this->apiKeyModel->getInsertID(),
                'name'       => $data['name'],
                'expires_at' => $data['expires_at'],
                'key'        => $key['plain'],
            ]);
        }

        return redirect()->to('/api-keys')
            ->with('success', 'API Key berhasil dibuat.')
            ->with('new_api_key', $key['plain']);
    }

    public function data($id)
    {
        if ($denied = $this->requireSuperAdmin()) {
            return $denied;
        }

        $row = $this->apiKeyModel
            ->select('id, name, scopes, is_active, expires_at, rate_limit_per_minute, request_quota, request_count, last_used_at')
            ->find($id);

        if (! $row) {
            return $this->respondError('API Key tidak ditemukan.', 404);
        }

        $row['expires_at_input'] = date('Y-m-d\TH:i', strtotime($row['expires_at']));
        $row['scopes_list']      = ApiKeyModel::parseScopes($row['scopes']);

        return $this->respondAjax($row);
    }

    public function update($id)
    {
        if ($denied = $this->requireSuperAdmin()) {
            return $denied;
        }

        $isAjax = $this->request->isAJAX();

        if (! $this->apiKeyModel->find($id)) {
            if ($isAjax) {
                return $this->respondError('API Key tidak ditemukan.', 404);
            }

            return redirect()->to('/api-keys')->with('error', 'API Key tidak ditemukan.');
        }

        $data = $this->validatedInput();

        if (is_array($data['errors'] ?? null) && $data['errors'] !== []) {
            if ($isAjax) {
                return $this->respondErrors('Data tidak valid.', $data['errors']);
            }

            return redirect()->back()->withInput()->with('errors', $data['errors']);
        }

        $this->apiKeyModel->update($id, [
            'name'                  => $data['name'],
            'expires_at'            => $data['expires_at'],
            'scopes'                => $data['scopes'],
            'rate_limit_per_minute' => $data['rate_limit_per_minute'],
            'request_quota'         => $data['request_quota'],
        ]);

        if ($isAjax) {
            return $this->respondSuccess('API Key berhasil diperbarui.');
        }

        return redirect()->to('/api-keys')->with('success', 'API Key berhasil diperbarui.');
    }

    public function toggle($id)
    {
        if ($denied = $this->requireSuperAdmin()) {
            return $denied;
        }

        $row = $this->apiKeyModel->find($id);

        if (! $row) {
            return $this->respondError('API Key tidak ditemukan.', 404);
        }

        $newStatus = (int) $row['is_active'] === 1 ? 0 : 1;
        $this->apiKeyModel->update($id, ['is_active' => $newStatus]);

        return $this->respondSuccess(
            $newStatus === 1 ? 'API Key diaktifkan.' : 'API Key dinonaktifkan.',
            ['is_active' => $newStatus]
        );
    }

    public function delete($id)
    {
        if ($denied = $this->requireSuperAdmin()) {
            return $denied;
        }

        $row = $this->apiKeyModel->find($id);

        if (! $row) {
            return $this->respondError('API Key tidak ditemukan.', 404);
        }

        $this->apiKeyModel->delete($id);

        return $this->respondSuccess('API Key berhasil dihapus.');
    }

    /**
     * @return array{name?:string, expires_at?:string, scopes?:string,
     *               rate_limit_per_minute?:int, request_quota?:?int,
     *               errors?:array<string,string>}
     */
    private function validatedInput(): array
    {
        $errors = [];

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama wajib diisi (maksimal 100 karakter).';
        }

        $expiresRaw = trim((string) $this->request->getPost('expires_at'));
        $ts = $expiresRaw !== '' ? strtotime($expiresRaw) : false;

        if ($ts === false) {
            $errors['expires_at'] = 'Masa berlaku wajib diisi dengan tanggal yang valid.';
        } elseif ($ts <= time()) {
            $errors['expires_at'] = 'Masa berlaku harus setelah waktu sekarang.';
        }

        $scopesRaw = $this->request->getPost('scopes');
        $scopesRaw = is_array($scopesRaw) ? $scopesRaw : [];
        $scopes = array_values(array_unique(array_filter($scopesRaw, 'is_string')));

        if ($scopes === []) {
            $errors['scopes'] = 'Pilih minimal satu scope.';
        } elseif (array_diff($scopes, array_keys(ApiKeyModel::SCOPES)) !== []) {
            $errors['scopes'] = 'Scope tidak dikenal.';
        }

        $rateRaw = trim((string) $this->request->getPost('rate_limit_per_minute'));
        $rate = $rateRaw === '' ? ApiKeyModel::DEFAULT_RATE_LIMIT : filter_var(
            $rateRaw,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($rate === false) {
            $errors['rate_limit_per_minute'] = 'Rate limit harus berupa bilangan bulat minimal 1.';
        }

        $quotaRaw = trim((string) $this->request->getPost('request_quota'));
        $quota = null;
        if ($quotaRaw !== '') {
            $quota = filter_var($quotaRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($quota === false) {
                $errors['request_quota'] = 'Kuota harus berupa bilangan bulat minimal 1, atau kosongkan untuk tanpa batas.';
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        return [
            'name'                  => $name,
            'expires_at'            => date('Y-m-d H:i:s', $ts),
            'scopes'                => ApiKeyModel::normalizeScopes($scopes),
            'rate_limit_per_minute' => (int) $rate,
            'request_quota'         => $quota,
        ];
    }
}
