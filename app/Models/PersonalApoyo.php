<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalApoyo extends Model
{
    use HasFactory;

    protected $table = 'personal_apoyo';

    public const CARGOS = [
        'CIST'                      => 'CIST',
        'Psicólogo(a)'              => 'Psicólogo(a)',
        'Personal de mantenimiento' => 'Personal de mantenimiento',
        'Auxiliar'                  => 'Auxiliares',
    ];

    public const CARGOS_COTUTOR = [
        'CIST',
        'Psicólogo(a)',
    ];

    protected $fillable = [
        'user_id',
        'dni',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'celular',
        'email',
        'direccion',
        'cargo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    protected function nombres(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null ? mb_strtoupper(trim($v), 'UTF-8') : null,
        );
    }

    protected function apellidoPaterno(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null ? mb_strtoupper(trim($v), 'UTF-8') : null,
        );
    }

    protected function apellidoMaterno(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null ? mb_strtoupper(trim($v), 'UTF-8') : null,
        );
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeRetirados($query)
    {
        return $query->where('activo', false);
    }

    public function scopeElegiblesCotutor($query)
    {
        return $query->whereIn('cargo', self::CARGOS_COTUTOR);
    }

    public function puedeSerCotutor(): bool
    {
        return $this->activo && in_array($this->cargo, self::CARGOS_COTUTOR, true);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->apellido_paterno} {$this->apellido_materno}, {$this->nombres}");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cotutoriaSecciones(): HasMany
    {
        return $this->hasMany(GradoSeccion::class, 'cotutor_personal_id');
    }
}
