<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class PelatihanUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi akses diatur via middleware role (admin/lc)
        return true;
    }

    public function rules(): array
    {
        $pel = $this->route('pelatihan');
        $id  = is_object($pel) ? ($pel->id ?? null) : $pel; // dukung model binding atau id mentah

        return [
            'kode'            => [
                'sometimes','string','max:50',
                Rule::unique('pelatihan', 'kode')->ignore($id),
            ],
            'judul'           => ['sometimes','string','max:200'],
            'jenis'           => ['sometimes','in:Pelatihan,Sertifikasi'],
            'moda'            => ['sometimes','in:Daring,Luring,Hibrida'],
            'penyelenggara'   => ['sometimes','string','max:200'],
            'pengumuman'      => ['sometimes','nullable','string'],
            'deskripsi'       => ['sometimes','nullable','string'],
            'tanggal_pelaksanaan'   => ['sometimes','nullable','date'],
            'tanggal_selesai' => ['sometimes','nullable','date','after_or_equal:tanggal_pelaksanaan'],
            'status'          => ['sometimes','in:draf,dipublikasi,selesai,batal'],
            'lokasi_umum'     => ['sometimes','nullable','string','max:200'],
        ];
    }

    /**
     * Normalisasi input agar konsisten dengan enum & format penyimpanan.
     */
    protected function prepareForValidation(): void
    {
        $collapse = function (?string $v): ?string {
            if ($v === null) return null;
            $v = trim(preg_replace('/\s+/u', ' ', $v)); // collapse whitespace
            return $v === '' ? null : $v;
        };

        $mapJenis = [
            'pelatihan'   => 'Pelatihan',
            'sertifikasi' => 'Sertifikasi',
        ];
        $mapModa = [
            'daring'  => 'Daring',
            'luring'  => 'Luring',
            'hibrida' => 'Hibrida',
        ];
        $mapStatus = [
            'draf'        => 'draf',
            'dipublikasi' => 'dipublikasi',
            'selesai'     => 'selesai',
            'batal'       => 'batal',
        ];

        // Ambil nilai input mentah
        $jenis  = $this->input('jenis');
        $moda   = $this->input('moda');
        $status = $this->input('status');

        $this->merge([
            // Hanya normalisasi jika ada di payload (update = partial)
            'kode'          => $this->has('kode')          ? Str::upper(trim((string) $this->input('kode'))) : $this->input('kode'),
            'judul'         => $this->has('judul')         ? $collapse($this->input('judul'))               : $this->input('judul'),
            'penyelenggara' => $this->has('penyelenggara') ? $collapse($this->input('penyelenggara'))       : $this->input('penyelenggara'),
            'lokasi_umum'   => $this->has('lokasi_umum')   ? $collapse($this->input('lokasi_umum'))         : $this->input('lokasi_umum'),
            'jenis'         => $this->has('jenis')  ? ($jenis  ? ($mapJenis[Str::lower($jenis)]   ?? $jenis)  : $jenis)  : $this->input('jenis'),
            'moda'          => $this->has('moda')   ? ($moda   ? ($mapModa[Str::lower($moda)]     ?? $moda)   : $moda)   : $this->input('moda'),
            'status'        => $this->has('status') ? ($status ? ($mapStatus[Str::lower($status)] ?? $status) : $status) : $this->input('status'),
        ]);
    }

    public function messages(): array
    {
        return [
            'kode.unique'                   => 'Kode pelatihan sudah digunakan.',
            'jenis.in'                      => 'Jenis harus Pelatihan atau Sertifikasi.',
            'moda.in'                       => 'Moda harus Daring, Luring, atau Hibrida.',
            'tanggal_selesai.after_or_equal'=> 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'status.in'                     => 'Status harus salah satu: draf, dipublikasi, selesai, atau batal.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kode'            => 'Kode',
            'judul'           => 'Judul',
            'jenis'           => 'Jenis',
            'moda'            => 'Moda',
            'penyelenggara'   => 'Penyelenggara',
            'pengumuman'      => 'Pengumuman',
            'deskripsi'       => 'Deskripsi',
            'tanggal_pelaksanaan'   => 'Tanggal Pelaksanaan',
            'tanggal_selesai' => 'Tanggal Selesai',
            'status'          => 'Status',
            'lokasi_umum'     => 'Lokasi',
        ];
    }
}
