<?php

namespace App\Http\Controllers;

use App\Domains\Platform\Models\Check;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CheckController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');

        $query = Check::query()->orderByDesc('created_at');

        if ($q) {
            $query->where(function ($qBuilder) use ($q) {
                $qBuilder->where('name', 'like', "%{$q}%")
                    ->orWhere('type', 'like', "%{$q}%")
                    ->orWhere('config', 'like', "%{$q}%");
            });
        }

        $items = $query->with([
            'latestResult',
            'results' => function ($q) {
                $q->orderByDesc('created_at')->limit(90);
            },
        ])->paginate(20);

        $startDate = Carbon::today()->subDays(89);
        foreach ($items as $check) {
            $resultsByDate = $check->results->groupBy(fn ($r) => $r->created_at->format('Y-m-d'));
            $history = [];
            $successCount = 0;

            for ($i = 0; $i < 90; $i++) {
                $date = $startDate->copy()->addDays($i)->format('Y-m-d');
                $dailyResults = $resultsByDate[$date] ?? collect();

                $dailySuccessCount = $dailyResults->where('success', true)->count();
                $dailyTotalCount = $dailyResults->count();

                $dailySuccessPercent = $dailyTotalCount > 0
                    ? round($dailySuccessCount / $dailyTotalCount * 100, 2)
                    : null;

                if ((int) $dailySuccessPercent === 100) {
                    $successCount++;
                }

                // Link to daily results page (you can create route: check.results)
                $link = route('check.results', ['check' => $check->id, 'date' => $date]);

                $history[] = [
                    'date' => $date,
                    'results' => $dailyResults,
                    'success_percent' => $dailySuccessPercent,
                    'link' => $link,
                ];
            }

            $check->setAttribute('history', $history);
            $check->setAttribute('uptime_percent', round($successCount / 90 * 100, 2));
        }

        return view('checks.index', compact('items'));
    }

    public function results(Check $check, Request $request)
    {
        $date = $request->query('date'); // optional filter by day
        $query = $check->results(); // assuming a `results()` relation exists
        if ($date) {
            $query->whereDate('created_at', $date);
        }
        $results = $query->orderBy('created_at', 'desc')->get();

        return view('checks.results', compact('check', 'results', 'date'));
    }

    public function create()
    {
        return view('checks.form', ['check' => new Check]);
    }

    public function copy(Check $check)
    {
        // Duplicate the check record
        $newCheck = $check->replicate(); // clone all attributes except id, timestamps
        $newCheck->name = $check->name.' (Copy)';
        $newCheck->active = false; // optional: set inactive by default
        $newCheck->push(); // save new instance

        return redirect()
            ->route('check.index')
            ->with('success', "Check '{$check->name}' copied successfully.");
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request);

        $check = Check::create($data);

        return redirect()->route('check.index')->with('success', 'Check created.');
    }

    public function edit($id)
    {
        $check = Check::findOrFail($id);

        return view('checks.form', compact('check'));
    }

    public function update(Request $request, $id)
    {
        $check = Check::findOrFail($id);

        $data = $this->validateRequest($request, $check->id);

        $check->update($data);

        return redirect()->route('check.index')->with('success', 'Check updated.');
    }

    public function destroy($id)
    {
        $check = Check::findOrFail($id);
        $check->delete();

        return redirect()->route('check.index')->with('success', 'Check deleted.');
    }

    public function export()
    {
        $filename = 'checks-'.now()->format('Ymd_His').'.json';

        $checks = Check::with('results')->get()->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'type' => $c->type,
                'config' => $c->config,
                'frequency' => $c->frequency,
                'active' => (bool) $c->active,
                'alert_threshold' => $c->alert_threshold,
            ];
        });

        $response = new StreamedResponse(function () use ($checks) {
            echo $checks->toJson(JSON_PRETTY_PRINT);
        });

        $response->headers->set('Content-Type', 'application/json');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        return $response;
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:json,txt'],
            'mode' => ['nullable', Rule::in(['create', 'merge', 'overwrite'])],
        ]);

        $content = file_get_contents($request->file('file')->getRealPath());
        $items = json_decode($content, true);

        if (! is_array($items)) {
            return back()->with('success', null)->withErrors(['file' => 'Invalid JSON file.']);
        }

        $created = 0;
        $updated = 0;

        foreach ($items as $item) {
            // expected fields: name,type,config,frequency,active,alert_threshold
            $payload = [
                'name' => $item['name'] ?? 'Imported check '.Str::random(6),
                'type' => $item['type'] ?? 'http',
                'config' => $item['config'] ?? null,
                'frequency' => $item['frequency'] ?? 5,
                'active' => isset($item['active']) ? (bool) $item['active'] : true,
                'alert_threshold' => $item['alert_threshold'] ?? 1,
            ];

            if ($request->input('mode') === 'overwrite' && ! empty($item['id'])) {
                $existing = Check::find($item['id']);
                if ($existing) {
                    $existing->update($payload);
                    $updated++;

                    continue;
                }
            }

            // merge if same name+type exists
            if ($request->input('mode') === 'merge') {
                $existing = Check::where('name', $payload['name'])->where('type', $payload['type'])->first();
                if ($existing) {
                    $existing->update(array_merge($existing->toArray(), $payload));
                    $updated++;

                    continue;
                }
            }

            Check::create($payload);
            $created++;
        }

        return redirect()->route('check.index')->with('success', "Import complete. Created: {$created}, updated: {$updated}");
    }

    protected function validateRequest(Request $request, $id = null)
    {
        $rules = [
            'name' => ['required', 'string', 'max:191'],
            'type' => ['required', 'string', 'max:50'],
            'config' => ['nullable', 'string'], // we'll parse JSON if string
            'frequency' => ['required', 'integer', 'min:1'],
            'active' => ['nullable', 'boolean'],
            'alert_threshold' => ['nullable', 'integer', 'min:1'],
        ];

        $v = $request->validate($rules);

        // if config is JSON string, decode; if empty string, set null
        $cfg = $v['config'] ?? null;
        if (is_string($cfg)) {
            $cfgTrim = trim($cfg);
            if ($cfgTrim === '') {
                $v['config'] = null;
            } else {
                // try decode
                $decoded = json_decode($cfgTrim, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $v['config'] = $decoded;
                } else {
                    // allow key=value pairs (legacy) or simple string -> store as {'value': '...'}
                    $v['config'] = ['raw' => $cfgTrim];
                }
            }
        }

        // cast booleans properly
        $v['active'] = isset($v['active']) ? boolval($v['active']) : true;
        $v['alert_threshold'] = $v['alert_threshold'] ?? 1;

        return $v;
    }
}
