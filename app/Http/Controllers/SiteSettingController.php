<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\SiteSetting;
use App\Domains\Publishing\Models\SiteText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class SiteSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function mapMechanic()
    {
        $views = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php'))
            ->map(function ($file) {
                $content = File::get($file->getPathname());
                preg_match_all('/(href|hx-get)="([^"]+)"/', $content, $matches);
                $links = $matches[2] ?? [];

                return [
                    'view' => str_replace(resource_path('views/'), '', $file->getPathname()),
                    'links' => $links,
                ];
            });

        $routes = collect(Route::getRoutes())->map(function ($route) {
            return [
                'uri' => '/'.ltrim($route->uri(), '/'),
                'name' => $route->getName(),
                'method' => implode('|', $route->methods()),
            ];
        });

        $graph = $views->map(function ($view) {
            return [
                'node' => $view['view'],
                'links' => collect($view['links'])
                    ->filter(fn ($l) => str_starts_with($l, '/'))
                    ->values(),
            ];
        });

        return view('site_settings.map', compact('routes', 'graph'));
    }

    public function index(Request $request)
    {
        $query = SiteSetting::query();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('key', 'like', "%{$q}%")
                ->orWhere('value', 'like', "%{$q}%");
        }

        $items = $query->orderBy('key')->paginate(20);

        return view('site_settings.partials.index', compact('items'));
    }

    public function index_translation(Request $request)
    {
        $query = SiteText::query();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('key', 'like', "%{$q}%")
                ->orWhere('value', 'like', "%{$q}%");
        }

        $items = $query->orderBy('key')->paginate(20);

        return view('site_texts.index', ['items' => $items, 'navbar_active' => 'translation']);
    }

    public function index_c(Request $request)
    {
        $query = SiteSetting::query();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('key', 'like', "%{$q}%")
                ->orWhere('value', 'like', "%{$q}%");
        }

        $items = $query->orderBy('key')->paginate(20);

        return view('site_settings.index', compact('items'));
    }

    public function exportTranslations()
    {
        $translations = SiteText::all()->groupBy('key')->map(function ($group) {
            $langs = [];
            foreach ($group as $item) {
                $langs[$item->lang] = $item->value;
            }

            return $langs;
        });

        $json = json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return response($json)
            ->header('Content-Type', 'application/json')
            ->header('Content-Disposition', 'attachment; filename=translations.json');
    }

    public function importTranslations(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:json',
        ]);

        $json = json_decode(file_get_contents($request->file('file')->getRealPath()), true);

        if (! is_array($json)) {
            return back()->with('error', 'Invalid JSON format.');
        }

        foreach ($json as $key => $langs) {
            foreach ($langs as $lang => $value) {
                SiteText::updateOrCreate(
                    ['key' => $key, 'lang' => $lang],
                    ['value' => $value, 'type' => 'text']
                );
            }
        }

        return $this->index_translation($request)->with('success', 'Translation imported successfully.');
    }

    public function create()
    {
        return view('site_texts.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'key' => 'required|alpha_dash|unique:site_texts,key',
            'type' => 'required|string',
            'translations' => 'required|array',
            'translations.*' => 'nullable|string',
        ]);

        foreach ($request->translations as $lang => $value) {
            if ($value) {
                SiteText::updateOrCreate(
                    ['key' => $request->key, 'lang' => $lang],
                    ['value' => $value]
                );
            }
        }

        return $this->index_translation($request)->with('success', 'Translation created successfully.');
    }

    public function edit($id)
    {
        $item = SiteText::findOrFail($id);
        $translations = SiteText::where('key', $item->key)->get()->keyBy('lang');

        return view('site_texts.edit', compact('item', 'translations'));
    }

    public function updateMulti(Request $request, $key)
    {
        // Get the new key from the request, or fallback to the original key
        $newKey = $request->input('key', $key);

        foreach ($request->input('translations', []) as $lang => $data) {
            // If an ID exists, update that record, otherwise create new
            if (! empty($data['id'])) {
                $translation = SiteText::find($data['id']);
                if ($translation) {
                    $translation->update([
                        'key' => $newKey,
                        'value' => $data['value'] ?? '',
                    ]);
                }
            } else {
                SiteText::create([
                    'key' => $newKey,
                    'lang' => $lang,
                    'value' => $data['value'] ?? '',
                ]);
            }
        }

        return redirect()->route('site-texts.index')->with('success', 'All translations updated!');
    }

    public function update(Request $request, $id)
    {
        $item = SiteSetting::findOrFail($id);

        $v = Validator::make($request->all(), [
            'value' => 'nullable',
            'type' => 'required|in:color,text,html,css,js,boolean,json',
            'meta' => 'nullable|array',
            'note' => 'nullable|string',
        ]);
        $v->validate();

        $userId = optional(Auth::user())->id;

        if (in_array($request->type, ['color', 'size'])) {
            SiteSetting::put($item->key, $request->value, $request->type, $request->meta, $userId, $request->note);
        } else {
            foreach ($request->value as $lang => $val) {
                $translatedKey = $item->key.'.'.$lang;
                SiteSetting::put($translatedKey, $val, $request->type, $request->meta, $userId, $request->note);
            }
        }

        SiteSetting::clearCache();

        return redirect()->route('site-settings.index')->with('success', 'Mechanic updated.');
    }

    public function destroy($id)
    {
        $item = SiteSetting::findOrFail($id);
        $item->delete();
        SiteSetting::clearCache();

        return redirect()->route('site-settings.index')->with('success', 'Mechanic deleted.');
    }

    public function ajaxUpdate(Request $request, $id)
    {
        $item = SiteSetting::findOrFail($id);
        $value = $request->input('value');
        $type = $request->input('type', $item->type);
        $note = $request->input('note', null);

        $userId = optional(Auth::user())->id;
        SiteSetting::put($item->key, $value, $type, $item->meta, $userId, $note);
        SiteSetting::clearCache();

        return response()->json(['success' => true, 'value' => $value]);
    }

    public function versions($id)
    {
        $item = SiteSetting::findOrFail($id);
        $versions = $item->versions()->orderByDesc('created_at')->paginate(20);

        return view('site_settings.versions', compact('item', 'versions'));
    }

    public function revert($id, $versionId)
    {
        $item = SiteSetting::findOrFail($id);
        $version = $item->versions()->findOrFail($versionId);

        $userId = optional(Auth::user())->id;
        SiteSetting::put($item->key, $version->value, $version->type, $version->meta, $userId, "reverted to version {$versionId}");
        SiteSetting::clearCache();
        $item = SiteSetting::findOrFail($id);

        return view('site_settings.edit', compact('item'));
    }

    public function export()
    {
        $translations = SiteText::all()
            ->groupBy('lang')
            ->map(fn ($group) => $group->pluck('value', 'key'))
            ->toArray();

        return response()->json($translations);
    }

    public function import(Request $request)
    {
        $json = json_decode(file_get_contents($request->file('file')), true);

        foreach ($json as $lang => $entries) {
            foreach ($entries as $key => $value) {
                SiteText::updateOrCreate(
                    ['key' => $key, 'lang' => $lang],
                    ['value' => $value]
                );
            }
        }

        return $this->index_translation($request)->with('success', 'Translation imported successfully.');
    }
}
