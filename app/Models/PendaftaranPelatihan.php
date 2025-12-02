<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class PendaftaranPelatihan extends Model
{
    use HasFactory;

    protected $table = 'pendaftaran_pelatihan';

    protected $fillable = [
        'pelatihan_id',
        'pengguna_id',
        'status_keikutsertaan',
        'status_kehadiran',
        'is_benchmark',
        'benchmark',
        'surat_tugas_path',
        'surat_tugas_disk',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan',
    ];

    protected $casts = [
        'is_benchmark'      => 'boolean',
        'diverifikasi_pada' => 'datetime',
        'created_at'        => 'datetime',
        'updated_at'        => 'datetime',
    ];

    // =======================
    // Konstanta enum (SINKRON dengan migrasi)
    // =======================

    // Keikutsertaan
    public const KEIKUTSERTAAN_BELUM_TERLAKSANA = 'belum_terlaksana';
    public const KEIKUTSERTAAN_TERLAKSANA       = 'terlaksana';
    public const KEIKUTSERTAAN_BERSERTIFIKAT    = 'bersertifikat';
    public const KEIKUTSERTAAN_TIDAK_TERLAKSANA = 'tidak_terlaksana';

    public static function statusOptions(): array
    {
        return [
            self::KEIKUTSERTAAN_BELUM_TERLAKSANA => 'Belum Terlaksana',
            self::KEIKUTSERTAAN_TERLAKSANA => 'Terlaksana',
            self::KEIKUTSERTAAN_BERSERTIFIKAT    => 'Bersertifikat',
            self::KEIKUTSERTAAN_TIDAK_TERLAKSANA => 'Tidak Terlaksana',
        ];
    }
    // Kehadiran
    public const KEHADIRAN_BELUM_VERIFIKASI = 'belum_verifikasi';
    public const KEHADIRAN_HADIR           = 'hadir';
    public const KEHADIRAN_TIDAK_HADIR     = 'tidak_hadir';

    // =======================
    // Relasi
    // =======================
    public function pelatihan()
    {
        return $this->belongsTo(Pelatihan::class, 'pelatihan_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function diverifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    // (opsional) relasi ke sertifikat kalau mau pakai
    public function sertifikat()
    {
        return $this->hasOne(Sertifikat::class, 'pelatihan_id', 'pelatihan_id')
            ->where('pengguna_id', $this->pengguna_id);
    }

    // =======================
    // Mutator sederhana (normalize string kecil semua)
    // =======================
    public function setStatusKeikutsertaanAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['status_keikutsertaan'] = null;
            return;
        }

        $val = Str::lower(trim((string) $value));

        $allowed = [
            self::KEIKUTSERTAAN_BELUM_TERLAKSANA,
            self::KEIKUTSERTAAN_TERLAKSANA,
            self::KEIKUTSERTAAN_BERSERTIFIKAT,
            self::KEIKUTSERTAAN_TIDAK_TERLAKSANA,
        ];

        $this->attributes['status_keikutsertaan'] = in_array($val, $allowed, true) ? $val : $value;
    }

    public function setStatusKehadiranAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['status_kehadiran'] = null;
            return;
        }

        $val = Str::lower(trim((string) $value));

        $allowed = [
            self::KEHADIRAN_BELUM_VERIFIKASI,
            self::KEHADIRAN_HADIR,
            self::KEHADIRAN_TIDAK_HADIR,
        ];

        $this->attributes['status_kehadiran'] = in_array($val, $allowed, true) ? $val : $value;
    }

    public function setBenchmarkAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['benchmark'] = null;
            return;
        }

        $v = preg_replace('/\s+/u', ' ', trim((string) $value));
        $this->attributes['benchmark'] = $v === '' ? null : $v;
    }

    public function setCatatanAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['catatan'] = null;
            return;
        }

        $v = preg_replace('/\s+/u', ' ', trim((string) $value));
        $this->attributes['catatan'] = $v === '' ? null : $v;
    }

    // =======================
    // Accessor kecil (kalau mau dipakai)
    // =======================
    public function getSiapUnggahSertifikatAttribute(): bool
    {
        return $this->status_keikutsertaan === self::KEIKUTSERTAAN_TERLAKSANA
            && $this->status_kehadiran === self::KEHADIRAN_HADIR;
    }

    // =======================
    // Scopes
    // =======================
    public function scopeUntukUser($query, int $userId)
    {
        return $query->where('pengguna_id', $userId);
    }

    public function scopeUntukPelatihan($query, int $pelatihanId)
    {
        return $query->where('pelatihan_id', $pelatihanId);
    }

    public function scopeStatusKeikutsertaan($query, ?string $status)
    {
        if (!$status) return $query;
        return $query->where('status_keikutsertaan', Str::lower(trim($status)));
    }

    public function scopeStatusKehadiran($query, ?string $status)
    {
        if (!$status) return $query;
        return $query->where('status_kehadiran', Str::lower(trim($status)));
    }

    public function scopeBelumVerifikasi($query)
    {
        return $query->where('status_kehadiran', self::KEHADIRAN_BELUM_VERIFIKASI);
    }

    public function scopeTerbaru($query)
    {
        return $query->orderByDesc('created_at');
    }
}
