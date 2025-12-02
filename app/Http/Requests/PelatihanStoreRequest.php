<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PelatihanStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses dibatasi via middleware role (admin / lc) di route
        return true;
    }

    public function rules(): array
    {
        return [
            'judul'                => ['required', 'string', 'max:200'],
            'jenis'                => ['required', 'in:Pelatihan,Sertifikasi'],
            'tanggal_pelaksanaan'  => ['required', 'date'],
            'moda'                 => ['required', 'in:Daring,Luring'],
            'lokasi'               => ['required', 'string', 'max:200'],
            'deskripsi'            => ['nullable', 'string'],
            'status'               => ['nullable', 'in:draf,dipublikasi,batal'],
        ];
    }

    /**
     * Normalisasi input agar konsisten dengan enum & format penyimpanan.
     */
    protected function prepareForValidation(): void
    {
        $collapse = function (?string $v): ?string {
            if ($v === null) {
                return null;
            }
            // Trim + collapse whitespace (spasi beruntun → satu spasi)
            $v = trim(preg_replace('/\s+/u', ' ', $v));
            return $v === '' ? null : $v;
        };

        // Mapping enum case-insensitive
        $mapJenis = [
            'pelatihan'   => 'Pelatihan',
            'sertifikasi' => 'Sertifikasi',
        ];

        $mapModa = [
            'daring' => 'Daring',
            'luring' => 'Luring',
        ];

        $mapStatus = [
            'draf'        => 'draf',
            'dipublikasi' => 'dipublikasi',
            'batal'       => 'batal',
        ];

        $jenis   = $this->input('jenis');
        $moda    = $this->input('moda');
        $status  = $this->input('status');

        $deskripsi = $this->input('deskripsi');
        if ($deskripsi === null || trim((string) $deskripsi) === '') {
            // default deskripsi jika tidak diisi
            $deskripsi = 'Pelatihan peningkatan kompetensi karyawan';
        }

        $this->merge([
            'judul'               => $collapse($this->input('judul')),
            'lokasi'              => $collapse($this->input('lokasi')),
            'deskripsi'           => trim((string) $deskripsi),
            'jenis'               => $jenis
                ? ($mapJenis[Str::lower($jenis)] ?? $jenis)
                : null,
            'moda'                => $moda
                ? ($mapModa[Str::lower($moda)] ?? $moda)
                : null,
            // jika status tidak diisi, fallback ke 'draf'
            'status'              => $status
                ? ($mapStatus[Str::lower($status)] ?? $status)
                : 'draf',
        ]);
    }

    public function messages(): array
    {
        return [
            'judul.required'               => 'Nama pelatihan wajib diisi.',
            'jenis.required'               => 'Jenis pelatihan wajib diisi.',
            'jenis.in'                     => 'Jenis harus Pelatihan atau Sertifikasi.',
            'tanggal_pelaksanaan.required' => 'Tanggal pelaksanaan wajib diisi.',
            'tanggal_pelaksanaan.date'     => 'Format tanggal pelaksanaan tidak valid.',
            'moda.required'                => 'Moda pelatihan wajib diisi.',
            'moda.in'                      => 'Moda harus Daring atau Luring.',
            'lokasi.required'              => 'Lokasi pelatihan wajib diisi.',
            'lokasi.max'                   => 'Lokasi maksimal 200 karakter.',
            'status.in'                    => 'Status harus salah satu: draf, dipublikasi, atau batal.',
        ];
    }

    public function attributes(): array
    {
        return [
            'judul'               => 'Nama Pelatihan',
            'jenis'               => 'Jenis Pelatihan',
            'tanggal_pelaksanaan' => 'Tanggal Pelaksanaan',
            'moda'                => 'Moda Pelatihan',
            'lokasi'              => 'Lokasi',
            'deskripsi'           => 'Deskripsi Pelatihan',
            'status'              => 'Status Pelatihan',
        ];
    }
}
