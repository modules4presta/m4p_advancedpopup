# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-04

### Added

- Campaign type "File for an e-mail address": the visitor gives an address, ticks the consent and gets a PDF as an
  attachment (`Mail::Send`, mail template `popup_file` in English and Polish). A logged-in customer gets it at the
  account's address, without the field. The PDF is stored under `var/modules/m4p_advancedpopup/`, out of reach from
  the web.
- E-mail subject and content per campaign and language, edited with the campaign; `{file_title}`, `{shop_name}` and
  `{shop_url}` are filled in when the e-mail is sent. The mail template `popup_file` keeps the logo and the layout and
  carries this content.
- An optional newsletter consent that hands the address to `ps_emailsubscription`, so its verification e-mail and
  hooks apply.
- Table `m4p_popup_lead`: every request with its shop, the e-mail address, the IP and the wording of each consent
  ticked, with the date. Entries are removed with the customer's data by `psgdpr` (`actionDeleteGDPRCustomer`).
- Settings "E-mail form": the e-mail field label, the example in the field, the note for a logged-in customer and the
  message after sending, per language, with `{email}` for the address.
- Settings "Request limits": the time window and the number of requests per IP address, per e-mail address and per
  shop (defaults: 60 minutes, 5, 3, 300). The form also carries a token check and a hidden field that catches form
  bots; the endpoint sends `Cache-Control: no-store`.
- Opening "When the visitor is leaving": the pointer goes out through the top of the window, or on a touch screen the
  visitor scrolls back up a screen after reading half the page; the delay is the time the visitor spends on the page
  first.
- Layout "Side panel": a panel on the right edge, a sheet from the bottom on phones.
- Audience: everyone, visitors who are not logged in, or logged-in customers.
- An image above the heading, stored in every format of `PS_IMAGE_FORMAT`, and short labels above the heading.
- After a sent request the campaign does not come back for that browser.

### Changed

- "Where" is a list of page types to tick (home, category, product, CMS, brands, suppliers, search, best sellers, new
  products, price drops, contact, stores, sitemap, cart, page not found).
- Each campaign waits in a `<template data-m4p-popup>`; its dialog, heading and images join the page only when it
  opens, so closed campaigns add nothing to the page outline. The campaign data attributes sit on the `<template>`.
- The dialog body sits in `.m4p-popup__body` and the dialog itself carries no padding; layout and type are modifier
  classes (`m4p-popup--dialog` or `--panel`, `--content` or `--file`, `--has-media`). An open dialog is always displayed.
- Focus stays inside the open popup (Tab and Shift+Tab cycle) and returns to where it was on closing.
- The close button is square, carries an SVG icon and a title, and uses the theme's small radius `--r-sm` (4 px by
  default) and control height `--control-h-sm` (40 px by default); the sheet on a phone has the theme's `--r-lg`
  corners.
- The form result is a message with an icon: success and error carry the theme's `m4p-msg` classes (`--success`,
  `--danger`) and use the module's own tinted block on other themes; an error is announced with `role="alert"`.
- Scrolling is locked while a popup is open without shifting the page.
- The stylesheet and the script are registered with their modification time as the version.

### Upgrade

- `upgrade/upgrade-1.2.0.php` adds the campaign columns, the request table and the erasure hook.
- `upgrade/upgrade-1.3.0.php` turns "home page" into the home page type and "whole shop" into every page type it
  covered, adds the e-mail columns filled with the default text, and writes the new settings only where they are
  empty. Campaign content and saved settings are kept.

## [1.1.0] - 2026-10-27

### Added

- Placement per campaign: the home page or the whole shop. The cart, the checkout and the customer
  account are left out of the whole shop.
- "Show again after" in days, remembered in the browser. 0 keeps a campaign to one appearance per
  browser session.
- A switch for the module stylesheet, for themes that style the popup themselves.
- `upgrade/upgrade-1.1.0.php` adding the two columns and the setting.

### Changed

- The popup is a native `<dialog>` opened with `showModal()`, so the browser handles the backdrop,
  focus and the Escape key. A campaign waits while another dialog is open or while a form field has
  focus.
- The delay is counted from the first scroll, tap, key or mouse move instead of from page load.
- The date range is evaluated in the browser as well, so a campaign served from a cached page does
  not appear before it starts.
- Saving, editing or deleting a campaign clears the template cache.
- `window.m4pAdvancedPopup` tells other scripts whether a campaign is waiting and whether one has
  already been shown in this browser session.

## [1.0.0] - 2026-09-28

### Added

- Popup campaigns with a heading, HTML content, an optional call to action, a delay and a date
  range, managed from a back-office screen and translated per language.
- English and Polish translations, MIT license and the standard documentation set.

### Removed

- A demo banner image nothing referenced.

### Changed

- The admin controller no longer restores the `l()` method PrestaShop 9 removed; every string goes
  through the translation system.
