/* Club news: home block, archive (filters, search, load more) and the story pop-up.
   A post can be opened from a shared link: /news#news-<slug> */
import { useEffect, useMemo, useRef, useState } from 'react';

const fmtDate = d => {
  if (!d) return '';
  const t = new Date(d + 'T00:00:00');
  return isNaN(t) ? d : t.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
};
const DateTag = ({ p, className }) => (p.date ? <time className={className} dateTime={p.date}>{fmtDate(p.date)}</time> : null);
const Photo = ({ p, lazy }) => <img src={p.image || '/assets/images/logo.png'} alt={p.alt || p.title || ''} loading={lazy ? 'lazy' : undefined} />;

function ReadLink({ p, onOpen, className, children }) {
  return (
    <a className={className} href={'#news-' + p.id} aria-label={'Read: ' + p.title}
      onClick={e => { e.preventDefault(); onOpen(p, true); }}>{children}</a>
  );
}

function NewsCard({ p, onOpen, extra }) {
  return (
    <article className={'card news-card' + (extra ? ' ' + extra : '')}>
      <div className="card-media"><Photo p={p} lazy />{p.tag && <span className="tag">{p.tag}</span>}</div>
      <div className="card-body">
        <DateTag p={p} className="news-date" />
        <h3>{p.title}</h3>
        <p>{p.summary}</p>
        <ReadLink p={p} onOpen={onOpen} className="card-link">Read more<span className="card-arrow" aria-hidden="true">→</span></ReadLink>
      </div>
    </article>
  );
}

function NewsMini({ p, onOpen }) {
  return (
    <article className="news-mini">
      <div className="news-mini-thumb"><Photo p={p} lazy /></div>
      <div className="news-mini-text">
        <div className="news-mini-meta">{p.tag && <span className="news-mini-tag">{p.tag}</span>}<DateTag p={p} className="news-mini-date" /></div>
        <h3><ReadLink p={p} onOpen={onOpen} className="news-mini-link">{p.title}</ReadLink></h3>
      </div>
    </article>
  );
}

function NewsLead({ p, onOpen }) {
  const first = Array.isArray(p.body) ? p.body[0] : '';
  return (
    <article className="news-lead">
      <div className="news-lead-media"><Photo p={p} />{p.tag && <span className="tag">{p.tag}</span>}</div>
      <div className="news-lead-body">
        <div className="news-lead-kicker"><span className="news-lead-label">Latest</span><DateTag p={p} className="news-date" /></div>
        <h2 className="news-lead-title"><ReadLink p={p} onOpen={onOpen}>{p.title}</ReadLink></h2>
        <p className="news-lead-summary">{p.summary}</p>
        {first && first !== p.summary && <p className="news-lead-excerpt">{first}</p>}
        <ReadLink p={p} onOpen={onOpen} className="btn news-lead-btn">Read the full story<span aria-hidden="true"> →</span></ReadLink>
      </div>
    </article>
  );
}

/* the pop-up, plus opening from #news-<slug> */
function useNewsModal(posts) {
  const [open, setOpen] = useState(null);
  const openPost = (p, setHash) => {
    if (setHash) history.replaceState(history.state, '', '#news-' + p.id);
    setOpen(p);
  };
  useEffect(() => {
    const fromHash = () => {
      const m = location.hash.match(/^#news-(.+)$/);
      const p = m && posts.find(x => x.id === decodeURIComponent(m[1]));
      if (p) setOpen(p);
    };
    fromHash();
    addEventListener('hashchange', fromHash);
    return () => removeEventListener('hashchange', fromHash);
  }, [posts]);
  const modal = <NewsModal post={open} onClose={() => setOpen(null)} />;
  return [openPost, modal];
}

function NewsModal({ post, onClose }) {
  const ref = useRef(null);
  const [copy, setCopy] = useState('Copy link');
  const [shown, setShown] = useState(0);
  const photos = post ? [{ image: post.image || '/assets/images/logo.png', caption: '', alt: post.alt || post.title || '' }, ...(post.gallery || [])] : [];
  const photo = photos[Math.min(shown, photos.length - 1)];
  const step = by => setShown(i => (i + by + photos.length) % photos.length);
  useEffect(() => setShown(0), [post]);
  useEffect(() => {
    const d = ref.current;
    if (!d) return;
    if (post && !d.open) { d.showModal(); d.scrollTop = 0; }
    if (!post && d.open) d.close();
  }, [post]);
  const closed = () => {
    if (location.hash.startsWith('#news-')) history.replaceState(history.state, '', location.pathname + location.search);
    onClose();
  };
  const copyLink = async () => {
    try { await navigator.clipboard.writeText(location.href); setCopy('Link copied'); } catch (e) { setCopy('Copy the address bar link'); }
    setTimeout(() => setCopy('Copy link'), 2000);
  };
  const paras = post ? (Array.isArray(post.body) ? post.body : [post.body || post.summary || '']).filter(Boolean) : [];
  return (
    <dialog ref={ref} className="news-modal" aria-labelledby="newsModalTitle" onClose={closed}
      onClick={e => { if (e.target === ref.current) ref.current.close(); }}
      onKeyDown={e => {
        if (photos.length < 2 || e.target.closest('input, textarea')) return;
        if (e.key === 'ArrowLeft') { e.preventDefault(); step(-1); }
        if (e.key === 'ArrowRight') { e.preventDefault(); step(1); }
      }}>
      {post && <>
        <button className="news-close" type="button" aria-label="Close news" onClick={() => ref.current.close()}>×</button>
        <div className="nm-media">
          <img className="nm-img" src={photo.image} alt={photo.alt ?? photo.caption ?? ''} />
          {photos.length > 1 && <>
            <button className="nm-nav nm-prev" type="button" aria-label="Previous photo" onClick={() => step(-1)}>‹</button>
            <button className="nm-nav nm-next" type="button" aria-label="Next photo" onClick={() => step(1)}>›</button>
            <span className="nm-count" aria-live="polite">{(shown + 1) + ' / ' + photos.length}</span>
          </>}
        </div>
        {photos.length > 1 && (
          <div className="nm-photos">
            {photo.caption && <p className="nm-caption">{photo.caption}</p>}
            <div className="nm-thumbs" role="group" aria-label="Photos">
              {photos.map((ph, i) => (
                <button key={ph.image + i} type="button" className="nm-thumb" aria-label={'Photo ' + (i + 1)} aria-pressed={i === shown} onClick={() => setShown(i)}>
                  <img src={ph.image} alt="" loading="lazy" />
                </button>
              ))}
            </div>
          </div>
        )}
        <div className="nm-content">
          <div className="nm-meta">{post.tag && <span className="tag nm-tag">{post.tag}</span>}<DateTag p={post} className="nm-date" /></div>
          <h3 id="newsModalTitle" className="nm-title">{post.title}</h3>
          <div className="nm-text">{paras.map((t, i) => <p key={i}>{t}</p>)}</div>
          <div className="nm-actions"><button className="nm-copy" type="button" onClick={copyLink}>{copy}</button></div>
        </div>
      </>}
    </dialog>
  );
}

/* Home page: featured post + 3 latest */
export function HomeNews({ posts = [] }) {
  const [openPost, modal] = useNewsModal(posts);
  if (!posts.length) return <p className="news-empty">News from the club will appear here soon.</p>;
  const rest = posts.slice(1, 4);
  return (
    <>
      <div className={'news-feature' + (rest.length ? '' : ' is-single')}>
        <NewsCard p={posts[0]} onOpen={openPost} extra="news-feat" />
        {rest.length > 0 && <div className="news-side">{rest.map(p => <NewsMini key={p.id} p={p} onOpen={openPost} />)}</div>}
      </div>
      {modal}
    </>
  );
}

/* News page: archive */
export function NewsArchive({ posts = [], pageSize = 9 }) {
  const [openPost, modal] = useNewsModal(posts);
  const [topic, setTopic] = useState('All');
  const [input, setInput] = useState('');
  const [query, setQuery] = useState('');
  const [shown, setShown] = useState(pageSize);
  const grid = useRef(null);
  const focusFrom = useRef(null);

  useEffect(() => {
    const t = setTimeout(() => { setQuery(input.trim().toLowerCase()); setShown(pageSize); }, 150);
    return () => clearTimeout(t);
  }, [input, pageSize]);

  const topics = useMemo(() => ['All', ...new Set(posts.map(p => p.tag).filter(Boolean))], [posts]);
  const list = posts.filter(p => {
    if (topic !== 'All' && p.tag !== topic) return false;
    if (!query) return true;
    return [p.title, p.summary, p.tag, ...(Array.isArray(p.body) ? p.body : [p.body])].join(' ').toLowerCase().includes(query);
  });
  const useLead = topic === 'All' && !query && list.length > 1;
  const rest = useLead ? list.slice(1) : list;
  const visible = rest.slice(0, shown);
  const showing = Math.min(shown, rest.length) + (useLead ? 1 : 0);

  useEffect(() => {
    if (focusFrom.current == null || !grid.current) return;
    const link = grid.current.children[focusFrom.current]?.querySelector('a');
    if (link) link.focus({ preventScroll: true });
    focusFrom.current = null;
  }, [shown]);

  const reset = () => { setTopic('All'); setInput(''); setQuery(''); setShown(pageSize); };
  const count = list.length
    ? (showing < list.length ? 'Showing ' + showing + ' of ' : '') + list.length + (list.length === 1 ? ' post' : ' posts') +
      (topic !== 'All' ? ' in ' + topic : '') + (query ? ' matching “' + query + '”' : '')
    : '';

  return (
    <>
      <div className="news-toolbar">
        <div className="news-filters" role="group" aria-label="Filter news by topic" hidden={topics.length < 3}>
          {topics.map(t => (
            <button key={t} className="news-chip" type="button" data-topic={t} aria-pressed={t === topic}
              onClick={() => { setTopic(t); setShown(pageSize); }}>{t}</button>
          ))}
        </div>
        <label className="news-search"><span className="sr-only">Search news</span>
          <input type="search" placeholder="Search news" autoComplete="off" value={input} onChange={e => setInput(e.target.value)} />
        </label>
      </div>
      <p className="news-count" aria-live="polite">{count}</p>
      <div className="news-lead-wrap">{useLead && <NewsLead p={list[0]} onOpen={openPost} />}</div>
      <div className="cards news-grid" ref={grid} hidden={!visible.length && list.length > 0}>
        {visible.map(p => <NewsCard key={p.id} p={p} onOpen={openPost} />)}
        {!list.length && (
          <div className="news-empty">
            <p>{posts.length ? 'No news matches your search.' : 'News from the club will appear here soon.'}</p>
            {posts.length > 0 && <button className="btn" type="button" onClick={reset}>Show all news</button>}
          </div>
        )}
      </div>
      <div className="news-more">
        <button className="btn news-loadmore" type="button" hidden={shown >= rest.length}
          onClick={() => { focusFrom.current = shown; setShown(s => s + pageSize); }}>Load more news</button>
      </div>
      {modal}
    </>
  );
}
