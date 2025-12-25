<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request, $videoId)
    {
        $comments = Comment::with(['user', 'replies.user'])
            ->where('video_id', $videoId)
            ->whereNull('roditel_id')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($comments);
    }

    public function store(Request $request)
    {
        $request->validate([
            'soderzhimoe' => 'required|string|max:1000',
            'video_id' => 'required|exists:videos,id',
            'roditel_id' => 'nullable|exists:comments,id',
        ]);

        $comment = Comment::create([
            'soderzhimoe' => $request->soderzhimoe,
            'user_id' => $request->user()->id,
            'video_id' => $request->video_id,
            'roditel_id' => $request->roditel_id,
        ]);

        return response()->json($comment->load(['user', 'replies']), 201);
    }

    public function update(Request $request, Comment $comment)
    {
        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        $request->validate([
            'soderzhimoe' => 'required|string|max:1000',
        ]);

        $comment->update(['soderzhimoe' => $request->soderzhimoe]);

        return response()->json($comment->load('user'));
    }

    public function destroy(Request $request, Comment $comment)
    {
        if ($comment->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'Комментарий удален']);
    }
}
