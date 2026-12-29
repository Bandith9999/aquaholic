/* On My lessons: connect the club's Telegram bot, and choose which messages it sends. */
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { TelegramIcon } from '@/components/icons';

const KINDS = [['booking', 'New lessons'], ['reminder', 'Reminders'], ['change', 'Changes']];

/* Opens the bot in a new tab; this page then looks whether they pressed START. */
export function useTelegramConnect(isConnected) {
  const [isWaiting, setIsWaiting] = useState(false);
  useEffect(() => {
    if (!isWaiting || isConnected) return;
    const refresh = () => router.reload({ only: ['telegram'] });
    const timer = setInterval(refresh, 4000);
    const stop = setTimeout(() => setIsWaiting(false), 5 * 60000);
    addEventListener('focus', refresh);
    return () => { clearInterval(timer); clearTimeout(stop); removeEventListener('focus', refresh); };
  }, [isWaiting, isConnected]);
  const link = className => <a className={className} href="/account/telegram" target="_blank" rel="noopener" onClick={() => setIsWaiting(true)}>Connect Telegram</a>;
  return { isWaiting: isWaiting && !isConnected, setIsWaiting, link };
}

export function TelegramCard({ telegram }) {
  const { isWaiting, setIsWaiting, link } = useTelegramConnect(telegram.isConnected);
  const options = { preserveScroll: true, preserveState: true };

  return (
    <div className="acc-telegram">
      <TelegramIcon />
      <div><b>Lesson messages on Telegram</b>
        <span role="status">{telegram.isConnected ? 'Connected' : isWaiting ? 'Press START in Telegram to finish.' : 'Not connected'}</span></div>
      {telegram.isConnected
        ? <button type="button" className="d-btn ghost small" onClick={() => { setIsWaiting(false); router.delete('/account/telegram', options); }}>Disconnect</button>
        : link('d-btn small')}
      {telegram.isConnected && <p>{KINDS.map(([kind, label]) => (
        <label key={kind}><input type="checkbox" checked={telegram.on[kind]} onChange={e => router.put('/account/telegram', { kind, on: e.target.checked }, options)} /><span>{label}</span></label>
      ))}</p>}
    </div>
  );
}
