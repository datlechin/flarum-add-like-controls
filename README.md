# Add Like Controls

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-add-like-controls.svg)](https://packagist.org/packages/datlechin/flarum-add-like-controls) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-add-like-controls.svg)](https://packagist.org/packages/datlechin/flarum-add-like-controls) [![Sponsor](https://img.shields.io/github/sponsors/datlechin?logo=githubsponsors&label=Sponsor)](https://github.com/sponsors/datlechin)

A [Flarum](https://flarum.org) extension. Adds Like, Ignore and Mark read options to the discussion controls in the discussion list.

![The discussion controls](screenshots/controls.png)

## Features

- **Like** and **Unlike** the first post. Requires Likes, and follows its "Like posts" permission.
- **Ignore** a discussion. Requires Subscriptions.
- **Mark read** and **Mark unread**.

The options are shown to signed-in users in every discussion list.

## Installation

Requires Flarum 2.0 and PHP 8.2.

```sh
composer require datlechin/flarum-add-like-controls:"*"
```

## Updating

```sh
composer update datlechin/flarum-add-like-controls:"*"
php flarum migrate
php flarum cache:clear
```

## Sponsors

If this extension is useful to you, you can sponsor the work via [GitHub Sponsors](https://github.com/sponsors/datlechin) or [Buy Me a Coffee](https://buymeacoffee.com/ngoquocdat).

## Links

- [Packagist](https://packagist.org/packages/datlechin/flarum-add-like-controls)
- [GitHub](https://github.com/datlechin/flarum-add-like-controls)
- [Discuss](https://discuss.flarum.org/d/29523)
