<?php

namespace App\Http\Requests\Boards;

use App\Enums\BoardColumnCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBoardColumnRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in(array_column(BoardColumnCategory::cases(), 'value'))],
            'wip_limit' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la columna es obligatorio.',
            'name.string' => 'El nombre de la columna debe ser texto.',
            'name.max' => 'El nombre de la columna no puede superar los :max caracteres.',
            'category.required' => 'La categoría es obligatoria.',
            'category.string' => 'La categoría seleccionada no es válida.',
            'category.in' => 'La categoría seleccionada no es válida.',
            'wip_limit.integer' => 'El límite WIP debe ser un número entero.',
            'wip_limit.min' => 'El límite WIP debe ser al menos 1.',
            'wip_limit.max' => 'El límite WIP no puede superar 65535.',
        ];
    }
}
