# M4P Popup Campaigns for PrestaShop 8 & 9

**Say the one thing a visitor needs to hear – a free-shipping threshold, a trade fair, a price list going up – or hand out a catalogue for an e-mail address, without editing a single template.**

> **Meta description (153 chars):** Popup campaigns for PrestaShop: your own HTML and a button, or a PDF sent for an e-mail address with consents. Exit intent, side panel. Free MIT module.

---

## Why a popup, and why one you control

Most shops end up pasting an announcement into the theme, then forgetting to remove it. A campaign
with a start and an end date removes itself:

- **Schedules itself** – set the dates once, the campaign appears and disappears on its own
- **Shown as often as you decide** – once per browser session, or again after a number of days
- **Your own HTML** – a sentence, a list, an image, whatever the message needs
- **One button that matters** – a call to action pointing wherever you send people

## What the module does

You create campaigns in **Catalogue → Popup campaigns**: a heading, the content, an optional button
with its link, where it runs, how long it waits, how often the same visitor sees it again and, if you
want, the days it runs. The campaign is shown in the visitor's language as a native `<dialog>`, so
the browser handles the backdrop, the focus and the Escape key.

### Key features

- **Pages you choose** – per campaign, tick the page types: home, category, product, CMS, brands,
  search, contact, cart and more; the checkout and the customer account are never covered
- **Several campaigns at once** – ordered by position, the first one due is shown
- **Per language** – heading, content and button label are translated like any PrestaShop text
- **Date range** – leave both dates empty to run until you switch the campaign off
- **Delay counted from the first interaction** – a scroll, a tap, a key or a mouse move, so the popup
  never covers a page a visitor has not started reading, and never opens during a performance audit
- **Waits its turn** – a campaign holds back while another dialog is open or while a form field has
  focus
- **Closes with Escape, the backdrop or the button** – no visitor is trapped
- **A file for an e-mail address** – a catalogue or a price-free brochure sent as an attachment, with
  a required consent and an optional newsletter consent, both stored with their wording and date
- **When the visitor is leaving** – the pointer moves out through the top of the window, or on a phone
  the visitor scrolls back up after reading half the page
- **Side panel** – on the right edge, a sheet from the bottom on phones; the page stays in view
- **Who sees it** – everyone, visitors who are not logged in, or logged-in customers

### What it does not do

The module does not target by country, cart value or customer group and does not A/B test. E-mail
addresses are collected only by a "File for an e-mail address" campaign, for the file and, when the
visitor ticks it, for the newsletter of `ps_emailsubscription`.

## Compatibility

| | |
|---|---|
| PrestaShop | 1.7.6 – 9.x |
| PHP | 7.4+ |
| Requirements | none |
| Multistore | Campaigns are shared across shops |
| Themes | Needs a theme that renders `displayBeforeBodyClosingTag` (all standard themes do) |
| Browsers | `<dialog>`: Chrome, Edge, Firefox and Safari 15.4+. An older browser shows no popup |

The module performs no core overrides. It creates three tables, `m4p_popup`, `m4p_popup_lang` and
`m4p_popup_lead` (file requests with their consents), and drops them on uninstall together with the
images in `img/m4p_advancedpopup/` and the files in `var/modules/m4p_advancedpopup/`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Catalogue → Popup campaigns** and add one.
3. Fill in the heading, the content and, if you want a button, its label and link.
4. Open the shop in a private window and scroll – the popup appears after the delay you set.

## Configuration options

Almost everything is a property of the campaign:

| Field | Description |
|---|---|
| **Campaign name** | A label for the back office only. |
| **Enabled** | Turns the campaign on without deleting it. |
| **Heading**, **Content (HTML)** | What the visitor reads, per language. |
| **Button label**, **Button link** | Leave the label empty to show no button. |
| **Type** | A message with a button, or a file for an e-mail address. |
| **Facts above the heading** | Short labels separated with `|`, e.g. `PDF, 24 pages | deliveries until 23.12`. |
| **Image** | JPG, PNG or WEBP above the heading, stored in the shop's image formats. |
| **File to send**, **File name for the customer** | The PDF (up to 20 MB) and the name of the attachment, also the heading of the e-mail. |
| **E-mail subject**, **E-mail content** | The e-mail with the file, per language. `{file_title}`, `{shop_name}` and `{shop_url}` are filled in when it is sent; an empty field falls back to the file name and the default text. |
| **Consent to receive the file**, **Newsletter consent** | The first is required; the second is optional and hidden when empty. |
| **Send button**, **Small print under the form** | The button label and a note on who processes the address. |
| **Delay before it appears** | Seconds counted from the visitor's first scroll, tap, key or mouse move; when opening on leaving, the time spent on the page first. |
| **Opens** | After the delay, or when the visitor is leaving. |
| **Layout** | A window in the middle, or a side panel (a sheet from the bottom on phones). |
| **Who sees it** | Everyone, visitors who are not logged in, or logged-in customers. |
| **Where** | Tick boxes of page types; at least one is required. |
| **Show again after** | Days before the same visitor sees it again. 0 shows it once per browser session. |
| **Runs from**, **Runs until** | Leave empty for no limit. |
| **Position** | Which campaign wins when several are due; a lower number first. |

Settings below the campaign list:

| Setting | Description |
|---|---|
| **Load the module stylesheet** | Switch it off when the theme styles the popup itself. |
| **E-mail form** | Per language: the e-mail field label, the example in the field, the note a logged-in customer sees instead of the field and the message after sending; `{email}` stands for the visitor's address. |
| **Request limits** | The time window in minutes and the number of requests accepted in it from one IP address, for one e-mail address and in the whole shop (defaults: 60 minutes, 5, 3, 300). |

## Frequently asked questions

**What happens when two campaigns are eligible at the same time?**
The one with the lower position is shown. Only one popup appears at a time.

**How often does a visitor see it?**
As often as **Show again after** says. With 0 the campaign is shown once and stays closed until the
browser session ends; with 7 the same visitor sees it again a week later. Both are remembered in the
browser, so clearing site data starts over.

**Can I put an image in it?**
Yes, the content is HTML – point an `<img>` at a file you host, or use any markup your theme styles.
A campaign whose content is nothing but an image is rendered edge to edge, without the dialog's
padding around it.

**Does it work on mobile?**
Yes; the window is centred and scales to the screen width, and a side panel opens as a sheet from the
bottom of the screen.

**I changed a campaign and the shop still shows the old one.**
Saving a campaign clears the template cache. A full-page cache in front of the shop (a hosting
cache, a CDN) is not ours to clear, so purge it there – the dates are checked in the browser as
well, so a cached page will not show a campaign before it starts or after it ends.

**How is a file request protected?**
The form carries the shop's token and a hidden field for form bots; by default one IP may send 5
requests an hour, one e-mail address 3 and the whole shop 300 – change them under **Request limits**. The file is never linked from the shop: it sits under
`var/modules/m4p_advancedpopup/`, denied to the web, and goes out only as an attachment.

**Where are the consents?**
In the `m4p_popup_lead` table: the address, the shop, the IP, the date and the wording of each consent
the visitor ticked. Erasing a customer's data with `psgdpr` removes their requests.

**What happens to campaigns when I uninstall the module?**
The tables, the images and the files are removed, so the campaigns and the requests are gone. Export them first if you plan to reinstall.

---

**Keywords:** PrestaShop popup, popup campaign, exit intent popup, lead magnet, PDF for e-mail,
call to action, scheduled banner.

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/oferta/moduly-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
