@extends('layouts.admin')
@section('title', 'Messagerie')
@section('content')
<div class="py-6 px-4 bg-[#F9F8F6] min-h-screen">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-2xl font-serif font-bold text-gray-800 mb-6">Messagerie</h1>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            @forelse($conversations as $conversation)
                <a href="{{ route('admin.messages.show', $conversation) }}" class="block p-4 border-b border-gray-100 hover:bg-gray-50 transition {{ $conversation->unread_count > 0 ? 'bg-red-50/30' : '' }}">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $conversation->customer->first_name }} {{ $conversation->customer->last_name }}</p>
                            <p class="text-xs text-gray-500">{{ $conversation->subject }}</p>
                            <p class="text-sm text-gray-600 mt-1 truncate max-w-md">{{ $conversation->messages->first()?->body ?? 'Aucun message' }}</p>
                        </div>
                        <span class="text-xs text-gray-400">{{ $conversation->last_message_at ? $conversation->last_message_at->diffForHumans() : '' }}</span>
                    </div>
                </a>
            @empty
                <p class="p-8 text-center text-gray-500">Aucune conversation.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $conversations->links() }}</div>
    </div>
</div>
@endsection
