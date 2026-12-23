<?php

namespace App\Http\Controllers\Panel;

use App\Actions\BlockTime;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTimeOffRequest;
use App\Models\Professional;
use App\Models\TimeOff;
use App\Support\Conflicts;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TimeOffController extends Controller
{
    public function index(): View
    {
        return view('panel.time-off', [
            'professionals' => Professional::query()->where('active', true)->orderBy('name')->get(),
            'items' => TimeOff::query()->with('professional')->where('ends_at', '>', now())
                ->orderBy('starts_at')->orderBy('professional_id')->get(),
        ]);
    }

    public function store(StoreTimeOffRequest $request, BlockTime $block): RedirectResponse
    {
        $professionalId = $request->validated('professional_id');

        $conflicts = $block->handle(
            $professionalId === null ? null : (int) $professionalId,
            $request->startsAt(),
            $request->endsAt(),
            $request->validated('reason'),
        );

        if ($conflicts->isNotEmpty()) {
            // As datas ficam no formulário, e a lista leva direto a cada dia que precisa ser resolvido.
            return back()->withInput()->with('conflicts', Conflicts::links($conflicts));
        }

        return redirect()->route('panel.time-off.index')->with('success', 'Folga cadastrada.');
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        $timeOff->delete();

        return redirect()->route('panel.time-off.index')->with('success', 'Folga removida. O horário voltou a ficar livre.');
    }
}
