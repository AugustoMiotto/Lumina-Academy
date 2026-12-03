<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Mentores e administradores podem publicar e editar ofertas de cursos/mentorias.
     */
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $user->isMentor() || $user->isAdmin();
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('is_synchronous')) {
            $isSync = $this->boolean('is_synchronous');

            $this->merge([
                'is_synchronous' => $isSync,
                'max_students' => $isSync ? $this->input('max_students') : null,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'benefits' => ['nullable', 'string', 'max:2000'],
            'workload_hours' => ['required', 'integer', 'min:1', 'max:1000'],
            'language' => ['required', 'string', Rule::in(['pt-BR', 'en', 'es', 'fr'])],
            'category' => ['required', 'string', 'max:100'],
            'is_synchronous' => ['required', 'boolean'],
            'max_students' => $this->boolean('is_synchronous')
                ? ['required', 'integer', 'min:1', 'max:500']
                : ['nullable'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'published', 'closed'])],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'O título do curso/mentoria é obrigatório.',
            'title.min' => 'O título deve ter pelo menos 3 caracteres.',
            'description.required' => 'A descrição do curso é obrigatória.',
            'description.min' => 'A descrição deve conter ao menos 10 caracteres.',
            'workload_hours.min' => 'A carga horária mínima é de 1 hora.',
            'is_synchronous.required' => 'Informe se a modalidade do curso é síncrona ou assíncrona.',
            'max_students.required' => 'O limite de vagas é obrigatório para cursos síncronos.',
            'max_students.min' => 'O limite de vagas deve ser de pelo menos 1 aluno.',
            'meeting_link.url' => 'O link da sessão virtual (Meet/Zoom) deve ser uma URL válida (ex: https://meet.google.com/...).',
            'ends_at.after_or_equal' => 'A data/horário de término deve ser igual ou posterior à data/horário de início.',
        ];
    }
}
