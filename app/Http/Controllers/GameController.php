<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\User;
use App\Models\Score;
use App\Models\GameVersion;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\GameResource;
use App\Http\Resources\LeaderboardResource;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\ScoreResource;
use ZipArchive;

class GameController extends Controller
{
    public function getAllGame(Request $request)
    {
        $page = $request->query("page") ?? 0;
        $size = $request->query("size") ?? 10;
        $sortBy = $request->query("sortBy") ?? "title";
        $sortDir = $request->query("sortDir") ?? "asc";

        $query = Game::query()->withSum(["scores as total_score"], 'score');
        switch ($sortBy) {
            case "title":
                $query->orderBy("title", $sortDir);
                break;
            case "popular":
                $query->orderBy("total_score", $sortDir);
                break;
            case "uploaddate":
                $query->withMax('gameVersion', "created_at")->orderBy("game_version_max_created_at", "desc");
                break;
        }

        $dataFinal = $query->paginate($size, ["*"], "page", $page + 1);
        return response()->json([
            "page" => $page,
            "size" => $size,
            "totalElements" => $dataFinal->count(),
            "content" => GameResource::collection($dataFinal)
        ]);
    }

    public function createGame(Request $request)
    {
        $request->validate([
            "title" => "required|min:3|max:60",
            "description" => "required|max:60"
        ]);

        $slug = Str::slug($request->title);
        if (Game::where("slug", $slug)->exists()) {
            return response()->json([
                "status" => "invalid",
                "slug" => "Game title already exists"
            ], 400);
        }

        Game::create([
            "title" => $request->title,
            'slug' => $slug,
            "description" => $request->description,
            "created_by" => Auth::user()->id
        ], 201);

        return response()->json([
            "status" => "success",
            "slug" => $slug
        ]);
    }


    public function getDetailGame($slug)
    {
        $data = Game::where('slug', $slug)->first();
        $score = GameVersion::where("game_id", $data->id)->withSum(["scores as total_score"], "score")->get();
        $totalScore = $score->sum("total_score");
        $path = "games/{$data->title}/1";

        return response()->json([
            "slug" => $data->slug,
            "title" => $data->title,
            "description" => $data->description,
            "thumbnail" => $data->thumbnail,
            "uploadTimestamp" => $data->created_at,
            "author" => $data->user->username,
            "scoreCount" => $totalScore,
            "gamePath" => $path
        ]);
    }

    public function gameFileUpload(Request $request, $slug)
    {
        $game = Game::where('slug', $slug)->first();
        if (Auth::user()->id != $game->created_by) {
            return response()->json([
                "status" => 'Invalid',
                "message" => "You not developer this game"
            ], 403);
        }
        $gameVersion = GameVersion::where("game_id", $game->id)->orderBy("version", "desc")->first();
        if ($gameVersion) {
            $versiTerbaru = (int) substr($gameVersion->version, 1) + 1;
            $dataGameBaru = GameVersion::create([
                "game_id" => $game->id,
                "version" => "v" . $versiTerbaru,
                "storage_path" => "games/{$game->id}/v{$versiTerbaru}",
                "thumbnail" => "games/{$game->id}/v{$versiTerbaru}"
            ]);
        } else {
            $dataGameBaru =  GameVersion::create([
                "game_id" => $game->id,
                "version" => "v1",
                "storage_path" => "games/{$game->id}/v1",
                "thumbnail" => "games/{$game->id}/v1"
            ]);
        }

        $zip = new ZipArchive;
        $path = storage_path("app/games/{$game->id}/{$dataGameBaru->version}");
        @mkdir($path, 0755, true);

        if ($zip->open($request->file("zipfile")->path()) == true) {
            $zip->extractTo($path);
            $zip->close();
        };

        $request->file("thumbnail")->move(storage_path("app/games/{$game->id}/{$dataGameBaru->version}"), $request->file('thumbnail')->getClientOriginalName());
        return response()->json([], 200);
    }
    public function serveGame($slug, $version) {

    }

    public function updateGame(Request $request, $slug)
    {
        $request->validate([
            "title" => "required",
            "description" => "required"
        ]);
        $game = Game::where("slug", $slug)->first();
        if (Auth::user()->id != $game->created_by) {
            return response()->json([
                "status" => "Forbidden",
                "message" => "You are not the game author"
            ]);
        }
        $game->update([
            "title" => $request->title,
            "description" => $request->description
        ]);

        return response()->json([
            "status" => "success"
        ]);
    }

    public function deleteGame($slug)
    {
        $game = Game::where("slug", $slug)->first();
        if (Auth::user()->id != $game->created_by) {
            return response()->json([
                "status" => "Forbidden",
                "message" => "You are not the game author"
            ]);
        }
        $game->delete();
        return response()->json([], 204);
    }

    public function getDetailUser($username)
    {
        $user = User::where("username", $username)->first();
        if (Auth::user()->username == $username) {
            $authoredGames = Game::where("created_by", $user->id)->get();
        } else {
            $authoredGames = Game::where("created_by", $user->id)->whereHas("gameVersion")->get();
        }
        $scoreTertinggi = Score::where("user_id", $user->id)->select("game_id", DB::raw('MAX(score) as max_score'), DB::raw('max(created_at) as created_at'))->groupBy("game_id")->get();

        return response()->json([
            "username" => $user->username,
            "registeredTimestamp" => $user->created_at,
            "authoredGames" => $authoredGames->isEmpty() ? "Belum Ada game Yang didevelop" : $authoredGames,
            "highscores" => ScoreResource::collection($scoreTertinggi)
        ]);
    }

    public function leaderboardScore($slug)
    {
        $game = Game::where("slug", $slug)->first();

        $score = Score::where("game_id", $game->id)->orderBy("score", "desc")->get();
        return response()->json([
            "scores" => $score->isEmpty() ? "Leaderboard Masih Kosong" : LeaderboardResource::collection($score)
        ]);
    }

    public function uploadScore(Request $request, $slug)
    {
        $game = Game::where("slug", $slug)->first();
        $gameVersion = GameVersion::where("game_id", $game->id)->orderBy("id", "desc")->first();
        Score::create([
            "user_id" => Auth::user()->id,
            "game_version_id" => $gameVersion->id,
            "score" => $request->score,
        ]);
        return response()->json([
            "status" => "success"
        ], 201);
    }
}
