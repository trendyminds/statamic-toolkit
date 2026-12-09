# Statamic Toolkit

TrendyMinds' utilities for Statamic 6 sites that keep content in a database
(via [statamic/eloquent-driver](https://github.com/statamic/eloquent-driver)) and
site structure in files.

```bash
composer require trendyminds/statamic-toolkit
```

## Admin changes lock

Like Craft's `allowAdminChanges`. With admin changes off (the default), nobody,
super users included, can change the site's structure in the Control Panel:
collections, taxonomies, navs, global sets, forms, asset containers, sites,
blueprints, fieldsets, roles, user groups, default preferences and SEO Pro section
defaults. Content inside them (entries, terms, nav items, global values, assets
and form submissions) stays editable.

Turn it on where structure is edited and committed, usually only locally:

```dotenv
STATAMIC_ALLOW_ADMIN_CHANGES=true
```

## Database Export

A CP utility (Utilities → Database Export) that downloads the database as a
`.sql` file for importing locally. Requires MySQL or MariaDB and `mysqldump` on
the server. Session, cache and job tables are exported empty.

The file includes user accounts and form submissions, so only super users and
roles granted the utility's permission can use it.

## Config

```bash
php artisan vendor:publish --tag=statamic-toolkit-config
```
