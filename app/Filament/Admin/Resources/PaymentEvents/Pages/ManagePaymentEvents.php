<?php

namespace App\Filament\Admin\Resources\PaymentEvents\Pages;

use App\Filament\Admin\Resources\PaymentEvents\PaymentEventResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePaymentEvents extends ManageRecords
{
    protected static string $resource = PaymentEventResource::class;
}
