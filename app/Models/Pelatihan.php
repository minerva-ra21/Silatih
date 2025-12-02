<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Carbon\Carbon;

class Pelatihan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pelatihan';

    /**
     * Kolom yang boleh di-mass-assign
     */
    protected $fillable = [
        'judul',
        'jenis',                // Pelatihan | Sertifikasi
        'tanggal_pelaksanaan',
        'moda',                 // Daring | Luring
        'lokasi',
        'deskripsi',
        'status',               // draf | dipublikasi | batal
    ];

    protected $casts = [
        'tanggal_pelaksanaan' => 'date',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
        'deleted_at'          => 'datetime',
    ];

    // =======================
    // ENUM helper (ikutik skema DB)
    // =======================

    public const JENIS_PELATIHAN   = 'Pelatihan';
    public const JENIS_SERTIFIKASI = 'Sertifikasi';

    public const MODA_DARING = 'Daring';
    public const MODA_LURING = 'Luring';

    // status di sini = status PELATIHAN (bukan status keikutsertaan user)
    public const STATUS_DRAF        = 'draf';
    public const STATUS_DIPUBLIKASI = 'dipublikasi';
    public const STATUS_BATAL       = 'batal';

    // =======================
    // Relasi
    // =======================

    /**
     * Semua pendaftaran user untuk pelatihan ini.
     * (di tabel pendaftaran_pelatihan)
     */
    public function pendaftaran()
    {
        return $this->hasMany(PendaftaranPelatihan::class, 'pelatihan_id');
    }

    /**
     * Sertifikat yang terkait dengan pelatihan ini.
     */
    public function sertifikat()
    {
        return $this->hasMany(Sertifikat::class, 'pelatihan_id');
    }

    // =======================
    // Mutator / normalisasi
    // =======================

    public function setJudulAttribute($value): void
    {
        $this->attributes['judul'] = $this->collapse($value);
    }

    public function setLokasiAttribute($value): void
    {
        $this->attributes['lokasi'] = $this->collapse($value);
    }

    public function setDeskripsiAttribute($value): void
    {
        // boleh kosong, tapi tetap kita trim
        if ($value === null) {
            $this->attributes['deskripsi'] = null;
        } else {
            $this->attributes['deskripsi'] = trim((string) $value);
        }
    }

    public function setJenisAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['jenis'] = null;
            return;
        }

        $map = [
            'pelatihan'   => self::JENIS_PELATIHAN,
            'sertifikasi' => self::JENIS_SERTIFIKASI,
        ];

        $key = Str::lower(trim((string) $value));
        $this->attributes['jenis'] = $map[$key] ?? (string) $value;
    }

    public function setModaAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['moda'] = null;
            return;
        }

        $map = [
            'daring' => self::MODA_DARING,
            'luring' => self::MODA_LURING,
        ];

        $key = Str::lower(trim((string) $value));
        $this->attributes['moda'] = $map[$key] ?? (string) $value;
    }

    public function setStatusAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['status'] = null;
            return;
        }

        $map = [
            'draf'        => self::STATUS_DRAF,
            'dipublikasi' => self::STATUS_DIPUBLIKASI,
            'batal'       => self::STATUS_BATAL,
        ];

        $key = Str::lower(trim((string) $value));
        $this->attributes['status'] = $map[$key] ?? (string) $value;
    }

    public function setTanggalPelaksanaanAttribute($value): void
    {
        // terima string 'Y-m-d' dari form → simpan apa adanya
        $this->attributes['tanggal_pelaksanaan'] = $value ? trim((string) $value) : null;
    }

    /**
     * Utility kecil buat bersih-bersih spasi berlebih.
     */
    private function collapse(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }

        $v = preg_replace('/\s+/u', ' ', trim($v)); // banyak spasi → satu
        return $v === '' ? null : $v;
    }

    // =======================
    // Helpers
    // =======================

    public function isDipublikasi(): bool
    {
        return $this->status === self::STATUS_DIPUBLIKASI;
    }

    public function isBatal(): bool
    {
        return $this->status === self::STATUS_BATAL;
    }

    /**
     * Sedang berlangsung = tanggal_pelaksanaan == hari ini
     * (Kalau suatu saat kamu mau pakai rentang, tinggal ganti logika ini)
     */
    public function getSedangBerlangsungAttribute(): bool
    {
        if (!$this->tanggal_pelaksanaan) {
            return false;
        }

        $tanggal = $this->tanggal_pelaksanaan instanceof Carbon
            ? $this->tanggal_pelaksanaan
            : Carbon::parse($this->tanggal_pelaksanaan);

        return Carbon::today()->equalTo($tanggal);
    }

    // =======================
    // Scopes (query helper)
    // =======================

    /**
     * Hanya pelatihan yang sudah dipublikasi.
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_DIPUBLIKASI);
    }

    /**
     * Pelatihan mendatang (tanggal_pelaksanaan >= hari ini / tanggal tertentu).
     */
    public function scopeMendatang($query, ?Carbon $startDate = null)
    {
        $start = ($startDate ?? Carbon::today())->toDateString();

        return $query->whereDate('tanggal_pelaksanaan', '>=', $start);
    }

    /**
     * Pencarian sederhana by judul / lokasi / deskripsi.
     */
    public function scopeCari($query, ?string $keyword)
    {
        if (!$keyword) {
            return $query;
        }

        $keyword = trim($keyword);

        return $query->where(function ($q) use ($keyword) {
            $q->where('judul', 'like', "%{$keyword}%")
              ->orWhere('lokasi', 'like', "%{$keyword}%")
              ->orWhere('deskripsi', 'like', "%{$keyword}%");
        });
    }

    /**
     * Urutan default: tanggal_pelaksanaan, lalu judul.
     */
    public function scopeUrutDefault($query)
    {
        return $query->orderBy('tanggal_pelaksanaan')->orderBy('judul');
    }
}
