<?php

namespace App\Http\Controllers;

use App\Models\Like;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'video_id' => 'required|exists:videos,id',
            'tip' => 'required|in:like,dislike',
        ]);

        $existingLike = Like::where('user_id', $request->user()->id)
            ->where('video_id', $request->video_id)
            ->first();

        if ($existingLike) {
            if ($existingLike->tip === $request->tip) {
                $existingLike->delete();
                return response()->json(['message' => 'Оценка удалена']);
            } else {
                $existingLike->update(['tip' => $request->tip]);
                return response()->json($existingLike);
            }
        }

        $like = Like::create([
            'tip' => $request->tip,
            'user_id' => $request->user()->id,
            'video_id' => $request->video_id,
        ]);

        return response()->json($like, 201);
    }

    public function destroy(Request $request, $videoId)
    {
        $like = Like::where('user_id', $request->user()->id)
            ->where('video_id', $videoId)
            ->first();

        if (!$like) {
            return response()->json(['message' => 'Оценка не найдена'], 404);
        }

        $like->delete();

        return response()->json(['message' => 'Оценка удалена']);
    }
}
