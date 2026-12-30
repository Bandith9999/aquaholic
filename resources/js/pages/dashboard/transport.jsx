import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDay, Pager } from '@/components/dashboard/fields';
import { money } from '@/components/dashboard/pay';
import { Place } from '@/components/dashboard/place';

const PAGE = '/dashboard/bookings/transport';

/* Admin: the transportation fee of each finished lesson. It goes to the coach's balance, and the lesson to "Fee done". */
export default function Transport({ show, waiting, fees, lessons }) {
  const { errors } = usePage().props;
  const [saving, setSaving] = useState(null); // the lesson being saved
  const save = (lesson, fee) => router.put(`/dashboard/bookings/${lesson.id}/transport`, { fee }, {
    preserveScroll: true, onStart: () => setSaving(lesson.id), onFinish: () => setSaving(null),
  });

  return (
    <>
      <div className="dash-intro">
        <nav className="tabs">
          <Link href={PAGE} className={show === 'waiting' ? 'active' : undefined}>Choose fee{waiting > 0 && ` (${waiting})`}</Link>
          <Link href={PAGE + '?show=done'} className={show === 'done' ? 'active' : undefined}>Fee done</Link>
        </nav>
      </div>
      <div className="panel">
        {errors.fee && <p className="df-error" role="alert">{errors.fee}</p>}
        {lessons.data.length ? (
          <table className="d-table ov-table">
            <thead><tr><th>When</th><th>Swimmer</th><th>Coach</th><th>Location</th><th>Transportation fee</th></tr></thead>
            <tbody>{lessons.data.map(l => (
              <tr key={l.id}>
                <td className="nowrap"><b>{fmtDay(l.date)}</b><br />{l.start} · {l.length} min</td>
                <td><b>{l.swimmer}</b></td>
                <td data-label="Coach">{l.coach}</td>
                <td className="bk-place"><Place location={l.location} name={l.placeName} /></td>
                <td>
                  <div className="tr-fees" role="group" aria-label={`Transportation fee, ${l.swimmer}, ${fmtDay(l.date)} ${l.start}`}>
                    {fees.map(fee => <button key={fee} type="button" className={l.fee === fee ? 'is-on' : undefined} aria-pressed={l.fee === fee} disabled={saving === l.id} onClick={() => l.fee !== fee && save(l, fee)}>{fee ? money(fee) : 'No'}</button>)}
                  </div>
                </td>
              </tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">{show === 'done' ? 'No fees chosen yet.' : 'All finished sessions are done.'}</p>}
        <Pager links={lessons.links} />
      </div>
    </>
  );
}

Transport.layout = page => <DashboardLayout title="Transportation fee">{page}</DashboardLayout>;
