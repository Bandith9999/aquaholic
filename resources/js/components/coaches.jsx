/* Coaches page: cards + profile pop-up (portfolio) + full-size image viewer.
   A profile can be opened from a shared link: /coaches#coach-<slug> */
import { useEffect, useRef, useState } from 'react';
import { CheckIcon, ChevronLeft, ChevronRight, CloseIcon, EyeIcon, ShareIcon, TelegramIcon } from '@/components/icons';
import { hasTelegram, postJson, telegramUrl } from '@/lib/site';

const Svg = ({ d }) => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" dangerouslySetInnerHTML={{ __html: d }} />
);
const ICONS = {
  experience: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 13h18"/>',
  background: '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
  qualifications: '<circle cx="12" cy="9" r="6"/><path d="M8.5 13.5 7 22l5-3 5 3-1.5-8.5"/>',
  soon: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  about: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>',
  certificate: '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M7 9h10M7 13h6"/><circle cx="17" cy="17" r="3"/><path d="m15.5 19.5-.5 2.5 2-1 2 1-.5-2.5"/>',
  camera: '<path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13.5" r="3.5"/>',
};
const list = v => (Array.isArray(v) ? v : v ? [v] : []).filter(Boolean);

/* portrait, centred on the face; stays hidden until loaded so no broken image ever shows */
export function CoachPhoto({ c, className = 'coach-photo', alt, as: Tag = 'div' }) {
  const [ready, setReady] = useState(false);
  const [failed, setFailed] = useState(false);
  const f = c.face;
  const style = f ? { '--fx': f.x + '%', '--fy': f.y + '%', '--zoom': f.zoom || 1 } : undefined;
  return (
    <Tag className={className} style={style}>
      {c.photo && !failed && (
        <img src={c.photo} alt={alt ?? c.name + ', ' + c.role} loading="lazy" className={ready ? 'is-ready' : undefined}
          style={f ? { objectPosition: f.x + '% ' + f.y + '%' } : undefined}
          ref={el => { if (el && el.complete && el.naturalWidth) setReady(true); }}
          onLoad={() => setReady(true)} onError={() => setFailed(true)} />
      )}
    </Tag>
  );
}

const Heading = ({ icon, title, count }) => (
  <h4 className="cm-h"><span className="cm-ic"><Svg d={ICONS[icon]} /></span>{title}{count ? <span className="cm-count">{count}</span> : null}</h4>
);

function InfoPanel({ icon, title, items }) {
  const rows = list(items);
  if (!rows.length) return null;
  return <section className="cm-section"><Heading icon={icon} title={title} /><ul>{rows.map((t, i) => <li key={i}>{t}</li>)}</ul></section>;
}

function Tile({ it, kind, onOpen }) {
  const [missing, setMissing] = useState(false);
  const label = it.title || it.caption || '';
  return (
    <button className="cm-tile" type="button" aria-label={(label || (kind === 'certs' ? 'Certificate' : 'Photo')) + ' – view larger'} onClick={onOpen}>
      <span className={'cm-tile-img' + (missing ? ' is-missing' : '')}>{!missing && <img src={it.image} alt={label} loading="lazy" onError={() => setMissing(true)} />}</span>
      {label && <span className="cm-tile-cap">{label}</span>}
    </button>
  );
}

function Cover({ c }) {
  const [failed, setFailed] = useState(false);
  const has = c.cover && !failed;
  const pos = c.coverFocus ? { objectPosition: c.coverFocus.x + '% ' + c.coverFocus.y + '%' } : undefined;
  return (
    <div className={'cm-cover' + (has ? ' has-photo' : '')}>
      {has && <>
        <img className="cm-cover-bg" src={c.cover} alt="" aria-hidden="true" />
        <img className="cm-cover-img" src={c.cover} alt="" style={pos} onError={() => setFailed(true)} />
      </>}
    </div>
  );
}

/* the link that opens this profile, to copy; phones and tablets also have their own share menu */
function ShareDialog({ c, onClose }) {
  const ref = useRef(null);
  const input = useRef(null);
  const copyButton = useRef(null);
  const [label, setLabel] = useState('Copy link');
  useEffect(() => { ref.current.showModal(); copyButton.current.focus(); }, []);
  const url = location.origin + '/coaches#coach-' + encodeURIComponent(c.id);
  const canShare = !!navigator.share && matchMedia('(pointer: coarse)').matches;
  const copy = async () => {
    input.current.select();
    try { await navigator.clipboard.writeText(url); setLabel('Link copied'); } catch (e) { if (document.execCommand('copy')) setLabel('Link copied'); } // otherwise it is selected, to copy by hand
  };
  const onKey = e => {
    e.stopPropagation(); // the arrow keys must not change the profile behind
    if (e.key === 'Escape') { e.preventDefault(); ref.current.close(); } // closes this pop-up only
  };
  const share = () => navigator.share({ title: c.name + ', ' + c.role, url }).catch(() => {}); // closed without choosing an app
  return (
    <dialog ref={ref} className="bd cm-share-pop" aria-labelledby="cm-share-title" onClose={e => { e.stopPropagation(); onClose(); }} onCancel={e => e.stopPropagation()} onKeyDown={onKey} onClick={e => { if (e.target === ref.current) ref.current.close(); }}>
      <div className="bd-body">
        <header className="bd-head">
          <h2 id="cm-share-title">Share profile</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={() => ref.current.close()}><CloseIcon /></button>
        </header>
        <input ref={input} readOnly value={url} aria-label="Profile link" onFocus={e => e.target.select()} data-no-i18n />
        <div className="cm-share-buttons">
          <button type="button" className="d-btn" ref={copyButton} onClick={copy}>{label === 'Link copied' && <CheckIcon />}<span aria-live="polite">{label}</span></button>
          {canShare && <button type="button" className="d-btn ghost" onClick={share}><ShareIcon /><span>Share</span></button>}
        </div>
      </div>
    </dialog>
  );
}

export function CoachGrid({ coaches = [] }) {
  const [current, setCurrent] = useState(-1);
  const [viewer, setViewer] = useState(null); // { items, index }
  const [isSharing, setIsSharing] = useState(false);
  const [views, setViews] = useState({}); // by coach, once their profile is opened
  const dlg = useRef(null);
  const scroller = useRef(null);
  const cards = useRef([]);
  const opener = useRef(null);
  const lbOpener = useRef(null);
  const lbClose = useRef(null);

  const open = i => {
    if (!coaches[i]) return;
    if (!dlg.current.open) opener.current = cards.current[i] || null;
    setViewer(null);
    setCurrent(i);
    history.replaceState(history.state, '', '#coach-' + coaches[i].id);
    if (!dlg.current.open) dlg.current.showModal();
    if (scroller.current) scroller.current.scrollTop = 0;
  };

  useEffect(() => {
    const fromHash = () => {
      const m = location.hash.match(/^#coach-(.+)$/);
      const i = m ? coaches.findIndex(x => x.id === decodeURIComponent(m[1])) : -1;
      if (i > -1) open(i);
    };
    fromHash();
    addEventListener('hashchange', fromHash);
    return () => removeEventListener('hashchange', fromHash);
  }, [coaches]); // eslint-disable-line react-hooks/exhaustive-deps

  const openId = coaches[current]?.id;
  useEffect(() => {
    if (!openId) return;
    postJson(`/coaches/${encodeURIComponent(openId)}/view`, {}).then(r => (r.ok ? r.json() : null)).then(d => d && setViews(v => ({ ...v, [openId]: d.views }))).catch(() => {}); // the profile works without it
  }, [openId]);

  useEffect(() => { if (viewer) lbClose.current?.focus(); }, [viewer?.items]); // eslint-disable-line react-hooks/exhaustive-deps

  const showViewer = (items, index) => { lbOpener.current = document.activeElement; setViewer({ items, index }); };
  const closeViewer = () => {
    if (!viewer) return;
    setViewer(null);
    if (lbOpener.current && dlg.current.contains(lbOpener.current)) lbOpener.current.focus();
  };
  const step = d => setViewer(v => ({ ...v, index: (v.index + d + v.items.length) % v.items.length }));

  const onClose = () => {
    setViewer(null);
    setCurrent(-1);
    if (location.hash.startsWith('#coach-')) history.replaceState(history.state, '', location.pathname + location.search);
    opener.current?.focus();
  };
  const onKey = e => {
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
    const d = e.key === 'ArrowRight' ? 1 : -1;
    if (viewer) step(d); else open((current + d + coaches.length) % coaches.length);
  };

  const c = coaches[current];
  let body = null;
  if (c) {
    const bio = list(c.bio);
    const panels = [
      <InfoPanel key="e" icon="experience" title="Experience" items={c.experience} />,
      <InfoPanel key="b" icon="background" title="Background" items={c.background} />,
      <InfoPanel key="q" icon="qualifications" title="Qualifications" items={c.qualifications} />,
    ].filter(p => list(p.props.items).length);
    const certs = list(c.certificates).filter(x => x && x.image);
    const gallery = list(c.gallery).filter(x => x && x.image);
    const filled = bio.length || panels.length || certs.length || gallery.length;
    const prev = (current - 1 + coaches.length) % coaches.length, next = (current + 1) % coaches.length;
    body = (
      <>
        <Cover key={c.id} c={c} />
        <header className="cm-top">
          <CoachPhoto key={c.id} c={c} className="coach-photo cm-avatar" />
          <div className="cm-id"><span className="cm-role">{c.role}</span><h3 className="cm-name" id="coachModalName">{c.name}</h3></div>
          <div className="cm-actions">
            {hasTelegram() && <a className="btn cm-telegram" href={telegramUrl(`Hi! I'm interested in swimming lessons with Coach ${c.name}!`)} target="_blank" rel="noopener"><TelegramIcon /><span>Message on Telegram</span></a>}
            <button type="button" className="btn cm-share" onClick={() => setIsSharing(true)}><ShareIcon /><span>Share profile</span></button>
            {views[c.id] > 0 && <span className="cm-views"><EyeIcon /><b data-no-i18n>{views[c.id].toLocaleString('en')}</b> <span>{views[c.id] === 1 ? 'view' : 'views'}</span></span>}
            {isSharing && <ShareDialog c={c} onClose={() => setIsSharing(false)} />}
          </div>
        </header>
        <div className="cm-main">
          {bio.length > 0 && <section className="cm-block cm-about"><Heading icon="about" title="About" />{bio.map((p, i) => <p key={i}>{p}</p>)}</section>}
          {panels.length > 0 && <div className="cm-info-grid">{panels}</div>}
          {certs.length > 0 && <section className="cm-block"><Heading icon="certificate" title="Certificates" count={certs.length} />
            <div className="cm-tiles cm-certs">{certs.map((it, i) => <Tile key={i} it={it} kind="certs" onOpen={() => showViewer(certs, i)} />)}</div></section>}
          {gallery.length > 0 && <section className="cm-block"><Heading icon="camera" title="In action" count={gallery.length} />
            <div className="cm-tiles cm-gallery">{gallery.map((it, i) => <Tile key={i} it={it} kind="gallery" onOpen={() => showViewer(gallery, i)} />)}</div></section>}
          {!filled && (
            <div className="cm-soon"><span className="cm-ic"><Svg d={ICONS.soon} /></span>
              <div><b>Profile coming soon</b><span>{c.name + '’s experience, certificates and photos will be added here.'}</span></div></div>
          )}
        </div>
        <nav className="cm-nav" aria-label="Other profiles">
          {coaches.length > 1 && <>
            <button className="cm-nav-btn cm-prev" type="button" aria-label={'Previous profile: ' + coaches[prev].name} onClick={() => open(prev)}>
              <ChevronLeft /><span className="cm-nav-text"><small>Previous</small><b>{coaches[prev].name}</b></span></button>
            <button className="cm-nav-btn cm-next" type="button" aria-label={'Next profile: ' + coaches[next].name} onClick={() => open(next)}>
              <span className="cm-nav-text"><small>Next</small><b>{coaches[next].name}</b></span><ChevronRight /></button>
          </>}
        </nav>
      </>
    );
  }
  const it = viewer && viewer.items[viewer.index];

  if (!coaches.length) return <p className="notice">Coach profiles will appear here soon.</p>;

  return (
    <>
      <div className="coach-grid team-grid">
        {coaches.map((co, i) => (
          <button key={co.id} ref={el => { cards.current[i] = el; }} className="coach-card" type="button" aria-haspopup="dialog"
            aria-label={co.name + ', ' + co.role + '. View profile'} onClick={() => open(i)}>
            <CoachPhoto c={co} />
            <span className="coach-card-body"><span className="coach-name">{co.name}</span><span className="coach-role">{co.role}</span><span className="coach-btn">View profile</span></span>
          </button>
        ))}
      </div>
      <dialog ref={dlg} className="coach-modal" aria-labelledby="coachModalName" onClose={onClose} onKeyDown={onKey}
        onCancel={e => { if (viewer) { e.preventDefault(); closeViewer(); } }}
        onClick={e => { if (e.target === dlg.current) dlg.current.close(); }}>
        <button className="coach-close" type="button" aria-label="Close profile" onClick={() => dlg.current.close()}><CloseIcon /></button>
        <div className="cm-scroll" ref={scroller}>{body}</div>
        <div className="cm-lightbox" hidden={!viewer} role="group" aria-label="Image viewer" onClick={e => { if (e.target === e.currentTarget) closeViewer(); }}>
          <button ref={lbClose} className="cm-lb-btn cm-lb-close" type="button" aria-label="Close image" onClick={closeViewer}><CloseIcon /></button>
          <button className="cm-lb-btn cm-lb-prev" type="button" aria-label="Previous image" hidden={!viewer || viewer.items.length < 2} onClick={() => step(-1)}><ChevronLeft /></button>
          <figure className="cm-lb-fig">
            {it && <img className="cm-lb-img" src={it.image} alt={it.title || it.caption || ''} />}
            <figcaption className="cm-lb-foot"><p className="cm-lb-cap">{it ? it.title || it.caption || '' : ''}</p>
              <span className="cm-lb-count">{viewer && viewer.items.length > 1 ? viewer.index + 1 + ' / ' + viewer.items.length : ''}</span></figcaption>
          </figure>
          <button className="cm-lb-btn cm-lb-next" type="button" aria-label="Next image" hidden={!viewer || viewer.items.length < 2} onClick={() => step(1)}><ChevronRight /></button>
        </div>
      </dialog>
    </>
  );
}
