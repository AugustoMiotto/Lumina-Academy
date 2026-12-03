<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;

class CertificatePolicy
{
    /**
     * Garante que a emissão/download do certificado só ocorra se o aluno
     * possuir matrícula com progresso igual a 100% naquele curso.
     */
    public function download(User $user, Course $course): bool
    {
        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('progress', 100)
            ->exists();
    }
}
