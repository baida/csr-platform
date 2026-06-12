<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonationRequest;
use App\Http\Resources\DonationResource;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class DonationController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $donations = Donation::with(['campaign'])
            ->where('user_id', $request->user()?->id)
            ->latest()
            ->paginate(15);

        return DonationResource::collection($donations);
    }

    /**
     * @throws \Throwable
     */
    public function store(StoreDonationRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Campaign $campaign */
        $campaign = Campaign::findOrFail($request->validated('campaign_id'));
        $idempotencyKey = $request->header('Idempotency-Key', (string) Str::uuid());

        $donation = $this->donationService->donate(
            user: $user,
            campaign: $campaign,
            amount: (int) $request->validated('amount'),
            idempotencyKey: $idempotencyKey,
        );

        $statusCode = $donation->wasRecentlyCreated ? 201 : 200;

        return (new DonationResource($donation->load(['campaign'])))
            ->response()
            ->setStatusCode($statusCode);
    }

    public function show(Request $request, Donation $donation): DonationResource
    {
        if (! $request->user()?->can('view', $donation)) {
            abort(404);
        }

        return new DonationResource($donation->load(['campaign']));
    }
}
