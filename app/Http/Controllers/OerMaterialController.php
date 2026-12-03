<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOerMaterialRequest;
use App\Models\Course;
use App\Models\OerMaterial;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OerMaterialController extends Controller
{
    /**
     * Consulta o acervo público de materiais abertos.
     * Utiliza Eager Loading (with) e paginação no servidor (15 por página).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $materials = OerMaterial::query()
            ->with([
                'uploader:id,name,education_level,verified_credentials',
                'course:id,title,category,language',
            ])
            ->where('public', true)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = str_replace(['%', '_'], ['\%', '\_'], $search);
                $query->where(function (Builder $sub) use ($escaped): void {
                    $sub->where('title', 'like', "%{$escaped}%")
                        ->orWhere('description', 'like', "%{$escaped}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('oer.index', [
            'materials' => $materials,
            'search' => $search,
        ]);
    }

    /**
     * Exibe o formulário para publicação de material aberto.
     */
    public function create(): View
    {
        $courses = Course::query()
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('oer.create', [
            'courses' => $courses,
        ]);
    }

    /**
     * Persiste um novo material aberto no acervo.
     */
    public function store(StoreOerMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        OerMaterial::create([
            'uploader_id' => $request->user()->id,
            'course_id' => $validated['course_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'file_path_or_url' => $validated['file_path_or_url'],
            'public' => (bool) ($validated['public'] ?? true),
        ]);

        return redirect()
            ->route('oer.index')
            ->with('success', 'Material aberto publicado com sucesso!');
    }

    /**
     * Exibe o formulário de edição de um material aberto.
     */
    public function edit(Request $request, OerMaterial $oerMaterial): View
    {
        $user = $request->user();

        if (! $user->isAdmin() && $oerMaterial->uploader_id !== $user->id) {
            abort(403, 'Apenas o autor do material ou um administrador pode editá-lo.');
        }

        $courses = Course::query()
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('oer.edit', [
            'material' => $oerMaterial,
            'courses' => $courses,
        ]);
    }

    /**
     * Atualiza um material aberto existente.
     */
    public function update(StoreOerMaterialRequest $request, OerMaterial $oerMaterial): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $oerMaterial->uploader_id !== $user->id) {
            abort(403, 'Apenas o autor do material ou um administrador pode atualizá-lo.');
        }

        $validated = $request->validated();

        $oerMaterial->update([
            'course_id' => $validated['course_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'file_path_or_url' => $validated['file_path_or_url'],
            'public' => (bool) ($validated['public'] ?? true),
        ]);

        return redirect()
            ->route('oer.index')
            ->with('success', 'Material aberto atualizado com sucesso!');
    }

    /**
     * Remove um material aberto do acervo.
     */
    public function destroy(Request $request, OerMaterial $oerMaterial): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $oerMaterial->uploader_id !== $user->id) {
            abort(403, 'Apenas o autor do material ou um administrador pode excluí-lo.');
        }

        $oerMaterial->delete();

        return redirect()
            ->back()
            ->with('success', 'Material aberto excluído com sucesso.');
    }
}
