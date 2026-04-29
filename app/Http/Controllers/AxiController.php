<?php

namespace App\Http\Controllers;

use App\Http\Requests\AiChatRequest;
use App\Models\AxiConversation;
use App\Services\AI\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller delgado para AXI.
 *
 * Toda la logica de IA (historial, tools, llamada a Anthropic) vive en
 * App\Services\AI\AiService. Este controller solo orquesta HTTP + persistencia
 * de conversaciones.
 */
class AxiController extends Controller
{
    public function hub(Request $request)
    {
        $user = Auth::user();
        $conversationId = $request->get('conversation');

        $conversations = AxiConversation::where('user_id', $user->id)
            ->with('lastMessage')
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        $activeConversation = null;
        $messages = collect();

        if ($conversationId) {
            $activeConversation = AxiConversation::where('user_id', $user->id)
                ->with('messages')
                ->find($conversationId);
            if ($activeConversation) {
                $messages = $activeConversation->messages;
            }
        }

        return view('ai.hub', compact('conversations', 'activeConversation', 'messages'));
    }

    public function newConversation()
    {
        $conv = AxiConversation::create([
            'user_id' => Auth::id(),
            'title'   => 'Nueva conversación',
        ]);
        return redirect()->route('ai.hub', ['conversation' => $conv->id]);
    }

    public function deleteConversation(AxiConversation $conversation)
    {
        if ($conversation->user_id !== Auth::id()) abort(403);
        $conversation->delete();
        return redirect()->route('ai.hub');
    }

    public function chat(AiChatRequest $request, AiService $ai): JsonResponse
    {
        $user = Auth::user();
        $data = $request->validated();

        $conv = isset($data['conversation_id'])
            ? AxiConversation::where('user_id', $user->id)->findOrFail($data['conversation_id'])
            : AxiConversation::create([
                'user_id' => $user->id,
                'title'   => mb_strlen($data['message']) > 50
                    ? mb_substr($data['message'], 0, 47) . '...'
                    : $data['message'],
            ]);

        $assistantMsg = $ai->chat($user, $conv, $data['message']);

        return response()->json([
            'conversation_id' => $conv->id,
            'reply'           => $assistantMsg->content,
            'message_id'      => $assistantMsg->id,
        ]);
    }

    public function exportConversation(AxiConversation $conversation)
    {
        if ($conversation->user_id !== Auth::id()) abort(403);
        $conversation->load('messages');

        $text  = "=== Conversación AXI: {$conversation->title} ===\n";
        $text .= "Fecha: " . $conversation->created_at->format('d/m/Y H:i') . "\n\n";
        foreach ($conversation->messages as $msg) {
            $who   = $msg->role === 'user' ? 'Tú' : 'AXI';
            $text .= "[{$who}] {$msg->created_at->format('H:i')}\n{$msg->content}\n\n";
        }

        return response($text, 200, [
            'Content-Type'        => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="axi_chat_' . $conversation->id . '.txt"',
        ]);
    }
}
