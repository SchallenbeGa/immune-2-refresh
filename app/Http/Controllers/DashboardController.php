<?php

namespace App\Http\Controllers;

use App\Domains\Platform\Models\Visit;
use Carbon\Carbon;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(HttpRequest $request)
    {
        $visitsToday = Visit::whereDate('created_at', today())->count();
        $visitsThisWeek = Visit::whereBetween('created_at', [now()->startOfWeek(), now()])->count();
        $visitsThisMonth = Visit::whereMonth('created_at', now()->month)->count();
        $visitsPerDay = Visit::selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $chartData['visits_per_day'] = [
            'labels' => $visitsPerDay->pluck('date')->map(fn ($d) => Carbon::parse($d)->format('d M'))->toArray(),
            'datasets' => [[
                'label' => 'Visites',
                'data' => $visitsPerDay->pluck('total')->toArray(),
                'borderColor' => '#007bff',
                'backgroundColor' => 'rgba(0,123,255,0.1)',
                'fill' => true,
                'tension' => 0.3,
            ]],
        ];

        $topUrls = Visit::select('url', DB::raw('count(*) as total'))
            ->groupBy('url')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $chartData['top_urls'] = [
            'labels' => $topUrls->pluck('url')->toArray(),
            'datasets' => [[
                'label' => 'Visites',
                'data' => $topUrls->pluck('total')->toArray(),
                'backgroundColor' => '#6f42c1',
            ]],
        ];

        $userAgents = Visit::select('user_agent')->get();
        $browsers = [];

        foreach ($userAgents as $ua) {
            $agent = strtolower($ua->user_agent);
            if (str_contains($agent, 'chrome') && ! str_contains($agent, 'edg')) {
                $browsers['Chrome'] = ($browsers['Chrome'] ?? 0) + 1;
            } elseif (str_contains($agent, 'firefox')) {
                $browsers['Firefox'] = ($browsers['Firefox'] ?? 0) + 1;
            } elseif (str_contains($agent, 'safari') && ! str_contains($agent, 'chrome')) {
                $browsers['Safari'] = ($browsers['Safari'] ?? 0) + 1;
            } elseif (str_contains($agent, 'edg')) {
                $browsers['Edge'] = ($browsers['Edge'] ?? 0) + 1;
            } else {
                $browsers['Autres'] = ($browsers['Autres'] ?? 0) + 1;
            }
        }

        $chartData['user_agents'] = [
            'labels' => array_keys($browsers),
            'datasets' => [[
                'data' => array_values($browsers),
                'backgroundColor' => ['#0d6efd', '#fd7e14', '#198754', '#6f42c1', '#adb5bd'],
            ]],
        ];

        $geo = Visit::select('country', DB::raw('count(*) as total'))
            ->whereNotNull('country')
            ->where('country', '!=', 'Unknown')
            ->groupBy('country')
            ->orderByDesc('total')
            ->get();
        $chartData['geo_data'] = [
            'labels' => $geo->pluck('country')->toArray(),
            'datasets' => [[
                'label' => 'Visites par pays',
                'data' => $geo->pluck('total')->toArray(),
                'backgroundColor' => '#20c997',
            ]],
        ];

        return view('visits.index', compact(
            'visitsToday',
            'visitsThisWeek',
            'visitsThisMonth',
            'chartData'
        ));
    }

    public function getVisits()
    {
        $computers = Visit::get();

        return response()->json($computers);
    }
}
