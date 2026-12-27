/* Website header, after signing in: the profile photo opens a menu with what this account can do.
   On phones the same links are in the burger menu (AccountLinks). */
import { Link } from '@inertiajs/react';
import { CoachAvatar } from '@/components/dashboard/coach-avatar';
import { Menu } from '@/components/dashboard/header-menus';
import { UserAvatar } from '@/components/dashboard/user-avatar';
import { ChevronDown } from '@/components/icons';

function Who({ customer, user }) {
  return <div className="dh-who"><b data-no-i18n>{(customer || user).name}</b><small>{customer ? customer.role : user.role === 'admin' ? 'Admin' : 'Coach'}</small></div>;
}

export function AccountLinks({ customer, user, onPassword, onPhone }) {
  return (
    <>
      <Who customer={customer} user={user} />
      {customer?.isSetUp && <Link href="/account">My lessons</Link>}
      {customer?.isSetUp && <Link href="/account/swimmers">My swimmers</Link>}
      {user && <Link href="/dashboard">Dashboard</Link>}
      {user?.coach && !customer && <Link href={`/dashboard/coaches/${user.coach.slug}/profile`}>My profile</Link>}
      {customer?.isSetUp && <button type="button" onClick={onPhone}>Change phone number</button>}
      {(customer ? customer.isSetUp : user) && <button type="button" onClick={onPassword}>Change password</button>}
      <Link href={customer ? '/sign-out' : '/logout'} method="post" as="button" type="button">Sign out</Link>
    </>
  );
}

export function AccountMenu({ customer, user, onPassword, onPhone }) {
  return (
    <Menu className="is-profile nav-profile" label="My account"
      button={<>{customer ? <UserAvatar user={customer} small /> : <CoachAvatar person={{ ...user.coach, name: user.name }} />}<ChevronDown /></>}>
      {close => <AccountLinks customer={customer} user={user} onPassword={() => { close(); onPassword(); }} onPhone={() => { close(); onPhone(); }} />}
    </Menu>
  );
}
