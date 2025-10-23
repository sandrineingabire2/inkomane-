<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Ticket;
use App\Models\Category;
use App\Models\Priority;
use App\Models\KnowledgeBaseCategory;
use App\Models\KnowledgeBaseArticle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin');
    }

    /**
     * Display admin dashboard
     */
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_tickets' => Ticket::count(),
            'open_tickets' => Ticket::whereIn('status', ['new', 'open', 'in_progress'])->count(),
            'overdue_tickets' => Ticket::where('sla_deadline', '<', now())
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count(),
            'total_articles' => KnowledgeBaseArticle::count(),
            'published_articles' => KnowledgeBaseArticle::where('status', 'published')->count(),
        ];

        // Recent activity
        $recentTickets = Ticket::with(['customer', 'category', 'priority'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $recentUsers = User::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentTickets', 'recentUsers'));
    }

    /**
     * Display users management
     */
    public function users(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Store a new user
     */
    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,agent,customer',
            'phone' => 'nullable|string|max:20',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'phone' => $request->phone,
            'is_active' => true,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully!');
    }

    /**
     * Update user
     */
    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,agent,customer',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'phone' => $request->phone,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully!');
    }

    /**
     * Delete user
     */
    public function destroyUser(User $user)
    {
        // Prevent deleting the last admin
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Cannot delete the last admin user.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully!');
    }

    /**
     * Display categories management
     */
    public function categories()
    {
        $categories = Category::orderBy('sort_order')->paginate(20);
        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Store a new category
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories',
            'description' => 'nullable|string',
            'color' => 'required|string|max:7',
            'sort_order' => 'integer|min:0',
        ]);

        Category::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'color' => $request->color,
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully!');
    }

    /**
     * Update category
     */
    public function updateCategory(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories,slug,' . $category->id,
            'description' => 'nullable|string',
            'color' => 'required|string|max:7',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ]);

        $category->update([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'color' => $request->color,
            'sort_order' => $request->sort_order ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully!');
    }

    /**
     * Delete category
     */
    public function destroyCategory(Category $category)
    {
        if ($category->tickets()->count() > 0) {
            return back()->with('error', 'Cannot delete category with existing tickets.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted successfully!');
    }

    /**
     * Display reports
     */
    public function reports(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        // Ticket statistics
        $ticketStats = [
            'total' => Ticket::whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'resolved' => Ticket::whereBetween('resolved_at', [$dateFrom, $dateTo])->count(),
            'by_status' => Ticket::whereBetween('created_at', [$dateFrom, $dateTo])
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status'),
            'by_priority' => Ticket::whereBetween('created_at', [$dateFrom, $dateTo])
                ->join('priorities', 'tickets.priority_id', '=', 'priorities.id')
                ->select('priorities.name', DB::raw('count(*) as count'))
                ->groupBy('priorities.name')
                ->pluck('count', 'name'),
        ];

        // Agent performance
        $agentPerformance = User::where('role', 'agent')
            ->withCount(['assignedTickets as tickets_assigned' => function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('created_at', [$dateFrom, $dateTo]);
            }])
            ->withCount(['assignedTickets as tickets_resolved' => function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('resolved_at', [$dateFrom, $dateTo]);
            }])
            ->get();

        return view('admin.reports', compact('ticketStats', 'agentPerformance', 'dateFrom', 'dateTo'));
    }

    /**
     * Export data to CSV
     */
    public function export(Request $request)
    {
        $type = $request->get('type', 'tickets');
        $dateFrom = $request->get('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        if ($type === 'tickets') {
            $tickets = Ticket::with(['customer', 'assignedAgent', 'category', 'priority'])
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->get();

            $filename = 'tickets_export_' . now()->format('Y-m-d') . '.csv';
            
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function() use ($tickets) {
                $file = fopen('php://output', 'w');
                
                // Headers
                fputcsv($file, [
                    'Ticket Number', 'Subject', 'Status', 'Priority', 'Category', 
                    'Customer', 'Agent', 'Created At', 'Resolved At'
                ]);

                // Data
                foreach ($tickets as $ticket) {
                    fputcsv($file, [
                        $ticket->ticket_number,
                        $ticket->subject,
                        $ticket->status,
                        $ticket->priority->name,
                        $ticket->category->name,
                        $ticket->customer->name,
                        $ticket->assignedAgent ? $ticket->assignedAgent->name : 'Unassigned',
                        $ticket->created_at->format('Y-m-d H:i:s'),
                        $ticket->resolved_at ? $ticket->resolved_at->format('Y-m-d H:i:s') : '',
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        return back()->with('error', 'Invalid export type.');
    }
}
