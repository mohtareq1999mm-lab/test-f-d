<?php

use App\Modules\Accounts\Providers\AccountsServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AccountsServiceProvider::class,
];
