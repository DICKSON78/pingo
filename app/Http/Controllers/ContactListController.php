<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactListRequest;
use App\Http\Requests\UpdateContactListRequest;
use App\Models\ContactList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ContactListController extends Controller
{
    /**
     * Display the contact lists owned by the user.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('ContactLists/Index', [
            'contactLists' => $request->user()->contactLists()
                ->with('contacts:id')
                ->withCount('contacts')
                ->latest()
                ->paginate(10),
            'contacts' => $request->user()->contacts()
                ->get(['id', 'name', 'phone_number']),
        ]);
    }

    /**
     * Store a newly created contact list.
     */
    public function store(StoreContactListRequest $request): RedirectResponse
    {
        $contactList = $request->user()->contactLists()->create([
            'name' => $request->validated('name'),
        ]);

        $contactList->contacts()->sync($request->array('contacts'));

        return back()->with('flash', ['type' => 'success', 'message' => 'Contact list created successfully.']);
    }

    /**
     * Update the given contact list.
     */
    public function update(UpdateContactListRequest $request, ContactList $contactList): RedirectResponse
    {
        $contactList->update(['name' => $request->validated('name')]);
        $contactList->contacts()->sync($request->array('contacts'));

        return back()->with('flash', ['type' => 'success', 'message' => 'Contact list updated successfully.']);
    }

    /**
     * Delete the given contact list.
     */
    public function destroy(Request $request, ContactList $contactList): RedirectResponse
    {
        Gate::authorize('delete', $contactList);

        $contactList->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Contact list deleted successfully.']);
    }
}
