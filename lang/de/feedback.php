<?php

return [

    'kinds' => [
        'feedback' => [
            'label' => 'Feedback geben',
            'short' => 'Feedback',
            'description' => 'Was funktioniert, was nicht',
            'body' => 'Was möchten Sie uns mitteilen?',
            'replied' => 'Das Team hat auf Ihr Feedback geantwortet',
        ],
        'question' => [
            'label' => 'Frage stellen',
            'short' => 'Frage',
            'description' => 'Wie mache ich …? Wo finde ich …?',
            'body' => 'Ihre Frage',
            'replied' => 'Das Team hat auf Ihre Frage geantwortet',
        ],
        'problem' => [
            'label' => 'Problem melden',
            'short' => 'Problem',
            'description' => 'Etwas funktioniert nicht oder sieht falsch aus',
            'body' => 'Was ist schiefgelaufen, und was haben Sie gerade gemacht?',
            'replied' => 'Das Team hat auf Ihre Problemmeldung geantwortet',
        ],
        'developers' => [
            'label' => 'Für die Entwickler',
            'short' => 'Für Entwickler',
            'description' => 'Ideen und Hinweise für das Entwicklerteam',
            'body' => 'Was sollten die Entwickler wissen?',
            'replied' => 'Das Team hat auf Ihren Hinweis für die Entwickler geantwortet',
        ],
    ],

    'moods' => [
        'love_it' => 'Begeistert',
        'good' => 'Gut',
        'unsure' => 'Unsicher',
        'frustrated' => 'Frustriert',
        'angry' => 'Verärgert',
    ],

    'statuses' => [
        'new' => 'Neu',
        'seen' => 'Gesehen',
        'planned' => 'Geplant',
        'done' => 'Erledigt',
    ],

    'reactions' => [
        'thanks' => 'Danke',
        'same' => 'Geht mir auch so',
        'seen' => 'Gesehen',
        'fixed' => 'Behoben',
    ],

    'confidence' => [
        'high' => 'Hohe Sicherheit',
        'medium' => 'Mittlere Sicherheit',
        'low' => 'Geringe Sicherheit',
    ],

    'deleted_user' => 'Gelöschter Benutzer',
    'you' => 'Sie',

    // The floating button and the quick sheet behind it.
    'sheet' => [
        'button' => 'Feedback',
        'heading' => 'Feedback',
        'description' => 'Zu :page. Nur Sie und das Team, das Feedback liest, sehen es.',
        'this_page' => 'dieser Seite',
        'kind' => 'Worum geht es?',
        'modules' => 'Welche Bereiche der App?',
        'mood' => 'Wie geht es Ihnen damit?',
        'body_placeholder' => 'Mit # einen Bereich der App markieren',
        'screenshots' => 'Screenshots',
        'screenshots_help' => 'Optional. Bis zu 3 Bilder. Nur Sie und das Team sehen sie.',
        'capture' => 'Diese Seite aufnehmen',
        'capture_hint' => 'Ihr Browser fragt, welcher Tab geteilt werden soll. Es wird ein einzelnes Bild aufgenommen, ohne dieses Formular.',
        'capture_failed' => 'Der Screenshot hat nicht funktioniert. Sie können oben weiterhin ein Bild anhängen.',
        'send' => 'Senden',
        'my_feedback' => 'Mein Feedback',
        'sent' => 'Gesendet. Vielen Dank!',
        'sent_body' => 'Sie erhalten eine Benachrichtigung, sobald das Team antwortet.',
        'follow' => 'In Mein Feedback verfolgen',
        'unread' => 'Das Team hat auf einen Beitrag geantwortet.|Das Team hat auf :count Beiträge geantwortet.',
        'unread_link' => 'In Mein Feedback lesen',
    ],

    'picker' => [
        'add' => 'Hinzufügen',
        'pick' => 'Bereich wählen',
        // :key is the # key.
        'hint' => 'oder :key in der Nachricht tippen',
        'remove' => ':module entfernen',
        'search' => 'Bereiche der App durchsuchen',
        'all_picked' => 'Alle Bereiche sind ausgewählt.',
        'no_match' => 'Kein Bereich der App passt dazu.',
        'mentions' => 'Bereich der App markieren',
    ],

    'rating' => [
        'title' => 'Wie zufrieden sind Sie mit :module?',
        'hint' => 'Tippen Sie auf ein Gesicht und ergänzen Sie eine kurze Notiz.',
        'later' => 'Nicht jetzt',
        'never' => 'Nicht mehr fragen',
    ],

    'my_feedback' => [
        'title' => 'Mein Feedback',
        'new_post' => 'Neuer Beitrag',
        'empty' => 'Noch nichts gesendet.',
        // :button is the Feedback button's name, in bold.
        'empty_hint' => 'Klicken Sie unten auf einer beliebigen Seite auf :button, um dem Team mitzuteilen, was funktioniert und was nicht. Die Antworten erscheinen hier.',
        'posts' => 'Ihre Beiträge',
        'thread' => 'Verlauf',
        'new_reply' => 'Neue Antwort',
        'sent_from' => 'Gesendet von',
        'fix_question' => 'Ist es damit behoben?',
        'fix_done' => 'Das Team hat dies als erledigt markiert.',
        'fix_ask' => 'Ist es für Sie damit behoben?',
        'fix_yes' => 'Ja, behoben',
        'fix_no' => 'Nein, besteht weiterhin',
        'fix_confirmed' => 'Sie haben die Behebung bestätigt.',
        'fix_thanks' => 'Danke für die Bestätigung',
        // Saved as the author's reply when they answer "No, still broken".
        'not_fixed_reply' => 'Bei mir ist das noch nicht behoben.',
        'reopened' => 'Wieder geöffnet. Das Team sieht es sich noch einmal an.',
        'reply' => 'Antworten',
        'reply_label' => 'Dem Team antworten',
        'reply_placeholder' => 'Dem Team antworten …',
        // The name of the reply box in validation messages.
        'reply_attribute' => 'Antwort',
        'reply_sent' => 'Antwort gesendet',
        // :enter and :shift are the keys.
        'reply_hint' => ':enter zum Senden · :shift + :enter für eine neue Zeile',
    ],

    'message' => [
        'unsend' => 'Zurückziehen',
        'unsend_confirm' => 'Diese Nachricht zurückziehen? Sie verschwindet für alle in diesem Verlauf.',
        'you_unsent' => 'Sie haben eine Nachricht zurückgezogen',
        'unsent' => ':name hat eine Nachricht zurückgezogen',
        'open_full_size' => 'In voller Auflösung öffnen',
        'screenshot' => 'Screenshot :number',
        'react' => 'Reagieren',
    ],

    'timeline' => [
        'label' => 'Fortschritt',
        'sent' => 'Gesendet',
        'reopened' => 'Wieder geöffnet',
        // A PHP date format, see https://www.php.net/manual/en/datetime.format.php
        'date_format' => 'j. M, H:i',
    ],

    'inbox' => [
        'title' => 'Feedback',
        'sent' => 'Gesendet',
        'from' => 'Von',
        'mood' => 'Stimmung',
        'module' => 'Modul',
        'modules' => 'Module',
        'message' => 'Nachricht',
        'replies' => 'Antworten',
        'status' => 'Status',
        'type' => 'Art',
        'open' => 'Öffnen',
        'open_heading' => ':kind von :name',
        'reply' => 'Antwort',
        'reply_help' => 'Der Verfasser sieht dies in Mein Feedback und erhält eine Benachrichtigung.',
        'save' => 'Speichern',
        'saved' => 'Gespeichert',
        'reply_sent' => 'Antwort gesendet',
        'empty' => 'Noch kein Feedback',
        'empty_hint' => 'Beiträge aus dem Feedback-Button landen hier.',
        'author_says' => 'Verfasser sagt',
        'fixed' => 'Behoben',
        'not_fixed' => 'Nicht behoben',
        'sent_from' => 'Gesendet von',
        'version' => 'Version',
        'view_as' => 'Als :name ansehen',
        'view_as_confirm' => 'Als :name anmelden? Verlassen Sie die Ansicht über das Banner, wenn Sie fertig sind.',
        'view_as_confirm_page' => 'Als :name anmelden und die Seite öffnen, von der dies gesendet wurde? Verlassen Sie die Ansicht über das Banner, wenn Sie fertig sind.',
        'view_as_failed' => 'Anmeldung als :name fehlgeschlagen',
        // The author is told with kinds.*.replied.
        'read_reply' => 'Antwort lesen',
    ],

    'suggestions' => [
        'filter' => 'Vorschlag',
        'filter_all' => 'Alle',
        'filter_has' => 'Vorhanden',
        'filter_none' => 'Keiner',
        'heading' => 'Antwortvorschlag',
        'sources' => 'Quellen',
        'stale' => 'Nach dem Entwurf hat jemand in diesem Verlauf geschrieben. Lesen Sie die neueste Nachricht, bevor Sie ihn senden.',
        'no_reply' => 'Keine Antwort: Es wird nur der Status gesetzt.',
        'in_box' => 'Der Entwurf steht unten im Antwortfeld.',
        'private' => 'Nur das Team sieht diese Notiz. Der Verfasser erhält nichts, bis Sie auf Speichern klicken.',
        'discard' => 'Vorschlag verwerfen',
        'taken' => 'Jemand anderes hat diesen Vorschlag bereits gesendet oder verworfen',
        'taken_body' => 'Es wurde nichts gesendet. Öffnen Sie den Beitrag erneut, um den aktuellen Stand zu sehen.',
        'tooltip' => 'Antwortvorschlag wartet · :confidence',
        'tooltip_stale' => 'Antwortvorschlag wartet · :confidence · Verlauf seither geändert',
        'send' => 'Senden',
        'send_selected' => 'Vorschläge senden',
        'send_selected_heading' => 'Die Antwortvorschläge senden?',
        'send_selected_description' => 'Jeder ausgewählte Beitrag mit einem Vorschlag erhält diesen, gesendet in Ihrem Namen, auch bei geringer Sicherheit. Ein Vorschlag, dessen Verlauf sich nach dem Entwurf geändert hat, wird übersprungen: Öffnen Sie stattdessen den Beitrag.',
        'send_all' => 'Vorschläge senden (:count)',
        'send_all_heading' => ':count Antwortvorschlag senden?|:count Antwortvorschläge senden?',
        'send_all_description' => 'Die Antworten werden in Ihrem Namen gesendet, und jeder Verfasser wird benachrichtigt.',
        // :held is held_low, held_stale or both, joined with held_and.
        'send_all_held' => 'Übersprungen, damit Sie sie zuerst öffnen: :held.',
        'held_low' => ':count mit geringer Sicherheit',
        'held_stale' => ':count mit seit dem Entwurf geändertem Verlauf',
        'held_and' => ' und ',
        'sent' => ':count gesendet',
        // :reasons is a comma-separated list of the skipped_* lines that apply.
        'sent_skipped' => ':count gesendet · :skipped übersprungen (:reasons)',
        'skipped_low' => ':count geringe Sicherheit',
        'skipped_stale' => ':count Verlauf geändert',
        'skipped_failed' => ':count fehlgeschlagen',
    ],

    'board' => [
        'heading' => 'So kommt es an',
        'description' => 'Stimmung pro Modul, aus Beiträgen der Art Feedback. Ein Beitrag, der zwei Module nennt, zählt bei beiden.',
        'showing' => 'Zeitraum',
        'all_time' => 'Gesamter Zeitraum',
        'last_days' => 'Letzte :days Tage',
        'since' => 'Seit :release',
        'empty' => 'Die Übersicht füllt sich, sobald Feedback mit einer Stimmung eingeht.',
        'empty_period' => 'In diesem Zeitraum gibt es noch kein Feedback mit einer Stimmung.',
        'module' => 'Modul',
        'no_module' => 'Kein Modul',
        'posts' => 'Beiträge',
        'average' => 'Durchschnitt',
        'average_help' => 'Von −2 (verärgert) bis +2 (begeistert)',
    ],

    'stats' => [
        'posts' => 'Beiträge, letzte :days Tage',
        'posts_description' => ':open offen · :new warten auf eine erste Durchsicht',
        'first_reply' => 'Erste Antwort, Median',
        'first_reply_description' => ':answered von :total beantwortet',
        'done' => 'Erledigt, letzte :days Tage',
        'done_description' => ':confirmed als behoben bestätigt · :not_fixed nicht behoben',
        'mood' => 'Stimmung',
        'mood_empty' => 'Noch kein Feedback mit einer Stimmung',
        'mood_closest' => 'Am nächsten bei :mood',
        'mood_change' => 'Am nächsten bei :mood · :change ggü. den :days Tagen davor',
        'minutes' => ':count Min.',
        'hours' => ':count Std.',
        'days' => ':count T.',
    ],

    // The Google Chat ping, in the language of the person who posted.
    'chat' => [
        'heading' => '*:kind* von :name',
        'on_page' => 'auf :page',
        'open_inbox' => 'Feedback-Eingang in :app öffnen',
    ],

];
