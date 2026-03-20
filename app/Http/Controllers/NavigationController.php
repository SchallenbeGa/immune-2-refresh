<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\NavigationItem;
use Illuminate\Http\Request;

class NavigationController extends Controller
{
    public function index()
    {
        $items = NavigationItem::where('location', 'navbar')
            ->orderBy('order')
            ->get();

        $nav_active = 'menu';

        return view('administration.navigation.index', compact('items', 'nav_active'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:50',
            'url' => 'required|string',
            'type' => 'required|string',
            'location' => 'required|string',
        ]);

        // Append to end
        $maxOrder = NavigationItem::where('location', $validated['location'])->max('order') ?? -1;

        NavigationItem::create([
            'label' => $validated['label'],
            'url' => $validated['url'],
            'type' => $validated['type'],
            'location' => $validated['location'],
            'order' => $maxOrder + 1,
        ]);

        return redirect()->back()->with('success', 'Menu item added.');
    }

    public function destroy($id)
    {
        $item = NavigationItem::findOrFail($id);
        $item->delete();

        return redirect()->back()->with('success', 'Menu item removed.');
    }

    public function reorder(Request $request)
    {
        $items = $request->input('items', []); // [{id: 1, order: 0}, {id: 2, order: 1}]

        foreach ($items as $entry) {
            NavigationItem::where('id', $entry['id'])->update(['order' => $entry['order']]);
        }

        return response()->json(['status' => 'success']);
    }
}
