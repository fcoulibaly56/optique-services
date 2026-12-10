<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConversationController extends Controller
{
    public function index() {
        $conversations = Conversation::with(['customer', 'messages' => fn($q) => $q->latest()->limit(1)])
            ->orderBy('last_message_at', 'desc')->paginate(15);
        return view('admin.messages.index', compact('conversations'));
    }
        // NOUVELLE MÉTHODE : Trouver ou créer une conversation avec un client
         public function start(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'draft'       => ['nullable', 'string', 'max:1000'],
        ]);

        $conversation = Conversation::firstOrCreate(
            ['customer_id' => $data['customer_id']],
            ['subject' => "Échange avec l'équipe", 'last_message_at' => now()]
        );

        return redirect()->route('admin.messages.show', [
            'conversation' => $conversation->id,
            'draft'        => $request->input('draft'),
        ]);
    }

    public function show(Conversation $conversation) {
        $conversation->load(['customer', 'messages' => fn($q) => $q->oldest()]);
        // Marquer comme lus
        foreach ($conversation->messages as $message) {
            if ($message->sender_role === 'client') {
                $message->reads()->firstOrCreate(['user_id' => Auth::id()],['read_at'=>now()]);
            }
        }
        return view('admin.messages.show', compact('conversation'));
    }

    public function reply(Request $request, Conversation $conversation) {
        $request->validate(['body' => 'required|string']);
        $conversation->messages()->create([
            'sender_user_id' => Auth::id(),
            'sender_role' => 'staff',
            'body' => $request->body,
            'sent_at' => now(),
        ]);
        $conversation->update(['last_message_at' => now()]);
        return back()->with('success', 'Message envoyé.');
    }
}
