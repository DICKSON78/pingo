<?php

use App\Support\PhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rewrite contacts saved in local form (0712345678) as +255712345678. A number the
     * customer already has in the full form is left as it is, so no contact is lost or merged.
     */
    public function up(): void
    {
        DB::table('contacts')
            ->select(['id', 'user_id', 'phone_number'])
            ->where('phone_number', 'not like', '+%')
            ->orderBy('id')
            ->chunkById(1000, function ($contacts): void {
                foreach ($contacts as $contact) {
                    $normalized = PhoneNumber::forContact((string) $contact->phone_number);

                    if ($normalized === null || $normalized === $contact->phone_number) {
                        continue;
                    }

                    $alreadyExists = DB::table('contacts')
                        ->where('user_id', $contact->user_id)
                        ->where('phone_number', $normalized)
                        ->exists();

                    if (! $alreadyExists) {
                        DB::table('contacts')->where('id', $contact->id)->update(['phone_number' => $normalized]);
                    }
                }
            });
    }

    /**
     * The local form cannot be restored exactly, and both forms send to the same phone.
     */
    public function down(): void {}
};
