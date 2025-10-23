<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Category;
use App\Models\Priority;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of tickets
     */
    public function index(Request $request)
    {
        $query = Ticket::with(['category', 'priority', 'customer', 'assignedAgent']);

        // Apply filters based on user role
        if (Auth::user()->isCustomer()) {
            $query->where('customer_id', Auth::id());
        }

        // Apply search filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('priority_id')) {
            $query->where('priority_id', $request->priority_id);
        }

        if ($request->filled('assigned_agent_id')) {
            $query->where('assigned_agent_id', $request->assigned_agent_id);
        }

        $tickets = $query->orderBy('created_at', 'desc')->paginate(15);

        $categories = Category::where('is_active', true)->get();
        $priorities = Priority::where('is_active', true)->get();
        $agents = User::where('role', 'agent')->where('is_active', true)->get();

        return view('tickets.index', compact('tickets', 'categories', 'priorities', 'agents'));
    }

    /**
     * Show the form for creating a new ticket
     */
    public function create()
    {
        $categories = Category::where('is_active', true)->get();
        $priorities = Priority::where('is_active', true)->get();

        return view('tickets.create', compact('categories', 'priorities'));
    }

    /**
     * Store a newly created ticket
     */
    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'priority_id' => 'required|exists:priorities,id',
            'contact_channel' => 'required|in:web,phone,email',
        ]);

        DB::beginTransaction();
        try {
            $ticket = Ticket::create([
                'subject' => $request->subject,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'priority_id' => $request->priority_id,
                'contact_channel' => $request->contact_channel,
                'customer_id' => Auth::id(),
                'sla_deadline' => now()->addHours(Priority::find($request->priority_id)->sla_hours),
            ]);

            // Log activity
            $ticket->activities()->create([
                'user_id' => Auth::id(),
                'action' => 'created',
                'description' => 'Ticket created',
            ]);

            DB::commit();

            return redirect()->route('tickets.show', $ticket)
                ->with('success', 'Ticket created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create ticket. Please try again.');
        }
    }

    /**
     * Display the specified ticket
     */
    public function show(Ticket $ticket)
    {
        // Check permissions
        if (Auth::user()->isCustomer() && $ticket->customer_id !== Auth::id()) {
            abort(403);
        }

        $ticket->load(['category', 'priority', 'customer', 'assignedAgent', 'comments.user', 'attachments', 'activities.user']);

        return view('tickets.show', compact('ticket'));
    }

    /**
     * Show the form for editing the specified ticket
     */
    public function edit(Ticket $ticket)
    {
        // Only agents and admins can edit tickets
        if (!Auth::user()->isAgent() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        $categories = Category::where('is_active', true)->get();
        $priorities = Priority::where('is_active', true)->get();
        $agents = User::where('role', 'agent')->where('is_active', true)->get();

        return view('tickets.edit', compact('ticket', 'categories', 'priorities', 'agents'));
    }

    /**
     * Update the specified ticket
     */
    public function update(Request $request, Ticket $ticket)
    {
        // Only agents and admins can update tickets
        if (!Auth::user()->isAgent() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'status' => 'required|in:new,open,in_progress,on_hold,resolved,closed',
            'category_id' => 'required|exists:categories,id',
            'priority_id' => 'required|exists:priorities,id',
            'assigned_agent_id' => 'nullable|exists:users,id',
        ]);

        DB::beginTransaction();
        try {
            $oldValues = $ticket->toArray();
            
            $ticket->update([
                'subject' => $request->subject,
                'description' => $request->description,
                'status' => $request->status,
                'category_id' => $request->category_id,
                'priority_id' => $request->priority_id,
                'assigned_agent_id' => $request->assigned_agent_id,
                'sla_deadline' => now()->addHours(Priority::find($request->priority_id)->sla_hours),
            ]);

            // Update timestamps based on status
            if ($request->status === 'resolved' && !$ticket->resolved_at) {
                $ticket->update(['resolved_at' => now()]);
            }

            if ($request->status === 'closed' && !$ticket->closed_at) {
                $ticket->update(['closed_at' => now()]);
            }

            // Log activity
            $ticket->activities()->create([
                'user_id' => Auth::id(),
                'action' => 'updated',
                'old_values' => $oldValues,
                'new_values' => $ticket->fresh()->toArray(),
                'description' => 'Ticket updated',
            ]);

            DB::commit();

            return redirect()->route('tickets.show', $ticket)
                ->with('success', 'Ticket updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update ticket. Please try again.');
        }
    }

    /**
     * Remove the specified ticket
     */
    public function destroy(Ticket $ticket)
    {
        // Only admins can delete tickets
        if (!Auth::user()->isAdmin()) {
            abort(403);
        }

        $ticket->delete();

        return redirect()->route('tickets.index')
            ->with('success', 'Ticket deleted successfully!');
    }
}
