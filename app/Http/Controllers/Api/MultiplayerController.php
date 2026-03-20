<?php

namespace App\Http\Controllers\Api;

use App\Domains\Arcade\Models\Level;
use App\Domains\Arcade\Models\Room;
use App\Domains\Arcade\Models\RoomPlayer;
use App\Domains\Publishing\Models\Language;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MultiplayerController extends Controller
{
    public function leaderboard(Room $room)
    {
        $players = $room->players()->with('user')->get()->map(function ($p) {
            return [
                'id' => $p->user->id,
                'username' => $p->user->username,
                'score' => $p->score ?? 0,
            ];
        });

        return response()->json(['players' => $players]);
    }

    public function state($room)
    {
        $room = Room::where('code', strtoupper($room))
            ->with(['players.user', 'levels.words'])
            ->firstOrFail();

        return response()->json([
            'id' => $room->id,
            'code' => $room->code,
            'status' => $room->status,
            'language' => $room->language,
            'level_count' => $room->level_count,
            'players' => $room->players->map(fn ($p) => [
                'id' => $p->user->id,
                'username' => $p->user->username,
                'score' => $p->score ?? 0,
            ]),
            'levels' => $room->levels->map(fn ($l) => [
                'id' => $l->id,
                'name' => $l->name,
                'theme' => $l->theme,
                'xp_reward' => $l->xp_reward,
                'letters' => json_decode($l->letters),
                'words' => $l->words->pluck('word'),
            ]),
        ]);
    }

    public function createRoom(Request $request)
    {
        $request->validate([
            'language' => 'nullable|string',
            'level_count' => 'nullable|integer|min:1|max:10',
            'mixed' => 'nullable|boolean',
        ]);

        $levelCount = $request->level_count ?? 1;

        $room = Room::create([
            'code' => strtoupper(Str::random(6)),
            'language' => $request->language ?? 'mixed',
            'level_count' => $levelCount,
        ]);

        RoomPlayer::create([
            'room_id' => $room->id,
            'user_id' => Auth::id(),
        ]);

        if ($request->mixed ?? false) {
            $levels = Level::inRandomOrder()->take($levelCount)->get();
        } else {
            $language = Language::where('code', $request->language)->firstOrFail();
            $levels = Level::where('language_id', $language->id)->inRandomOrder()->take($levelCount)->get();
        }

        $room->levels()->attach($levels->pluck('id'));

        return response()->json([
            'id' => $room->id,
            'code' => $room->code,
            'language' => $room->language,
            'level_count' => $room->level_count,
            'players' => $room->players->map(function ($player) {
                return [
                    'id' => $player->user->id,
                    'username' => $player->user->username,
                    'score' => $player->score ?? 0,
                ];
            }),
            'status' => $room->status,
            'levels' => $room->levels->map(function ($level) {
                return [
                    'id' => $level->id,
                    'name' => $level->name,
                    'theme' => $level->theme,
                    'xp_reward' => $level->xp_reward,
                    'letters' => json_decode($level->letters), // <<< HERE
                    'words' => $level->words->pluck('word'),
                ];
            }),
        ]);
    }

    public function joinRoom(Request $request)
    {
        $request->validate([
            'code' => 'required|string|exists:rooms,code',
        ]);

        $room = Room::where('code', strtoupper($request->code))->firstOrFail();

        if ($room->players()->where('user_id', Auth::id())->exists()) {
            return response()->json($room->load('levels', 'players'));
        }

        RoomPlayer::create([
            'room_id' => $room->id,
            'user_id' => Auth::id(),
        ]);

        $room->load(['players.user', 'levels.words']);

        return response()->json([
            'id' => $room->id,
            'code' => $room->code,
            'status' => $room->status,
            'language' => $room->language,
            'level_count' => $room->level_count,

            'players' => $room->players->map(function ($player) {
                return [
                    'id' => $player->user->id,
                    'username' => $player->user->username,
                    'score' => $player->score ?? 0,
                ];
            }),

            'levels' => $room->levels->map(function ($level) {
                return [
                    'id' => $level->id,
                    'name' => $level->name,
                    'theme' => $level->theme,
                    'xp_reward' => $level->xp_reward,
                    'letters' => json_decode($level->letters),
                    'words' => $level->words->pluck('word'),
                ];
            }),
        ]);
    }

    public function startRoom(Room $room)
    {
        if ($room->status !== 'waiting') {
            return response()->json(['message' => 'Room already started'], 400);
        }

        $room->status = 'started';
        $room->save();

        $room->load(['players.user', 'levels.words']);

        return response()->json([
            'id' => $room->id,
            'code' => $room->code,
            'status' => $room->status,
            'language' => $room->language,
            'level_count' => $room->level_count,

            'players' => $room->players->map(function ($player) {
                return [
                    'id' => $player->user->id,
                    'username' => $player->user->username,
                    'score' => $player->score ?? 0,
                ];
            }),

            'levels' => $room->levels->map(function ($level) {
                return [
                    'id' => $level->id,
                    'name' => $level->name,
                    'theme' => $level->theme,
                    'xp_reward' => $level->xp_reward,
                    'letters' => json_decode($level->letters),
                    'words' => $level->words->pluck('word'),
                ];
            }),
        ]);
    }

    public function submitScore(Request $request, Room $room)
    {
        $request->validate([
            'score' => 'required|integer|min:0',
        ]);

        $player = RoomPlayer::where('room_id', $room->id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $player->score = $request->score;
        $player->save();

        return response()->json($player);
    }

    public function roomDetails(Room $room)
    {
        $room->load('levels', 'players.user');
        $leaderboard = $room->players()->with('user')->orderByDesc('score')->get();

        return response()->json([
            'room' => $room,
            'leaderboard' => $leaderboard,
        ]);
    }
}
