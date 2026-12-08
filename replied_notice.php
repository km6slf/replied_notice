<?php

/**
 * replied_notice - Roundcube plugin
 *
 * Copyright (C) 2026 km6slf
 *
 * This program is free software: you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version. See the LICENSE file or <https://www.gnu.org/licenses/>.
 *
 * When you open a message you have replied to or forwarded, shows a notice at the top:
 *   "You replied to this message on Tue 12/08/2026 14:02. Open reply"
 *
 * - Uses the IMAP \Answered and $Forwarded flags that Roundcube (and most mail apps) set.
 * - Finds the reply by searching the Sent folder for In-Reply-To: <this message's Message-ID>,
 *   to show its date and a link to it. Without a match it just says "You replied".
 * - Read-only: never changes messages or flags. Any error is logged and the notice is skipped,
 *   so it can't break message display.
 *
 * Tested with Roundcube 1.6 (Elastic skin).
 */
class replied_notice extends rcube_plugin
{
    public $task = 'mail';

    public function init()
    {
        $action = rcmail::get_instance()->action;
        if ($action == 'show' || $action == 'preview') {
            $this->add_hook('message_objects', [$this, 'message_objects']);
        }
    }

    /**
     * 'message_objects' hook: add our notice to the info boxes above the message.
     */
    public function message_objects($p)
    {
        try {
            if ($notice = $this->notice($p['message'] ?? null)) {
                $p['content'][] = $notice;
            }
        }
        catch (Throwable $e) {
            rcube::raise_error([
                    'code' => 500, 'file' => __FILE__, 'line' => __LINE__,
                    'message' => 'replied_notice: ' . $e->getMessage(),
                ], true, false);
        }

        return $p;
    }

    private function notice($message)
    {
        if (empty($message) || empty($message->headers)) {
            return null;
        }

        $flags     = (array) $message->headers->flags;
        $answered  = !empty($flags['ANSWERED']);
        $forwarded = !empty($flags['FORWARDED']);

        if (!$answered && !$forwarded) {
            return null;
        }

        $this->add_texts('localization/');
        $parts = [];

        if ($answered) {
            if ($reply = $this->find_reply($message)) {
                $label = $reply['count'] > 1 ? 'repliedtimes' : 'repliedon';
                $text  = $this->gettext(['name' => $label, 'vars' => ['date' => $reply['date'], 'n' => $reply['count']]]);
                $parts[] = rcube::Q($text) . ' '
                    . html::a(['href' => $reply['url'], 'target' => '_top'], rcube::Q($this->gettext('openreply')));
            }
            else {
                $parts[] = rcube::Q($this->gettext('replied'));
            }
        }

        if ($forwarded) {
            $parts[] = rcube::Q($this->gettext('forwarded'));
        }

        return html::div(['class' => 'notice', 'id' => 'replied-notice'], html::span(null, implode(' &middot; ', $parts)));
    }

    /**
     * The message's real Message-ID. Roundcube's header object can hold a placeholder ("mid:<n>")
     * when Message-ID wasn't part of the fetched headers; then read it from the raw header block.
     */
    private function message_id($message, $storage)
    {
        $id = trim((string) $message->headers->messageID);
        if ($id !== '' && strpos($id, 'mid:') !== 0) {
            return $id;
        }

        $raw = $storage->get_raw_headers($message->headers->uid);
        if ($raw && preg_match('/^Message-ID:\s*(<[^>\s]+>)/im', $raw, $m)) {
            return $m[1];
        }

        return '';
    }

    /**
     * Look in the Sent folder for messages answering this one (newest wins).
     */
    private function find_reply($message)
    {
        $rcmail  = rcmail::get_instance();
        $storage = $rcmail->get_storage();
        $sent    = (string) $rcmail->config->get('sent_mbox');
        $msgid   = $this->message_id($message, $storage);

        if ($msgid === '' || $sent === '') {
            return null;
        }

        $index   = $storage->search_once($sent, 'HEADER IN-REPLY-TO ' . rcube_imap_generic::escape($msgid, true));
        $uids    = $index ? $index->get() : [];

        if (empty($uids)) {
            return null;
        }

        $latest = null;
        foreach (array_slice($uids, -20) as $uid) {      // replies are few; cap the work anyway
            $h = $storage->get_message_headers($uid, $sent);
            if ($h && (!$latest || $h->timestamp > $latest->timestamp)) {
                $latest = $h;
            }
        }

        if (!$latest) {
            return null;
        }

        return [
            'count' => count($uids),
            'date'  => $rcmail->format_date($latest->timestamp ?: $latest->date),
            'url'   => $rcmail->url(['_task' => 'mail', '_action' => 'show', '_mbox' => $sent, '_uid' => $latest->uid]),
        ];
    }
}
