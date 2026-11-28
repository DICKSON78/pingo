<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\ContactList;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ContactListSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed demo contact lists.
     */
    public function run(): void
    {
        $user = User::where('email', 'demo@pingo.app')->firstOrFail();
        $contacts = Contact::where('user_id', $user->id)->pluck('id');

        ContactList::factory()
            ->count(3)
            ->for($user)
            ->create()
            ->each(function (ContactList $contactList) use ($contacts) {
                $contactList->contacts()->sync($contacts->random(rand(3, 8))->all());
            });
    }
}
