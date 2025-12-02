<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifikasiKehadiranRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses dibatasi di route/middleware (role: lc/admin)
        return true;
    }

    public function rules(): array
    {
        return [
            'hadir' => ['required', 'boolean'],
        ];
    }

    /**
     * Normalisasi input boolean agar konsisten:
     * - "true"/"false", "1"/"0", "on"/"off" -> bool
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('hadir')) {
            $val = $this->input('hadir');

            // filter_var dengan FILTER_VALIDATE_BOOLEAN mengubah berbagai representasi ke bool
            $bool = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            // Jika gagal diparse (nilai aneh), biarkan nilai asli supaya rule 'boolean' yang menangkap error
            if ($bool !== null) {
                $this->merge(['hadir' => $bool]);
            }
        }
    }

    public function messages(): array
    {
        return [
            'hadir.required' => 'Status kehadiran wajib dipilih.',
            'hadir.boolean'  => 'Status kehadiran tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'hadir' => 'Status Kehadiran',
        ];
    }
}
