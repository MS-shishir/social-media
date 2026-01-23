<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use App\Models\PostInteraction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class FeedRankingService
{
    protected $trendingService;
    protected $weights;
    protected $thresholds;
    protected $decayHalfLife;

    public function __construct(TrendingService $trendingService)
    {
        $this->trendingService = $trendingService;
        $this->weights = config('feed.weights');
        $this->thresholds = config('feed.thresholds');
        $this->decayHalfLife = config('feed.decay.half_life_hours', 24);
    }

    /**
     * Calculate total score for a post for a specific user.
     */
    public function calculateScore(Post $post, User $user, array $metadata = []): float
    {
        $relationshipScore = $this->getRelationshipScore($user, $post->user, $metadata['friend_ids'] ?? null);
        $engagementScore = $this->getEngagementScore($post);
        $recencyScore = $this->getRecencyScore($post);
        $interestScore = $this->getUserInterestScore($user, $post, $metadata['user_interests'] ?? null);
        $contentTypeScore = $this->getContentTypeScore($user, $post);
        $trendingScore = $this->trendingService->getTrendingScore($post->id);

        $totalScore =
            ($relationshipScore * ($this->weights['relationship'] ?? 3.0)) +
            ($engagementScore * ($this->weights['engagement'] ?? 2.5)) +
            ($recencyScore * ($this->weights['recency'] ?? 2.0)) +
            ($interestScore * ($this->weights['interest'] ?? 1.5)) +
            ($contentTypeScore * ($this->weights['content_type'] ?? 0.8)) +
            ($trendingScore * ($this->weights['trending'] ?? 1.2));

        return $totalScore;
    }

    protected function getRelationshipScore(User $user, User $author, ?array $friendIds): float
    {
        if ($user->id === $author->id) {
            return 1.0;
        }

        // Use pre-fetched friend IDs if available
        if ($friendIds !== null) {
            return in_array($author->id, $friendIds) ? 1.0 : 0.0;
        }

        if ($user->isFriendWith($author)) {
            return 1.0;
        }

        return 0.0;
    }

    protected function getEngagementScore(Post $post): float
    {
        // Use eager-loaded counts (likes_count, comments_count) from withCount()
        $likes = $post->likes_count ?? $post->likes()->count();
        $comments = $post->comments_count ?? $post->comments()->count();

        $rawScore = ($likes * 0.5) + ($comments * 1.0);
        $saturation = $this->thresholds['engagement_saturation'] ?? 100;

        return min(1.0, $rawScore / $saturation);
    }

    protected function getRecencyScore(Post $post): float
    {
        $hoursSince = $post->created_at->diffInHours(now());
        $lambda = log(2) / $this->decayHalfLife;
        return exp(-$lambda * $hoursSince);
    }

    protected function getUserInterestScore(User $user, Post $post, ?array $userInterests): float
    {
        $postTopics = $post->topics;
        if ($postTopics->isEmpty()) {
            return 0.0;
        }

        $interestSum = 0;
        foreach ($postTopics as $topic) {
            // Use pre-fetched interests if available
            if ($userInterests !== null) {
                $interest = $userInterests[$topic->id] ?? 0;
            } else {
                $interest = $user->interests()->where('topic_id', $topic->id)->value('score') ?? 0;
            }
            $interestSum += ($interest / 100);
        }

        return min(1.0, $interestSum / $postTopics->count());
    }

    protected function getContentTypeScore(User $user, Post $post): float
    {
        return 0.5; // Neutral
    }
}
