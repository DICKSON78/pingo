<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\ContactList;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactSearchTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_contacts_are_paged_with_totals(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->count(7)->create();

        $this->actingAs($user)
            ->getJson(route('contacts.search', ['limit' => 3, 'page' => 3]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('pagination', ['page' => 3, 'limit' => 3, 'total' => 7, 'total_pages' => 3]);
    }

    public function test_the_contacts_page_search_only_finds_your_own_contacts(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->create(['name' => 'Asha Juma', 'phone_number' => '+255712000001']);
        Contact::factory()->for($user)->create(['name' => 'Baraka Said', 'phone_number' => '+255712000002']);
        Contact::factory()->for(User::factory())->create(['name' => 'Asha Other', 'phone_number' => '+255712000003']);

        $this->actingAs($user)
            ->get(route('contacts.index', ['search' => 'asha']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('contacts.data', 1)
                ->where('contacts.data.0.name', 'Asha Juma'));
    }

    public function test_the_page_size_is_capped_at_100(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('contacts.search', ['limit' => 5000]))
            ->assertJsonPath('pagination.limit', 100);
    }

    public function test_search_matches_names_and_numbers_and_only_the_users_own_contacts(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->create(['name' => 'Asha Mohamed', 'phone_number' => '+255712000001']);
        Contact::factory()->for($user)->create(['name' => 'Baraka Juma', 'phone_number' => '+255754999888']);
        Contact::factory()->create(['name' => 'Asha Other', 'phone_number' => '+255712000002']);

        $this->actingAs($user)->getJson(route('contacts.search', ['search' => 'asha']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Asha Mohamed');

        $this->actingAs($user)->getJson(route('contacts.search', ['search' => 'juma']))
            ->assertJsonPath('data.0.name', 'Baraka Juma');

        $this->actingAs($user)->getJson(route('contacts.search', ['search' => '0754999']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Baraka Juma');
    }

    public function test_results_can_be_limited_to_a_list_or_flagged_as_members(): void
    {
        $user = User::factory()->create();
        $list = ContactList::factory()->for($user)->create();
        $member = Contact::factory()->for($user)->create(['name' => 'Member']);
        Contact::factory()->for($user)->create(['name' => 'Outsider']);
        $list->contacts()->attach($member);

        $this->actingAs($user)->getJson(route('contacts.search', ['list_id' => $list->id]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Member');

        $this->actingAs($user)->getJson(route('contacts.search', ['member_of' => $list->id]))
            ->assertJsonPath('data.0.in_list', true)
            ->assertJsonPath('data.1.in_list', false);
    }

    public function test_another_users_list_does_not_leak_through_the_filters(): void
    {
        $user = User::factory()->create();
        $otherList = ContactList::factory()->create();
        $otherList->contacts()->attach(Contact::factory()->for($otherList->user)->create());

        $this->actingAs($user)->getJson(route('contacts.search', ['list_id' => $otherList->id]))
            ->assertJsonCount(0, 'data');
    }

    public function test_the_audience_resolves_all_contacts_lists_picks_and_exclusions(): void
    {
        $user = User::factory()->create();
        $list = ContactList::factory()->for($user)->create();
        [$first, $second, $third] = Contact::factory()->for($user)->count(3)->create()->all();
        $list->contacts()->attach($second);

        $estimate = fn (array $audience) => $this->actingAs($user)->postJson(route('messages.estimate'), ['body' => 'Hi', ...$audience])->json('recipients');

        $this->assertSame(3, $estimate(['all_contacts' => true]));
        $this->assertSame(2, $estimate(['all_contacts' => true, 'excluded_contacts' => [$third->id]]));
        $this->assertSame(1, $estimate(['contact_lists' => [$list->id]]));
        $this->assertSame(2, $estimate(['contact_lists' => [$list->id], 'contacts' => [$first->id, $second->id]]));
        $this->assertSame(3, $estimate(['contacts' => [$first->id], 'phone_numbers' => ['+255799000001', '0799000001', '+255799000002']]));
    }

    public function test_members_can_be_added_and_removed_in_bulk(): void
    {
        $user = User::factory()->create();
        $list = ContactList::factory()->for($user)->create(['name' => 'VIP']);
        Contact::factory()->for($user)->create(['name' => 'Asha One']);
        Contact::factory()->for($user)->create(['name' => 'Asha Two']);
        $baraka = Contact::factory()->for($user)->create(['name' => 'Baraka']);
        $stranger = Contact::factory()->create();

        $this->actingAs($user)->post(route('contact-lists.members.add', $list), ['all' => true, 'search' => 'asha'])
            ->assertSessionHas('flash.message', '2 contact(s) added to VIP.');

        $this->actingAs($user)->post(route('contact-lists.members.add', $list), ['contact_ids' => [$baraka->id, $stranger->id]]);
        $this->assertSame(3, $list->contacts()->count());

        $this->actingAs($user)->delete(route('contact-lists.members.remove', $list), ['contact_ids' => [$baraka->id]]);
        $this->assertSame(2, $list->contacts()->count());
    }

    public function test_pages_stay_fast_with_fifty_thousand_contacts(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $user->forceFill(['credits' => 100000])->save();
        $list = ContactList::factory()->for($user)->create();

        $now = now();
        foreach (array_chunk(range(1, 50000), 1000) as $chunk) {
            Contact::insert(array_map(fn (int $index) => [
                'user_id' => $user->id,
                'name' => "Contact {$index}",
                'phone_number' => sprintf('+2557%08d', $index),
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        foreach ([route('messages.create'), route('contact-lists.index'), route('voice.callouts.index')] as $url) {
            $started = microtime(true);
            $response = $this->actingAs($user)->get($url)->assertOk();
            $elapsedMs = (microtime(true) - $started) * 1000;

            $this->assertLessThan(500, $elapsedMs, "{$url} took {$elapsedMs} ms.");
            $this->assertLessThan(50000, strlen((string) $response->getContent()), "{$url} sent the address book to the browser.");
        }

        $this->actingAs($user)->get(route('messages.create'))
            ->assertInertia(fn (Assert $page) => $page->where('contactsTotal', 50000)->missing('contacts'));

        $started = microtime(true);
        $this->actingAs($user)->getJson(route('contacts.search', ['search' => 'Contact 4999', 'limit' => 50]))->assertOk();
        $this->assertLessThan(500, (microtime(true) - $started) * 1000);

        $started = microtime(true);
        $this->actingAs($user)->post(route('messages.store'), ['body' => 'Habari', 'channel' => 'sms', 'all_contacts' => true])->assertRedirect(route('messages.index'));
        $this->assertDatabaseCount('message_recipients', 50000);
        $this->assertLessThan(15000, (microtime(true) - $started) * 1000, 'Queueing a 50,000-recipient campaign took too long.');
    }
}
