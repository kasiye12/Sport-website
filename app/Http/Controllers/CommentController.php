<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CommentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['index', 'show']);
    }

    // Store comment for event, team, or player
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|min:3|max:1000',
            'parent_id' => 'nullable|exists:comments,id',
            'commentable_id' => 'required',
            'commentable_type' => 'required|in:event,team,player'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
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

        $comment = Comment::create([
            'user_id' => Auth::id(),
            'content' => $request->content,
            'parent_id' => $request->parent_id,
            'commentable_id' => $commentable->id,
            'commentable_type' => get_class($commentable),
            'mentions' => $mentions
        ]);

        // Load relationships for response
        $comment->load('user', 'replies');

        return response()->json([
            'success' => true,
            'message' => 'Comment added successfully',
            'comment' => $comment,
            'html' => view('comments.partials.comment', ['comment' => $comment])->render()
        ]);
    }

    public function update(Request $request, Comment $comment)
    {
        $this->authorize('update', $comment);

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

    public function destroy(Comment $comment)
    {
        $this->authorize('delete', $comment);

        // If it's a parent comment, delete all replies first
        if ($comment->replies()->count() > 0) {
            $comment->replies()->delete();
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted successfully'
        ]);
    }

    public function like(Comment $comment)
    {
        $user = Auth::user();
        
        if ($comment->isLikedBy($user)) {
            $comment->likes()->where('user_id', $user->id)->delete();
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
    }

    public function pin(Comment $comment)
    {
        $this->authorize('pin', $comment);

        $comment->update(['is_pinned' => !$comment->is_pinned]);

        return response()->json([
            'success' => true,
            'pinned' => $comment->is_pinned,
            'message' => $comment->is_pinned 
                ? 'Comment pinned successfully' 
                : 'Comment unpinned successfully'
        ]);
    }

    // Get comments for a specific item (event, team, or player)
    public function getComments(Request $request)
    {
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

        $query = $commentable->comments()->topLevel()->with(['user', 'replies.user']);

        // Apply sorting
        switch ($request->sort) {
            case 'popular':
                $query->popular();
                break;
            case 'oldest':
                $query->oldest();
                break;
            default:
                $query->recent();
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

    // Helper methods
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
            ->pluck('id')
            ->toArray();

        return !empty($userIds) ? $userIds : null;
    }
}