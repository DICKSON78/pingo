<?php

namespace App\Http\Controllers;

use App\Actions\ImportContacts;
use App\Actions\SyncTextifyContacts;
use App\Exceptions\TextifyException;
use App\Http\Requests\ImportContactsRequest;
use App\Http\Requests\SearchContactsRequest;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * Page through the user's contacts for the pickers, never sending the whole address book.
     */
    public function search(SearchContactsRequest $request): JsonResponse
    {
        $user = $request->user();
        $memberOf = $request->integer('member_of');
        $listId = $request->integer('list_id');

        $contacts = $user->contacts()->getQuery()
            ->select(['contacts.id', 'contacts.name', 'contacts.phone_number'])
            ->when(filled($request->input('search')), fn (Builder $query) => Contact::applySearch($query, (string) $request->input('search')))
            ->when($listId > 0, fn (Builder $query) => $query->whereHas('contactLists', fn (Builder $lists) => $lists
                ->where('contact_lists.id', $listId)
                ->where('contact_lists.user_id', $user->id)))
            ->when($memberOf > 0, fn (Builder $query) => $query->withExists(['contactLists as in_list' => fn (Builder $lists) => $lists
                ->where('contact_lists.id', $memberOf)
                ->where('contact_lists.user_id', $user->id)]))
            ->orderBy('contacts.name')
            ->orderBy('contacts.id')
            ->paginate($request->limit());

        return response()->json([
            'data' => $contacts->items(),
            'pagination' => [
                'page' => $contacts->currentPage(),
                'limit' => $contacts->perPage(),
                'total' => $contacts->total(),
                'total_pages' => $contacts->lastPage(),
            ],
        ]);
    }

    /**
     * Display a paginated list of contacts.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $contacts = $request->user()->contacts()
            ->when($search !== '', fn (Builder $query) => Contact::applySearch($query, $search))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Contacts/Index', [
            'contacts' => $contacts,
            'filters' => ['search' => $search],
            'googleConfigured' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'googleContactsPrompt' => (bool) $request->session()->get('googleContactsPrompt', false),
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
