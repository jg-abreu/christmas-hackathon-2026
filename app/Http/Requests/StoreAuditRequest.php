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
            // A walk planned for the next two weeks, happening now, or written up within a month.
            'walked_at' => ['required', 'date',
                'after_or_equal:'.now()->subDays(30)->startOfDay()->toDateTimeString(),
                'before_or_equal:'.now()->addDays(self::DAYS_AHEAD)->endOfDay()->toDateTimeString()],
            'participants' => ['nullable', 'required_if:walk_type,'.Audit::GROUP, 'integer', 'between:1,50'],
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
            'area_name.required' => 'Dê um nome à área, por exemplo "Rua Bela, da estação até a escola".',
            'area_name.max' => 'No máximo 120 caracteres.',
            'walked_at.required' => 'Quando é a caminhada?',
            'walked_at.date' => 'Quando é a caminhada?',
            'walked_at.after_or_equal' => 'Registre caminhadas dos últimos 30 dias.',
            'walked_at.before_or_equal' => 'Marque caminhadas para as próximas duas semanas, no máximo.',
            'participants.required_if' => 'Quantas pessoas vão caminhar?',
            'participants.integer' => 'Use um número.',
            'participants.between' => 'De 1 a 50 pessoas.',
            'previous_id.uuid' => 'A auditoria anterior não foi encontrada.',
            'previous_id.exists' => 'A auditoria anterior não foi encontrada.',
        ];
    }
}
