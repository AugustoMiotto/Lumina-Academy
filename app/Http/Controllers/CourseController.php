<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * Sincroniza cursos cujo horário de término (ends_at) já passou,
     * finalizando o curso e concluindo as matrículas automaticamente.
     */
    private function syncExpiredCourses(): void
    {
        $expiredCourses = Course::query()
            ->where('status', Course::STATUS_PUBLISHED)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($expiredCourses as $expiredCourse) {
            $expiredCourse->syncCompletionStatus();
        }
    }

    /**
     * Lista e filtra ofertas de cursos e mentorias.
     * Previne N+1 com Eager Loading (with / withCount / withAvg / withExists) e paginação no servidor.
     */
    public function index(Request $request): View
    {
        $this->syncExpiredCourses();

        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $language = trim((string) $request->query('language', ''));
        $maxWorkload = $request->query('max_workload');
        $statusFilter = trim((string) $request->query('status', ''));
        $userId = $request->user()?->id;

        $courses = Course::query()
            ->with(['mentor:id,name,education_level,verified_credentials'])
            ->withCount('enrollments')
            ->withAvg('evaluations', 'rating')
            ->when($userId !== null, function (Builder $query) use ($userId): void {
                $query->withExists([
                    'enrollments as is_enrolled' => fn (Builder $subQuery) => $subQuery->where('user_id', $userId),
                ]);
            })
            ->when(
                in_array($statusFilter, [Course::STATUS_PUBLISHED, Course::STATUS_CLOSED], true),
                function (Builder $query) use ($statusFilter): void {
                    $query->where('status', $statusFilter);
                },
                function (Builder $query): void {
                    $query->whereIn('status', [Course::STATUS_PUBLISHED, Course::STATUS_CLOSED]);
                }
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escapedSearch = str_replace(['%', '_'], ['\%', '\_'], $search);
                $query->where(function (Builder $subQuery) use ($escapedSearch): void {
                    $subQuery->where('title', 'like', "%{$escapedSearch}%")
                        ->orWhere('description', 'like', "%{$escapedSearch}%")
                        ->orWhere('benefits', 'like', "%{$escapedSearch}%");
                });
            })
            ->when($category !== '', function (Builder $query) use ($category): void {
                $query->where('category', $category);
            })
            ->when($language !== '', function (Builder $query) use ($language): void {
                $query->where('language', $language);
            })
            ->when(is_numeric($maxWorkload) && (int) $maxWorkload > 0, function (Builder $query) use ($maxWorkload): void {
                $query->where('workload_hours', '<=', (int) $maxWorkload);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('courses.index', [
            'courses' => $courses,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'language' => $language,
                'max_workload' => $maxWorkload,
                'status' => $statusFilter,
            ],
        ]);
    }

    /**
     * Exibe o formulário para publicação de nova oferta de curso/mentoria.
     */
    public function create(): View
    {
        return view('courses.create');
    }

    /**
     * Persiste uma nova oferta de curso/mentoria.
     */
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $status = $validated['status'] ?? Course::STATUS_PUBLISHED;
        $isSynchronous = (bool) $validated['is_synchronous'];

        $course = Course::create([
            'mentor_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'benefits' => $validated['benefits'] ?? null,
            'workload_hours' => (int) $validated['workload_hours'],
            'language' => $validated['language'],
            'category' => $validated['category'],
            'is_synchronous' => $isSynchronous,
            'max_students' => $isSynchronous ? (int) $validated['max_students'] : null,
            'meeting_link' => $validated['meeting_link'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'finished_at' => $status === Course::STATUS_CLOSED ? now() : null,
            'status' => $status,
        ]);

        $course->syncCompletionStatus();

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Oferta de curso/mentoria publicada com sucesso!');
    }

    /**
     * Exibe os detalhes do curso, sessão virtual, materiais abertos, inscritos e avaliações.
     */
    public function show(Request $request, Course $course): View
    {
        $course->syncCompletionStatus();

        $course->load([
            'mentor:id,name,education_level,bio,verified_credentials',
            'enrollments.user:id,name,email,education_level',
            'oerMaterials' => fn ($query) => $query->latest(),
            'evaluations.user:id,name',
            'coauthorships.coauthor:id,name,education_level',
        ])->loadCount('enrollments');

        $userEnrollment = null;
        $userCertificate = null;

        if ($request->user() !== null) {
            $userEnrollment = $course->enrollments
                ->firstWhere('user_id', $request->user()->id);

            $userCertificate = $course->certificates()
                ->where('user_id', $request->user()->id)
                ->first();
        }

        return view('courses.show', [
            'course' => $course,
            'userEnrollment' => $userEnrollment,
            'userCertificate' => $userCertificate,
        ]);
    }

    /**
     * Exibe o formulário de edição de um curso (EXCLUSIVO para o mentor criador).
     */
    public function edit(Request $request, Course $course): View
    {
        $user = $request->user();

        if ($course->mentor_id !== $user->id) {
            abort(403, 'Apenas o mentor criador deste curso pode editá-lo.');
        }

        return view('courses.edit', [
            'course' => $course,
        ]);
    }

    /**
     * Atualiza os dados, datas/horários e modalidade de um curso (EXCLUSIVO para o mentor criador).
     */
    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $user = $request->user();

        if ($course->mentor_id !== $user->id) {
            abort(403, 'Apenas o mentor criador deste curso pode atualizá-lo.');
        }

        $validated = $request->validated();
        $status = $validated['status'] ?? $course->status;
        $isSynchronous = (bool) $validated['is_synchronous'];

        $course->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'benefits' => $validated['benefits'] ?? null,
            'workload_hours' => (int) $validated['workload_hours'],
            'language' => $validated['language'],
            'category' => $validated['category'],
            'is_synchronous' => $isSynchronous,
            'max_students' => $isSynchronous ? (int) $validated['max_students'] : null,
            'meeting_link' => $validated['meeting_link'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'status' => $status,
            'finished_at' => $status === Course::STATUS_CLOSED
                ? ($course->finished_at ?? now())
                : null,
        ]);

        $course->syncCompletionStatus();

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Curso atualizado com sucesso!');
    }

    /**
     * Finaliza o curso manualmente (EXCLUSIVO para o mentor criador do curso)
     * e marca todas as matrículas ativas como concluídas, liberando o certificado.
     */
    public function finish(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();

        if ($course->mentor_id !== $user->id) {
            abort(403, 'Apenas o mentor criador deste curso pode finalizá-lo.');
        }

        $course->update([
            'status' => Course::STATUS_CLOSED,
            'finished_at' => now(),
        ]);

        Enrollment::query()
            ->where('course_id', $course->id)
            ->where(function (Builder $query): void {
                $query->where('status', Enrollment::STATUS_ENROLLED)
                    ->orWhere('progress', '<', 100);
            })
            ->update([
                'status' => Enrollment::STATUS_COMPLETED,
                'progress' => 100,
                'completed_at' => now(),
            ]);

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Curso finalizado com sucesso! Todos os alunos inscritos agora podem baixar o certificado de conclusão.');
    }

    /**
     * Remove um curso/mentoria do sistema (SoftDelete).
     */
    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $course->mentor_id !== $user->id) {
            abort(403, 'Apenas o mentor responsável ou um administrador pode excluir este curso.');
        }

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Curso excluído com sucesso.');
    }
}
