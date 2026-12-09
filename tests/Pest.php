<?php

use Statamic\Facades\User;
use Trendyminds\StatamicToolkit\Tests\TestCase;

pest()->extends(TestCase::class)->in('Feature');

function superUser(): Statamic\Contracts\Auth\User
{
    return tap(User::make()->email('super@example.com')->set('name', 'Super')->makeSuper())->save();
}
