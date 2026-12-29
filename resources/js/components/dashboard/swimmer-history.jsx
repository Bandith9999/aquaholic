/* What coaches wrote after a swimmer's earlier lessons, newest first. For whoever gives the next lesson. */
import { useEffect, useState } from 'react';
import { fmtDate } from '@/components/dashboard/fields';

export function SwimmerHistory({ bookingId }) {
  const [history, setHistory] = useState(null);
  const [hasFailed, setHasFailed] = useState(false);
  useEffect(() => {
    let isOpen = true;
    fetch(`/dashboard/bookings/${bookingId}/history`, { headers: { Accept: 'application/json' } })
      .then(r => (r.ok ? r.json() : Promise.reject(r)))
      .then(data => { if (isOpen) setHistory(data); })
      .catch(() => { if (isOpen) setHasFailed(true); });
    return () => { isOpen = false; };
  }, [bookingId]);

  if (hasFailed) return <p className="df-error" role="alert">The history could not be loaded. Please try again.</p>;
  if (!history) return <p className="muted" role="status">Loading…</p>;
  return (
    <div className="hs">
      {history.level && <p className="hs-level">Now at: <b>{history.level}</b></p>}
      {history.staffNote && <p className="ac-staff"><b>Staff note:</b> {history.staffNote}</p>}
      <ul className="ac-record">{history.lessons.map(l => (
        <li key={l.id}>
          <div className="ac-when"><b>{fmtDate(l.date)}</b><span>{l.coach || 'No coach'}</span></div>
          <div className="ac-what">
            <p className="muted">{l.lesson} · {l.length} min</p>
            {l.note ? <p className="ac-note">{l.note}</p> : <p className="ac-none">No coach note</p>}
            {l.photos.length > 0 && <div className="bd-photos">{l.photos.map((src, i) => <a key={src} href={src} target="_blank" rel="noopener"><img src={src} alt={'Lesson photo ' + (i + 1)} /></a>)}</div>}
          </div>
        </li>
      ))}</ul>
      {!history.lessons.length && <p className="muted">No finished lessons yet.</p>}
    </div>
  );
}
