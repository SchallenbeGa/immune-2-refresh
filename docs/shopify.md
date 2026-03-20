# Shopify Extension Documentation

This document details the architecture, installation, and operation of the Immune Session Recorder for Shopify.

## 1. Overview

The **Immune Session Recorder** is a **Shopify Theme App Extension**. This means it integrates directly into the merchant's Onlin Store theme without modifying their code files manually. It allows merchants to enable/disable the recorder via the Shopify Theme Editor (App Embeds).

- **Location**: `shopify_extension/`
- **Type**: Theme App Extension
- **Key Functionality**: Records visitor sessions only after obtaining GDPR/CCPA analytics consent via Shopify's Customer Privacy API.

## 2. Directory Structure

```text
shopify_extension/
├── package.json                 # Dependencies (@shopify/app, @shopify/cli)
├── shopify.app.toml             # Main app configuration (Keys, Scopes)
└── extensions/
    └── immune-session-recorder/
        ├── shopify.extension.toml   # Extension metadata
        ├── assets/
        │   └── shopify-recorder.js  # The core recording logic (compresses & sends events)
        └── blocks/
            └── recorder_embed.liquid # The Liquid integration logic (Consent handling)
```

## 3. Installation Guide

### Prerequisites
- Node.js & NPM
- A Shopify Partner Account
- A Development Store

### Deployment Steps

1. **Navigate to the extension directory**:
   ```bash
   cd shopify_extension
   npm install
   ```

2. **Deploy to Shopify**:
   ```bash
   npm run deploy
   ```
   *Follow the CLI prompts to select your Organization and App.*

3. **Enable on Development Store**:
   1. Go to your Shopify Admin.
   2. Navigate to **Online Store** > **Themes**.
   3. Click **Customize** on your active theme.
   4. Open the **App Embeds** tab (icon on the far left sidebar).
   5. Toggle **Immune Session Recorder** to **ON**.
   6. Click **Save**.

## 4. Technical Implementation

### Consent Handling (`recorder_embed.liquid`)

We strictly adhere to Shopify's Privacy requirements. The recorder **does not** start until the user has granted **Analytics Consent**.

1. **Check Existing Consent**: On page load, checking `Shopify.customerPrivacy.getTrackingConsent()`.
2. **Listen for Changes**: Subscribes to `Shopify.customerPrivacy.subscribe('consentChanged', ...)` to detect when a user accepts the cookie banner.
3. **Lazy Load**: The actul `shopify-recorder.js` script is dynamically injected (`document.createElement('script')`) **only** when `consent.analytics === true`.

### Recorder Script (`shopify-recorder.js`)

- **Library**: Uses a custom build of `rrweb` for DOM Mutation Observation.
- **Endpoint**: Sends data to `POST /api/session/record` on your self-hosted instance.
- **Batching**: Events are compressed and sent in batches (every 5-10 seconds) to minimize network impact.

## 5. Development

To work on the extension locally:

```bash
cd shopify_extension
npm run dev
```

This will start a local tunnel (Cloudflare) and allow you to preview changes in your Development Store in real-time.

## 6. Client Portal

Shopify store owners can view their session recordings through a dedicated client portal.

### Access

- **URL**: `https://gabriel0.com/client/login`
- **Credentials**: Contact support for your store-specific credentials

### Features

- View all session recordings from your store
- Watch replays of customer sessions
- Filter by duration, device type, and country
- Secure access - only see recordings from your own store domain

### Creating Client Accounts

To create a new client account, run:

```bash
php artisan tinker
```

Then:

```php
\App\Models\Client::create([
    'shop_domain' => 'your-store.myshopify.com',
    'email' => 'owner@yourstore.com',
    'name' => 'Store Owner Name',
    'password' => bcrypt('secure-password-here'),
]);
```