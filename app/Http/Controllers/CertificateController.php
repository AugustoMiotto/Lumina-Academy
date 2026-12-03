<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CertificateController extends Controller
{
    /**
     * Lista os certificados do aprendiz autenticado com paginação e Eager Loading.
     */
    public function index(Request $request): View
    {
        $certificates = Certificate::query()
            ->with(['course:id,title,workload_hours,mentor_id', 'course.mentor:id,name'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('certificates.index', [
            'certificates' => $certificates,
        ]);
    }

    /**
     * Emite e exibe o certificado para o aluno com 100% de progresso no curso.
     */
    public function store(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();

        $course->syncCompletionStatus();

        Gate::authorize('download', [Certificate::class, $course]);

        $certificate = Certificate::firstOrCreate(
            [
                'user_id' => $user->id,
                'course_id' => $course->id,
            ],
            [
                'hash_code' => hash('sha256', sprintf('%d-%d-%s', $user->id, $course->id, bin2hex(random_bytes(16)))),
            ]
        );

        return redirect()
            ->route('certificates.show', $certificate->hash_code)
            ->with('success', 'Certificado de Conclusão emitido com sucesso!');
    }

    /**
     * Gera e realiza o download do Certificado de Conclusão em PDF (somente com progresso === 100%).
     */
    public function downloadPdf(Request $request, Course $course): Response
    {
        $user = $request->user();

        $course->syncCompletionStatus();

        Gate::authorize('download', [Certificate::class, $course]);

        $enrollment = Enrollment::query()
            ->where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $certificate = Certificate::firstOrCreate(
            [
                'user_id' => $user->id,
                'course_id' => $course->id,
            ],
            [
                'hash_code' => hash('sha256', sprintf('%d-%d-%s', $user->id, $course->id, bin2hex(random_bytes(16)))),
            ]
        );

        $certificate->load([
            'user:id,name,education_level',
            'course',
            'course.mentor:id,name,education_level',
        ]);

        return Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'enrollment' => $enrollment,
        ])
            ->setPaper('a4', 'landscape')
            ->download("certificado-lumina-{$course->id}-{$user->id}.pdf");
    }

    /**
     * Exibe e valida publicamente um certificado pelo hash único.
     */
    public function show(string $hashCode): View
    {
        $certificate = Certificate::query()
            ->with([
                'user:id,name,education_level',
                'course:id,title,workload_hours,category,mentor_id',
                'course.mentor:id,name,education_level,verified_credentials',
            ])
            ->where('hash_code', $hashCode)
            ->firstOrFail();

        return view('certificates.show', [
            'certificate' => $certificate,
        ]);
    }
}
