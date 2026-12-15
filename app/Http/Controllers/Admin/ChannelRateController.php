<?php

namespace App\Http\Controllers\Admin;

use App\BillableChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateChannelRateRequest;
use App\Models\ChannelRate;
use App\Services\Billing\Pricing;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ChannelRateController extends Controller
{
    /**
     * Show the credit price of every channel.
     */
    public function index(Pricing $pricing): Response
    {
        $rates = ChannelRate::all()->keyBy(fn (ChannelRate $rate): string => $rate->channel->value);

        return Inertia::render('Admin/Pricing/Index', [
            'metered' => $pricing->isMetered(),
            'rates' => collect(BillableChannel::cases())->map(function (BillableChannel $channel) use ($rates): array {
                $rate = $rates->get($channel->value);
                $unitSeconds = $rate?->unit_seconds ?? 30;

                return [
                    'channel' => $channel->value,
                    'label' => $channel->label(),
                    'unit' => $channel->unitDescription($unitSeconds),
                    'credits_per_unit' => $rate?->credits_per_unit ?? 1,
                    'unit_seconds' => $channel === BillableChannel::VoiceCall ? $unitSeconds : null,
                ];
            })->values(),
        ]);
    }

    /**
     * Change the credit price of one channel. New prices apply to the next send; past charges stay as they were.
     */
    public function update(UpdateChannelRateRequest $request, BillableChannel $channel): RedirectResponse
    {
        ChannelRate::updateOrCreate(
            ['channel' => $channel->value],
            [
                'credits_per_unit' => $request->integer('credits_per_unit'),
                'unit_seconds' => $channel === BillableChannel::VoiceCall ? $request->integer('unit_seconds') : null,
            ],
        );

        return back()->with('flash', ['type' => 'success', 'message' => "{$channel->label()} price updated."]);
    }
}
