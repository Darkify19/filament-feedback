<?php

return [

    'kinds' => [
        'feedback' => [
            'label' => 'Share feedback',
            'short' => 'Feedback',
            'description' => 'What works, what doesn\'t',
            'body' => 'What would you like us to know?',
            'replied' => 'The team replied to your feedback',
        ],
        'question' => [
            'label' => 'Ask a question',
            'short' => 'Question',
            'description' => 'How do I…? Where is…?',
            'body' => 'Your question',
            'replied' => 'The team replied to your question',
        ],
        'problem' => [
            'label' => 'Report a problem',
            'short' => 'Problem',
            'description' => 'Something broke or looks wrong',
            'body' => 'What went wrong, and what were you doing?',
            'replied' => 'The team replied to your problem',
        ],
        'developers' => [
            'label' => 'For the developers',
            'short' => 'For developers',
            'description' => 'Ideas and notes for the dev team',
            'body' => 'What should the developers know?',
            'replied' => 'The team replied to your note for the developers',
        ],
    ],

    'moods' => [
        'love_it' => 'Love it',
        'good' => 'Good',
        'unsure' => 'Unsure',
        'frustrated' => 'Frustrated',
        'angry' => 'Angry',
    ],

    'statuses' => [
        'new' => 'New',
        'seen' => 'Seen',
        'planned' => 'Planned',
        'done' => 'Done',
    ],

    'reactions' => [
        'thanks' => 'Thanks',
        'same' => 'Same here',
        'seen' => 'Seen',
        'fixed' => 'Fixed',
    ],

    'confidence' => [
        'high' => 'High confidence',
        'medium' => 'Medium confidence',
        'low' => 'Low confidence',
    ],

    'deleted_user' => 'Deleted user',
    'you' => 'You',

    // The floating button and the quick sheet behind it.
    'sheet' => [
        'button' => 'Feedback',
        'heading' => 'Feedback',
        'description' => 'About :page. Only you and the team who reads feedback see it.',
        'this_page' => 'this page',
        'kind' => 'What is it?',
        'modules' => 'Which parts of the app?',
        'mood' => 'How do you feel about it?',
        'body_placeholder' => 'Type # to tag a part of the app',
        'screenshots' => 'Screenshots',
        'screenshots_help' => 'Optional. Up to 3 images. Only you and the team see them.',
        'capture' => 'Capture this page',
        'capture_hint' => 'Your browser asks which tab to share. One picture is taken, without this form.',
        'capture_failed' => 'The screenshot didn\'t work. You can still attach a picture above.',
        'send' => 'Send',
        'my_feedback' => 'My feedback',
        'sent' => 'Sent. Thank you!',
        'sent_body' => 'You\'ll get a notification when the team replies.',
        'follow' => 'Follow it in My feedback',
        'unread' => 'The team replied to a post.|The team replied to :count posts.',
        'unread_link' => 'Read it in My feedback',
    ],

    'picker' => [
        'add' => 'Add',
        'pick' => 'Pick a part',
        // :key is the # key.
        'hint' => 'or type :key in your message',
        'remove' => 'Remove :module',
        'search' => 'Search parts of the app',
        'all_picked' => 'Every part is picked.',
        'no_match' => 'No part of the app matches.',
        'mentions' => 'Tag a part of the app',
    ],

    'rating' => [
        'title' => 'How is :module working for you?',
        'hint' => 'Tap a face, then add a short note.',
        'later' => 'Not now',
        'never' => 'Don\'t ask again',
    ],

    'my_feedback' => [
        'title' => 'My feedback',
        'new_post' => 'New post',
        'empty' => 'Nothing sent yet.',
        // :button is the Feedback button's name, in bold.
        'empty_hint' => 'Press :button at the bottom of any page to tell the team what works and what doesn\'t. Their replies show up here.',
        'posts' => 'Your posts',
        'thread' => 'Thread',
        'new_reply' => 'New reply',
        'sent_from' => 'Sent from',
        'fix_question' => 'Did this fix it?',
        'fix_done' => 'The team marked this done.',
        'fix_ask' => 'Did it fix it for you?',
        'fix_yes' => 'Yes, fixed',
        'fix_no' => 'No, still broken',
        'fix_confirmed' => 'You confirmed the fix.',
        'fix_thanks' => 'Thanks for confirming',
        // Saved as the author's reply when they answer "No, still broken".
        'not_fixed_reply' => 'This still isn\'t fixed for me.',
        'reopened' => 'Reopened. The team will take another look.',
        'reply' => 'Reply',
        'reply_label' => 'Reply to the team',
        'reply_placeholder' => 'Reply to the team…',
        // The name of the reply box in validation messages.
        'reply_attribute' => 'reply',
        'reply_sent' => 'Reply sent',
        // :enter and :shift are the keys.
        'reply_hint' => ':enter to send · :shift + :enter for a new line',
    ],

    'message' => [
        'unsend' => 'Unsend',
        'unsend_confirm' => 'Unsend this message? It disappears for everyone in this thread.',
        'you_unsent' => 'You unsent a message',
        'unsent' => ':name unsent a message',
        'open_full_size' => 'Open full size',
        'screenshot' => 'Screenshot :number',
        'react' => 'React',
    ],

    'timeline' => [
        'label' => 'Progress',
        'sent' => 'Sent',
        'reopened' => 'Reopened',
        // A PHP date format, see https://www.php.net/manual/en/datetime.format.php
        'date_format' => 'M j, g:i A',
    ],

    'inbox' => [
        'title' => 'Feedback',
        'sent' => 'Sent',
        'from' => 'From',
        'mood' => 'Mood',
        'module' => 'Module',
        'modules' => 'Modules',
        'message' => 'Message',
        'replies' => 'Replies',
        'status' => 'Status',
        'type' => 'Type',
        'open' => 'Open',
        'open_heading' => ':kind from :name',
        'reply' => 'Reply',
        'reply_help' => 'The author sees this on My feedback and gets a notification.',
        'save' => 'Save',
        'saved' => 'Saved',
        'reply_sent' => 'Reply sent',
        'empty' => 'No feedback yet',
        'empty_hint' => 'Posts from the Feedback button land here.',
        'author_says' => 'Author says',
        'fixed' => 'Fixed',
        'not_fixed' => 'Not fixed',
        'sent_from' => 'Sent from',
        'version' => 'Version',
        'view_as' => 'View as :name',
        'view_as_confirm' => 'Sign in as :name? Leave from the banner when you\'re done.',
        'view_as_confirm_page' => 'Sign in as :name and open the page they sent this from? Leave from the banner when you\'re done.',
        'view_as_failed' => 'Couldn\'t sign in as :name',
        // The author is told with kinds.*.replied.
        'read_reply' => 'Read the reply',
    ],

    'suggestions' => [
        'filter' => 'Suggestion',
        'filter_all' => 'All',
        'filter_has' => 'Has one',
        'filter_none' => 'None',
        'heading' => 'Suggested reply',
        'sources' => 'Sources',
        'stale' => 'Someone wrote in this thread after it was drafted. Read the newest message before you send it.',
        'no_reply' => 'No reply: it only sets the status.',
        'in_box' => 'The draft is in the reply box below.',
        'private' => 'Only the team sees this note. Nothing reaches the author until you press Save.',
        'discard' => 'Discard suggestion',
        'taken' => 'Someone else already sent or discarded this suggestion',
        'taken_body' => 'Nothing was sent. Open the post again to see where it stands.',
        'tooltip' => 'Suggested reply waiting · :confidence',
        'tooltip_stale' => 'Suggested reply waiting · :confidence · thread changed since',
        'send' => 'Send',
        'send_selected' => 'Send suggestions',
        'send_selected_heading' => 'Send the suggested replies?',
        'send_selected_description' => 'Each selected post that has a suggestion gets it, sent as you, low-confidence ones too. A suggestion whose thread changed after it was drafted is skipped: open that post instead.',
        'send_all' => 'Send suggested (:count)',
        'send_all_heading' => 'Send :count suggested reply?|Send :count suggested replies?',
        'send_all_description' => 'Replies go out as you, and each author is notified.',
        // :held is held_low, held_stale or both, joined with held_and.
        'send_all_held' => 'Skipped, for you to open first: :held.',
        'held_low' => ':count low-confidence',
        'held_stale' => ':count where the thread changed after drafting',
        'held_and' => ' and ',
        'sent' => 'Sent :count',
        // :reasons is a comma-separated list of the skipped_* lines that apply.
        'sent_skipped' => 'Sent :count · skipped :skipped (:reasons)',
        'skipped_low' => ':count low confidence',
        'skipped_stale' => ':count thread changed',
        'skipped_failed' => ':count failed',
    ],

    'board' => [
        'heading' => 'How it\'s landing',
        'description' => 'Mood per module, from posts sent as feedback. A post that names two modules counts in both.',
        'showing' => 'Showing',
        'all_time' => 'All time',
        'last_days' => 'Last :days days',
        'since' => 'Since :release',
        'empty' => 'The board fills in as people send feedback with a mood.',
        'empty_period' => 'No feedback with a mood in this period yet.',
        'module' => 'Module',
        'no_module' => 'No module',
        'posts' => 'Posts',
        'average' => 'Average',
        'average_help' => 'From −2 (angry) to +2 (love it)',
    ],

    'stats' => [
        'posts' => 'Posts, last :days days',
        'posts_description' => ':open open · :new waiting for a first look',
        'first_reply' => 'First reply, median',
        'first_reply_description' => ':answered of :total answered',
        'done' => 'Done, last :days days',
        'done_description' => ':confirmed confirmed fixed · :not_fixed not fixed',
        'mood' => 'Mood',
        'mood_empty' => 'No feedback with a mood yet',
        'mood_closest' => 'Closest to :mood',
        'mood_change' => 'Closest to :mood · :change vs the :days days before',
        'minutes' => ':countm',
        'hours' => ':counth',
        'days' => ':countd',
    ],

    // The Google Chat ping, in the language of the person who posted.
    'chat' => [
        'heading' => '*:kind* from :name',
        'on_page' => 'on :page',
        'open_inbox' => 'Open the feedback inbox in :app',
    ],

];
