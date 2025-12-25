<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $query = Video::with(['user'])
            ->where('zablokirovano', false);

        if (!$request->user() || !$request->user()->isAdmin()) {
            $query->where(function($q) {
                $q->where('dostup', 'publichnoe')
                  ->orWhere('dostup', 'po_ssylke');
            });
        }

        $videos = $query->orderBy('created_at', 'desc')->get();

        return response()->json($videos);
    }

    public function show(Video $video)
    {
        if ($video->zablokirovano && (!auth()->user() || !auth()->user()->isAdmin())) {
            return response()->json(['message' => 'Видео заблокировано'], 403);
        }

        if ($video->dostup === 'privatnoe' && (!auth()->user() || auth()->user()->id !== $video->user_id)) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        $video->increment('kolichestvo_prosmotrov');
        
        $video->load(['user', 'comments.user', 'comments.replies.user', 'likes']);

        return response()->json($video);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nazvanie' => 'required|string|max:255',
            'opisanie' => 'nullable|string',
            'video' => 'required|file|mimes:mp4,avi,mov,wmv|max:102400',
            'oblozhka' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'dostup' => 'required|in:publichnoe,privatnoe,po_ssylke',
        ]);

        $videoPath = $request->file('video')->store('videos', 'public');
        $oblozhkaPath = null;

        if ($request->hasFile('oblozhka')) {
            $oblozhkaPath = $request->file('oblozhka')->store('oblozhki', 'public');
        }

        $video = Video::create([
            'nazvanie' => $request->nazvanie,
            'opisanie' => $request->opisanie,
            'ssylka' => $videoPath,
            'oblozhka' => $oblozhkaPath,
            'dlitelnost' => $this->getVideoDuration($request->file('video')),
            'dostup' => $request->dostup,
            'user_id' => $request->user()->id,
            'kolichestvo_prosmotrov' => 0,
            'zablokirovano' => false,
        ]);

        return response()->json($video, 201);
    }

    public function update(Request $request, Video $video)
    {
        if ($video->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        $request->validate([
            'nazvanie' => 'required|string|max:255',
            'opisanie' => 'nullable|string',
            'dostup' => 'required|in:publichnoe,privatnoe,po_ssylke',
        ]);

        $video->update($request->only(['nazvanie', 'opisanie', 'dostup']));

        return response()->json($video);
    }

    public function destroy(Video $video)
    {
        if ($video->user_id !== auth()->user()->id && !auth()->user()->isAdmin()) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        Storage::disk('public')->delete($video->ssylka);
        if ($video->oblozhka) {
            Storage::disk('public')->delete($video->oblozhka);
        }

        $video->delete();

        return response()->json(['message' => 'Видео удалено']);
    }

    public function block(Request $request, Video $video)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        $request->validate([
            'prichina_blokirovki' => 'required|string',
        ]);

        $video->update([
            'zablokirovano' => true,
            'prichina_blokirovki' => $request->prichina_blokirovki,
        ]);

        return response()->json($video);
    }

    public function unblock(Request $request, Video $video)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Доступ запрещен'], 403);
        }

        $video->update([
            'zablokirovano' => false,
            'prichina_blokirovki' => null,
        ]);

        return response()->json($video);
    }

    private function getVideoDuration($file)
    {
        return '00:00';
    }
}