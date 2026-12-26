/* Small form building blocks for the dashboard. */
import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export function Field({ label, error, hint, children, className = '' }) {
  return (
    <label className={'df ' + className}>
      <span className="df-label">{label}</span>
      {children}
      {hint && <small className="df-hint">{hint}</small>}
      {error && <small className="df-error">{error}</small>}
    </label>
  );
}

export function TextInput({ form, name, ...rest }) {
  return <input value={form.data[name] ?? ''} onChange={e => form.setData(name, e.target.value)} {...rest} />;
}

/* An editable list of short lines (experience, qualifications …) */
export function ListEditor({ label, items, onChange, placeholder, error, multiline }) {
  const set = (i, v) => onChange(items.map((x, j) => (j === i ? v : x)));
  const remove = i => onChange(items.filter((_, j) => j !== i));
  const Input = multiline ? 'textarea' : 'input';
  return (
    <div className="df">
      <span className="df-label">{label}</span>
      <div className="list-editor">
        {items.map((v, i) => (
          <div className="le-row" key={i}>
            <Input value={v} placeholder={placeholder} rows={multiline ? 3 : undefined} onChange={e => set(i, e.target.value)} />
            <button type="button" className="d-btn ghost small" aria-label="Remove" onClick={() => remove(i)}>Remove</button>
          </div>
        ))}
        <button type="button" className="d-btn ghost small" onClick={() => onChange([...items, ''])}>+ Add</button>
      </div>
      {error && <small className="df-error">{error}</small>}
    </div>
  );
}

/* Choose an image file and preview it */
export function ImagePicker({ label, current, file, onFile, onRemove, removed, error, wide }) {
  const [preview, setPreview] = useState(null);
  useEffect(() => {
    if (!file) { setPreview(null); return; }
    const u = URL.createObjectURL(file);
    setPreview(u);
    return () => URL.revokeObjectURL(u);
  }, [file]);
  const shown = preview || (removed ? null : current);
  return (
    <div className="df">
      <span className="df-label">{label}</span>
      <div className={'img-pick' + (wide ? ' wide' : '')}>
        <div className="img-pick-frame">{shown ? <img src={shown} alt="" /> : <span>No image</span>}</div>
        <div className="img-pick-actions">
          <label className="d-btn ghost small">Choose image<input type="file" accept="image/jpeg,image/png,image/webp" hidden onChange={e => onFile(e.target.files[0] || null)} /></label>
          {shown && onRemove && <button type="button" className="d-btn ghost small danger" onClick={onRemove}>Remove</button>}
        </div>
      </div>
      <small className="df-hint">JPG, PNG or WebP, up to 8 MB.</small>
      {error && <small className="df-error">{error}</small>}
    </div>
  );
}

/* A list of photos with a caption or title each: saved ones (items) and new uploads (newItems). */
export function ImageList({ name, label, items, newItems, textKey, onItems, onNew, errors }) {
  return (
    <div className="df">
      <span className="df-label">{label}</span>
      <div className="thumb-grid">
        {items.map((it, i) => (
          <div className="thumb" key={it.image}>
            <img src={it.image} alt="" />
            <input value={it[textKey] || ''} placeholder={textKey === 'title' ? 'Certificate name' : 'Caption'}
              onChange={e => onItems(items.map((x, j) => (j === i ? { ...x, [textKey]: e.target.value } : x)))} />
            <button type="button" className="d-btn ghost small danger" onClick={() => onItems(items.filter((_, j) => j !== i))}>Remove</button>
          </div>
        ))}
        {newItems.map((it, i) => (
          <div className="thumb is-new" key={'n' + i}>
            <img src={URL.createObjectURL(it.file)} alt="" />
            <input value={it[textKey] || ''} placeholder={textKey === 'title' ? 'Certificate name' : 'Caption'}
              onChange={e => onNew(newItems.map((x, j) => (j === i ? { ...x, [textKey]: e.target.value } : x)))} />
            <button type="button" className="d-btn ghost small danger" onClick={() => onNew(newItems.filter((_, j) => j !== i))}>Remove</button>
          </div>
        ))}
        <label className="thumb add">+ Add images
          <input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden
            onChange={e => { onNew([...newItems, ...[...e.target.files].map(file => ({ file, [textKey]: '' }))]); e.target.value = ''; }} />
        </label>
      </div>
      {Object.entries(errors).filter(([k]) => k.startsWith('new_' + name)).slice(0, 1).map(([k, v]) => <small key={k} className="df-error">{v}</small>)}
    </div>
  );
}

/* Photos in order: saved ones ({ image }) and new uploads ({ file }). With mainLabel, the first is the main photo;
   without it, photos can be moved to change their order (e.g. the home slideshow). */
export function PhotoGrid({ label, photos, onChange, error, mainLabel = 'Main photo', hint = 'JPG, PNG or WebP, up to 8 MB each. The main photo shows on the news cards.' }) {
  const [previews, setPreviews] = useState(() => new Map());
  useEffect(() => {
    const next = new Map();
    photos.forEach(p => { if (p.file) next.set(p.file, previews.get(p.file) || URL.createObjectURL(p.file)); });
    previews.forEach((url, file) => { if (!next.has(file)) URL.revokeObjectURL(url); });
    setPreviews(next);
  }, [photos]); // eslint-disable-line react-hooks/exhaustive-deps
  const src = p => (p.file ? previews.get(p.file) : p.image);
  const makeMain = i => onChange([photos[i], ...photos.filter((_, j) => j !== i)]);
  const moveEarlier = i => onChange(photos.map((p, j) => (j === i - 1 ? photos[i] : j === i ? photos[i - 1] : p)));
  const remove = i => onChange(photos.filter((_, j) => j !== i));

  return (
    <div className="df">
      {label && <span className="df-label">{label}</span>}
      <div className="thumb-grid photo-grid">
        {photos.map((p, i) => (
          <div className={'thumb' + (mainLabel && i === 0 ? ' is-main' : '')} key={p.file ? 'new-' + i + p.file.name : p.image + i}>
            <div className="thumb-img">
              {src(p) && <img src={src(p)} alt="" />}
              {mainLabel && i === 0 && <span className="thumb-badge">{mainLabel}</span>}
              {!mainLabel && <span className="thumb-badge">{i + 1}</span>}
            </div>
            <div className="thumb-actions">
              {i > 0 && (mainLabel
                ? <button type="button" className="d-btn ghost small" onClick={() => makeMain(i)}>Make main</button>
                : <button type="button" className="d-btn ghost small" onClick={() => moveEarlier(i)} aria-label={'Move picture ' + (i + 1) + ' earlier'}>← Move</button>)}
              <button type="button" className="d-btn ghost small danger" onClick={() => remove(i)}>Remove</button>
            </div>
          </div>
        ))}
        <label className="thumb add">+ Add images
          <input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden
            onChange={e => { onChange([...photos, ...[...e.target.files].map(file => ({ file }))]); e.target.value = ''; }} />
        </label>
      </div>
      {hint && <small className="df-hint">{hint}</small>}
      {error && <small className="df-error">{error}</small>}
    </div>
  );
}

/* Laravel paginator links */
export function Pager({ links }) {
  if (!links || links.length <= 3) return null;
  return (
    <nav className="pager" aria-label="Pages">
      {links.map((l, i) => l.url
        ? <Link key={i} href={l.url} preserveScroll className={l.active ? 'active' : undefined} dangerouslySetInnerHTML={{ __html: l.label }} />
        : <span key={i} dangerouslySetInnerHTML={{ __html: l.label }} />)}
    </nav>
  );
}

export const fmtDay = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
/* without the weekday: 26 Dec 2026 */
export const fmtDate = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
