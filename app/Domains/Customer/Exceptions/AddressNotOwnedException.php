<?php

namespace App\Domains\Customer\Exceptions;

use App\Domains\Customer\Models\CustomerAddress;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class AddressNotOwnedException extends ModelNotFoundException
{
    public static function forCustomer(int $addressId): self
    {
        /** @var self $exception */
        $exception = (new self)->setModel(CustomerAddress::class, [$addressId]);

        return $exception;
    }
}
