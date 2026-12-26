/* Top of a signed-in user's pages: name, tabs, sign out */
import { Link, router, usePage } from '@inertiajs/react';

const TABS = [['/account', 'My lessons'], ['/account/swimmers', 'My swimmers']];

export function AccountHead() {
  const { url, props } = usePage();
  const path = url.split(/[?#]/)[0];
  return (
    <>
      <header className="acc-head">
        <h1 data-no-i18n>{props.account.customer?.name}</h1>
        <button type="button" className="acc-out" onClick={() => router.post('/sign-out')}>Sign out</button>
      </header>
      <nav className="tabs" aria-label="My account">
        {TABS.map(([href, label]) => <Link key={href} href={href} className={path === href ? 'active' : undefined} aria-current={path === href ? 'page' : undefined}>{label}</Link>)}
      </nav>
    </>
  );
}
