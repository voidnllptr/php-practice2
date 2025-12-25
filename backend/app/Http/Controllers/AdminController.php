<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    public function dashboard()
    {
        $stats = [
            'users_count' => User::count(),
            'videos_count' => Video::count(),
            'blocked_videos_count' => Video::where('zablokirovano', true)->count(),
            'total_views' => Video::sum('kolichestvo_prosmotrov'),
        ];

        return response()->json($stats);
    }

    public function users()
    {
        $users = User::withCount('videos')->get();
        return response()->json($users);
    }

    public function videos()
    {
        $videos = Video::with(['user', 'comments', 'likes'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($videos);
    }

    public function updateUserRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|in:admin,user',
        ]);

        $user->update(['role' => $request->role]);

        return response()->json($user);
    }

    public function blockUser(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            return response()->json(['message' => 'Нельзя заблокировать администратора'], 403);
        }

        $user->update(['blocked' => true]);

        return response()->json(['message' => 'Пользователь заблокирован']);
    }

    public function unblockUser(Request $request, User $user)
    {
        $user->update(['blocked' => false]);

        return response()->json(['message' => 'Пользователь разблокирован']);
    }
}
