# replied_notice

A small [Roundcube](https://roundcube.net) plugin that tells you, right at the top of a message, that you've already answered it — and takes you to your reply in one click.

![Replied notice banner in Roundcube](docs/screenshot.png)

Open a message you've replied to and you'll see:

> You replied to this message on Today 12:37. **Open reply**

No more digging through the Sent folder to remember what you said, or wondering whether you ever answered at all.

## Features

- **Replied banner** with the date of your reply and an **Open reply** link straight to it in your Sent folder.
- **Multiple replies** are counted: *"You replied to this message 3 times, most recently on …"* — the link opens the newest one.
- **Forwarded notice** — *"You forwarded this message."* — shown on its own or alongside the replied notice.
- **Works with replies sent from other mail apps**, as long as they set the standard IMAP flags and save to the same Sent folder.
- **Read-only and safe.** It never changes messages or flags. Any error is logged and the banner is simply skipped, so it can't break message display.
- **Localizable.** All text lives in `localization/`.

## How it works

1. When a message is opened (full view or preview pane), the plugin checks the IMAP `\Answered` and `$Forwarded` flags that Roundcube and most mail clients set when you reply or forward.
2. If the message is marked answered, it searches your Sent folder for messages whose `In-Reply-To` header matches this message's `Message-ID`.
3. If it finds a match, it shows the date of the newest reply and a link to it. If it doesn't (say the reply was sent from a phone that saves to a different folder), it falls back to a plain *"You replied to this message."*

The banner uses Roundcube's built-in `notice` style, so it matches your skin without any extra CSS.

## Requirements

- Roundcube 1.6 or later (tested with 1.6 and the Elastic skin)
- PHP 7.3 or later
- An IMAP server that supports the `\Answered` flag and the `$Forwarded` keyword (Dovecot, Cyrus, and most others do)
- A Sent folder configured in Roundcube (`sent_mbox`)

## Installation

### Manually

1. Download or clone this repository into Roundcube's `plugins/` folder. The folder must be named `replied_notice`:

   ```bash
   cd /path/to/roundcube/plugins
   git clone https://github.com/km6slf/replied_notice.git
   ```

2. Enable the plugin in `config/config.inc.php`:

   ```php
   $config['plugins'] = [
       // ...your other plugins
       'replied_notice',
   ];
   ```

3. Reload Roundcube and open a message you've replied to.

### With Composer

The repository includes a `composer.json` of type `roundcube-plugin`. Once the package is published on Packagist, you can install it from your Roundcube directory with:

```bash
composer require km6slf/replied_notice
```

## Configuration

None needed. The plugin uses your existing Roundcube settings:

| Setting | Used for |
|---|---|
| `sent_mbox` | The folder searched for your replies |
| Date/time format (user preference) | How the reply date is shown ("Today 12:37", "Tue 12/08/2026 14:02", etc.) |

## Translations

Strings are in `localization/en_US.inc`. To add a language, copy it to e.g. `localization/de_DE.inc` and translate the values, keeping the `$date` and `$n` placeholders. Pull requests with translations are welcome.

## Troubleshooting

- **No banner at all:** the message probably isn't flagged as answered. Check that your mail client sets the `\Answered` flag when you reply.
- **"You replied" but no date or link:** the reply couldn't be found in your Sent folder. Usually the reply was sent from another client that saves to a different folder, or the reply had no `In-Reply-To` header.
- **Anything else:** errors are written to Roundcube's log (`logs/errors.log`) with the prefix `replied_notice:`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).

Copyright (C) 2026 Bill Kreutinger
