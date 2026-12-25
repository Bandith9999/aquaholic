/* The club's Telegram username: set from Dashboard → Website pages → Header & footer */
let telegramUser = 'aquaholicswimclub';
export const setTelegramUser = user => { if (user) telegramUser = user; };
export const telegramUrl = text => `https://t.me/${telegramUser}?text=${encodeURIComponent(text)}`;
export const telegramHi = () => `https://t.me/${telegramUser}?text=Hi!%20I%27m%20interested%20in%20Aquaholic%20Swim%20Club!`;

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
