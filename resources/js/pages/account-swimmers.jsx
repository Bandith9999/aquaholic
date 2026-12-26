import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import SiteLayout from '@/layouts/site-layout';
import { AccountHead } from '@/components/account-head';
import { SwimmerForm } from '@/components/swimmer-form';

const PATH = '/account/swimmers';

export default function AccountSwimmers({ swimmers, levels }) {
  const [editing, setEditing] = useState(null); // a swimmer's id, or 'new'
  const shared = { path: PATH, levels, owner: usePage().props.account.customer?.name, ownerTaken: swimmers.some(s => s.is_owner) };
  const close = () => setEditing(null);
  const ask = text => confirm(window.AQUA_TR?.(text) || text);
  const remove = s => { if (ask('Remove this swimmer?')) router.delete(`${PATH}/${s.id}`, { preserveScroll: true }); };
  return (
    <section className="section acc-sec">
      <Head title="My swimmers | Aquaholic Swim Club" />
      <div className="container acc-page">
        <AccountHead />
        {!swimmers.length && editing !== 'new' && <p className="acc-empty">Add yourself, your children or both.</p>}
        <ul className="acc-list is-swimmers">{swimmers.map(s => editing === s.id ? (
          <li key={s.id} className="is-form"><SwimmerForm {...shared} swimmer={s} onDone={close} /></li>
        ) : (
          <li key={s.id}>
            <div><b data-no-i18n>{s.name}</b><span>{s.is_owner ? 'Me' : 'My child'}</span>{s.age && <span>{'Age ' + s.age}</span>}</div>
            <div><span>{s.level || 'Not sure yet'}</span>{s.notes && <span data-no-i18n>{s.notes}</span>}</div>
            <div className="sw-actions">
              <button type="button" className="d-btn ghost small" onClick={() => setEditing(s.id)}>Edit</button>
              <button type="button" className="d-btn ghost small danger" onClick={() => remove(s)}>Remove</button>
            </div>
          </li>
        ))}
        {editing === 'new' && <li className="is-form"><SwimmerForm {...shared} onDone={close} /></li>}
        </ul>
        {editing !== 'new' && <button type="button" className="d-btn acc-add" onClick={() => setEditing('new')}>+ Add swimmer</button>}
      </div>
    </section>
  );
}

AccountSwimmers.layout = page => <SiteLayout>{page}</SiteLayout>;
