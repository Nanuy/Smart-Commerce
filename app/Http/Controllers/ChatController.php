<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Product;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class ChatController extends Controller
{
    public function message(Request $request, ChatbotService $bot)
    {
        $data = $request->validate([
            'message' => 'required|string|max:300',
            'product' => 'nullable|string',
        ]);

        // Rate limit: 20 messages a minute per session.
        $key = 'chat:'.$request->session()->getId();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response()->json(['html' => view('chat._bot', [
                'reply' => 'You are sending messages very quickly. Please wait a moment and try again.',
                'products' => collect(), 'suggestions' => [], 'confirm' => null, 'messageId' => null, 'loginRequired' => false,
            ])->render()], 429);
        }
        RateLimiter::hit($key);

        $session = $this->session($request);
        $viewing = isset($data['product']) ? Product::where('slug', $data['product'])->first() : null;

        try {
            $r = $bot->handle($session, trim($data['message']), $viewing, $request->user());
        } catch (Throwable $e) {
            report($e);

            return response()->json(['html' => view('chat._error')->render()], 500);
        }

        return response()->json([
            'intent' => $r['intent'],
            'html' => view('chat._bot', [
                'reply' => $r['reply'],
                'products' => $r['products'],
                'suggestions' => $r['suggestions'],
                'confirm' => $r['confirm'],
                'messageId' => $r['message_id'],
                'loginRequired' => $r['login_required'],
            ])->render(),
        ]);
    }

    public function rate(Request $request, ChatMessage $message)
    {
        $request->validate(['rating' => 'required|in:1,-1']);
        abort_unless($message->sender === 'bot' && $message->session->token === $request->session()->get('chat_token'), 403);
        $message->update(['rating' => (int) $request->input('rating')]);

        return response()->json(['ok' => true]);
    }

    public function reset(Request $request)
    {
        $request->session()->forget('chat_token');

        return response()->json(['ok' => true]);
    }

    private function session(Request $request): ChatSession
    {
        $token = $request->session()->get('chat_token');
        $session = $token ? ChatSession::where('token', $token)->first() : null;

        if (! $session) {
            $session = ChatSession::create(['token' => Str::random(40), 'user_id' => $request->user()?->id]);
            $request->session()->put('chat_token', $session->token);
        }

        return $session;
    }
}
