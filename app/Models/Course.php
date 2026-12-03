<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'mentor_id',
        'title',
        'description',
        'benefits',
        'workload_hours',
        'language',
        'category',
        'is_synchronous',
        'max_students',
        'meeting_link',
        'starts_at',
        'ends_at',
        'finished_at',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'workload_hours' => 'integer',
            'is_synchronous' => 'boolean',
            'max_students' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Indica se o curso possui limite de vagas (apenas cursos síncronos com vagas definidas).
     */
    public function hasLimitedVacancies(): bool
    {
        return $this->is_synchronous && $this->max_students !== null;
    }

    /**
     * Verifica se o curso já atingiu a data/horário de término programado.
     */
    public function hasEndedBySchedule(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    /**
     * Verifica se o curso está finalizado (manualmente ou por horário/data programada).
     */
    public function isFinished(): bool
    {
        return $this->status === self::STATUS_CLOSED
            || $this->finished_at !== null
            || $this->hasEndedBySchedule();
    }

    /**
     * Sincroniza automaticamente a finalização do curso e das matrículas caso o horário de término tenha passado.
     */
    public function syncCompletionStatus(): bool
    {
        if (! $this->isFinished()) {
            return false;
        }

        $updated = false;

        if ($this->status !== self::STATUS_CLOSED || $this->finished_at === null) {
            $this->update([
                'status' => self::STATUS_CLOSED,
                'finished_at' => $this->finished_at ?? ($this->ends_at ?? now()),
            ]);
            $updated = true;
        }

        $completedCount = $this->enrollments()
            ->where(function ($query): void {
                $query->where('status', Enrollment::STATUS_ENROLLED)
                    ->orWhere('progress', '<', 100);
            })
            ->update([
                'status' => Enrollment::STATUS_COMPLETED,
                'progress' => 100,
                'completed_at' => now(),
            ]);

        return $updated || $completedCount > 0;
    }

    /**
     * Mentor responsável pelo curso/mentoria.
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    /**
     * Inscrições vinculadas ao curso.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id');
    }

    /**
     * Aprendizes inscritos no curso.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments', 'course_id', 'user_id')
            ->withPivot(['status', 'progress', 'completed_at'])
            ->withTimestamps();
    }

    /**
     * Materiais abertos associados ao curso.
     */
    public function oerMaterials(): HasMany
    {
        return $this->hasMany(OerMaterial::class, 'course_id');
    }

    /**
     * Avaliações e comentários recebidos pelo curso.
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'course_id');
    }

    /**
     * Certificados emitidos neste curso.
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'course_id');
    }

    /**
     * Registros de coautoria vinculados ao curso.
     */
    public function coauthorships(): HasMany
    {
        return $this->hasMany(Coauthorship::class, 'course_id');
    }
}
