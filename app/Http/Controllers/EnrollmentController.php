<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProgressRequest;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EnrollmentController extends Controller
{
    /**
     * Realiza a inscrição de um aprendiz em um curso.
     * Bloqueia inscrições duplicadas e só valida limite de vagas se o curso for síncrono com vagas definidas.
     */
    public function store(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();

        if ($course->mentor_id === $user->id) {
            return redirect()
                ->back()
                ->with('error', 'O mentor responsável não pode se inscrever como aprendiz na própria oferta.');
        }

        return DB::transaction(function () use ($course, $user): RedirectResponse {
            /** @var Course $lockedCourse */
            $lockedCourse = Course::query()
                ->whereKey($course->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedCourse->syncCompletionStatus();

            if ($lockedCourse->status !== Course::STATUS_PUBLISHED || $lockedCourse->isFinished()) {
                return redirect()
                    ->back()
                    ->with('error', 'Este curso já foi finalizado ou não está aberto para novas inscrições.');
            }

            $alreadyEnrolled = Enrollment::query()
                ->where('course_id', $lockedCourse->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyEnrolled) {
                return redirect()
                    ->back()
                    ->with('error', 'Você já possui uma inscrição registrada neste curso.');
            }

            if ($lockedCourse->is_synchronous && $lockedCourse->max_students !== null) {
                $currentEnrollmentsCount = Enrollment::query()
                    ->where('course_id', $lockedCourse->id)
                    ->count();

                if ($currentEnrollmentsCount >= $lockedCourse->max_students) {
                    return redirect()
                        ->back()
                        ->with('error', 'Não há mais vagas disponíveis para esta oferta síncrona.');
                }
            }

            Enrollment::create([
                'user_id' => $user->id,
                'course_id' => $lockedCourse->id,
                'status' => Enrollment::STATUS_ENROLLED,
                'progress' => 0,
                'completed_at' => null,
            ]);

            return redirect()
                ->route('courses.show', $lockedCourse)
                ->with('success', 'Inscrição realizada com sucesso! Bons estudos.');
        });
    }

    /**
     * Atualiza o progresso (0 a 100%) da matrícula do próprio aluno autenticado.
     */
    public function atualizarProgresso(UpdateProgressRequest $request, Enrollment $enrollment): RedirectResponse
    {
        Gate::authorize('updateProgress', $enrollment);

        $progress = (int) $request->validated()['progress'];
        $isCompleted = $progress === 100;

        $enrollment->update([
            'progress' => $progress,
            'status' => $isCompleted ? Enrollment::STATUS_COMPLETED : Enrollment::STATUS_ENROLLED,
            'completed_at' => $isCompleted ? ($enrollment->completed_at ?? now()) : null,
        ]);

        $message = $isCompleted
            ? 'Progresso atualizado para 100%! Seu certificado em PDF já está liberado.'
            : "Progresso atualizado para {$progress}% com sucesso.";

        return redirect()
            ->back()
            ->with('success', $message);
    }

    /**
     * Marca a matrícula de um aprendiz como concluída EXCLUSIVAMENTE pelo mentor criador do curso.
     */
    public function complete(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->load('course:id,mentor_id');
        $user = $request->user();

        if ($enrollment->course->mentor_id !== $user->id) {
            abort(403, 'Apenas o mentor criador do curso pode concluir matrículas de alunos.');
        }

        $enrollment->update([
            'status' => Enrollment::STATUS_COMPLETED,
            'progress' => 100,
            'completed_at' => $enrollment->completed_at ?? now(),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Matrícula marcada como concluída (100%)! O certificado já pode ser baixado.');
    }

    /**
     * Cancela/exclui uma matrícula (pelo próprio aluno inscrito, pelo mentor criador do curso ou admin).
     */
    public function destroy(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->load('course:id,mentor_id');
        $user = $request->user();

        $isOwnerStudent = $enrollment->user_id === $user->id;
        $isCourseMentor = $enrollment->course->mentor_id === $user->id;

        if (! $isOwnerStudent && ! $isCourseMentor && ! $user->isAdmin()) {
            abort(403, 'Você não tem permissão para cancelar esta matrícula.');
        }

        $enrollment->delete();

        return redirect()
            ->back()
            ->with('success', 'Matrícula cancelada/removida com sucesso.');
    }
}
