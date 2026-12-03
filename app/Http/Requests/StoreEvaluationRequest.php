<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvaluationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * A validação de matrícula ativa/concluída ocorre no Controller.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'professional_utility' => [
                'required',
                'string',
                Rule::in([
                    Evaluation::UTILITY_SIM,
                    Evaluation::UTILITY_PARCIALMENTE,
                    Evaluation::UTILITY_NAO,
                ]),
            ],
        ];
    }
}
