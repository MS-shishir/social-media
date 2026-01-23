<?php

namespace App\Http\Controllers;

use App\Services\FeedRankingService;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FeedController extends Controller
{
    protected $rankingService;

    public function __construct(FeedRankingService $rankingService)
    {
        $this->rankingService = $rankingService;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        // 1. Fetch Candidate Posts
        // Pre-fetch friend IDs to avoid repeating logic in the ranking service
        $friendIds = $user->getFriendIds()->toArray();

        // Pre-fetch user interests to avoid N+1 queries during scoring
        $userInterests = $user->interests()->pluck('score', 'topic_id')->toArray();

        // Basic query logic:
        // 1. Own posts (all)
        // 2. Friends' posts (public or friends)
        // 3. Others' posts (public)
        // Added withCount for likes and comments to avoid N+1
        $candidates = Post::with(['user', 'topics']) // Removed deep comment eager loading from scoring phase
            ->withCount(['likes', 'comments'])
            ->where(function ($query) use ($friendIds, $user) {
                $query->where('user_id', $user->id)
                    ->orWhere(function ($q) use ($friendIds) {
                        $q->whereIn('user_id', $friendIds)
                            ->whereIn('privacy', ['public', 'friends']);
                    })
                    ->orWhere('privacy', 'public');
            })
            ->where('created_at', '>=', now()->subDays(7))
            ->limit(200) // Reduced limit for faster processing
            ->get();

        // 2. Score Candidates
        $scoredPosts = $candidates->map(function ($post) use ($user, $friendIds, $userInterests) {
            // Pass pre-fetched data to ranking service to avoid internal queries
            $score = $this->rankingService->calculateScore($post, $user, [
                'friend_ids' => $friendIds,
                'user_interests' => $userInterests
            ]);
            $post->ranking_score = $score;
            return $post;
        });

        // 3. Sort by Score
        $sortedFeed = $scoredPosts->sortByDesc('ranking_score')->values();

        // 4. Pagination
        $page = $request->input('page', 1);
        $perPage = config('feed.pagination.page_size', 20);

        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $sortedFeed->forPage($page, $perPage)->values(),
            $sortedFeed->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Load comments and users ONLY for the final paginated result to keep response slim and fast
        $paginated->getCollection()->load(['user', 'topics', 'likes', 'comments' => function ($q) {
            $q->with('user')->withReplies();
        }]);

        return response()->json($paginated);
    }
}
