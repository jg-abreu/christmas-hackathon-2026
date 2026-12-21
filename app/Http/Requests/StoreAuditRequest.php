<?php

namespace App\Http\Requests;

use App\Models\Audit;
use App\Rules\NoPersonalData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAuditRequest extends FormRequest
{
    /** A walk can be set up this many days ahead; finishing it moves the date to the finishing time. */
    public const DAYS_AHEAD = 14;

    public function rules(): array
    {
        return [
            'walk_type' => ['required', Rule::in([Audit::GROUP, Audit::ROUTE])],
            'area_name' => ['required', 'string', 'max:120', new NoPersonalData],
            'neighborhood' => ['required', 'string', 'max:80', new NoPersonalData],
            // A walk planned for the next two weeks, happening now, or written up within a month.
            'walked_at' => ['required', 'date',
                'after_or_equal:'.now()->subDays(30)->startOfDay()->toDateTimeString(),
                'before_or_equal:'.now()->addDays(self::DAYS_AHEAD)->endOfDay()->toDateTimeString()],
            'participants' => ['nullable', 'required_if:walk_type,'.Audit::GROUP, 'integer', 'between:1,50'],
            // The stretch of the street by house number. A single number would be someone's address, so a
            // full range needs two different numbers.
            'number_from' => ['nullable', 'integer', 'between:1,99999'],
            'number_to' => ['nullable', 'integer', 'between:1,99999', 'gt:number_from'],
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

    protected function prepareForValidation(): void
    {
        $value = $this->input('neighborhood');
        $this->merge(['neighborhood' => is_string($value) ? \App\Support\Neighborhood::normalize($value) : $value]);
    }

    /** "Rua Bela, do nº 100 ao 300", or the area as typed when no number was given. */
    public function areaName(): string
    {
        // A street picked from the list arrives as "Rua Bela, " when no number was typed after it.
        $area = rtrim(trim($this->validated('area_name')), ' ,');
        $from = $this->validated('number_from');
        $to = $this->validated('number_to');

        return match (true) {
            $from !== null && $to !== null => "$area, do nº $from ao $to",
            $from !== null => "$area, a partir do nº $from",
            $to !== null => "$area, até o nº $to",
            default => $area,
        };
    }

    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator) {
                if (! $validator->errors()->any() && mb_strlen($this->areaName()) > 120) {
                    $validator->errors()->add('area_name', 'Com a numeração, o nome fica longo demais. Encurte o nome da rua.');
                }
            },
        ];
    }

    /**
     * Always back to the form. The default "previous URL" can be one of the
     * JSON lookups the form calls while the street is typed.
     */
    protected function getRedirectUrl(): string
    {
        $previous = $this->input('previous_id');

        return is_string($previous) && \Illuminate\Support\Str::isUuid($previous) && Audit::whereKey($previous)->exists()
            ? route('audits.create', ['previous' => $previous])
            : route('audits.create');
    }

    public function messages(): array
    {
        return [
            'walk_type.*' => 'Escolha como vai ser a caminhada.',
            'area_name.required' => 'Escreva a rua e os números do trecho, por exemplo "Rua Bela, do nº 100 ao 300".',
            'area_name.max' => 'No máximo 120 caracteres.',
            'neighborhood.required' => 'Em que bairro fica? Por exemplo "Tijuca".',
            'neighborhood.max' => 'No máximo 80 caracteres.',
            'walked_at.required' => 'Quando é a caminhada?',
            'walked_at.date' => 'Quando é a caminhada?',
            'walked_at.after_or_equal' => 'Registre caminhadas dos últimos 30 dias.',
            'walked_at.before_or_equal' => 'Marque caminhadas para as próximas duas semanas, no máximo.',
            'participants.required_if' => 'Quantas pessoas vão caminhar?',
            'participants.integer' => 'Use um número.',
            'participants.between' => 'De 1 a 50 pessoas.',
            'number_from.*' => 'Use um número de casa, como 100.',
            'number_to.integer' => 'Use um número de casa, como 300.',
            'number_to.between' => 'Use um número de casa, como 300.',
            'number_to.gt' => 'O número final precisa ser maior que o inicial.',
            'previous_id.uuid' => 'A auditoria anterior não foi encontrada.',
            'previous_id.exists' => 'A auditoria anterior não foi encontrada.',
        ];
    }
}
