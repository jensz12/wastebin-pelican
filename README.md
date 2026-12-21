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

- Wings only returns the last 100 lines of console output, so that is what gets uploaded.
- ANSI colour codes are stripped before upload.
- The button is shown to anyone allowed to view the server console.
