import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/* Signed-in area. Coaches see their own profile and schedule; admins see everything. */
export default function DashboardLayout({ title, actions, children }) {
  const { url, props } = usePage();
  const user = props.auth.user;
  const flash = props.flash?.success;
  const [notice, setNotice] = useState(flash);
  const [open, setOpen] = useState(false);
  const path = url.split(/[?#]/)[0];

  useEffect(() => {
    setNotice(flash);
    if (!flash) return;
    const t = setTimeout(() => setNotice(null), 4000);
    return () => clearTimeout(t);
  }, [flash, url]);
  useEffect(() => setOpen(false), [url]);

  const isAdmin = user.role === 'admin';
  const own = user.coach;
  const links = [
    ['/dashboard', 'Overview', true],
    own && [`/dashboard/coaches/${own.slug}/profile`, 'My profile'],
    own && [`/dashboard/coaches/${own.slug}/schedule`, 'My schedule'],
    isAdmin && ['/dashboard/bookings', 'Bookings'],
    isAdmin && ['/dashboard/enquiries', 'Enquiries'],
    isAdmin && ['/dashboard/coaches', 'Coaches'],
    isAdmin && ['/dashboard/news', 'News'],
    isAdmin && ['/dashboard/prices', 'Prices'],
    isAdmin && ['/dashboard/users', 'Accounts'],
  ].filter(Boolean);

  return (
    <div className="dash" data-no-i18n>
      <Head title={title ? title + ' | Aquaholic dashboard' : 'Aquaholic dashboard'} />
      <aside className={'dash-side' + (open ? ' open' : '')}>
        <Link href="/" className="dash-brand" aria-label="Back to the website"><img src="/assets/images/logo.png" alt="Aquaholic" /></Link>
        <nav className="dash-nav" aria-label="Dashboard">
          {links.map(([href, label, exact]) => {
            const active = exact ? path === href : path.startsWith(href);
            return <Link key={href} href={href} className={active ? 'active' : undefined} aria-current={active ? 'page' : undefined}>{label}</Link>;
          })}
        </nav>
        <div className="dash-user">
          <b>{user.name}</b>
          <span>{isAdmin ? 'Admin' : 'Coach'} · {user.email}</span>
          <div className="dash-user-links">
            <Link href="/">View website</Link>
            <Link href="/logout" method="post" as="button" type="button">Sign out</Link>
          </div>
        </div>
      </aside>
      <div className="dash-main">
        <header className="dash-top">
          <button className="dash-burger" type="button" aria-label="Open menu" aria-expanded={open} onClick={() => setOpen(o => !o)}><span /><span /><span /></button>
          <h1>{title}</h1>
          <div className="dash-actions">{actions}</div>
        </header>
        {notice && <p className="dash-flash" role="status">{notice}</p>}
        <div className="dash-content">{children}</div>
      </div>
    </div>
  );
}
