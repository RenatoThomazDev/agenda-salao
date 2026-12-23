<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Serviço não é apagado, só sai da página da cliente: os agendamentos antigos continuam apontando para ele. Mudar preço
 * ou duração vale para as próximas marcações, porque cada agendamento guarda o que foi combinado.
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('panel.services.index', [
            'groups' => Service::query()
                ->withCount(['professionals as bookable_count' => fn ($query) => $query->bookable()])
                ->orderBy('id')->get()->groupBy('category'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Service(['active' => true]));
    }

    public function store(SaveServiceRequest $request): RedirectResponse
    {
        $service = Service::create($request->attributesToSave());

        return redirect()->route('panel.services.index')
            ->with('success', "{$service->name} cadastrado. Marque em Equipe quem faz.");
    }

    public function edit(Service $service): View
    {
        return $this->form($service);
    }

    public function update(SaveServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->attributesToSave());

        return redirect()->route('panel.services.index')->with('success', "{$service->name}: alterações salvas.");
    }

    private function form(Service $service): View
    {
        return view('panel.services.form', [
            'service' => $service,
            'categories' => Service::query()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }
}
