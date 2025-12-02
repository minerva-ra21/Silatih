<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    /**
     * Kolom mass-assignable.
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'nomor_badge',
        'departemen_id',
        'jabatan_id',
        'avatar_path',
    ];

    /**
     * Sembunyikan saat serialisasi.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Cast atribut.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'created_at'        => 'datetime',
            'updated_at'        => 'datetime',
            'deleted_at'        => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */
    public function departemen()
    {
        return $this->belongsTo(Departemen::class, 'departemen_id');
    }

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Roles::class, 'peran_pengguna', 'pengguna_id', 'role_id')
                    ->withTimestamps();
    }

    public function pendaftaran()
    {
        return $this->hasMany(PendaftaranPelatihan::class, 'pengguna_id');
    }

    public function sertifikat()
    {
        return $this->hasMany(Sertifikat::class, 'pengguna_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Role
    |--------------------------------------------------------------------------
    */
    public function hasAnyRole(array $slugs): bool
    {
        // RoleMiddleware sudah memanggil loadMissing('roles')
        $my = $this->roles->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
        foreach ($slugs as $slug) {
            if (in_array(strtolower((string) $slug), $my, true)) {
                return true;
            }
        }
        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['admin']);
    }

    public function isLC(): bool
    {
        return $this->hasAnyRole(['lc']);
    }

    public function isKaryawan(): bool
    {
        return $this->hasAnyRole(['karyawan']);
    }

    /*
    |--------------------------------------------------------------------------
    | Mutator / Normalisasi
    |--------------------------------------------------------------------------
    */
    public function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = $this->collapse($value);
    }

    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = $value !== null
            ? Str::lower(trim((string) $value))
            : null;
    }

    public function setNomorBadgeAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['nomor_badge'] = null;
            return;
        }
        // Uppercase + collapse whitespace (antisipasi input " ab- 123 ")
        $v = preg_replace('/\s+/u', ' ', trim((string) $value));
        $this->attributes['nomor_badge'] = Str::upper($v);
    }

    public function setAvatarPathAttribute($value): void
    {
        $this->attributes['avatar_path'] = $value !== null ? trim((string) $value) : null;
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
    public function getInisialAttribute(): string
    {
        // Ambil 2 huruf awal dari dua kata pertama nama
        $parts = preg_split('/\s+/u', (string) ($this->nama ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $second = mb_substr($parts[1] ?? '', 0, 1);
        return Str::upper($first . $second);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        $path = $this->avatar_path;
        if (!$path) return null;

        // Jika sudah absolute URL, kembalikan apa adanya
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        // Default ambil dari disk 'public'
        /** @var \Illuminate\Filesystem\FilesystemAdapter $fs */
        $fs = Storage::disk('public');

        // Jika path tidak ada (file terhapus), bisa kembalikan null atau placeholder
        if (!$fs->exists($path)) {
            return null;
        }

        return $fs->url($path);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    public function scopeCari($query, ?string $keyword)
    {
        if (!$keyword) return $query;
        $keyword = trim($keyword);

        return $query->where(function ($w) use ($keyword) {
            $w->where('nama', 'like', "%{$keyword}%")
              ->orWhere('email', 'like', "%{$keyword}%")
              ->orWhere('nomor_badge', 'like', "%{$keyword}%");
        });
    }

    public function scopeBadge($query, ?string $badge)
    {
        if (!$badge) return $query;
        return $query->where('nomor_badge', Str::upper(trim($badge)));
    }

    public function scopeDepartemen($query, ?int $departemenId)
    {
        if (!$departemenId) return $query;
        return $query->where('departemen_id', $departemenId);
    }

    public function scopeJabatan($query, ?int $jabatanId)
    {
        if (!$jabatanId) return $query;
        return $query->where('jabatan_id', $jabatanId);
    }
}
