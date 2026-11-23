<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Customer;
use App\Support\HookManager;

final class CustomerObserver
{
    public function __construct(private readonly HookManager $hooks) {}

    public function created(Customer $customer): void
    {
        $this->hooks->dispatch('customer.created', $customer);
    }

    public function updated(Customer $customer): void
    {
        $this->hooks->dispatch('customer.updated', $customer, $customer->getOriginal());
    }

    public function deleted(Customer $customer): void
    {
        $this->hooks->dispatch('customer.deleted', $customer);
    }
}
