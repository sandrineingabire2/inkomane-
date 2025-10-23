<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Models\Category;
use App\Models\Priority;
use App\Models\KnowledgeBaseArticle;
use App\Models\HelplineCall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show dashboard based on user role
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        } elseif ($user->isAgent()) {
            return $this->agentDashboard();
        } else {
            return $this->customerDashboard();
        }
    }

    /**
     * Admin dashboard with system-wide metrics
     */
    private function adminDashboard()
    {
        $stats = [
            'total_tickets' => Ticket::count(),
            'open_tickets' => Ticket::whereIn('status', ['new', 'open', 'in_progress'])->count(),
            'overdue_tickets' => Ticket::where('sla_deadline', '<', now())
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count(),
            'resolved_today' => Ticket::whereDate('resolved_at', today())->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'active_agents' => User::where('role', 'agent')->where('is_active', true)->count(),
        ];

        // Tickets by status
        $ticketsByStatus = Ticket::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        // Tickets by priority
        $ticketsByPriority = Ticket::join('priorities', 'tickets.priority_id', '=', 'priorities.id')
            ->select('priorities.name', DB::raw('count(*) as count'))
            ->groupBy('priorities.name')
            ->pluck('count', 'name');

        // Recent tickets
        $recentTickets = Ticket::with(['category', 'priority', 'customer', 'assignedAgent'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Agent workload
        $agentWorkload = User::where('role', 'agent')
            ->withCount(['assignedTickets as open_tickets_count' => function ($query) {
                $query->whereIn('status', ['new', 'open', 'in_progress']);
            }])
            ->get();

        return view('dashboard.admin', compact('stats', 'ticketsByStatus', 'ticketsByPriority', 'recentTickets', 'agentWorkload'));
    }

    /**
     * Agent dashboard with assigned tickets and metrics
     */
    private function agentDashboard()
    {
        $agent = Auth::user();

        $stats = [
            'assigned_tickets' => $agent->assignedTickets()->count(),
            'open_tickets' => $agent->assignedTickets()->whereIn('status', ['new', 'open', 'in_progress'])->count(),
            'resolved_today' => $agent->assignedTickets()->whereDate('resolved_at', today())->count(),
            'overdue_tickets' => $agent->assignedTickets()
                ->where('sla_deadline', '<', now())
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count(),
        ];

        // Assigned tickets
        $assignedTickets = $agent->assignedTickets()
            ->with(['category', 'priority', 'customer'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Unassigned tickets
        $unassignedTickets = Ticket::whereNull('assigned_agent_id')
            ->whereIn('status', ['new', 'open'])
            ->with(['category', 'priority', 'customer'])
            ->orderBy('created_at', 'asc')
            ->limit(5)
            ->get();

        return view('dashboard.agent', compact('stats', 'assignedTickets', 'unassignedTickets'));
    }

    /**
     * Customer dashboard with their tickets
     */
    private function customerDashboard()
    {
        $customer = Auth::user();

        $stats = [
            'total_tickets' => $customer->tickets()->count(),
            'open_tickets' => $customer->tickets()->whereIn('status', ['new', 'open', 'in_progress'])->count(),
            'resolved_tickets' => $customer->tickets()->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        // Recent tickets
        $recentTickets = $customer->tickets()
            ->with(['category', 'priority', 'assignedAgent'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Featured knowledge base articles
        $featuredArticles = KnowledgeBaseArticle::published()
            ->featured()
            ->with('category')
            ->limit(5)
            ->get();

        return view('dashboard.customer', compact('stats', 'recentTickets', 'featuredArticles'));
    }
}
