<?php

namespace Trendyminds\StatamicToolkit;

use Illuminate\Support\Facades\Gate;
use Statamic\Contracts\Assets\AssetContainer;
use Statamic\Contracts\Entries\Collection;
use Statamic\Contracts\Forms\Form;
use Statamic\Contracts\Globals\GlobalSet;
use Statamic\Contracts\Structures\Nav;
use Statamic\Contracts\Taxonomies\Taxonomy;
use Statamic\Fields\Fieldset;

/**
 * Like Craft's allowAdminChanges: when admin changes are off, nobody (super
 * users included) can change the site's structure in the CP: collections,
 * taxonomies, navs, global sets, forms, asset containers, sites, blueprints,
 * fieldsets, roles and user groups. Content inside them (entries, terms, nav
 * items, global values, assets, form submissions) stays editable.
 */
class AdminChangesLock
{
    /**
     * Permissions that change structure.
     *
     * @var array<int, string>
     */
    public const LOCKED_ABILITIES = [
        'configure collections',
        'configure taxonomies',
        'configure navs',
        'configure globals',
        'configure forms',
        'configure form fields',
        'configure asset containers',
        'configure sites',
        'configure fields',          // blueprints and fieldsets
        'edit roles',
        'edit user groups',
        'manage preferences',        // default CP preferences
        'edit seo section defaults', // SEO Pro settings per collection and taxonomy
    ];

    /**
     * Policy abilities that change a structure item. Content uses other
     * policies (entries, terms, nav trees, global variables), so it's unaffected.
     * A nav's "edit" ability means editing its links, so it stays allowed.
     *
     * @var array<class-string, array<int, string>>
     */
    public const LOCKED_POLICY_ABILITIES = [
        Collection::class => ['create', 'store', 'edit', 'update', 'delete'],
        Taxonomy::class => ['create', 'store', 'edit', 'update', 'delete'],
        Nav::class => ['create', 'store', 'configure', 'update', 'delete'],
        GlobalSet::class => ['create', 'store', 'configure', 'edit', 'update', 'delete'],
        Form::class => ['create', 'store', 'edit', 'update', 'delete', 'editFields', 'editConnections'],
        AssetContainer::class => ['create', 'store', 'edit', 'update', 'delete'],
        Fieldset::class => ['create', 'store', 'edit', 'update', 'delete'],
    ];

    /**
     * Gate::before runs ahead of Statamic's policies, so it overrides super users.
     */
    public static function register(): void
    {
        Gate::before(function ($user, string $ability, array $arguments): ?bool {
            if (config('statamic-toolkit.allow_admin_changes')) {
                return null;
            }

            if (in_array($ability, self::LOCKED_ABILITIES, true)) {
                return false;
            }

            return self::isLockedPolicyAbility($ability, $arguments[0] ?? null) ? false : null;
        });
    }

    /**
     * The subject is a structure item or its class name, e.g. Collection::class for "create".
     */
    protected static function isLockedPolicyAbility(string $ability, mixed $subject): bool
    {
        if (! is_object($subject) && ! is_string($subject)) {
            return false;
        }

        foreach (self::LOCKED_POLICY_ABILITIES as $class => $abilities) {
            if (is_a($subject, $class, true)) {
                return in_array($ability, $abilities, true);
            }
        }

        return false;
    }
}
