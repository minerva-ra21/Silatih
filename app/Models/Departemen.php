<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Departemen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'departemen';

    protected $fillable = [
        'nama',
        'kode',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */
    public function users()
    {
        return $this->hasMany(User::class, 'departemen_id');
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

    public function setKodeAttribute($value): void
    {
        $this->attributes['kode'] = strtoupper(trim((string) $value));
    }

    private function collapse(?string $v): ?string
    {
        if ($v === null) return null;
        $v = preg_replace('/\s+/u', ' ', trim($v));
        return $v === '' ? null : $v;
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */
    public function scopeCari($query, ?string $keyword)
    {
        if (!$keyword) return $query;

        $keyword = trim($keyword);
        return $query->where(function ($w) use ($keyword) {
            $w->where('nama', 'like', "%{$keyword}%")
              ->orWhere('kode', 'like', "%{$keyword}%");
        });
    }

    public function scopeUrutDefault($query)
    {
        return $query->orderBy('nama');
    }
}
