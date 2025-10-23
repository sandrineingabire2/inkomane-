<?php

namespace App\Http\Controllers;

use App\Models\TicketComment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TicketCommentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Store a newly created comment
     */
    public function store(Request $request, Ticket $ticket)
    {
        // Check permissions
        if (Auth::user()->isCustomer() && $ticket->customer_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'content' => 'required|string',
            'is_internal' => 'boolean',
            'attachments.*' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,pdf,doc,docx,txt',
        ]);

        $comment = $ticket->comments()->create([
            'user_id' => Auth::id(),
            'content' => $request->content,
            'is_internal' => $request->boolean('is_internal') && (Auth::user()->isAgent() || Auth::user()->isAdmin()),
        ]);

        // Handle file attachments
        if ($request->hasFile('attachments')) {
            $attachmentPaths = [];
            
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('ticket-attachments', 'public');
                
                $ticket->attachments()->create([
                    'comment_id' => $comment->id,
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
                
                $attachmentPaths[] = $path;
            }
            
            $comment->update(['attachments' => $attachmentPaths]);
        }

        // Log activity
        $ticket->activities()->create([
            'user_id' => Auth::id(),
            'action' => 'commented',
            'description' => 'Comment added',
        ]);

        // Update ticket status if it's a customer comment and ticket is closed/resolved
        if (Auth::user()->isCustomer() && in_array($ticket->status, ['resolved', 'closed'])) {
            $ticket->update(['status' => 'open']);
            
            $ticket->activities()->create([
                'user_id' => Auth::id(),
                'action' => 'reopened',
                'description' => 'Ticket reopened by customer',
            ]);
        }

        // Update first response time if this is the first agent response
        if ((Auth::user()->isAgent() || Auth::user()->isAdmin()) && !$ticket->first_response_at) {
            $ticket->update(['first_response_at' => now()]);
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Comment added successfully!');
    }

    /**
     * Update the specified comment
     */
    public function update(Request $request, TicketComment $comment)
    {
        // Only the comment author or admin can update
        if ($comment->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'content' => 'required|string',
        ]);

        $comment->update([
            'content' => $request->content,
        ]);

        return redirect()->route('tickets.show', $comment->ticket)
            ->with('success', 'Comment updated successfully!');
    }

    /**
     * Remove the specified comment
     */
    public function destroy(TicketComment $comment)
    {
        // Only the comment author or admin can delete
        if ($comment->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        // Delete associated attachments
        foreach ($comment->ticket->attachments()->where('comment_id', $comment->id)->get() as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
            $attachment->delete();
        }

        $comment->delete();

        return redirect()->route('tickets.show', $comment->ticket)
            ->with('success', 'Comment deleted successfully!');
    }
}
