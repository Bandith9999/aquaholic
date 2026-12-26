import { Head } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { AccountHead } from '@/components/account-head';

/* Read only: admins and coaches add swimmers and update their progress. */
export default function AccountSwimmers({ swimmers }) {
  return (
    <section className="section acc-sec">
      <Head title="My swimmers | Aquaholic Swim Club" />
      <div className="container acc-page">
        <AccountHead />
        {!swimmers.length && <p className="acc-empty">No swimmers yet. Our team will add them for you.</p>}
        <ul className="acc-list is-swimmers">{swimmers.map(s => (
          <li key={s.id}>
            <div><b data-no-i18n>{s.name}</b><span>{s.is_owner ? 'Me' : 'My child'}</span>{s.age !== null && <span>{'Age ' + s.age}</span>}</div>
            <div><span>Started at</span><b>{s.start_level || 'Not sure yet'}</b></div>
            <div><span>Now at</span><b>{s.current_level || s.start_level || 'Not sure yet'}</b></div>
          </li>
        ))}</ul>
      </div>
    </section>
  );
}

AccountSwimmers.layout = page => <SiteLayout>{page}</SiteLayout>;
