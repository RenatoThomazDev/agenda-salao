<?php

namespace App\Http\Controllers\Panel;

use App\Actions\SaveProfessional;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveProfessionalRequest;
use App\Models\Professional;
use App\Models\Service;
use App\Support\Conflicts;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Quem sai da equipe não é apagado: o histórico de atendimentos continua na agenda. */
class ProfessionalController extends Controller
{
    public function index(): View
    {
        return view('panel.professionals.index', [
            'professionals' => Professional::query()->with(['services', 'workHours'])
                ->orderByDesc('active')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Professional(['active' => true]));
    }

    public function store(SaveProfessionalRequest $request, SaveProfessional $save): RedirectResponse
    {
        return $this->save($request, $save, new Professional);
    }

    public function edit(Professional $professional): View
    {
        return $this->form($professional);
    }

    public function update(
        SaveProfessionalRequest $request,
        SaveProfessional $save,
        Professional $professional,
    ): RedirectResponse {
        return $this->save($request, $save, $professional);
    }

    private function save(
        SaveProfessionalRequest $request,
        SaveProfessional $save,
        Professional $professional,
    ): RedirectResponse {
        $conflicts = $save->handle(
            $professional,
            ['name' => $request->validated('name'), 'active' => $request->boolean('active')],
            $request->serviceIds(),
            $request->workHours(),
        );

        if ($conflicts->isNotEmpty()) {
            return back()->withInput()->with('conflicts', Conflicts::links($conflicts));
        }

        return redirect()->route('panel.professionals.index')
            ->with('success', "{$professional->name}: ".($professional->wasRecentlyCreated ? 'cadastro feito.' : 'alterações salvas.'));
    }

    private function form(Professional $professional): View
    {
        $saved = $professional->workHours()->orderBy('starts_at')->get()->groupBy('weekday');

        return view('panel.professionals.form', [
            'professional' => $professional,
            'groups' => Service::query()->orderBy('id')->get()->groupBy('category'),
            'chosen' => old() ? (array) old('services') : $professional->services()->pluck('services.id')->all(),
            // Depois de um erro, a tela volta com o que foi digitado, e não com o que está gravado.
            'days' => collect(Format::WEEKDAYS)->map(fn (string $name, int $day) => [
                'open' => old() ? (bool) old("days.{$day}.open") : $saved->has($day),
                'periods' => array_map(fn (int $index) => [
                    'starts_at' => old() ? old("days.{$day}.periods.{$index}.starts_at")
                        : substr($saved->get($day)?->get($index)?->starts_at ?? '', 0, 5),
                    'ends_at' => old() ? old("days.{$day}.periods.{$index}.ends_at")
                        : substr($saved->get($day)?->get($index)?->ends_at ?? '', 0, 5),
                ], [0, 1]),
            ]),
        ]);
    }
}
