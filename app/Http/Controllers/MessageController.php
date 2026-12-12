<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Offer;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;

/**
 * Buyer ⇄ seller chat about a car. A thread is (car, offer or none, the two people).
 * Without an offer, the buyer's counterpart is the seller; the seller picks the buyer with ?with={userId}
 * (only someone who has already messaged them about this car), so each buyer gets their own thread.
 */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $conversations = Conversation::query()
            ->forUser($user->id)
            ->with(['car.coverImage', 'offer', 'userOne', 'userTwo'])
            ->latest('last_message_at')
            ->paginate(20);

        return view('messages.index', [
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Car $car, ?Offer $offer = null)
    {
        $user = Auth::user();
        $other = $this->counterpart($request, $car, $offer, $user);

        if (! $other) {
            // A seller opening their own car without choosing a buyer: send them to the inbox.
            return redirect()->route('messages.index');
        }

        $messages = $this->thread($car, $offer, $user, $other)
            ->with(['sender', 'receiver'])
            ->latest('id')
            ->paginate(50, ['*'], 'page')
            ->withQueryString();

        $this->markThreadRead($car, $offer, $user, $other);

        return view('messages.show', [
            'car' => $car->load(['coverImage', 'seller']),
            'offer' => $offer,
            'other' => $other,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, Car $car, ?Offer $offer = null)
    {
        $user = Auth::user();

        if (! $offer && $car->user_id === $user->id && ! $request->filled('with')) {
            abort(403, 'You cannot message yourself.');
        }

        $other = $this->counterpart($request, $car, $offer, $user);
        abort_unless($other, 403);

        $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'nullable',
                File::types(['jpeg', 'png', 'jpg', 'webp', 'pdf'])
                    ->max(5 * 1024), // 5MB
            ],
        ]);

        $attachmentPaths = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('messages/'.$car->id, 'public');
                $attachmentPaths[] = [
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
        }

        $message = Message::create([
            'car_id' => $car->id,
            'offer_id' => $offer?->id,
            'sender_id' => $user->id,
            'receiver_id' => $other->id,
            'body' => $request->string('body')->toString(),
            'attachments' => $attachmentPaths ?: null,
        ]);

        $conversation = Conversation::getOrCreateForMessage($message);
        $conversation->update(['last_message_at' => $message->created_at]);
        $conversation->incrementUnread($other->id);

        $other->notify(new MessageReceived($message->load('sender', 'car')));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message->load('sender', 'receiver'),
                'conversation' => $conversation,
                // Ready-to-insert bubble so the sender sees it instantly without reloading.
                'html' => view('messages.partials.message', ['message' => $message])->render(),
            ]);
        }

        return back()->with('status', 'Message sent.');
    }

    /**
     * New messages in a thread since ?after={id}, as ready-to-insert HTML. Polled every few seconds by the chat page.
     */
    public function poll(Request $request, Car $car, ?Offer $offer = null)
    {
        $user = Auth::user();
        $other = $this->counterpart($request, $car, $offer, $user);
        abort_unless($other, 403);

        $new = $this->thread($car, $offer, $user, $other)
            ->where('id', '>', (int) $request->query('after', 0))
            ->with('sender')
            ->orderBy('id')
            ->limit(50)
            ->get();

        if ($new->contains('receiver_id', $user->id)) {
            $this->markThreadRead($car, $offer, $user, $other);
        }

        return response()->json([
            'html' => $new->map(fn (Message $m) => view('messages.partials.message', ['message' => $m])->render())->join(''),
            'last_id' => $new->max('id'),
            // Ids of my messages the other person has read, so ticks can turn into "read".
            'read_ids' => $this->thread($car, $offer, $user, $other)->where('sender_id', $user->id)->where('is_read', true)
                ->latest('id')->limit(50)->pluck('id'),
        ]);
    }

    public function markAsRead(Message $message)
    {
        $user = Auth::user();

        if ($message->receiver_id !== $user->id) {
            abort(403);
        }

        $message->markAsRead();

        // Update conversation unread count
        $conversation = Conversation::query()
            ->where('car_id', $message->car_id)
            ->where(function ($q) use ($user) {
                $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id);
            })
            ->when($message->offer_id, fn ($q) => $q->where('offer_id', $message->offer_id))
            ->when(! $message->offer_id, fn ($q) => $q->whereNull('offer_id'))
            ->first();

        if ($conversation) {
            $conversation->resetUnread($user->id);
        }

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    /**
     * Who the current user is talking to in this thread, or null if they have no business here.
     * Offer threads: the other party to the offer (Gate checks the user is one of them).
     * Direct threads: the buyer talks to the seller; the seller talks to ?with=, who must have messaged them first.
     */
    private function counterpart(Request $request, Car $car, ?Offer $offer, User $user): ?User
    {
        if ($offer) {
            abort_unless($offer->car_id === $car->id, 404);
            Gate::authorize('view', $offer);

            return User::find($user->id === $offer->buyer_id ? $car->user_id : $offer->buyer_id);
        }

        if ($car->user_id !== $user->id) {
            return $car->seller;
        }

        $withId = (int) $request->input('with', 0);
        if (! $withId || $withId === $user->id) {
            return null;
        }

        $hasThread = Message::query()->where('car_id', $car->id)->whereNull('offer_id')
            ->where('sender_id', $withId)->where('receiver_id', $user->id)->exists();

        return $hasThread ? User::find($withId) : abort(403);
    }

    /** Messages between exactly these two people about this car (and offer, if any). */
    private function thread(Car $car, ?Offer $offer, User $me, User $other): Builder
    {
        return Message::query()
            ->where('car_id', $car->id)
            ->when($offer, fn ($q) => $q->where('offer_id', $offer->id), fn ($q) => $q->whereNull('offer_id'))
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('sender_id', $me->id)->where('receiver_id', $other->id))
                ->orWhere(fn ($w) => $w->where('sender_id', $other->id)->where('receiver_id', $me->id)));
    }

    private function markThreadRead(Car $car, ?Offer $offer, User $me, User $other): void
    {
        $this->thread($car, $offer, $me, $other)->where('receiver_id', $me->id)->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        $ids = [$me->id, $other->id];
        sort($ids);
        Conversation::query()->where('car_id', $car->id)
            ->where('user_one_id', $ids[0])->where('user_two_id', $ids[1])
            ->when($offer, fn ($q) => $q->where('offer_id', $offer->id), fn ($q) => $q->whereNull('offer_id'))
            ->first()?->resetUnread($me->id);
    }
}
