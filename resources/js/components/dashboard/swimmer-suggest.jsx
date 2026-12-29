/* Swimmers we already have, while a name is typed (SwimmerController::find). isFree: only those without a parent account. */
import { useEffect, useState } from 'react';

export function SwimmerSuggest({ text, isFree = false, onPick }) {
  const [found, setFound] = useState([]);
  useEffect(() => {
    setFound([]);
    if (!text.trim()) return;
    const stop = new AbortController();
    const timer = setTimeout(() => fetch('/dashboard/swimmers/find?' + new URLSearchParams({ name: text.trim(), ...(isFree && { free: 1 }) }), { headers: { Accept: 'application/json' }, signal: stop.signal })
      .then(r => (r.ok ? r.json() : [])).then(setFound).catch(() => {}), 200); // only a suggestion
    return () => { clearTimeout(timer); stop.abort(); };
  }, [text, isFree]);
  if (!found.length) return null;
  return (
    <ul className="sw-found" aria-label="Swimmers">
      {found.map(s => (
        <li key={s.id}><button type="button" onClick={() => onPick(s)}>
          <b>{s.name}</b><small>{[s.contact, s.parent && 'Parent: ' + s.parent].filter(Boolean).join(' · ')}</small>
        </button></li>
      ))}
    </ul>
  );
}
