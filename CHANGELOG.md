# Changelog

All notable changes to `kerustudio/laravel-whatsapp-flows-crypto` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased](https://github.com/kerustudio/laravel-whatsapp-flows-crypto/compare/v1.0.0...HEAD)

## [v1.0.0](https://github.com/kerustudio/laravel-whatsapp-flows-crypto/releases/tag/v1.0.0) - 2026-12-06

### Added

- `whatsapp-flows` middleware that verifies signatures, decrypts requests and answers health checks and error notifications.
- `DecryptedRequest` injection into controllers.
- `FlowResponse` with `screen()`, `close()` and `make()`.
- Rendering of protocol exceptions to the status codes WhatsApp expects, including an encrypted 427 body.
- `PrivateKeyResolver` and `AppSecretResolver` contracts for per-tenant keys and multiple Meta apps.
- `ErrorNotificationReceived` event.
- `whatsapp-flows:generate-keys` and `whatsapp-flows:public-key` commands.
- `FlowsCrypto` facade.
- `InteractsWithWhatsAppFlows` testing helpers.
