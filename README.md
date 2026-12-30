# portfolio-vue

This template should help get you started developing with Vue 3 in Vite.

## Recommended IDE Setup

[VS Code](https://code.visualstudio.com/) + [Vue (Official)](https://marketplace.visualstudio.com/items?itemName=Vue.volar) (and disable Vetur).

## Recommended Browser Setup

- Chromium-based browsers (Chrome, Edge, Brave, etc.):
  - [Vue.js devtools](https://chromewebstore.google.com/detail/vuejs-devtools/nhdogjmejiglipccpnnnanhbledajbpd)
  - [Turn on Custom Object Formatter in Chrome DevTools](http://bit.ly/object-formatters)
- Firefox:
  - [Vue.js devtools](https://addons.mozilla.org/en-US/firefox/addon/vue-js-devtools/)
  - [Turn on Custom Object Formatter in Firefox DevTools](https://fxdx.dev/firefox-devtools-custom-object-formatters/)

## Customize configuration

See [Vite Configuration Reference](https://vite.dev/config/).

## Project Setup

```sh
npm install
```

### Compile and Hot-Reload for Development

```sh
npm run dev
```

### Compile and Minify for Production

```sh
npm run build
```

## Request form

The form in the contact section posts to `/contact.php` (in `public/`), which sends each request to Telegram. The site has to be hosted with PHP 8.1 or newer for this to work.

Set it up once on the server: copy `contact-config.example.php` to `contact-config.php` one level above the website folder, and fill in the Telegram bot token and chat id. The `contact-config.php` used by mayatechplus.com works here too. Until that file exists, the form shows an error with the email address.

Requests are also saved in `contact-data/messages.log`, next to the config file. The form has a hidden spam trap, rejects requests sent within 4 seconds of opening the page (kept in `contact-data/blocked.log`), and allows 5 requests per visitor per hour.

`npm run dev` does not run PHP. To try the form locally, run `npm run build` and then `php -S localhost:8000 -t dist`.
