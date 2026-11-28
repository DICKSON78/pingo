<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTemplateRequest;
use App\Http\Requests\UpdateTemplateRequest;
use App\Models\Template;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TemplateController extends Controller
{
    /**
     * Display the message templates.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Templates/Index', [
            'templates' => $request->user()->templates()->latest()->paginate(10),
        ]);
    }

    /**
     * Store a newly created template.
     */
    public function store(StoreTemplateRequest $request): RedirectResponse
    {
        $request->user()->templates()->create($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Template created successfully.']);
    }

    /**
     * Update the given template.
     */
    public function update(UpdateTemplateRequest $request, Template $template): RedirectResponse
    {
        $template->update($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Template updated successfully.']);
    }

    /**
     * Delete the given template.
     */
    public function destroy(Request $request, Template $template): RedirectResponse
    {
        Gate::authorize('delete', $template);

        $template->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Template deleted successfully.']);
    }
}
