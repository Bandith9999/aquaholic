import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { NotificationMenu, ProfileMenu } from '@/components/dashboard/header-menus';
import { CalendarIcon, ClockIcon, GridIcon, InboxIcon, KeyIcon, LayoutIcon, ListIcon, NewspaperIcon, TagIcon, TeamIcon, UserIcon } from '@/components/icons';

/* Signed-in area. Coaches see their own lessons, hours and profile; admins see everything. */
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
  const myProfile = own && [`/dashboard/coaches/${own.slug}/profile`, 'My profile', UserIcon];
  const mySchedule = own && [`/dashboard/coaches/${own.slug}/schedule`, 'My schedule', ClockIcon];
  // [heading, [href, label, icon, exact]...]; a group without links is left out
  const groups = [
    [null, [['/dashboard', 'Overview', GridIcon, true]]],
    ['My lessons', own && !isAdmin ? [['/dashboard/calendar', 'My calendar', CalendarIcon], mySchedule] : []],
    ['My page', own && !isAdmin ? [myProfile] : []],
    ['My coaching', own && isAdmin ? [myProfile, mySchedule] : []],
    ['Bookings', isAdmin ? [
      ['/dashboard/calendar', 'Calendar', CalendarIcon],
      ['/dashboard/bookings', 'Bookings', ListIcon],
      ['/dashboard/enquiries', 'Enquiries', InboxIcon],
    ] : []],
    ['Website', isAdmin ? [
      ['/dashboard/website', 'Website pages', LayoutIcon],
      ['/dashboard/news', 'News', NewspaperIcon],
      ['/dashboard/coaches', 'Coaches', TeamIcon],
      ['/dashboard/prices', 'Lessons & prices', TagIcon],
    ] : []],
    ['Accounts', isAdmin ? [
      ['/dashboard/users', 'Staff accounts', KeyIcon],
      ['/dashboard/customers', 'User accounts', UserIcon],
    ] : []],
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
      </aside>
      <div className="dash-main">
        <header className="dash-top">
          <button className="dash-burger" type="button" aria-label="Open menu" aria-expanded={open} onClick={() => setOpen(o => !o)}><span /><span /><span /></button>
          <h1>{title}</h1>
          <NotificationMenu />
          <ProfileMenu />
        </header>
        {notice && <p className="dash-flash" role="status">{notice}</p>}
        <div className={'dash-content' + (actions ? ' has-actions' : '')}>
          {actions && <div className="dash-actions">{actions}</div>}
          {children}
        </div>
      </div>
    </div>
  );
}
