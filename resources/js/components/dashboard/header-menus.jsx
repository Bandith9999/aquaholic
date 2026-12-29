/* Dashboard header: notifications (each account has its own) and the profile menu. */
import { Link, router, usePage, usePoll } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CoachAvatar } from '@/components/dashboard/coach-avatar';
import { PasswordDialog } from '@/components/dashboard/password-dialog';
import { StaffTelegramDialog } from '@/components/dashboard/staff-telegram';
import { BellIcon, ChevronDown, CloseIcon } from '@/components/icons';

const REFRESH = 60000; // look for new notifications every minute

function ago(iso) {
  const minutes = Math.floor((Date.now() - new Date(iso)) / 60000);
  if (minutes < 1) return 'Just now';
  if (minutes < 60) return minutes + ' min ago';
  if (minutes < 1440) return Math.floor(minutes / 60) + ' h ago';
  return new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}

/* children can be a function, to get a way to close the menu */
export function Menu({ label, button, className = '', children }) {
  const [open, setOpen] = useState(false);
  const ref = useRef(null);
  const { url } = usePage();
  useEffect(() => setOpen(false), [url]);
  useEffect(() => {
    if (!open) return;
    const outside = e => { if (!ref.current.contains(e.target)) setOpen(false); };
    const escape = e => { if (e.key === 'Escape') { setOpen(false); ref.current.querySelector('button').focus(); } };
    document.addEventListener('click', outside);
    document.addEventListener('keydown', escape);
    return () => { document.removeEventListener('click', outside); document.removeEventListener('keydown', escape); };
  }, [open]);
  return (
    <div className={'dh-menu ' + className} ref={ref}>
      <button type="button" className="dh-button" aria-label={label} aria-expanded={open} onClick={() => setOpen(o => !o)}>{button}</button>
      {open && <div className="dh-panel">{typeof children === 'function' ? children(() => setOpen(false)) : children}</div>}
    </div>
  );
}

export function NotificationMenu() {
  const { items = [], unread = 0 } = usePage().props.notifications || {};
  usePoll(REFRESH, { only: ['notifications'] });
  return (
    <Menu className="is-bell" label={unread ? `Notifications, ${unread} unread` : 'Notifications'}
      button={<><BellIcon />{unread > 0 && <span className="dh-count">{unread > 9 ? '9+' : unread}</span>}</>}>
      <div className="dh-head"><b>Notifications</b>
        {items.length > 0 && <button type="button" disabled={!unread} onClick={() => router.post('/dashboard/notifications/read', {}, { preserveScroll: true, preserveState: true })}>Mark all as read</button>}
      </div>
      {items.length ? (
        <ul className="dh-list">{items.map(n => (
          <li key={n.id}>
            <Link href={`/dashboard/notifications/${n.id}`} method="post" as="button" type="button" className={'dh-item is-' + n.kind + (n.read ? '' : ' is-unread')}>
              <i aria-hidden="true" /><span><b>{n.title}</b><span>{n.body}</span><small>{ago(n.at)}{!n.read && <span className="sr-only">, unread</span>}</small></span>
            </Link>
            <button type="button" className="dh-delete" aria-label={'Delete notification: ' + n.title} title="Delete" onClick={() => router.delete(`/dashboard/notifications/${n.id}`, { preserveScroll: true, preserveState: true })}><CloseIcon /></button>
          </li>
        ))}</ul>
      ) : <p className="dh-empty">No notifications yet.</p>}
    </Menu>
  );
}

export function ProfileMenu() {
  const { user } = usePage().props.auth;
  const [isChanging, setIsChanging] = useState(false); // the password pop-up
  const [isTelegram, setIsTelegram] = useState(false); // the Telegram pop-up
  const role = user.role === 'admin' ? 'Admin' : 'Coach';
  return (
    <>
    <Menu className="is-profile" label={'Account: ' + user.name}
      button={<><CoachAvatar person={{ ...user.coach, name: user.name }} /><span className="dh-name"><b>{user.name}</b><small>{role}</small></span><ChevronDown /></>}>
      {close => <>
      {user.coach && <Link href={`/dashboard/coaches/${user.coach.slug}/profile`}>My profile</Link>}
      {user.telegram && <button type="button" onClick={() => { close(); setIsTelegram(true); }}>{user.telegram.isConnected ? 'Telegram' : 'Connect Telegram'}</button>}
      <button type="button" onClick={() => { close(); setIsChanging(true); }}>Change password</button>
      <Link href="/">View website</Link>
      <Link href="/logout" method="post" as="button" type="button">Sign out</Link>
      </>}
    </Menu>
    {isChanging && <PasswordDialog onClose={() => setIsChanging(false)} />}
    {isTelegram && <StaffTelegramDialog onClose={() => setIsTelegram(false)} />}
    </>
  );
}
