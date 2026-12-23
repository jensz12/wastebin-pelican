# Wastebin Uploader

A [Pelican](https://pelican.dev) panel plugin that adds a button to the server console
which uploads the console output to a [wastebin](https://github.com/matze/wastebin)
instance and shows you the link.

## Install

1. Copy the `wastebin-uploader` folder into your panel's `plugins/` directory
   (e.g. `/var/www/pelican/plugins/wastebin-uploader`), or zip it and import it
   from **Admin → Plugins**.
2. In **Admin → Plugins**, install and enable **Wastebin Uploader**.
3. Open the plugin's settings to set the wastebin URL (defaults to
   `https://pastebin.jens.ninja`), expiry and burn-after-reading.

Settings are stored in the panel's `.env` as `WASTEBIN_UPLOADER_URL`,
`WASTEBIN_UPLOADER_EXPIRES` and `WASTEBIN_UPLOADER_BURN_AFTER_READING`.

## Notes

- Uploads everything the console on the page is showing, exactly like the console's own
  download button (needs Pelican v1.0.0 or newer). On older panels it falls back to the
  last 100 lines, which is all Wings hands out.
- Very long output is trimmed to the newest ~800,000 characters (Livewire's 1 MB request limit).
- ANSI colour codes are stripped before upload.
- The button is shown to anyone allowed to view the server console.
