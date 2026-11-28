<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWhatsappTemplateRequest;
use App\Http\Requests\UpdateWhatsappTemplateRequest;
use App\Models\WhatsappTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/WhatsappTemplates/Index', [
            'templates' => WhatsappTemplate::latest()->paginate(15),
        ]);
    }

    public function store(StoreWhatsappTemplateRequest $request): RedirectResponse
    {
        WhatsappTemplate::create($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'WhatsApp template added.']);
    }

    public function update(UpdateWhatsappTemplateRequest $request, WhatsappTemplate $whatsapp_template): RedirectResponse
    {
        $whatsapp_template->update($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'WhatsApp template updated.']);
    }

    public function destroy(WhatsappTemplate $whatsapp_template): RedirectResponse
    {
        $whatsapp_template->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'WhatsApp template removed.']);
    }
}
