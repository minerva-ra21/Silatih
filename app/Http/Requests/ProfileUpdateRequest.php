<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Cukup pastikan pengguna sudah terautentikasi
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id ?? null;

        return [
            'nama' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'nomor_badge' => [
                'required', 'string', 'max:30',
                Rule::unique('users', 'nomor_badge')->ignore($userId),
            ],
            'departemen_id' => ['nullable', 'integer', 'exists:departemen,id'],
            'jabatan_id'    => ['nullable', 'integer', 'exists:jabatan,id'],
            'avatar'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'        => 'Nama wajib diisi.',
            'email.required'       => 'Email wajib diisi.',
            'email.email'          => 'Format email tidak valid.',
            'email.unique'         => 'Email sudah digunakan.',
            'nomor_badge.required' => 'Nomor badge wajib diisi.',
            'nomor_badge.unique'   => 'Nomor badge sudah digunakan.',
            'avatar.mimes'         => 'Avatar harus berupa gambar (jpg, jpeg, png, webp).',
            'avatar.max'           => 'Ukuran avatar maksimal 2MB.',
        ];
    }
}
