<?php

namespace App\Http\Controllers;

use App\Models\HelplineCall;
use App\Models\Ticket;
use App\Models\Category;
use App\Models\Priority;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HelplineController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:agent,admin');
    }

    /**
     * Display helpline console
     */
    public function index(Request $request)
    {
        $query = HelplineCall::with(['agent', 'ticket']);

        // Apply filters
        if ($request->filled('call_type')) {
            $query->where('call_type', $request->call_type);
        }

        if ($request->filled('call_outcome')) {
            $query->where('call_outcome', $request->call_outcome);
        }

        if ($request->filled('agent_id')) {
            $query->where('agent_id', $request->agent_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('call_started_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('call_started_at', '<=', $request->date_to);
        }

        $calls = $query->orderBy('call_started_at', 'desc')->paginate(20);

        $agents = User::where('role', 'agent')->where('is_active', true)->get();
        $categories = Category::where('is_active', true)->get();
        $priorities = Priority::where('is_active', true)->get();

        // Statistics
        $stats = [
            'total_calls_today' => HelplineCall::whereDate('call_started_at', today())->count(),
            'resolved_calls_today' => HelplineCall::whereDate('call_started_at', today())
                ->where('call_outcome', 'resolved')->count(),
            'tickets_created_today' => HelplineCall::whereDate('call_started_at', today())
                ->where('call_outcome', 'ticket_created')->count(),
            'average_call_duration' => HelplineCall::whereDate('call_started_at', today())
                ->avg('duration_minutes'),
        ];

        return view('helpline.index', compact('calls', 'agents', 'categories', 'priorities', 'stats'));
    }

    /**
     * Store a new helpline call
     */
    public function store(Request $request)
    {
        $request->validate([
            'caller_name' => 'nullable|string|max:255',
            'caller_phone' => 'required|string|max:20',
            'caller_email' => 'nullable|email|max:255',
            'call_summary' => 'required|string',
            'call_type' => 'required|in:inquiry,complaint,support,sales,other',
            'call_outcome' => 'required|in:resolved,ticket_created,callback_required,escalated,no_answer',
            'call_started_at' => 'required|date',
            'call_ended_at' => 'nullable|date|after:call_started_at',
            'duration_minutes' => 'nullable|integer|min:0',
        ]);

        DB::beginTransaction();
        try {
            $call = HelplineCall::create([
                'caller_name' => $request->caller_name,
                'caller_phone' => $request->caller_phone,
                'caller_email' => $request->caller_email,
                'call_summary' => $request->call_summary,
                'call_type' => $request->call_type,
                'call_outcome' => $request->call_outcome,
                'agent_id' => Auth::id(),
                'call_started_at' => $request->call_started_at,
                'call_ended_at' => $request->call_ended_at,
                'duration_minutes' => $request->duration_minutes,
            ]);

            // If ticket was created, create the ticket
            if ($request->call_outcome === 'ticket_created' && $request->filled('ticket_data')) {
                $ticketData = $request->ticket_data;
                
                $ticket = Ticket::create([
                    'subject' => $ticketData['subject'],
                    'description' => $ticketData['description'],
                    'category_id' => $ticketData['category_id'],
                    'priority_id' => $ticketData['priority_id'],
                    'contact_channel' => 'phone',
                    'customer_id' => $this->findOrCreateCustomer($request),
                    'assigned_agent_id' => Auth::id(),
                    'sla_deadline' => now()->addHours(Priority::find($ticketData['priority_id'])->sla_hours),
                ]);

                $call->update(['ticket_id' => $ticket->id]);

                // Log activity
                $ticket->activities()->create([
                    'user_id' => Auth::id(),
                    'action' => 'created',
                    'description' => 'Ticket created from helpline call',
                ]);
            }

            DB::commit();

            return redirect()->route('helpline.index')
                ->with('success', 'Call logged successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to log call. Please try again.');
        }
    }

    /**
     * Display the specified call
     */
    public function show(HelplineCall $call)
    {
        $call->load(['agent', 'ticket.customer', 'ticket.category', 'ticket.priority']);

        return view('helpline.show', compact('call'));
    }

    /**
     * Find or create customer from call data
     */
    private function findOrCreateCustomer(Request $request)
    {
        if ($request->filled('caller_email')) {
            $customer = User::where('email', $request->caller_email)->first();
            if ($customer) {
                return $customer->id;
            }

            // Create new customer
            $customer = User::create([
                'name' => $request->caller_name ?: 'Phone Customer',
                'email' => $request->caller_email,
                'phone' => $request->caller_phone,
                'role' => 'customer',
                'password' => bcrypt('temporary_password'), // Will need to be reset
            ]);

            return $customer->id;
        }

        // Create anonymous customer for phone-only calls
        $customer = User::create([
            'name' => $request->caller_name ?: 'Anonymous Caller',
            'email' => 'phone_' . time() . '@temp.com',
            'phone' => $request->caller_phone,
            'role' => 'customer',
            'password' => bcrypt('temporary_password'),
        ]);

        return $customer->id;
    }
}
