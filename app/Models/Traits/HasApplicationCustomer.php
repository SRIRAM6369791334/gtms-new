<?php

namespace App\Models\Traits;

use App\Models\Customer;

trait HasApplicationCustomer
{
    public function initializeHasApplicationCustomer(): void
    {
        $this->makeHidden('customer_corrections');
    }

    // Only the application's own views use a copy. Shared customer objects can
    // be eager-loaded into several applications at once. Never mutate those.
    public function applicationCustomer(?Customer $customer): ?Customer
    {
        if (! $customer || ! $this->customer_corrections) {
            return $customer;
        }
        $local = decrypt($this->customer_corrections);
        if ((int) $local['id'] !== (int) $customer->id) {
            return $customer;
        }
        $copy = clone $customer;
        $copy->setRawAttributes($local['fields'] + $customer->getAttributes(), true);

        return $copy;
    }

    public function getRelationValue($key)
    {
        $value = parent::getRelationValue($key);
        if ($key !== 'customer' || ! $this->customer_corrections || ! request()->isMethod('get')) {
            return $value;
        }
        // Account, invoice, master customer and transfer routines use the original.
        if (! request()->routeIs('corrections.wizard', 'application.index', 'viewapplication', 'application.report',
            'miningplan.index', 'projectfolder', 'document', 'mining.documents', 'process',
            'eviron.index', 'eviron.show', 'environment-b2.index', 'environment-b2.show',
            'ppt-department.index', 'ppt-department.show', 'ppt-department.report',
            'ec-certificate.index', 'ec-certificate.show', 'ec-compliance.index', 'ec-compliance.show',
            'dgps-survey.index', 'dgps-survey.show', 'drone-survey.index', 'drone-survey.show')) {
            return $value;
        }

        return $this->applicationCustomer($value);
    }
}
