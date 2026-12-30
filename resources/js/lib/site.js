/* The club's Telegram link: set from Dashboard → Website pages → Header & footer. Empty = no Telegram on the site. */
let telegramLink = '';
export const setTelegramLink = link => { telegramLink = link || ''; };
export const hasTelegram = () => telegramLink !== '';
/* a t.me link that opens the chat with this message written already; the visitor sends it */
export const telegramWithText = (link, text) => link + (link.includes('?') ? '&' : '?') + 'text=' + encodeURIComponent(text);
export const telegramUrl = text => telegramWithText(telegramLink, text);
export const telegramHi = () => telegramUrl("Hi! I'm interested in Aquaholic Swim Club!");
/* "@name" for a t.me/name link; other Telegram links (invites, phone numbers) have no name to show */
export const telegramHandle = link => {
  const name = link.match(/^https?:\/\/(?:www\.)?(?:t|telegram)\.me\/([A-Za-z]\w*)\/?(?:[?#].*)?$/i)?.[1];
  return name ? '@' + name : 'Message on Telegram';
};
export const telegramName = () => telegramHandle(telegramLink);

/* read the XSRF cookie Laravel sets, for small fetch() calls that must not leave the page */
function xsrf() {
  const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return m ? decodeURIComponent(m[1]) : '';
}
export function postJson(url, data) {
  return fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
    credentials: 'same-origin',
    body: JSON.stringify(data),
  });
}
export function postFile(url, name, file) {
  const body = new FormData();
  body.append(name, file);
  return fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() }, credentials: 'same-origin', body });
}
