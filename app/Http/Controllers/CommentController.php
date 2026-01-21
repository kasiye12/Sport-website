<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\Player;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

// Add this line - extend the base Controller class
class CommentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['getComments', 'show', 'getReplies']);
    }

    /**
     * Store a new comment
     */
    public function store(Request $request)
    {
        Log::info('Comment store request:', $request->all());
        
        $validator = Validator::make($request->all(), [
            'content' => 'required|min:3|max:1000',
            'parent_id' => 'nullable|exists:comments,id',
            'commentable_id' => 'required',
            'commentable_type' => 'required|in:event,team,player'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
                'message' => 'Validation failed'
            ], 422);
        }

        // Determine commentable model
        $commentable = $this->getCommentableModel(
            $request->commentable_type,
            $request->commentable_id
        );

        if (!$commentable) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid commentable item'
            ], 404);
        }

        // Extract mentions from content
        $mentions = $this->extractMentions($request->content);

        try {
            $comment = Comment::create([
                'user_id' => Auth::id(),
                'content' => $request->content,
                'parent_id' => $request->parent_id,
                'commentable_id' => $commentable->id,
                'commentable_type' => get_class($commentable),
                'mentions' => $mentions,
                'likes_count' => 0,
                'is_pinned' => false,
                'is_edited' => false
            ]);

            // Load relationships for response
            $comment->load(['user', 'replies.user']);

            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully',
                'comment' => $comment,
                'html' => view('comments.partials.comment', [
                    'comment' => $comment,
                    'isPinned' => false,
                    'time_ago' => $comment->created_at->diffForHumans()
                ])->render()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Comment creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create comment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a comment
     */
    public function update(Request $request, Comment $comment)
    {
        // Check authorization
        if (Auth::id() !== $comment->user_id && !Auth::user()->is_admin && !Auth::user()->is_moderator) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to edit this comment'
            ], 403);
        }

        $request->validate([
            'content' => 'required|min:3|max:1000'
        ]);

        $mentions = $this->extractMentions($request->content);

        $comment->update([
            'content' => $request->content,
            'is_edited' => true,
            'mentions' => $mentions
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Comment updated successfully',
            'content' => $comment->content,
            'is_edited' => $comment->is_edited
        ]);
    }

    /**
     * Delete a comment
     */
    public function destroy(Comment $comment)
    {
        // Check authorization
        if (Auth::id() !== $comment->user_id && !Auth::user()->is_admin && !Auth::user()->is_moderator) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this comment'
            ], 403);
        }

        try {
            // If it's a parent comment, delete all replies first
            if ($comment->replies()->count() > 0) {
                $comment->replies()->delete();
            }

            $comment->delete();

            return response()->json([
                'success' => true,
                'message' => 'Comment deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Comment deletion failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete comment'
            ], 500);
        }
    }

    /**
     * Like/unlike a comment
     */
    public function like(Comment $comment)
    {
        $user = Auth::user();
        
        try {
            // Check if already liked (simple implementation)
            $existingLike = $comment->likes()->where('user_id', $user->id)->first();
            
            if ($existingLike) {
                $existingLike->delete();
                $comment->decrement('likes_count');
                $liked = false;
            } else {
                $comment->likes()->create(['user_id' => $user->id]);
                $comment->increment('likes_count');
                $liked = true;
            }

            return response()->json([
                'success' => true,
                'liked' => $liked,
                'likes_count' => $comment->likes_count
            ]);
            
        } catch (\Exception $e) {
            Log::error('Comment like failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to like comment'
            ], 500);
        }
    }

    /**
     * Pin/unpin a comment
     */
    public function pin(Comment $comment)
    {
        // Only admins and moderators can pin comments
        if (!Auth::user()->is_admin && !Auth::user()->is_moderator) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to pin comments'
            ], 403);
        }

        try {
            $comment->update(['is_pinned' => !$comment->is_pinned]);

            return response()->json([
                'success' => true,
                'pinned' => $comment->is_pinned,
                'message' => $comment->is_pinned 
                    ? 'Comment pinned successfully' 
                    : 'Comment unpinned successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Comment pin failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to pin comment'
            ], 500);
        }
    }

    /**
     * Get comments for a specific item
     */
    public function getComments(Request $request)
    {
        Log::info('Get comments request:', $request->all());
        
        $request->validate([
            'commentable_id' => 'required',
            'commentable_type' => 'required|in:event,team,player',
            'sort' => 'in:recent,popular,oldest'
        ]);

        $commentable = $this->getCommentableModel(
            $request->commentable_type,
            $request->commentable_id
        );

        if (!$commentable) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found'
            ], 404);
        }

        // Get top-level comments (no parent)
        $query = $commentable->comments()
            ->whereNull('parent_id')
            ->with(['user', 'replies.user']);

        // Apply sorting
        switch ($request->get('sort', 'recent')) {
            case 'popular':
                $query->orderBy('likes_count', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $comments = $query->paginate(10);

        return response()->json([
            'success' => true,
            'comments' => $comments,
            'total' => $comments->total(),
            'html' => view('comments.list', [
                'comments' => $comments,
                'commentable_type' => $request->commentable_type,
                'commentable_id' => $request->commentable_id
            ])->render()
        ]);
    }

    /**
     * Get replies for a comment
     */
    public function getReplies(Comment $comment)
    {
        try {
            $replies = $comment->replies()
                ->with('user')
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'replies' => $replies,
                'html' => view('comments.partials.replies', ['replies' => $replies])->render()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get replies failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load replies'
            ], 500);
        }
    }

    /**
     * Show a single comment
     */
    public function show(Comment $comment)
    {
        try {
            $comment->load(['user', 'replies.user']);

            return response()->json([
                'success' => true,
                'comment' => $comment
            ]);
            
        } catch (\Exception $e) {
            Log::error('Show comment failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load comment'
            ], 500);
        }
    }

    /**
     * Report a comment
     */
    public function report(Request $request, Comment $comment)
    {
        $request->validate([
            'reason' => 'required|string|max:255'
        ]);

        try {
            // Create report
            $comment->reports()->create([
                'user_id' => Auth::id(),
                'reason' => $request->reason
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Comment reported successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Report comment failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to report comment'
            ], 500);
        }
    }

    /**
     * Reply to a comment
     */
    public function reply(Request $request, Comment $comment)
    {
        $request->validate([
            'content' => 'required|min:3|max:1000'
        ]);

        try {
            // Create reply
            $reply = Comment::create([
                'user_id' => Auth::id(),
                'content' => $request->content,
                'parent_id' => $comment->id,
                'commentable_id' => $comment->commentable_id,
                'commentable_type' => $comment->commentable_type,
                'likes_count' => 0,
                'is_pinned' => false,
                'is_edited' => false
            ]);

            $reply->load('user');

            return response()->json([
                'success' => true,
                'message' => 'Reply added successfully',
                'reply' => $reply,
                'html' => view('comments.partials.reply', [
                    'reply' => $reply,
                    'time_ago' => $reply->created_at->diffForHumans()
                ])->render()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Reply creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create reply'
            ], 500);
        }
    }

    /**
     * Helper methods
     */
    private function getCommentableModel($type, $id)
    {
        switch ($type) {
            case 'event':
                return SportsEvent::find($id);
            case 'team':
                return Team::find($id);
            case 'player':
                return Player::find($id);
            default:
                return null;
        }
    }

    private function extractMentions($content)
    {
        preg_match_all('/@(\w+)/', $content, $matches);
        
        if (empty($matches[1])) {
            return null;
        }

        $userIds = User::whereIn('username', $matches[1])
            ->orWhereIn('name', $matches[1])
            ->pluck('id')
            ->toArray();

        return !empty($userIds) ? $userIds : null;
    }
}