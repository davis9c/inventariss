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
                static fn ($b) => $b->select('id, name, key_prefix, is_active, expires_at, request_count, last_used_at, created_at'),
                ['name', 'key_prefix'],
                [
                    0 => 'name',
                    1 => 'key_prefix',
                    2 => 'is_active',
                    3 => 'request_count',
                    4 => 'expires_at',
                    5 => 'last_used_at',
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
            'name'         => $data['name'],
            'key_prefix'   => $key['prefix'],
            'key_hash'     => $key['hash'],
            'is_active'    => 1,
            'expires_at'   => $data['expires_at'],
            'request_count' => 0,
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
            ->select('id, name, is_active, expires_at, request_count, last_used_at')
            ->find($id);

        if (! $row) {
            return $this->respondError('API Key tidak ditemukan.', 404);
        }

        $row['expires_at_input'] = date('Y-m-d\TH:i', strtotime($row['expires_at']));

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
            'name'       => $data['name'],
            'expires_at' => $data['expires_at'],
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
     * @return array{name?:string, expires_at?:string, errors?:array<string,string>}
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

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        return [
            'name'       => $name,
            'expires_at' => date('Y-m-d H:i:s', $ts),
        ];
    }
}
