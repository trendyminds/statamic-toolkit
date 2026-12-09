<?php

use Statamic\Contracts\Entries\Collection as CollectionContract;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Collection;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Nav;

beforeEach(function () {
    Collection::make('pages')->save();
    tap(Nav::make('header'))->save()->makeTree('default', [])->save();
    tap(GlobalSet::make('global'))->save()->makeLocalization('default')->save();
});

describe('with admin changes off', function () {
    beforeEach(fn () => config(['statamic-toolkit.allow_admin_changes' => false]));

    it('blocks structure changes for super users', function () {
        $user = superUser();
        $pages = Collection::find('pages');

        expect($user->can('create', CollectionContract::class))->toBeFalse()
            ->and($user->can('edit', $pages))->toBeFalse()
            ->and($user->can('delete', $pages))->toBeFalse()
            ->and($user->can('configure', Nav::find('header')))->toBeFalse()
            ->and($user->can('configure', GlobalSet::find('global')))->toBeFalse()
            ->and($user->can('configure fields'))->toBeFalse()
            ->and($user->can('edit roles'))->toBeFalse();
    });

    it('keeps content editable', function () {
        $user = superUser();
        $pages = Collection::find('pages');

        expect($user->can('view', $pages))->toBeTrue()
            ->and($user->can('create', [EntryContract::class, $pages]))->toBeTrue()
            ->and($user->can('edit', Nav::find('header')->in('default')))->toBeTrue()
            ->and($user->can('edit', GlobalSet::find('global')->in('default')))->toBeTrue();
    });

    it('blocks the create collection page', function () {
        // Statamic's CP answers unauthorized requests with a redirect and an error message.
        $this->actingAs(superUser())
            ->get(cp_route('collections.create'))
            ->assertRedirect(cp_route('index'))
            ->assertSessionHas('error');
    });
});

it('defaults to admin changes off', function () {
    expect(config('statamic-toolkit.allow_admin_changes'))->toBeFalse();
});

it('allows everything when admin changes are on', function () {
    config(['statamic-toolkit.allow_admin_changes' => true]);
    $user = superUser();

    expect($user->can('create', CollectionContract::class))->toBeTrue()
        ->and($user->can('configure fields'))->toBeTrue();
});
