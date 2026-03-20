<?php

namespace App\Http\Controllers;

use App\Domains\Intelligence\Models\Sequence;
use Illuminate\Http\Request;

class SequenceController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'script_ids' => 'required|array',
            'script_ids.*' => 'exists:scripts,id',
        ]);

        $sequence = Sequence::create([
            'user_id' => auth()->id(),
            'name' => $request->name,
        ]);

        foreach ($request->script_ids as $index => $id) {
            $sequence->scripts()->attach($id, ['order' => $index]);
        }

        return response()->json($sequence->load('scripts'));
    }
}

