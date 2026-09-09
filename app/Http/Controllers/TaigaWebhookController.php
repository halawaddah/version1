<?php

namespace App\Http\Controllers;

use App\Integrations\Taiga\TaigaMapper;
use App\Integrations\Taiga\TaigaWebhookVerifier;
use App\Models\Integration;
use App\Services\UserStorySyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TaigaWebhookController extends Controller
{
    public function handle(
        Request $request,
        TaigaWebhookVerifier $verifier,
        TaigaMapper $mapper,
        UserStorySyncService $syncService
    ): JsonResponse {
        if (! $verifier->isValid($request)) {
            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        if ($request->input('type') !== 'userstory') {
            return response()->json([
                'message' => 'Event ignored.',
            ]);
        }

        $integration = $this->resolveIntegration();

        if (! $integration) {
            return response()->json([
                'message' => 'No active Taiga integration found.',
            ], 503);
        }

        $payload = $request->input('data');

        if (! is_array($payload) || ! isset($payload['id'])) {
            return response()->json([
                'message' => 'Invalid webhook payload.',
            ], 422);
        }

        $action = $request->input('action');

        return match ($action) {
            'create', 'change' => $this->syncStory(
                $integration,
                $payload,
                $mapper,
                $syncService
            ),

            'delete' => $this->deleteStory(
                $integration,
                (string) $payload['id'],
                $syncService
            ),

            default => response()->json([
                'message' => 'Webhook action ignored.',
            ]),
        };
    }

    private function syncStory(
        Integration $integration,
        array $payload,
        TaigaMapper $mapper,
        UserStorySyncService $syncService
    ): JsonResponse {
        try {
            $data = $mapper->mapUserStory($payload);

            $story = $syncService->sync(
                $integration,
                $data
            );

            return response()->json([
                'message' => 'User Story synchronized successfully.',
                'user_story_id' => $story->id,
            ]);
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }

    private function deleteStory(
        Integration $integration,
        string $externalId,
        UserStorySyncService $syncService
    ): JsonResponse {
        $deleted = $syncService->delete(
            $integration,
            $externalId
        );

        return response()->json([
            'message' => $deleted
                ? 'User Story deleted successfully.'
                : 'User Story was already absent.',
        ]);
    }

    private function resolveIntegration(): ?Integration
    {
        return Integration::query()
            ->where('provider', 'taiga')
            ->where('is_active', true)
            ->first();
    }
}
