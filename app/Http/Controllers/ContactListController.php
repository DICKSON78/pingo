<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactListRequest;
use App\Http\Requests\StoreGroupFromSelectionRequest;
use App\Http\Requests\UpdateContactListMembersRequest;
use App\Http\Requests\UpdateContactListRequest;
use App\Models\Contact;
use App\Models\ContactList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                ->withCount('contacts')
                ->latest()
                ->latest('id')
                ->paginate(10),
            'contactsTotal' => $request->user()->contacts()->count(),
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

        // Back to the first page, where the new list is listed first, so the page can open its members.
        return to_route('contact-lists.index')->with('flash', ['type' => 'success', 'message' => 'Group created.']);
    }

    /**
     * Create a group from contacts picked on the Compose page, so the same people can be messaged again later.
     */
    public function storeFromSelection(StoreGroupFromSelectionRequest $request): RedirectResponse
    {
        $user = $request->user();
        $group = $user->contactLists()->create(['name' => $request->validated('name')]);

        $user->contacts()->getQuery()
            ->select('contacts.id')
            ->when(
                $request->boolean('all_contacts'),
                fn (Builder $query) => $query->whereNotIn('contacts.id', array_map('intval', $request->array('excluded_contacts'))),
                fn (Builder $query) => $query->whereIn('contacts.id', array_map('intval', $request->array('contacts'))),
            )
            ->chunkById(1000, fn ($contacts) => $group->contacts()->syncWithoutDetaching($contacts->modelKeys()), 'contacts.id', 'id');

        $count = $group->contacts()->count();

        return back()->with('flash', ['type' => 'success', 'message' => "Group \"{$group->name}\" created with {$count} contact(s)."]);
    }

    /**
     * Update the given contact list.
     */
    public function update(UpdateContactListRequest $request, ContactList $contactList): RedirectResponse
    {
        $contactList->update(['name' => $request->validated('name')]);

        // Large lists are edited with addMembers/removeMembers; a full member list is only synced when sent.
        if ($request->has('contacts')) {
            $contactList->contacts()->sync($request->array('contacts'));
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'Group updated.']);
    }

    /**
     * Delete the given contact list.
     */
    public function destroy(Request $request, ContactList $contactList): RedirectResponse
    {
        Gate::authorize('delete', $contactList);

        $deletedContacts = 0;

        DB::transaction(function () use ($request, $contactList, &$deletedContacts): void {
            // Optionally remove the people in it from Pingo too, e.g. to undo an import.
            if ($request->boolean('with_contacts')) {
                $contactList->contacts()->getQuery()
                    ->select('contacts.id')
                    ->where('contacts.user_id', $contactList->user_id)
                    ->chunkById(1000, function ($contacts) use (&$deletedContacts): void {
                        $deletedContacts += Contact::whereKey($contacts->modelKeys())->delete();
                    }, 'contacts.id', 'id');
            }

            $contactList->delete();
        });

        $message = $deletedContacts > 0
            ? "Group deleted, with its {$deletedContacts} contact(s)."
            : 'Group deleted. Its contacts are kept.';

        return back()->with('flash', ['type' => 'success', 'message' => $message]);
    }

    /**
     * Add contacts to a list: picked ones, or every contact matching a search.
     */
    public function addMembers(UpdateContactListMembersRequest $request, ContactList $contactList): RedirectResponse
    {
        $added = 0;

        $this->memberCandidates($request)->chunkById(1000, function ($contacts) use ($contactList, &$added): void {
            $added += count($contactList->contacts()->syncWithoutDetaching($contacts->modelKeys())['attached']);
        });

        return back()->with('flash', ['type' => 'success', 'message' => "{$added} contact(s) added to {$contactList->name}."]);
    }

    /**
     * Remove contacts from a list: picked ones, or every member matching a search.
     */
    public function removeMembers(UpdateContactListMembersRequest $request, ContactList $contactList): RedirectResponse
    {
        $removed = 0;

        $this->memberCandidates($request)->chunkById(1000, function ($contacts) use ($contactList, &$removed): void {
            $removed += $contactList->contacts()->detach($contacts->modelKeys());
        });

        return back()->with('flash', ['type' => 'success', 'message' => "{$removed} contact(s) removed from {$contactList->name}."]);
    }

    /**
     * The user's contacts a membership change applies to.
     *
     * @return Builder<Contact>
     */
    private function memberCandidates(UpdateContactListMembersRequest $request): Builder
    {
        $query = $request->user()->contacts()->getQuery()->select('contacts.id');

        if ($request->boolean('all')) {
            return $query->when(filled($request->input('search')), fn (Builder $query) => Contact::applySearch($query, (string) $request->input('search')));
        }

        return $query->whereIn('contacts.id', array_map('intval', $request->array('contact_ids')));
    }
}
