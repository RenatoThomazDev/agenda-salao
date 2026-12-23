<?php

namespace App\Http\Controllers\Panel;

use App\Actions\QueueReminders;
use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        $messages = Message::query()->with('appointment')
            // As que ainda não saíram primeiro, depois as mais recentes.
            ->orderByRaw('sent_at is null desc')
            ->latest('sent_at')->latest('id')
            ->simplePaginate(20);

        return view('panel.messages', [
            'messages' => $messages,
            // Só enquanto a fila deve estar trabalhando: sem worker no ar, a página não recarrega para sempre.
            'refresh' => $messages->contains(
                fn (Message $message) => $message->isWaiting() && $message->updated_at->gt(now()->subMinute())
            ),
        ]);
    }

    public function store(QueueReminders $reminders): RedirectResponse
    {
        $count = $reminders->handle();

        return redirect()->route('panel.messages.index')->with('success', match ($count) {
            0 => 'Ninguém para avisar: todos os confirmados de amanhã já receberam.',
            1 => '1 lembrete na fila.',
            default => "{$count} lembretes na fila.",
        });
    }
}
