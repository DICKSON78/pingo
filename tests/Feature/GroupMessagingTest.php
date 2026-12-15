<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactList;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GroupMessagingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_picked_contacts_can_be_saved_as_a_group(): void
    {
        $user = User::factory()->create();
        [$asha, $juma] = Contact::factory()->for($user)->count(3)->create()->all();
        $someoneElses = Contact::factory()->for(User::factory())->create();

        $this->actingAs($user)
            ->from(route('messages.create'))
            ->post(route('contact-lists.from-selection'), [
                'name' => 'Customers Arusha',
                'contacts' => [$asha->id, $juma->id, $someoneElses->id],
            ])
            ->assertRedirect(route('messages.create'))
            ->assertSessionHas('flash', fn (array $flash) => str_contains($flash['message'], 'with 2 contact(s)'));

        $group = $user->contactLists()->firstWhere('name', 'Customers Arusha');
        $this->assertEqualsCanonicalizing([$asha->id, $juma->id], $group->contacts()->pluck('contacts.id')->all());
    }

    public function test_select_all_with_exclusions_becomes_a_group(): void
    {
        $user = User::factory()->create();
        $contacts = Contact::factory()->for($user)->count(4)->create();

        $this->actingAs($user)->post(route('contact-lists.from-selection'), [
            'name' => 'Everyone but one',
            'all_contacts' => true,
            'excluded_contacts' => [$contacts[0]->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, $user->contactLists()->firstWhere('name', 'Everyone but one')->contacts()->count());
    }

    public function test_a_group_needs_a_new_name_and_some_contacts(): void
    {
        $user = User::factory()->create();
        $user->contactLists()->create(['name' => 'VIP']);
        $contact = Contact::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('contact-lists.from-selection'), ['name' => 'VIP', 'contacts' => [$contact->id]])
            ->assertSessionHasErrors('name');

        $this->actingAs($user)
            ->post(route('contact-lists.from-selection'), ['name' => 'Empty'])
            ->assertSessionHasErrors('contacts');

        $this->assertSame(1, $user->contactLists()->count());
    }

    public function test_a_group_send_button_opens_compose_with_that_group(): void
    {
        $user = User::factory()->create();
        $group = $user->contactLists()->create(['name' => 'Team']);

        $this->actingAs($user)
            ->get(route('messages.create', ['group' => $group->id]))
            ->assertInertia(fn (Assert $page) => $page->where('preselectedGroupId', $group->id));
    }

    public function test_a_message_to_a_group_reaches_every_member_once(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $user->forceFill(['credits' => 10])->save();
        $group = $user->contactLists()->create(['name' => 'Team']);
        $group->contacts()->attach(Contact::factory()->for($user)->count(3)->create()->modelKeys());

        $this->actingAs($user)->post(route('messages.store'), [
            'body' => 'Habari timu',
            'channel' => 'sms',
            'contact_lists' => [$group->id],
        ])->assertRedirect(route('messages.index'));

        $this->assertDatabaseHas('messages', ['user_id' => $user->id, 'recipient_count' => 3]);
    }

    public function test_another_users_group_cannot_be_messaged(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $user->forceFill(['credits' => 10])->save();
        $otherGroup = ContactList::factory()->create();

        $this->actingAs($user)
            ->post(route('messages.store'), ['body' => 'Hi', 'channel' => 'sms', 'contact_lists' => [$otherGroup->id]])
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_deleting_a_group_keeps_its_contacts_by_default(): void
    {
        $user = User::factory()->create();
        $group = $user->contactLists()->create(['name' => 'Imported']);
        $group->contacts()->attach(Contact::factory()->for($user)->count(2)->create()->modelKeys());

        $this->actingAs($user)->delete(route('contact-lists.destroy', $group))->assertRedirect();

        $this->assertModelMissing($group);
        $this->assertSame(2, $user->contacts()->count());
    }

    public function test_a_group_can_be_deleted_with_its_contacts(): void
    {
        $user = User::factory()->create();
        $keep = Contact::factory()->for($user)->create();
        $group = $user->contactLists()->create(['name' => 'Imported']);
        $members = Contact::factory()->for($user)->count(3)->create();
        $group->contacts()->attach($members->modelKeys());
        $other = $user->contactLists()->create(['name' => 'Other']);
        $other->contacts()->attach([$keep->id, $members[0]->id]);

        $this->actingAs($user)
            ->delete(route('contact-lists.destroy', $group), ['with_contacts' => true])
            ->assertSessionHas('flash', fn (array $flash) => str_contains($flash['message'], '3 contact(s)'));

        $this->assertSame([$keep->id], $user->contacts()->pluck('id')->all());
        $this->assertSame([$keep->id], $other->contacts()->pluck('contacts.id')->all());
    }

    public function test_another_users_group_and_contacts_cannot_be_deleted(): void
    {
        $owner = User::factory()->create();
        $group = $owner->contactLists()->create(['name' => 'Theirs']);
        $group->contacts()->attach(Contact::factory()->for($owner)->count(2)->create()->modelKeys());

        $this->actingAs(User::factory()->create())
            ->delete(route('contact-lists.destroy', $group), ['with_contacts' => true])
            ->assertNotFound();

        $this->assertModelExists($group);
        $this->assertSame(2, $owner->contacts()->count());
    }
}
