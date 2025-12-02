<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

/**
 * @property int|null $pengguna_id
 * @property string   $aksi
 * @property string   $tipe_entitas
 * @property int      $entitas_id
 * @property array|null $data
 * @property \Illuminate\Support\Carbon $dibuat_pada
 */
class LogAudit extends EloquentModel
{
    use HasFactory;

    protected $table = 'log_audit';
    public $timestamps = false;

    protected $fillable = [
        'pengguna_id',
        'aksi',
        'tipe_entitas',
        'entitas_id',
        'data',
        'dibuat_pada',
    ];

    protected $casts = [
        'data'        => 'array',
        'dibuat_pada' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->dibuat_pada)) {
                $model->dibuat_pada = now();
            }
        });
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    // ===== Scopes =====
    public function scopeEntity($query, string $tipeEntitas, int $entitasId)
    {
        return $query->where('tipe_entitas', $tipeEntitas)
                     ->where('entitas_id', $entitasId);
    }

    public function scopeAction($query, string $aksi)
    {
        return $query->where('aksi', $aksi);
    }

    public function scopeDateRange($query, $from = null, $to = null)
    {
        if ($from) {
            $query->where('dibuat_pada', '>=', is_string($from) ? $from.' 00:00:00' : $from);
        }
        if ($to) {
            $query->where('dibuat_pada', '<=', is_string($to) ? $to.' 23:59:59' : $to);
        }
        return $query;
    }

    // ===== Helpers =====

    /**
     * Catat audit.
     *
     * @param string $aksi   created|updated|deleted|approved|rejected|...
     * @param EloquentModel|string $tipeEntitas  Instance model Eloquent ATAU FQCN string
     * @param int|null $entitasId  ID entitas (opsional jika $tipeEntitas adalah model)
     * @param array|null $data     Payload tambahan (before/after/changes)
     * @param int|null $penggunaId User ID; default = Auth::id()
     */
    public static function record(
        string $aksi,
        $tipeEntitas,
        ?int $entitasId = null,
        ?array $data = null,
        ?int $penggunaId = null
    ): self {
        // Jika instance model → ambil primary key & morph class (tanpa ->id)
        if ($tipeEntitas instanceof EloquentModel) {
            $entitasId   = $entitasId ?? (int) $tipeEntitas->getKey();
            $tipeEntitas = method_exists($tipeEntitas, 'getMorphClass')
                ? $tipeEntitas->getMorphClass()
                : get_class($tipeEntitas);
        }

        $penggunaId = $penggunaId ?? Auth::id();

        return static::create([
            'pengguna_id'  => $penggunaId,
            'aksi'         => $aksi,
            'tipe_entitas' => $tipeEntitas,
            'entitas_id'   => $entitasId ?? 0,
            'data'         => $data,
            'dibuat_pada'  => now(),
        ]);
    }

    /**
     * Versi singkat jika sudah punya instance model.
     */
    public static function recordModel(
        EloquentModel $model,
        string $aksi,
        ?array $data = null,
        ?int $penggunaId = null
    ): self {
        return static::record($aksi, $model, null, $data, $penggunaId);
    }
}
