<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreEvaluationRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Evaluation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    /**
     * Registra ou atualiza a avaliação e comentário de um aluno em um curso.
     * Garante que apenas alunos inscritos no curso possam avaliá-lo.
     */
    public function store(StoreEvaluationRequest $request, Course $course): RedirectResponse
    {
        $user = $request->user();

        $hasValidEnrollment = Enrollment::query()
            ->where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [Enrollment::STATUS_ENROLLED, Enrollment::STATUS_COMPLETED])
            ->exists();

        if (! $hasValidEnrollment) {
            return redirect()
                ->back()
                ->with('error', 'Apenas aprendizes inscritos neste curso podem avaliá-lo.');
        }

        $validated = $request->validated();

        Evaluation::updateOrCreate(
            [
                'course_id' => $course->id,
                'user_id' => $user->id,
            ],
            [
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'professional_utility' => $validated['professional_utility'],
            ]
        );

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Sua avaliação foi registrada com sucesso! Obrigado pelo feedback.');
    }

    /**
     * Remove uma avaliação (pelo próprio autor, mentor do curso ou admin).
     */
    public function destroy(Request $request, Evaluation $evaluation): RedirectResponse
    {
        $evaluation->load('course:id,mentor_id');
        $user = $request->user();

        if ($evaluation->user_id !== $user->id && $evaluation->course->mentor_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Você não tem permissão para excluir esta avaliação.');
        }

        $evaluation->delete();

        return redirect()
            ->back()
            ->with('success', 'Avaliação removida com sucesso.');
    }
}
