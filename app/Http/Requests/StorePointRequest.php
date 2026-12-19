<?php

namespace App\Http\Requests;

use App\Models\Audit;
use App\Rules\NoPersonalData;
use App\Support\Checklist;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePointRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(app(Checklist::class)->categories()))],
            'severity' => ['required', 'integer', 'between:1,3'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'reference' => ['nullable', 'string', 'max:200', new NoPersonalData],
            'note' => ['nullable', 'string', 'max:500', new NoPersonalData],
        ];
    }

    /** A point needs the phone's location or a typed reference. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $hasCoordinates = filled($this->input('latitude')) && filled($this->input('longitude'));
                if (! $hasCoordinates && blank($this->input('reference'))) {
                    $validator->errors()->add('reference',
                        'Use a localização do celular ou escreva uma referência (ex.: em frente ao nº 120).');
                }
                $audit = $this->route('audit');
                if ($audit->points()->count() >= Audit::MAX_POINTS) {
                    $validator->errors()->add('limit', 'Esta auditoria já tem '.Audit::MAX_POINTS
                        .' pontos, o máximo para uma caminhada. Conclua esta e comece outra para o resto da área.');
                }
                if ($hasCoordinates && ! $validator->errors()->has('latitude')
                    && ! $audit->isNearOtherPoints((float) $this->input('latitude'), (float) $this->input('longitude'))) {
                    $validator->errors()->add('latitude', 'Este ponto está a mais de 2 km dos outros pontos da caminhada. '
                        .'Confira a localização ou escreva uma referência no lugar.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'category.*' => 'Escolha uma categoria.',
            'severity.*' => 'Escolha a gravidade.',
            'latitude.*' => 'Localização inválida. Tente de novo ou escreva uma referência.',
            'longitude.*' => 'Localização inválida. Tente de novo ou escreva uma referência.',
            'reference.max' => 'No máximo 200 caracteres.',
            'note.max' => 'No máximo 500 caracteres.',
        ];
    }
}
