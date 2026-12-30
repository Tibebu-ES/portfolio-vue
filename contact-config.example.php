<?php
// Copy this file to the server as contact-config.php, one level ABOVE the website folder,
// so it is never served to visitors. Never commit the real values.
return [
    // Create a bot with @BotFather, send it a message, then get your chat id
    // from https://api.telegram.org/bot<TOKEN>/getUpdates
    'telegram_bot_token' => '',
    'telegram_chat_id'   => '',

    // Where requests and rate-limit files are stored (outside the web root).
    // Defaults to a contact-data folder next to this file.
    // 'data_dir' => '/home/<site-user>/htdocs/contact-data',
];
