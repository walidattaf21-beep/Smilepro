<?php

namespace App\Providers\Agendas;

use App\Models\Tijdslot;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class Index
{
    /**
     * Toont één week uit de agenda van de ingelogde tandarts (maandag tot en met zondag).
     * Welke week: ?week=2026-12-07 in het adres, of anders de huidige week.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $controle = Validator::make($request->query(), [
            'week' => 'nullable|date_format:Y-m-d',
        ]);

        if ($controle->fails()) {
            return redirect()
                ->route('agenda.index')
                ->with('fout', 'Deze week bestaat niet. U ziet nu de huidige week.');
        }

        $maandag = Carbon::parse($request->query('week', 'today'))->startOfWeek(Carbon::MONDAY);
        $zondag = $maandag->copy()->endOfWeek(Carbon::SUNDAY);

        $week = [
            'maandag' => $maandag,
            'zondag' => $zondag,
            'vorigeWeek' => $maandag->copy()->subWeek()->format('Y-m-d'),
            'volgendeWeek' => $maandag->copy()->addWeek()->format('Y-m-d'),
            'isDezeWeek' => $maandag->isSameDay(now()->startOfWeek(Carbon::MONDAY)),
        ];

        try {
            $tijdsloten = Tijdslot::getAgenda($request->user()->id, $maandag->format('Y-m-d'), $zondag->format('Y-m-d'));
        } catch (QueryException $exception) {
            Log::error('Agenda ophalen mislukt.', ['fout' => $exception->getMessage()]);

            return view('agenda.index', $week + [
                'dagen' => [],
                'aantalAfspraken' => 0,
                'melding' => 'Uw agenda kan op dit moment niet worden geladen. Probeer het later opnieuw.',
            ]);
        }

        // Alleen bij een afspraak die al begonnen is, kan de tandarts een behandeling registreren
        foreach ($tijdsloten as $tijdslot) {
            $tijdslot->isBegonnen = Carbon::parse($tijdslot->datum . ' ' . $tijdslot->begintijd)->isPast();
        }

        // Een lege week is geen fout: de view toont dan een uitleg met een link naar Beschikbaarheid
        return view('agenda.index', $week + [
            'dagen' => collect($tijdsloten)->groupBy('datum'),
            'aantalAfspraken' => collect($tijdsloten)->whereNotNull('afspraak_id')->count(),
            'melding' => null,
        ]);
    }
}
