import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useLayoutEffect, useState } from 'react';
import { NotificationMenu, ProfileMenu } from '@/components/dashboard/header-menus';
import { CalendarIcon, ChevronDown, GridIcon, LayoutIcon, TeamIcon, UserIcon, WalletIcon } from '@/components/icons';

const PHONE = '(max-width:860px)'; // the menu slides over the page here; on wider screens it sits beside it
const HIDDEN = 'aqua-menu-hidden'; // remembered in this browser

/* Signed-in area. Coaches see their own lessons, hours and profile; admins see everything. */
export default function DashboardLayout({ title, actions, children }) {
  const { url, props } = usePage();
  const user = props.auth.user;
  const flash = props.flash?.success;
  const [notice, setNotice] = useState(flash);
  const [open, setOpen] = useState(false); // on a phone
  const [isHidden, setIsHidden] = useState(false); // on wider screens
  const [isMoving, setIsMoving] = useState(false); // slides when clicked, not when a page loads
  const [isPhone, setIsPhone] = useState(false);
  const path = url.split(/[?#]/)[0];

  useEffect(() => {
    setNotice(flash);
    if (!flash) return;
    const t = setTimeout(() => setNotice(null), 4000);
    return () => clearTimeout(t);
  }, [flash, url]);
  useEffect(() => setOpen(false), [url]);
  useLayoutEffect(() => {
    setIsHidden(localStorage.getItem(HIDDEN) === '1');
    const phone = matchMedia(PHONE);
    const update = () => setIsPhone(phone.matches);
    update();
    phone.addEventListener('change', update);
    return () => phone.removeEventListener('change', update);
  }, []);
  const isMenuShown = isPhone ? open : !isHidden;
  const toggleMenu = () => {
    if (isPhone) return setOpen(!open);
    setIsMoving(true);
    setIsHidden(!isHidden);
    localStorage.setItem(HIDDEN, isHidden ? '0' : '1');
  };

  const isAdmin = user.role === 'admin';
  const own = user.coach;
  const myProfile = own && [`/dashboard/coaches/${own.slug}/profile`, 'My profile', UserIcon];
  const mySchedule = own && [`/dashboard/coaches/${own.slug}/schedule`, 'My schedule', CalendarIcon];
  // [heading, [href, label, icon, exact]..., icon of the dropdown]; a coach has few links, so theirs are always shown
  const groups = isAdmin ? [
    [null, [['/dashboard', 'Overview', GridIcon, true]]],
    ['Bookings', [
      ['/dashboard/calendar', 'Calendar'],
      ['/dashboard/bookings', 'All bookings'],
      ['/dashboard/bookings/transport', 'Transportation fee'],
      ['/dashboard/enquiries', 'Questions'],
    ], CalendarIcon],
    ['Accounting', [
      ['/dashboard/pay', 'Coach pay'],
      ['/dashboard/finance', 'Financial report'],
    ], WalletIcon],
    ['People', [
      ['/dashboard/customers', 'Parent accounts'],
      ['/dashboard/users', 'Staff accounts'],
      ['/dashboard/announcements', 'Announcements'],
    ], TeamIcon],
    ['Website', [
      ['/dashboard/website', 'Website pages'],
      ['/dashboard/news', 'News'],
      ['/dashboard/prices', 'Lessons & prices'],
    ], LayoutIcon],
    ...(own ? [['My coaching', [mySchedule, myProfile], UserIcon]] : []),
  ] : [
    [null, [['/dashboard', 'Overview', GridIcon, true]]],
    ...(own ? [['My coaching', [mySchedule, [`/dashboard/pay/${own.slug}`, 'My pay', WalletIcon], myProfile]]] : []),
  ];
  // the longest matching link is the active one; another coach's profile or schedule belongs to Staff accounts
  const activeHref = groups.flatMap(([, links]) => links)
    .filter(([href, , , exact]) => (exact ? path === href : path === href || path.startsWith(href + '/')))
    .sort((a, b) => b[0].length - a[0].length)[0]?.[0] ?? (path.startsWith('/dashboard/coaches/') ? '/dashboard/users' : undefined);

  // one dropdown is open at a time: the one of this page, or Bookings
  const activeGroup = groups.find(([heading, links]) => heading && links.some(([href]) => href === activeHref))?.[0];
  const [openGroup, setOpenGroup] = useState(activeGroup || 'Bookings');
  useEffect(() => { if (activeGroup) setOpenGroup(activeGroup); }, [activeGroup]);

  return (
    <div className={'dash' + (isHidden ? ' is-menu-hidden' : '') + (isMoving ? ' is-moving' : '')} data-no-i18n>
      <Head title={title ? title + ' | Aquaholic dashboard' : 'Aquaholic dashboard'} />
      <aside id="dash-menu" className={'dash-side' + (open ? ' open' : '')}>
        <Link href="/" className="dash-brand" aria-label="Back to the website"><img src="/assets/images/logo.png" alt="Aquaholic" /></Link>
        <nav className="dash-nav" aria-label="Dashboard">
          {groups.map(([heading, links, GroupIcon]) => {
            const isOpen = !GroupIcon || openGroup === heading;
            return (
              <div className={'dash-nav-group' + (GroupIcon ? ' is-dropdown' : '')} key={heading || 'main'}>
                {GroupIcon
                  ? <button type="button" className={activeGroup === heading ? 'has-active' : undefined} aria-expanded={isOpen} onClick={() => setOpenGroup(isOpen ? null : heading)}><GroupIcon /><span>{heading}</span><ChevronDown /></button>
                  : heading && <span className="dash-nav-heading">{heading}</span>}
                {isOpen && <div className="dash-nav-links">{links.map(([href, label, Icon]) => {
                  const active = href === activeHref;
                  return <Link key={href} href={href} className={active ? 'active' : undefined} aria-current={active ? 'page' : undefined}>{!GroupIcon && <Icon />}<span>{label}</span></Link>;
                })}</div>}
              </div>
            );
          })}
        </nav>
      </aside>
      <div className="dash-main">
        <header className="dash-top">
          <button className="dash-burger" type="button" aria-controls="dash-menu" aria-label={isMenuShown ? 'Hide menu' : 'Show menu'} title={isMenuShown ? 'Hide menu' : 'Show menu'} aria-expanded={isMenuShown} onClick={toggleMenu}><span /><span /><span /></button>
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
