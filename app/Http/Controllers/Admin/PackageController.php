<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSmsPackageRequest;
use App\Http\Requests\UpdateSmsPackageRequest;
use App\Http\Requests\UpdateSmsTierRequest;
use App\Models\SmsPackage;
use App\Models\SmsPricingTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    /**
     * Display the owner's SMS packages.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Packages/Index', [
            'packages' => SmsPackage::orderBy('sort_order')->latest()->paginate(15),
            'tiers' => SmsPricingTier::orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Store a newly created package.
     */
    public function store(StoreSmsPackageRequest $request): RedirectResponse
    {
        SmsPackage::create($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Package created.']);
    }

    /**
     * Update the given package.
     */
    public function update(UpdateSmsPackageRequest $request, SmsPackage $package): RedirectResponse
    {
        $package->update($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Package updated.']);
    }

    /**
     * Delete the given package.
     */
    public function destroy(SmsPackage $package): RedirectResponse
    {
        $package->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Package deleted.']);
    }

    /**
     * Update a volume pricing tier.
     */
    public function updateTier(UpdateSmsTierRequest $request, SmsPricingTier $tier): RedirectResponse
    {
        $tier->update($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Pricing tier updated.']);
    }
}
