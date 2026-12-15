# CHANGELOG

## 4.0.2

- Fix `ValueError` when GitHub reports a workflow run with status `pending`, `requested` or `waiting`
- Fix `ValueError` when GitHub reports a workflow run with conclusion `timed_out`, `neutral`, `action_required` or `stale`

## 4.0.1

- Fix publish button not rendering under Nova 5 by replacing the removed `<default-button>` global component with `<Button>` from `laravel-nova-ui`

## 4.0.0

- Add support for Nova 5
- Drop support for Nova 4

## 3.0.0

- Add support for GitHub Apps
- Drop support for PHP 8.0 and 8.1
- Drop support for Laravel 8 and 9
- Drop support for GitHub Personal Access Tokens

Run `php artisan vendor:publish --tag=publish-config` to publish the new configuration file.

See "GitHub credentials" in README.md for information about creating a GitHub App.

## 2.0.2

- Fix cms navigation bug

## 2.0.1

- Add event for when publication was started

## 2.0.0

- Nova 4 added as dependency. The tool is now compatible with Nova 4.

## 1.0.0

- Initial version for Nova 3.
