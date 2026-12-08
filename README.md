# replied_notice

A Roundcube plugin that tells you, when you open a message, whether you already answered it,
the way Outlook and Gmail do:

> You replied to this message on Tue 12/08/2026 12:37. **Open reply**

- Shows **when** you replied, with a link that opens your reply from the Sent folder.
- Several replies: "You replied to this message 3 times, most recently on …".
- Forwarded messages: "You forwarded this message."
- If the reply isn't in Sent (for example sent from a phone app that keeps its own Sent folder),
  it still says "You replied to this message", based on the IMAP `\Answered` flag.

Roundcube already marks replied messages with a small arrow in the message list; this plugin adds
the notice inside the opened message, where it's easy to see.

## How it works

- Reads the standard IMAP flags `\Answered` and `$Forwarded` of the opened message.
- For answered messages, searches the Sent folder (`sent_mbox`) for
  `In-Reply-To: <Message-ID of this message>` and uses the newest match.
- Adds the notice through the `message_objects` hook, so it appears in the same place and style as
  Roundcube's own notices (e.g. "remote resources blocked").
- **Read-only:** never changes messages or flags. Errors are logged and the notice is skipped, so it
  can't break message display. One small IMAP search on the Sent folder, only for answered messages.

## Requirements

- Roundcube 1.6 (tested with 1.6.6, Elastic skin). Should work with other skins that render the
  `messageObjects` template object.
- PHP 7.3 or newer.

## Installation

Copy (or `git clone`) this directory to `plugins/replied_notice` in your Roundcube installation
(on Debian/Ubuntu packages: `/var/lib/roundcube/plugins/replied_notice`), then add it to the
plugin list in your Roundcube config:

```php
$config['plugins'] = ['archive', 'zipdownload', 'replied_notice'];
```

No settings are needed. To remove it, take it out of the list again.

## Translations

Texts live in `localization/<lang>.inc`. Pull requests with more languages are welcome.

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).
