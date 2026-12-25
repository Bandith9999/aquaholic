import { router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Pager } from '@/components/dashboard/fields';

export default function Enquiries({ enquiries }) {
  const toggle = e => router.put(`/dashboard/enquiries/${e.id}`, { is_handled: !e.is_handled }, { preserveScroll: true });
  const remove = e => { if (confirm(`Delete the enquiry from ${e.name}?`)) router.delete(`/dashboard/enquiries/${e.id}`, { preserveScroll: true }); };
  return (
    <div className="panel">
      {enquiries.data.length ? (
        <table className="d-table">
          <thead><tr><th>Received</th><th>From</th><th>Swimmer</th><th>Wants</th><th>Message</th><th /></tr></thead>
          <tbody>{enquiries.data.map(e => (
            <tr key={e.id} className={e.is_handled ? 'is-done' : undefined}>
              <td className="nowrap">{e.created}</td>
              <td><b>{e.name}</b><br />{e.contact}</td>
              <td>{e.swimmer_age}<br /><span className="muted">{e.level}</span></td>
              <td>{e.lesson_type}<br /><span className="muted">{e.session_length}</span></td>
              <td className="wrap">{e.message}</td>
              <td className="right nowrap">
                <button type="button" className={'d-btn small' + (e.is_handled ? ' ghost' : '')} onClick={() => toggle(e)}>{e.is_handled ? 'Mark as new' : 'Mark handled'}</button>{' '}
                <button type="button" className="d-btn ghost small danger" onClick={() => remove(e)}>Delete</button>
              </td>
            </tr>
          ))}</tbody>
        </table>
      ) : <p className="muted">No enquiries yet.</p>}
      <Pager links={enquiries.links} />
    </div>
  );
}

Enquiries.layout = page => <DashboardLayout title="Enquiries">{page}</DashboardLayout>;
