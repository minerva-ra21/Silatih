<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Roles extends Model
{
    use HasFactory;

    protected $table = 'roles';

    protected $fillable = [
        'nama',
        'slug',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // --------------------------------
    // Konstanta slug standar
    // --------------------------------
    public const ADMIN     = 'admin';
    public const LC        = 'lc';
    public const KARYAWAN  = 'karyawan';

    // --------------------------------
    // Relasi
    // --------------------------------
    public function users()
    {
        return $this->belongsToMany(User::class, 'peran_pengguna', 'role_id', 'pengguna_id')
                    ->withTimestamps();
    }

    // --------------------------------
    // Mutator / Normalisasi
    // --------------------------------
    public function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = $this->collapse($value);
    }

    public function setSlugAttribute($value): void
    {
        if ($value === null) { $this->attributes['slug'] = null; return; }

        // Normalisasi: lowercase, trim, dan keep hanya [a-z0-9_-]
        $v = Str::lower(trim((string) $value));
        $v = preg_replace('/[^a-z0-9_-]/', '-', $v);   // ganti karakter lain jadi '-'
        $v = preg_replace('/-+/', '-', $v);            // rapikan strip beruntun
        $v = trim($v, '-');
        $this->attributes['slug'] = $v ?: null;
    }

    private function collapse(?string $v): ?string
    {
        if ($v === null) return null;
        $v = preg_replace('/\s+/u', ' ', trim($v));
        return $v === '' ? null : $v;
    }

    // --------------------------------
    // Scopes
    // --------------------------------
    public function scopeSlug($query, ?string $slug)
    {
        if (!$slug) return $query;
        return $query->where('slug', Str::lower(trim($slug)));
    }

    public function scopeCari($query, ?string $keyword)
    {
        if (!$keyword) return $query;
        $keyword = trim($keyword);
        return $query->where(function ($w) use ($keyword) {
            $w->where('nama', 'like', "%{$keyword}%")
              ->orWhere('slug', 'like', "%{$keyword}%");
        });
    }

    public function scopeUrutDefault($query)
    {
        return $query->orderBy('nama');
    }
}
