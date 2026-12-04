<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Horario semanal (RF-CFG-02): por cada día, cerrado o hasta dos turnos.
 * days[1][open]=1, days[1][shifts][0][opens_at]=12:00, …
 */
class UpdateBusinessHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->user()->tenant);
    }

    public function rules(): array
    {
        return [
            'days' => ['required', 'array'],
            'days.*.open' => ['nullable', 'boolean'],
            'days.*.shifts' => ['nullable', 'array', 'max:2'],
            'days.*.shifts.*.opens_at' => ['nullable', 'date_format:H:i'],
            'days.*.shifts.*.closes_at' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ($this->shiftsByDay() as $day => $shifts) {
                    if ($shifts === []) {
                        $validator->errors()->add("days.$day", __('Indica al menos un turno o marca el día como cerrado.'));
                    }
                    foreach ($shifts as [$opens, $closes]) {
                        if ($closes <= $opens) {
                            $validator->errors()->add("days.$day", __('La hora de cierre debe ser posterior a la de apertura.'));
                        }
                    }
                }
            },
        ];
    }

    /**
     * Turnos completos de los días abiertos: [día => [[abre, cierra], …]].
     *
     * @return array<int, list<array{0: string, 1: string}>>
     */
    public function shiftsByDay(): array
    {
        $result = [];

        foreach (range(0, 6) as $day) {
            if (! $this->boolean("days.$day.open")) {
                continue;
            }

            $result[$day] = collect($this->input("days.$day.shifts", []))
                ->filter(fn ($s) => filled($s['opens_at'] ?? null) && filled($s['closes_at'] ?? null))
                ->map(fn ($s) => [$s['opens_at'], $s['closes_at']])
                ->values()
                ->all();
        }

        return $result;
    }
}
