<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Contact;
use App\Support\HookManager;

final class ContactObserver
{
    public function __construct(private readonly HookManager $hooks) {}

    public function created(Contact $contact): void
    {
        $this->hooks->dispatch('contact.created', $contact);
    }

    public function updated(Contact $contact): void
    {
        $this->hooks->dispatch('contact.updated', $contact, $contact->getOriginal());
    }

    public function deleted(Contact $contact): void
    {
        $this->hooks->dispatch('contact.deleted', $contact);
    }
}
