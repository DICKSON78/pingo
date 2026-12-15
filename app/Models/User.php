<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'credits' => 'integer',
            'is_admin' => 'boolean',
            'signed_in_with_google' => 'boolean',
        ];
    }

    /**
     * The contacts that belong to the user.
     *
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * The contact lists that belong to the user.
     *
     * @return HasMany<ContactList, $this>
     */
    public function contactLists(): HasMany
    {
        return $this->hasMany(ContactList::class);
    }

    /**
     * The messages that belong to the user.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The message templates that belong to the user.
     *
     * @return HasMany<Template, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(Template::class);
    }

    /**
     * The credit transactions that belong to the user.
     *
     * @return HasMany<CreditTransaction, $this>
     */
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /**
     * The SMS package purchases that belong to the user.
     *
     * @return HasMany<SmsPurchase, $this>
     */
    public function smsPurchases(): HasMany
    {
        return $this->hasMany(SmsPurchase::class);
    }

    /**
     * The capital contributions recorded by this owner.
     *
     * @return HasMany<BusinessCapital, $this>
     */
    public function capitals(): HasMany
    {
        return $this->hasMany(BusinessCapital::class);
    }

    /** @return HasMany<OtpRequest, $this> */
    public function otpRequests(): HasMany
    {
        return $this->hasMany(OtpRequest::class);
    }

    /** @return HasMany<VoiceCallout, $this> */
    public function voiceCallouts(): HasMany
    {
        return $this->hasMany(VoiceCallout::class);
    }

    /** @return HasMany<VoiceOtp, $this> */
    public function voiceOtps(): HasMany
    {
        return $this->hasMany(VoiceOtp::class);
    }

    /** @return HasMany<VoiceOptOut, $this> */
    public function voiceOptOuts(): HasMany
    {
        return $this->hasMany(VoiceOptOut::class);
    }

    /**
     * Determine whether the user has enough credits for a campaign.
     */
    public function hasCreditsFor(int $recipientCount): bool
    {
        return $this->credits >= $recipientCount;
    }
}
