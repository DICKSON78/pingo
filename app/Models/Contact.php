<?php

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone_number', 'provider_contact_id'])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    /**
     * The user that owns the contact.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The contact lists that contain this contact.
     *
     * @return BelongsToMany<ContactList, $this>
     */
    public function contactLists(): BelongsToMany
    {
        return $this->belongsToMany(ContactList::class);
    }

    /**
     * The message recipients created from this contact.
     *
     * @return HasMany<MessageRecipient, $this>
     */
    public function messageRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    /**
     * Scope implicit route bindings to the authenticated user.
     *
     * @param  Builder<Contact>  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder<Contact>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where('user_id', auth()->id());
    }
}
