<?php

namespace App\Http\Requests\Concerns;

trait HasMessageAudience
{
    /**
     * The campaign audience as ResolveAudience expects it.
     *
     * @return array{all_contacts: bool, contacts: array<int, int>, contact_lists: array<int, int>, excluded_contacts: array<int, int>, phone_numbers: array<int, string>}
     */
    public function audience(): array
    {
        return [
            'all_contacts' => $this->boolean('all_contacts'),
            'contacts' => array_map('intval', $this->array('contacts')),
            'contact_lists' => array_map('intval', $this->array('contact_lists')),
            'excluded_contacts' => array_map('intval', $this->array('excluded_contacts')),
            'phone_numbers' => array_values(array_filter($this->array('phone_numbers'), 'is_string')),
        ];
    }
}
