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
            'content' => 'required|string|min:3|max:1000',
            'parent_id' => 'nullable|exists:comments,id',
            'commentable_id' => 'required|integer',
            'commentable_type' => 'required|in:event,team,player'
        ]);

        if ($validator->fails()) {
            Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
                'message' => 'Validation failed. Please check your input.'
            ], 422);
        }

        // Determine commentable model
        $commentable = $this->getCommentableModel(
            $request->commentable_type,
            $request->commentable_id
        );

        if (!$commentable) {
            Log::error('Commentable item not found:', [
                'type' => $request->commentable_type,
                'id' => $request->commentable_id
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Item not found'
            ], 404);
        }

        // Extract mentions from content
        $mentions = $this->extractMentions($request->content);

        try {
            $comment = Comment::create([
                'user_id' => Auth::id(),
                'content' => strip_tags($request->content), // Sanitize input
                'parent_id' => $request->parent_id,
                'commentable_id' => $commentable->id,
                'commentable_type' => $this->getModelClass($request->commentable_type),
                'mentions' => $mentions,
                'likes_count' => 0,
                'liked_by' => [],
                'is_pinned' => false,
                'is_edited' => false,
                'is_approved' => true
            ]);

            Log::info('Comment created:', ['id' => $comment->id]);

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
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create comment. Please try again.'
            ], 500);
        }
    }

    /**
     * Update a comment
     */
    public function update(Request $request, Comment $comment)
    {
        // Check authorization
        if (!$comment->canEdit(Auth::user())) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to edit this comment'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'content' => 'required|string|min:3|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $mentions = $this->extractMentions($request->content);

            $comment->update([
                'content' => strip_tags($request->content),
                'is_edited' => true,
                'mentions' => $mentions
            ]);

            Log::info('Comment updated:', ['id' => $comment->id]);

            return response()->json([
                'success' => true,
                'message' => 'Comment updated successfully',
                'content' => $comment->content,
                'is_edited' => $comment->is_edited
            ]);
            
        } catch (\Exception $e) {
            Log::error('Comment update failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update comment'
            ], 500);
        }
    }

    /**
     * Delete a comment
     */
    public function destroy(Comment $comment)
    {
        // Check authorization
        if (!$comment->canEdit(Auth::user())) {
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

            Log::info('Comment deleted:', ['id' => $comment->id]);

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
     * Like/unlike a comment (Simple system without separate table)
     */
    public function like(Comment $comment)
    {
        try {
            $user = Auth::user();
            
            // Use the toggleLike method from Comment model
            $liked = $comment->toggleLike($user);
            
            if ($liked === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to like/unlike comment'
                ], 500);
            }

            Log::info('Comment liked/unliked:', [
                'comment_id' => $comment->id,
                'user_id' => $user->id,
                'liked' => $liked,
                'likes_count' => $comment->likes_count
            ]);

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
        $user = Auth::user();
        if (!($user->is_admin ?? false) && !($user->is_moderator ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to pin comments'
            ], 403);
        }

        try {
            $comment->update(['is_pinned' => !$comment->is_pinned]);

            Log::info('Comment pinned/unpinned:', [
                'comment_id' => $comment->id,
                'pinned' => $comment->is_pinned
            ]);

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
        
        $validator = Validator::make($request->all(), [
            'commentable_id' => 'required|integer',
            'commentable_type' => 'required|in:event,team,player',
            'sort' => 'in:recent,popular,oldest',
            'page' => 'integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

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

        try {
            // Get top-level comments (no parent)
            $query = $commentable->comments()
                ->whereNull('parent_id')
                ->with(['user', 'replies.user'])
                ->approved();

            // Apply sorting
            switch ($request->get('sort', 'recent')) {
                case 'popular':
                    $query->orderBy('likes_count', 'desc')
                          ->orderBy('created_at', 'desc');
                    break;
                case 'oldest':
                    $query->orderBy('created_at', 'asc');
                    break;
                default: // recent
                    $query->orderBy('created_at', 'desc');
                    break;
            }

            $comments = $query->paginate(10, ['*'], 'page', $request->get('page', 1));

            Log::info('Comments loaded:', [
                'type' => $request->commentable_type,
                'id' => $request->commentable_id,
                'count' => $comments->count()
            ]);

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
            
        } catch (\Exception $e) {
            Log::error('Get comments failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load comments'
            ], 500);
        }
    }

    /**
     * Get replies for a comment
     */
    public function getReplies(Comment $comment)
    {
        try {
            $replies = $comment->replies()
                ->with('user')
                ->approved()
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
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Create report - you might want to create a reports table
            // For now, just log it
            Log::warning('Comment reported:', [
                'comment_id' => $comment->id,
                'user_id' => Auth::id(),
                'reason' => $request->reason
            ]);

            // In a real application, you would:
            // 1. Create a reports table
            // 2. Store the report
            // 3. Notify admins/moderators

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
        $validator = Validator::make($request->all(), [
            'content' => 'required|string|min:3|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Create reply
            $reply = Comment::create([
                'user_id' => Auth::id(),
                'content' => strip_tags($request->content),
                'parent_id' => $comment->id,
                'commentable_id' => $comment->commentable_id,
                'commentable_type' => $comment->commentable_type,
                'likes_count' => 0,
                'liked_by' => [],
                'is_pinned' => false,
                'is_edited' => false,
                'is_approved' => true
            ]);

            $reply->load('user');

            Log::info('Reply created:', [
                'reply_id' => $reply->id,
                'parent_id' => $comment->id
            ]);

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

    private function getModelClass($type)
    {
        $map = [
            'event' => 'App\Models\SportsEvent',
            'team' => 'App\Models\Team',
            'player' => 'App\Models\Player'
        ];
        
        return $map[$type] ?? null;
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