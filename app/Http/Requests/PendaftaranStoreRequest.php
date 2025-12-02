<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PendaftaranStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi akses sudah dijaga via middleware 'auth' (dan role di controller jika perlu)
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Normalisasi input agar bersih & konsisten.
     */
    protected function prepareForValidation(): void
    {
        $normalize = function (?string $v): ?string {
            if ($v === null) return null;

            // Hilangkan karakter kontrol (kecuali \n dan \r jika ingin dipertahankan)
            $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);

            // Trim + collapse spasi beruntun
            $v = trim(preg_replace('/\s+/u', ' ', $v));

            return $v === '' ? null : $v;
        };

        if ($this->has('catatan')) {
            $this->merge([
                'catatan' => $normalize($this->input('catatan')),
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max'    => 'Catatan maksimal 2000 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan' => 'Catatan',
        ];
    }
}
