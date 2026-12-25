import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { CalendarIcon, ClockIcon, GridIcon, InboxIcon, KeyIcon, LayoutIcon, NewspaperIcon, TagIcon, TeamIcon, UserIcon } from '@/components/icons';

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
  // [heading, [href, label, icon, exact]...]; a group without links is left out
  const groups = [
    [null, [['/dashboard', 'Overview', GridIcon, true]]],
    ['My coaching', own ? [
      [`/dashboard/coaches/${own.slug}/profile`, 'My profile', UserIcon],
      [`/dashboard/coaches/${own.slug}/schedule`, 'My schedule', ClockIcon],
    ] : []],
    ['Bookings', isAdmin ? [
      ['/dashboard/bookings', 'Bookings', CalendarIcon],
      ['/dashboard/enquiries', 'Enquiries', InboxIcon],
    ] : []],
    ['Website', isAdmin ? [
      ['/dashboard/website', 'Website pages', LayoutIcon],
      ['/dashboard/news', 'News', NewspaperIcon],
      ['/dashboard/coaches', 'Coaches', TeamIcon],
      ['/dashboard/prices', 'Prices', TagIcon],
    ] : []],
    ['Settings', isAdmin ? [['/dashboard/users', 'Accounts', KeyIcon]] : []],
  ].filter(([, links]) => links.length);
  // the longest matching link is the active one (so My profile wins over Coaches)
  const activeHref = groups.flatMap(([, links]) => links)
    .filter(([href, , , exact]) => (exact ? path === href : path === href || path.startsWith(href + '/')))
    .sort((a, b) => b[0].length - a[0].length)[0]?.[0];

  return (
    <div className="dash" data-no-i18n>
      <Head title={title ? title + ' | Aquaholic dashboard' : 'Aquaholic dashboard'} />
      <aside className={'dash-side' + (open ? ' open' : '')}>
        <Link href="/" className="dash-brand" aria-label="Back to the website"><img src="/assets/images/logo.png" alt="Aquaholic" /></Link>
        <nav className="dash-nav" aria-label="Dashboard">
          {groups.map(([heading, links]) => (
            <div className="dash-nav-group" key={heading || 'main'}>
              {heading && <span className="dash-nav-heading">{heading}</span>}
              {links.map(([href, label, Icon]) => {
                const active = href === activeHref;
                return <Link key={href} href={href} className={active ? 'active' : undefined} aria-current={active ? 'page' : undefined}><Icon /><span>{label}</span></Link>;
              })}
            </div>
          ))}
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
