<?php

namespace App\Http\Controllers;

use App\Actions\ImportContacts;
use App\Actions\SyncTextifyContacts;
use App\Exceptions\TextifyException;
use App\Http\Requests\ImportContactsRequest;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * Display a paginated list of contacts.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $escapedSearch = addcslashes($search, '%_\\');

        $contacts = $request->user()->contacts()
            ->when($search !== '', function ($query) use ($escapedSearch) {
                $query->where(function ($query) use ($escapedSearch) {
                    $query->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('phone_number', 'like', "%{$escapedSearch}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Contacts/Index', [
            'contacts' => $contacts,
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Store a newly created contact.
     */
    public function store(StoreContactRequest $request): RedirectResponse
    {
        $request->user()->contacts()->create($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Contact added successfully.']);
    }

    /**
     * Update the given contact.
     */
    public function update(UpdateContactRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Contact updated successfully.']);
    }

    /**
     * Delete the given contact.
     */
    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        Gate::authorize('delete', $contact);

        $contact->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Contact deleted successfully.']);
    }

    /**
     * Import contacts from the Textify account.
     */
    public function sync(Request $request, SyncTextifyContacts $syncTextifyContacts): RedirectResponse
    {
        try {
            $result = $syncTextifyContacts->handle($request->user());
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return back()->with('flash', [
            'type' => 'success',
            'message' => "Provider contacts: {$result['imported']} imported, {$result['updated']} updated, {$result['skipped']} skipped.",
        ]);
    }

    /**
     * Import contacts from a CSV file.
     */
    public function import(ImportContactsRequest $request, ImportContacts $importContacts): RedirectResponse
    {
        $result = $importContacts->handle(
            $request->user(),
            $request->file('file')->getRealPath(),
        );

        return back()->with('flash', [
            'type' => 'success',
            'message' => "Imported {$result['imported']} contact(s), skipped {$result['skipped']} duplicate(s), {$result['invalid']} invalid row(s).",
        ]);
    }
}
