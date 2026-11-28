<?php

namespace App\Exceptions;

use DomainException;

/** A cash on delivery order that is only accepted with a part payment up front. */
class AdvanceRequired extends DomainException
{
    public function __construct(public readonly float $amount)
    {
        parent::__construct('এই অর্ডারটি নিশ্চিত করতে '.money($amount).' অগ্রিম পাঠিয়ে ট্রানজ্যাকশন আইডি দিন। বাকি টাকা পণ্য হাতে পেয়ে দেবেন।');
    }
}
