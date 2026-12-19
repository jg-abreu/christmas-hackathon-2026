<?php

namespace App\Http\Requests;

use App\Models\Audit;
use App\Rules\NoPersonalData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAuditRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'walk_type' => ['required', Rule::in([Audit::GROUP, Audit::ROUTE])],
            'area_name' => ['required', 'string', 'max:120', new NoPersonalData],
            'walked_at' => ['required', 'date'],
            'participants' => ['required', 'integer', 'between:1,50'],
            'previous_id' => ['nullable', 'uuid', 'exists:audits,id', function (string $attribute, mixed $value, \Closure $fail) {
                // Comparing with an audit that's still going on would show its points early.
                $previous = Audit::find($value);
                if (! $previous?->isFinished()) {
                    $fail('Só dá para refazer uma auditoria já concluída.');
                } elseif ($previous->is_demo) {
                    $fail('O exemplo não pode ser refeito. Comece uma auditoria nova.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'walk_type.*' => 'Escolha como vai ser a caminhada.',
            'area_name.required' => 'Dê um nome à área, por exemplo "Rua Bela, da estação até a escola".',
            'area_name.max' => 'No máximo 120 caracteres.',
            'walked_at.*' => 'Quando é a caminhada?',
            'participants.required' => 'Quantas pessoas vão caminhar?',
            'participants.integer' => 'Use um número.',
            'participants.between' => 'De 1 a 50 pessoas.',
            'previous_id.uuid' => 'A auditoria anterior não foi encontrada.',
            'previous_id.exists' => 'A auditoria anterior não foi encontrada.',
        ];
    }
}
