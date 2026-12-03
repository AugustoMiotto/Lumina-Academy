<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Exibe a tela de Perfil do Usuário com informações pessoais, tipo de usuário (role),
     * status de credenciais, matrículas, cursos ministrados, materiais OER e certificados.
     */
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        // Sincroniza cursos expirados por horário antes de exibir o painel
        Course::query()
            ->where('status', Course::STATUS_PUBLISHED)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->get()
            ->each
            ->syncCompletionStatus();

        $user->load([
            'enrollments.course.mentor:id,name',
            'mentoredCourses' => fn ($query) => $query->withCount('enrollments')->latest(),
            'oerMaterials' => fn ($query) => $query->with('course:id,title')->latest(),
            'certificates.course:id,title,workload_hours',
            'coauthorships.course:id,title',
        ]);

        $mentorsList = collect();
        if ($user->isAdmin()) {
            $mentorsList = User::query()
                ->where('role', User::ROLE_MENTOR)
                ->latest()
                ->get();
        }

        return view('profile.show', [
            'user' => $user,
            'mentorsList' => $mentorsList,
        ]);
    }

    /**
     * Atualiza as informações cadastrais e tipo de perfil do usuário autenticado.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $allowedRoles = $user->isAdmin()
            ? [User::ROLE_APRENDIZ, User::ROLE_MENTOR, User::ROLE_ADMIN]
            : [User::ROLE_APRENDIZ, User::ROLE_MENTOR];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'education_level' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'education_level' => $validated['education_level'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);

        return redirect()
            ->route('profile.show')
            ->with('success', 'Informações do seu perfil atualizadas com sucesso!');
    }

    /**
     * Exclui a própria conta do usuário autenticado.
     */
    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('oer.index')
            ->with('success', 'Sua conta foi excluída com sucesso.');
    }
}
