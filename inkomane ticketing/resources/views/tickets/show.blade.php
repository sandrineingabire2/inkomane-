@extends('layouts.app')

@section('title', 'Ticket ' . $ticket->ticket_number)

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Ticket Header -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-xl font-semibold text-gray-900">{{ $ticket->subject }}</h1>
                            <p class="text-sm text-gray-500 mt-1">{{ $ticket->ticket_number }}</p>
                        </div>
                        <div class="flex items-center space-x-3">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                                @if($ticket->status === 'new') bg-blue-100 text-blue-800
                                @elseif($ticket->status === 'open') bg-yellow-100 text-yellow-800
                                @elseif($ticket->status === 'in_progress') bg-purple-100 text-purple-800
                                @elseif($ticket->status === 'on_hold') bg-orange-100 text-orange-800
                                @elseif($ticket->status === 'resolved') bg-green-100 text-green-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                            </span>
                            @if(auth()->user()->isAgent() || auth()->user()->isAdmin())
                                <a href="{{ route('tickets.edit', $ticket) }}" 
                                   class="inline-flex items-center px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                                    Edit
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                
                <div class="px-6 py-4">
                    <div class="prose max-w-none">
                        {!! nl2br(e($ticket->description)) !!}
                    </div>
                </div>

                <!-- Attachments -->
                @if($ticket->attachments->count() > 0)
                    <div class="px-6 py-4 border-t border-gray-200">
                        <h3 class="text-sm font-medium text-gray-900 mb-3">Attachments</h3>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            @foreach($ticket->attachments as $attachment)
                                <div class="border border-gray-200 rounded-lg p-3">
                                    <div class="flex items-center space-x-2">
                                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">{{ $attachment->original_name }}</p>
                                            <p class="text-xs text-gray-500">{{ number_format($attachment->file_size / 1024, 1) }} KB</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Comments -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Comments</h3>
                </div>
                
                <div class="divide-y divide-gray-200">
                    @foreach($ticket->comments as $comment)
                        <div class="px-6 py-4 {{ $comment->is_internal ? 'bg-yellow-50' : '' }}">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="h-8 w-8 bg-primary rounded-full flex items-center justify-center">
                                        <span class="text-sm font-medium text-white">{{ substr($comment->user->name, 0, 1) }}</span>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <p class="text-sm font-medium text-gray-900">{{ $comment->user->name }}</p>
                                        <span class="text-xs text-gray-500">{{ $comment->created_at->diffForHumans() }}</span>
                                        @if($comment->is_internal)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                                Internal Note
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-2 text-sm text-gray-700">
                                        {!! nl2br(e($comment->content)) !!}
                                    </div>
                                    
                                    @if($comment->attachments && count($comment->attachments) > 0)
                                        <div class="mt-3">
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($comment->attachments as $attachment)
                                                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                                        <svg class="h-3 w-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                                        </svg>
                                                        {{ $attachment }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Add Comment Form -->
                <div class="px-6 py-4 border-t border-gray-200">
                    <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="space-y-4">
                            <div>
                                <label for="content" class="block text-sm font-medium text-gray-700">Add Comment</label>
                                <textarea name="content" id="content" rows="3" required
                                          class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-primary focus:border-primary sm:text-sm"
                                          placeholder="Type your comment here..."></textarea>
                            </div>

                            @if(auth()->user()->isAgent() || auth()->user()->isAdmin())
                                <div class="flex items-center">
                                    <input type="checkbox" name="is_internal" id="is_internal" value="1"
                                           class="h-4 w-4 text-primary focus:ring-primary border-gray-300 rounded">
                                    <label for="is_internal" class="ml-2 block text-sm text-gray-900">
                                        Internal note (not visible to customer)
                                    </label>
                                </div>
                            @endif

                            <div>
                                <label for="attachments" class="block text-sm font-medium text-gray-700">Attachments (Optional)</label>
                                <input type="file" name="attachments[]" id="attachments" multiple
                                       accept="image/*,.pdf,.doc,.docx,.txt"
                                       class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary file:text-white hover:file:bg-primary">
                                <p class="mt-1 text-xs text-gray-500">Images, PDFs, and documents up to 10MB each</p>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                                    Add Comment
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Ticket Details -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Ticket Details</h3>
                </div>
                <div class="px-6 py-4 space-y-4">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Priority</dt>
                        <dd class="mt-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                  style="background-color: {{ $ticket->priority->color }}20; color: {{ $ticket->priority->color }}">
                                {{ $ticket->priority->name }}
                            </span>
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-gray-500">Category</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $ticket->category->name }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-gray-500">Contact Channel</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ ucfirst($ticket->contact_channel) }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm font-medium text-gray-500">Customer</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $ticket->customer->name }}</dd>
                    </div>

                    @if($ticket->assignedAgent)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Assigned Agent</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $ticket->assignedAgent->name }}</dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-sm font-medium text-gray-500">Created</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $ticket->created_at->format('M j, Y g:i A') }}</dd>
                    </div>

                    @if($ticket->first_response_at)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">First Response</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $ticket->first_response_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif

                    @if($ticket->resolved_at)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Resolved</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $ticket->resolved_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif

                    @if($ticket->sla_deadline)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">SLA Deadline</dt>
                            <dd class="mt-1 text-sm {{ $ticket->isOverdue() ? 'text-red-600 font-medium' : 'text-gray-900' }}">
                                {{ $ticket->sla_deadline->format('M j, Y g:i A') }}
                                @if($ticket->isOverdue())
                                    <span class="block text-xs text-red-500">Overdue</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Activity Log -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Activity Log</h3>
                </div>
                <div class="px-6 py-4">
                    <div class="flow-root">
                        <ul class="-mb-8">
                            @foreach($ticket->activities->sortByDesc('created_at') as $activity)
                                <li>
                                    <div class="relative pb-8">
                                        @if(!$loop->last)
                                            <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                                        @endif
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-gray-400 flex items-center justify-center ring-8 ring-white">
                                                    <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                                <div>
                                                    <p class="text-sm text-gray-500">
                                                        {{ $activity->description }}
                                                        @if($activity->user)
                                                            by <span class="font-medium text-gray-900">{{ $activity->user->name }}</span>
                                                        @endif
                                                    </p>
                                                </div>
                                                <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                                    {{ $activity->created_at->diffForHumans() }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
