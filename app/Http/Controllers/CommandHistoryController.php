<?php

namespace App\Http\Controllers;

use App\Domains\Platform\Models\CommandHistory;
use Artisan;
use Illuminate\Support\Facades\DB;

class CommandHistoryController extends Controller
{
    public function index()
    {

        $fields = DB::connection()->getSchemaBuilder()->getColumnListing('command_histories');

        return view('command_history.index', ['navbar_active' => 'chat'], compact('fields'));
    }

    public function pullUpdate()
    {
        Artisan::call('git:pull-update');

        return redirect()->back()->with('success', 'Mise à jour Git effectuée avec succès.');
    }

    public function getCommands()
    {
        $computers = CommandHistory::get();

        return response()->json($computers);
    }

    public function show(CommandHistory $commandHistory)
    {
        return view('command_history.show', ['navbar_active' => 'chat'], compact('commandHistory'));
    }
}
