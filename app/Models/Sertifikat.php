<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

/**
 * @property int $pelatihan_id
 * @property int $pengguna_id
 * @property string|null $nomor_sertifikat
 * @property Carbon $tanggal_terbit
 * @property Carbon|null $tanggal_kedaluwarsa
 * @property string $berkas_path
 * @property string $berkas_disk
 * @property string $status
 * @property string $kode_verifikasi
 * @property string|null $pihak_penerbit
 * @property string|null $catatan
 *
 * @property-read string $berkas_url
 * @property-read bool   $sudah_kedaluwarsa
 * @property-read bool   $valid_untuk_verifikasi
 */
class Sertifikat extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sertifikat';

    protected $fillable = [
        'pelatihan_id','pengguna_id','nomor_sertifikat','tanggal_terbit','tanggal_kedaluwarsa',
        'berkas_path','berkas_disk','status','kode_verifikasi','pihak_penerbit','catatan',
    ];

    protected $casts = [
        'tanggal_terbit'       => 'date',
        'tanggal_kedaluwarsa'  => 'date',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
        'deleted_at'           => 'datetime',
    ];

    // ENUM status
    public const MENUNGGU = 'menunggu_verifikasi';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK   = 'ditolak';

    /*
    |--------------------------------------------------------------------------
    | Booting
    |--------------------------------------------------------------------------
    */
    protected static function booted(): void
    {
        // Pastikan kode_verifikasi selalu terisi
        static::creating(function (self $m) {
            if (empty($m->kode_verifikasi)) {
                $m->kode_verifikasi = (string) Str::uuid();
            }
            // Default disk
            if (empty($m->berkas_disk)) {
                $m->berkas_disk = 'public';
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */
    public function pelatihan()
    {
        return $this->belongsTo(Pelatihan::class, 'pelatihan_id');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /**
     * Relasi ke pendaftaran berbasis pasangan kolom (pelatihan_id & pengguna_id).
     */
    public function pendaftaran()
    {
        return $this->hasOne(PendaftaranPelatihan::class, 'pengguna_id', 'pengguna_id')
            ->whereColumn('pendaftaran_pelatihan.pelatihan_id', 'sertifikat.pelatihan_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Mutator / Normalisasi
    |--------------------------------------------------------------------------
    */
    public function setStatusAttribute($value): void
    {
        if ($value === null) { $this->attributes['status'] = null; return; }
        $map = [
            'menunggu_verifikasi' => self::MENUNGGU,
            'disetujui'           => self::DISETUJUI,
            'ditolak'             => self::DITOLAK,
        ];
        $key = Str::lower(trim((string) $value));
        $this->attributes['status'] = $map[$key] ?? (string) $value;
    }

    public function setNomorSertifikatAttribute($value): void
    {
        $this->attributes['nomor_sertifikat'] = $this->collapse($value);
    }

    public function setPihakPenerbitAttribute($value): void
    {
        $this->attributes['pihak_penerbit'] = $this->collapse($value);
    }

    public function setCatatanAttribute($value): void
    {
        if ($value === null) { $this->attributes['catatan'] = null; return; }
        $v = preg_replace('/\s+/u', ' ', trim((string) $value));
        $this->attributes['catatan'] = $v === '' ? null : $v;
    }

    public function setBerkasDiskAttribute($value): void
    {
        $this->attributes['berkas_disk'] = $value ? Str::lower(trim((string) $value)) : 'public';
    }

    private function collapse(?string $v): ?string
    {
        if ($v === null) return null;
        $v = preg_replace('/\s+/u', ' ', trim($v));
        return $v === '' ? null : $v;
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */
    public function getBerkasUrlAttribute(): string
{
    $disk = $this->berkas_disk ?: 'public';
    $path = $this->berkas_path;

    /** @var \Illuminate\Filesystem\FilesystemAdapter $fs */
    $fs = \Illuminate\Support\Facades\Storage::disk($disk);

    return $fs->url($path);
}


    public function getSudahKedaluwarsaAttribute(): bool
    {
        return $this->tanggal_kedaluwarsa !== null
            && $this->tanggal_kedaluwarsa->isBefore(Carbon::today());
    }

    /**
     * Sertifikat valid untuk verifikasi publik:
     * - status disetujui
     * - dan tidak kedaluwarsa (jika ada tanggal kedaluwarsa)
     */
    public function getValidUntukVerifikasiAttribute(): bool
    {
        return $this->status === self::DISETUJUI
            && ! $this->sudah_kedaluwarsa;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    public function scopeStatus($query, ?string $status)
    {
        if (!$status) return $query;
        return $query->where('status', Str::lower(trim($status)));
    }

    public function scopeUntukUser($query, int $userId)
    {
        return $query->where('pengguna_id', $userId);
    }

    public function scopeUntukPelatihan($query, int $pelatihanId)
    {
        return $query->where('pelatihan_id', $pelatihanId);
    }

    public function scopeMasihBerlaku($query)
    {
        return $query->where(function ($w) {
            $w->whereNull('tanggal_kedaluwarsa')
              ->orWhereDate('tanggal_kedaluwarsa', '>=', Carbon::today()->toDateString());
        });
    }

    /**
     * Sertifikat yang akan kedaluwarsa dalam $days hari ke depan.
     */
    public function scopeAkanKedaluwarsa($query, int $days = 30)
    {
        $today = Carbon::today();
        $limit = $today->copy()->addDays($days)->toDateString();

        return $query->whereNotNull('tanggal_kedaluwarsa')
            ->whereDate('tanggal_kedaluwarsa', '>=', $today->toDateString())
            ->whereDate('tanggal_kedaluwarsa', '<=', $limit);
    }

    public function scopeKadaluarsa($query)
    {
        return $query->whereNotNull('tanggal_kedaluwarsa')
                     ->whereDate('tanggal_kedaluwarsa', '<', Carbon::today()->toDateString());
    }
}
