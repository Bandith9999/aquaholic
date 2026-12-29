/* A coach's or admin's own Telegram: connect it to the club's bot to get the dashboard notifications there and to log in with it. */
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { CloseIcon } from '@/components/icons';
import { TelegramCard } from '@/components/telegram-card';

const URL = '/dashboard/telegram';

export function StaffTelegram() {
  const { user } = usePage().props.auth;
  const { telegram } = user;
  return (
    <TelegramCard telegram={telegram} url={URL} only="auth" title="Telegram notifications and login">
      <p className="muted">{telegram.isConnected ? 'Next time, press “Continue with Telegram” to log in.' : 'Connect once, then you can also log in with Telegram.'}</p>
      {telegram.isConnected && user.coach && (telegram.username
        ? <label><input type="checkbox" checked={telegram.isShown} onChange={e => router.put(URL, { show: e.target.checked }, { preserveScroll: true, preserveState: true })} /><span>Show @{telegram.username} on my website profile</span></label>
        : <p className="muted">Your Telegram has no username, so visitors can't message you from the website. Add one in Telegram, then connect again.</p>)}
    </TelegramCard>
  );
}

export function StaffTelegramDialog({ onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="st-title" onClose={onClose}>
      <div className="bd-body">
        <header className="bd-head">
          <h2 id="st-title">Telegram</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <StaffTelegram />
        <footer className="bd-foot"><button type="button" className="d-btn ghost" onClick={onClose}>Close</button></footer>
      </div>
    </dialog>
  );
}
