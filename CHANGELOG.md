# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Changed

- **Breaking:** Requires Flarum 2.0 and PHP 8.2.
- **Breaking:** Translation keys are renamed to `datlechin-add-like-controls.forum.discussion_controls.*`.
- The options are shown in every discussion list, not only on All Discussions and Following.

### Fixed

- Like was only shown for discussions whose first post had already been loaded.
- Like was shown without the "Like posts" permission, and on your own posts when Likes does not allow it.
- An ignored discussion had two Unignore options.
- The discussion controls failed to open when Subscriptions was disabled.
- Mark unread did nothing on discussions marked read with Mark all as read. It is now hidden there.

[2.0.0]: https://github.com/datlechin/flarum-add-like-controls/compare/v1.0.6...v2.0.0
