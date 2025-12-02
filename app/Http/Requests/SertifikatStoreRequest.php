<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use App\Models\PendaftaranPelatihan;
use App\Models\Sertifikat;

class SertifikatStoreRequest extends FormRequest
{
    /**
     * Hanya pemilik akun atau Admin/LC yang boleh unggah.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) return false;

        $targetUserId = (int) ($this->input('pengguna_id') ?? 0);

        // Pemilik akun
        if ($targetUserId === (int) $user->id) {
            return true;
        }

        // Admin/LC boleh unggah untuk orang lain
        return method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin','lc']);
    }

    /**
     * Aturan validasi dasar.
     */
    public function rules(): array
    {
        return [
            'pelatihan_id'        => ['required','integer','exists:pelatihan,id'],
            'pengguna_id'         => ['required','integer','exists:users,id'],
            'nomor_sertifikat'    => ['nullable','string','max:120'],
            'tanggal_terbit'      => ['required','date'],
            'tanggal_kedaluwarsa' => ['nullable','date','after_or_equal:tanggal_terbit'],
            'berkas'              => ['required','file','mimes:pdf,jpg,jpeg,png','max:5120'], // 5 MB
            'berkas_disk'         => ['nullable','string','in:public,s3'],
            'pihak_penerbit'      => ['nullable','string','max:200'],
            'catatan'             => ['nullable','string'],
        ];
    }

    /**
     * Normalisasi input (trim/collapse spasi, default disk).
     */
    protected function prepareForValidation(): void
    {
        $collapse = function (?string $v): ?string {
            if ($v === null) return null;
            $v = preg_replace('/\s+/u', ' ', trim($v));
            return $v === '' ? null : $v;
        };

        $this->merge([
            'pelatihan_id'        => $this->filled('pelatihan_id') ? (int) $this->input('pelatihan_id') : null,
            'pengguna_id'         => $this->filled('pengguna_id')  ? (int) $this->input('pengguna_id')  : null,
            'nomor_sertifikat'    => $collapse($this->input('nomor_sertifikat')),
            'pihak_penerbit'      => $collapse($this->input('pihak_penerbit')),
            'catatan'             => $collapse($this->input('catatan')),
            'berkas_disk'         => $this->filled('berkas_disk') ? Str::lower(trim((string) $this->input('berkas_disk'))) : 'public',
            // tanggal_terbit & tanggal_kedaluwarsa cukup dibiarkan; rule 'date' akan validasi
        ]);
    }

    /**
     * Validasi lanjutan: prerequisite & duplikasi.
     */
    // public function withValidator(Validator $validator): void
    // {
    //     $validator->after(function (Validator $v) {
    //         if ($v->fails()) return;

    //         $pelatihanId = (int) $this->input('pelatihan_id');
    //         $penggunaId  = (int) $this->input('pengguna_id');

    //         // 1) Pastikan pendaftaran ada & status menunggu_sertifikat
    //         $pendaftaran = PendaftaranPelatihan::where('pelatihan_id', $pelatihanId)
    //             ->where('pengguna_id', $penggunaId)
    //             ->first();

    //         if (! $pendaftaran) {
    //             $v->errors()->add('pelatihan_id', 'Pendaftaran untuk pelatihan ini tidak ditemukan.');
    //             return;
    //         }

    //         if ($pendaftaran->status_pendaftaran !== PendaftaranPelatihan::MENUNGGU_SERTIFIKAT) {
    //             $v->errors()->add('pelatihan_id', 'Unggah ditolak: pendaftaran belum diverifikasi hadir (status tidak menunggu_sertifikat).');
    //             return;
    //         }

    //         // 2) Cek duplikasi sertifikat (pelatihan_id, pengguna_id)
    //         $exists = Sertifikat::where('pelatihan_id', $pelatihanId)
    //             ->where('pengguna_id', $penggunaId)
    //             ->exists();

    //         if ($exists) {
    //             $v->errors()->add('pelatihan_id', 'Sertifikat sudah ada untuk kombinasi pelatihan & pengguna ini.');
    //         }
    //     });
    // }

    public function messages(): array
    {
        return [
            'pelatihan_id.required'        => 'Pelatihan wajib dipilih.',
            'pelatihan_id.exists'          => 'Pelatihan tidak ditemukan.',
            'pengguna_id.required'         => 'Pengguna wajib dipilih.',
            'pengguna_id.exists'           => 'Pengguna tidak ditemukan.',
            'nomor_sertifikat.max'         => 'Nomor sertifikat maksimal 120 karakter.',
            'tanggal_terbit.required'      => 'Tanggal terbit wajib diisi.',
            'tanggal_terbit.date'          => 'Tanggal terbit tidak valid.',
            'tanggal_kedaluwarsa.date'     => 'Tanggal kedaluwarsa tidak valid.',
            'tanggal_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa harus sama atau setelah tanggal terbit.',
            'berkas.required'              => 'Berkas sertifikat wajib diunggah.',
            'berkas.file'                  => 'Berkas sertifikat tidak valid.',
            'berkas.mimes'                 => 'Format berkas harus PDF/JPG/JPEG/PNG.',
            'berkas.max'                   => 'Ukuran berkas maksimal 5 MB.',
            'berkas_disk.in'               => 'Disk tidak valid.',
            'pihak_penerbit.max'           => 'Pihak penerbit maksimal 200 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'pelatihan_id'        => 'Pelatihan',
            'pengguna_id'         => 'Pengguna',
            'nomor_sertifikat'    => 'Nomor Sertifikat',
            'tanggal_terbit'      => 'Tanggal Terbit',
            'tanggal_kedaluwarsa' => 'Tanggal Kedaluwarsa',
            'berkas'              => 'Berkas Sertifikat',
            'berkas_disk'         => 'Penyimpanan',
            'pihak_penerbit'      => 'Pihak Penerbit',
            'catatan'             => 'Catatan',
        ];
    }
}
