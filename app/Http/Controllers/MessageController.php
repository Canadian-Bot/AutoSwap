<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Offer;
use App\Notifications\MessageReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $conversations = Conversation::query()
            ->forUser($user->id)
            ->with(['car.coverImage', 'offer', 'userOne', 'userTwo', 'lastMessage'])
            ->latest('last_message_at')
            ->paginate(20);

        return view('messages.index', [
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Car $car, Offer $offer = null)
    {
        $user = Auth::user();

        $query = Message::query()
            ->where('car_id', $car->id)
            ->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
            });

        if ($offer) {
            $query->where('offer_id', $offer->id);
            Gate::authorize('view', $offer);
        } else {
            $query->whereNull('offer_id');
        }

        $messages = $query->with(['sender', 'receiver'])
            ->latest()
            ->paginate(50, ['*'], 'page')
            ->withQueryString();

        // Mark messages as read
        $messages->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->each->markAsRead();

        // Reset conversation unread count
        $conversation = Conversation::query()
            ->where('car_id', $car->id)
            ->where(function ($q) use ($user) {
                $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id);
            })
            ->when($offer, fn ($q) => $q->where('offer_id', $offer->id))
            ->when(!$offer, fn ($q) => $q->whereNull('offer_id'))
            ->first();

        if ($conversation) {
            $conversation->resetUnread($user->id);
        }

        return view('messages.show', [
            'car' => $car->load(['coverImage', 'seller']),
            'offer' => $offer,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, Car $car, Offer $offer = null)
    {
        $user = Auth::user();

        // Verify user is part of this conversation (either seller or buyer on offer)
        if ($offer) {
            Gate::authorize('view', $offer);
        } else {
            // Direct message to seller - only authenticated users can message
            if ($car->seller_id === $user->id) {
                abort(403, 'You cannot message yourself.');
            }
        }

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
                $path = $file->store('messages/' . $car->id, 'public');
                $attachmentPaths[] = [
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];
            }
        }

        $receiverId = $offer
            ? ($user->id === $offer->buyer_id ? $offer->car->seller_id : $offer->buyer_id)
            : $car->seller_id;

        $message = Message::create([
            'car_id' => $car->id,
            'offer_id' => $offer?->id,
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'body' => $request->string('body')->toString(),
            'attachments' => $attachmentPaths ?: null,
        ]);

        // Update or create conversation
        $conversation = Conversation::getOrCreateForMessage($message);
        $conversation->update([
            'last_message_at' => $message->created_at,
        ]);
        $conversation->incrementUnread($receiverId);

        // Send notification to receiver
        $receiver = $message->receiver;
        if ($receiver) {
            $receiver->notify(new MessageReceived($message->load('sender', 'car')));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message->load('sender', 'receiver'),
                'conversation' => $conversation,
            ]);
        }

        return back()->with('status', 'Message sent.');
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
            ->when(!$message->offer_id, fn ($q) => $q->whereNull('offer_id'))
            ->first();

        if ($conversation) {
            $conversation->resetUnread($user->id);
        }

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }
}