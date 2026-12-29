/* Connect the club's Telegram bot, or disconnect it: parents on My lessons, staff in the dashboard (staff-telegram.jsx). */
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { TelegramIcon } from '@/components/icons';

/* Opens the bot in a new tab; this page then looks whether they pressed START. */
export function useTelegramConnect(isConnected, url = '/account/telegram', only = 'telegram') {
  const [isWaiting, setIsWaiting] = useState(false);
  useEffect(() => {
    if (!isWaiting || isConnected) return;
    const refresh = () => router.reload({ only: [only] });
    const timer = setInterval(refresh, 4000);
    const stop = setTimeout(() => setIsWaiting(false), 5 * 60000);
    addEventListener('focus', refresh);
    return () => { clearInterval(timer); clearTimeout(stop); removeEventListener('focus', refresh); };
  }, [isWaiting, isConnected]);
  const link = className => <a className={className} href={url} target="_blank" rel="noopener" onClick={() => setIsWaiting(true)}>Connect Telegram</a>;
  return { isWaiting: isWaiting && !isConnected, setIsWaiting, link };
}

export function TelegramCard({ telegram, url = '/account/telegram', only = 'telegram', title = 'Lesson messages on Telegram', children }) {
  const { isWaiting, setIsWaiting, link } = useTelegramConnect(telegram.isConnected, url, only);

  return (
    <div className="acc-telegram">
      <TelegramIcon />
      <div><b>{title}</b>
        <span role="status">{telegram.isConnected ? (telegram.isOn ? 'Connected' : 'Messages are off. Send /start to the bot.') : isWaiting ? 'Press START in Telegram to finish.' : 'Not connected'}</span></div>
      {telegram.isConnected
        ? <button type="button" className="d-btn ghost small" onClick={() => { setIsWaiting(false); router.delete(url, { preserveScroll: true, preserveState: true }); }}>Disconnect</button>
        : link('d-btn small')}
      {children}
    </div>
  );
}
