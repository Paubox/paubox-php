# Changelog

All notable changes to this project will be documented in this file.

## [2.2.0](https://github.com/Paubox/paubox-php/compare/v2.1.0...v2.2.0) (2027-01-01)


### Features

* **forms:** submit to forms that require hCaptcha with the API key ([#38](https://github.com/Paubox/paubox-php/issues/38)) ([bce12d0](https://github.com/Paubox/paubox-php/commit/bce12d0ac009d12ec33e0ce40c71306acbe8c39a))

## [2.1.0](https://github.com/Paubox/paubox-php/compare/v2.0.0...v2.1.0) (2026-12-15)


### Features

* add Email API marketing resources (contacts, segments, broadcasts, automations and more) ([#36](https://github.com/Paubox/paubox-php/issues/36)) ([09c024d](https://github.com/Paubox/paubox-php/commit/09c024dd28dd94141a2081bd78112f217baa0817))

## [2.0.0](https://github.com/Paubox/paubox-php/compare/v1.5.1...v2.0.0) (2026-10-14)


### ⚠ BREAKING CHANGES

* manage webhook subscriptions on the Paubox webhooks service ([#32](https://github.com/Paubox/paubox-php/issues/32))

### Features

* manage webhook subscriptions on the Paubox webhooks service ([#32](https://github.com/Paubox/paubox-php/issues/32)) ([0b9cddb](https://github.com/Paubox/paubox-php/commit/0b9cddb673c6083e6fcfbb5dda0ee11112ef9e94))

## [1.5.1](https://github.com/Paubox/paubox-php/compare/v1.5.0...v1.5.1) (2026-10-02)


### Bug Fixes

* **receiving:** key attachment downloads on attachment id and return raw bytes ([#30](https://github.com/Paubox/paubox-php/issues/30)) ([c71ffd1](https://github.com/Paubox/paubox-php/commit/c71ffd14d843136ee390ff2881f94e98d220c3e3))

## [1.5.0](https://github.com/Paubox/paubox-php/compare/v1.4.0...v1.5.0) (2026-09-17)


### Features

* webhook endpoint CRUD support ([#28](https://github.com/Paubox/paubox-php/issues/28)) ([9b4a8e3](https://github.com/Paubox/paubox-php/commit/9b4a8e32b909c735a48c2a331b3de0ccc6385d34))

## [1.4.0](https://github.com/Paubox/paubox-php/compare/v1.3.0...v1.4.0) (2026-09-16)


### Features

* add receiving (inbound email) endpoints ([#26](https://github.com/Paubox/paubox-php/issues/26)) ([d8bb001](https://github.com/Paubox/paubox-php/commit/d8bb0013e2726751787a307b06620deb9fd9daec))

## [1.3.0](https://github.com/Paubox/paubox-php/compare/v1.2.0...v1.3.0) (2026-09-09)


### Features

* add scheduled send support ([#23](https://github.com/Paubox/paubox-php/issues/23)) ([63cf771](https://github.com/Paubox/paubox-php/commit/63cf771b048af125eda593d9c491788883d554a0))

## [1.2.0](https://github.com/Paubox/paubox-php/compare/v1.1.0...v1.2.0) (2026-08-21)

First release since `v1.1.0` in July 2019.

### 🚀 New Features

- Add `PauboxForms` for the Paubox Forms API, with `Form`, `FormSubmission`, `FormAttachment`, and `PauboxFormsException` value types under `Paubox\Forms`
  - Public endpoints, no credential attached: `getForm($formId)`, `submitForm($formId, FormSubmission $submission)`
  - Form management with a scoped API key (`forms` scope, sent as `Authorization: Bearer <key>`): `listForms`, `getFormById`, `createForm`, `updateForm`, `archiveForm`, `unarchiveForm`, `copyForm`, `getFormStats`
  - Submissions: `listSubmissions`, `getSubmissionsCsv`, `getSubmissionCsv`, `getSubmissionPdf`
  - Base URL defaults to `https://api.paubox.com/v1/forms`, overridable via the constructor's `$baseUrl`
- The Email API no longer requires an API username — an API key alone authenticates

### ⚠️ Behavior Changes

- The Email API base URL moves from `https://api.paubox.net/v1/{PAUBOX_API_USER}/` to `https://api.paubox.com/v1/email/`, dropping the per-customer path segment. `PAUBOX_API_USER` is now ignored
- The `Authorization` header moves from `Token token=<key>` to `Bearer <key>`

  Neither is a break for existing users: the API mounts both the legacy username-scoped and the new `/v1/email` paths against the same controllers, and its header parser accepts `Token` and `Bearer` interchangeably. The SDK moved from one supported surface to the other, now-canonical one.

### 💥 Requirements

Composer resolves these rather than breaking existing installs — anyone who cannot satisfy them stays on `v1.1.0`.

- PHP `>=8.1` is now declared. `v1.1.0` declared no PHP constraint, but `nategood/httpful` is pinned at `*` and its only non-vulnerable release requires PHP 8.1, so the floor was already real and undeclared
- `vlucas/phpdotenv` moves from a pinned `3.4.0` to `^5.6`
- `phpunit/phpunit` moves to `^9.6.33`, closing a high-severity Dependabot alert

### 🎉 Enhancements

- Add an Apache 2.0 `LICENSE`
- Add a CI workflow running PHPUnit and a lint pass on PHP 8.1, 8.2, and 8.3, with the network and mutating test groups excluded from the default run

## v1.1.0 / 2019-07-02

### 🚀 New Features

- Add a `cc` field to messages ([#3](https://github.com/Paubox/paubox-php/pull/3))
- Add `ForceSecureNotification` for forcing secure notifications

### 🎉 Enhancements

- Add `vlucas/phpdotenv` as a dependency and use it for environment loading ([#6](https://github.com/Paubox/paubox-php/pull/6), [#7](https://github.com/Paubox/paubox-php/pull/7))
- Convert plain HTML text to a base64 string
- Add test cases covering `cc` in CSV input ([#4](https://github.com/Paubox/paubox-php/pull/4))
- Remove the committed `composer.lock`

## v1.0.1 / 2018-09-30

### 🐛 Fixes

- Fix namespacing
- Remove the `version` key from `composer.json` so Packagist derives versions from tags

## v1.0.0 / 2018-09-27

### 🚀 Major Release

First release of the Paubox Transactional Email API package for PHP.
