# Immune 2.0 Documentation

Welcome to the technical documentation for Immune 2.0.

## Overview

Immune 2.0 is a self-hosted AI platform designed to empower users to build websites, automate content, and deploy intelligent workflows without writing code.

- **[Backend Architecture](backend/laravel.md)**: Details on the Laravel Core and Domain-Driven Design.
- **[Python Worker Layer](backend/python.md)**: Information on the distributed AI worker system (Video, Audio, Scraping).
- **[Frontend & Scene](frontend.md)**: Guide to the Blade/HTMX frontend and the 3D Scene engine.
- **[Database Schema](database.md)**: Overview of the database tables and relations.
- **[API Reference](api.md)**:
  - [Endpoint Details](api.md#endpoint-details)
  - [WebSocket Channels](api.md#websocket-channels-reverb)

## Infrastructure

- [Deployment Guide](infrastructure.md): setup for Laravel, Python, and Workers.
- [Requirements](infrastructure.md#system-requirements)
- [Shopify Extension](shopify.md): Documentation for the Shopify App Extension.
- [Browser Extension (Extenrico)](../extenrico/guide.md): Guide for the Immune Chrome extension.
- [Shopify Integration Architecture](shopify_integration.md): Details on syncing data and Webhooks.
- [Limitations & Security](limitations_security.md): Known issues and security posture.

## Getting Started

Refer to the `README.md` in the project root for installation and setup instructions.
