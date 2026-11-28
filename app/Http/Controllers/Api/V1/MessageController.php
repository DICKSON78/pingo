<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateApiMessage;
use App\Exceptions\InsufficientCreditsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageApiRequest;
use App\Http\Resources\MessageRecipientResource;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $messages = $request->user()->messages()->latest()->paginate(20);

        return MessageResource::collection($messages)->response();
    }

    public function store(SendMessageApiRequest $request, CreateApiMessage $createApiMessage): JsonResponse
    {
        try {
            $message = $createApiMessage->handle($request->user(), $request->validated());
        } catch (InsufficientCreditsException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'required' => $exception->required,
                'available' => $exception->available,
            ], 402);
        }

        return (new MessageResource($message))->response()->setStatusCode(201);
    }

    public function show(Request $request, Message $message): JsonResponse
    {
        if ($message->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return (new MessageResource($message->load('recipients')))
            ->additional(['recipients' => MessageRecipientResource::collection($message->recipients)])
            ->response();
    }
}
