/* Fields of the website page editor (Dashboard → Website pages). The field types come from config/site-content.php. */
import { useEffect, useState } from 'react';
import { PhotoGrid } from '@/components/dashboard/fields';

const TRANSLATED = ['text', 'textarea', 'lines'];

/* Khmer the website shows today for an English text (from public/assets/js/i18n.js) */
const khmerOf = en => (typeof window !== 'undefined' && window.AQUA_KM_OF ? window.AQUA_KM_OF(en) || '' : '');
const khmerLines = en => {
  const lines = en.split('\n');
  const km = lines.map(line => (line.trim() ? khmerOf(line.trim()) : ''));
  return km.some(Boolean) ? km.join('\n') : '';
};

/* Saved values → form values: text gets its current Khmer, pictures become { image } entries */
export function toFormValue(field, value) {
  if (TRANSLATED.includes(field.type)) {
    const en = value?.en || '';
    return { en, km: value?.km || (field.type === 'lines' ? khmerLines(en) : khmerOf(en)) };
  }
  if (field.type === 'image') return value ? { image: value } : {};
  if (field.type === 'images') return (value || []).map(image => ({ image }));
  if (field.type === 'list') return (value || []).map(item => Object.fromEntries(field.fields.map(sub => [sub.key, toFormValue(sub, item[sub.key])])));
  return value ?? '';
}

export function toFormContent(sections, content) {
  return Object.fromEntries(sections.map(section => [section.key,
    Object.fromEntries(section.fields.map(field => [field.key, toFormValue(field, content[section.key]?.[field.key])]))]));
}

function emptyValue(field) {
  if (TRANSLATED.includes(field.type)) return { en: '', km: '' };
  if (field.type === 'image') return {};
  if (field.type === 'images' || field.type === 'list') return [];
  return '';
}

function Bilingual({ field, value, onChange, error }) {
  const multi = field.type !== 'text';
  const rows = field.type === 'lines' ? Math.max(3, (value.en.match(/\n/g) || []).length + 1) : 4;
  const input = lang => (multi
    ? <textarea rows={rows} value={value[lang]} onChange={e => onChange({ ...value, [lang]: e.target.value })} lang={lang} />
    : <input value={value[lang]} onChange={e => onChange({ ...value, [lang]: e.target.value })} lang={lang} />);
  return (
    <div className="df cf-field">
      <span className="df-label">{field.label}</span>
      <div className="cf-langs">
        <label className="cf-lang"><span className="cf-lang-tag">English</span>{input('en')}</label>
        <label className="cf-lang"><span className="cf-lang-tag" lang="km">ខ្មែរ</span>{input('km')}</label>
      </div>
      {field.type === 'lines' && <small className="df-hint">One item per line. Keep the Khmer lines in the same order as the English.</small>}
      {error && <small className="df-error">{error}</small>}
    </div>
  );
}

function Picture({ field, value, onChange, error }) {
  const [preview, setPreview] = useState(null);
  useEffect(() => {
    if (!value.file) { setPreview(null); return; }
    const url = URL.createObjectURL(value.file);
    setPreview(url);
    return () => URL.revokeObjectURL(url);
  }, [value.file]);
  const shown = preview || value.image;
  return (
    <div className="df cf-field">
      <span className="df-label">{field.label}</span>
      <div className="img-pick wide">
        <div className="img-pick-frame">{shown ? <img src={shown} alt="" /> : <span>No picture</span>}</div>
        <div className="img-pick-actions">
          <label className="d-btn ghost small">{shown ? 'Change picture' : 'Choose picture'}
            <input type="file" accept="image/jpeg,image/png,image/webp" hidden onChange={e => { if (e.target.files[0]) onChange({ file: e.target.files[0] }); e.target.value = ''; }} />
          </label>
          {shown && <button type="button" className="d-btn ghost small danger" onClick={() => onChange({})}>Remove</button>}
        </div>
      </div>
      <small className="df-hint">JPG, PNG or WebP, up to 8 MB.</small>
      {error && <small className="df-error">{error}</small>}
    </div>
  );
}

function List({ field, value, onChange, errors, path }) {
  const item = field.item || 'item';
  const move = (i, by) => {
    const next = [...value];
    [next[i], next[i + by]] = [next[i + by], next[i]];
    onChange(next);
  };
  return (
    <div className="df cf-field">
      <span className="df-label">{field.label}</span>
      <div className="cf-list">
        {value.map((row, i) => (
          <div className="cf-item" key={i}>
            <div className="cf-item-head">
              <b>{item.charAt(0).toUpperCase() + item.slice(1) + ' ' + (i + 1)}</b>
              <div className="cf-item-tools">
                <button type="button" className="d-btn ghost small" disabled={i === 0} onClick={() => move(i, -1)} aria-label={'Move ' + item + ' ' + (i + 1) + ' up'}>↑</button>
                <button type="button" className="d-btn ghost small" disabled={i === value.length - 1} onClick={() => move(i, 1)} aria-label={'Move ' + item + ' ' + (i + 1) + ' down'}>↓</button>
                <button type="button" className="d-btn ghost small danger" onClick={() => onChange(value.filter((_, j) => j !== i))}>Remove</button>
              </div>
            </div>
            {field.fields.map(sub => (
              <ContentField key={sub.key} field={sub} value={row[sub.key]} errors={errors} path={path + '.' + i + '.' + sub.key}
                onChange={v => onChange(value.map((r, j) => (j === i ? { ...r, [sub.key]: v } : r)))} />
            ))}
          </div>
        ))}
        <button type="button" className="d-btn ghost cf-add" onClick={() => onChange([...value, Object.fromEntries(field.fields.map(sub => [sub.key, emptyValue(sub)]))])}>+ Add {item}</button>
      </div>
    </div>
  );
}

export function ContentField({ field, value, onChange, errors, path }) {
  const error = errors[path];
  if (TRANSLATED.includes(field.type)) return <Bilingual field={field} value={value} onChange={onChange} error={error} />;
  if (field.type === 'image') return <Picture field={field} value={value} onChange={onChange} error={error} />;
  if (field.type === 'images') {
    const nested = Object.entries(errors).find(([k]) => k.startsWith(path + '.'))?.[1];
    return <PhotoGrid label={field.label} photos={value} onChange={onChange} error={error || nested} mainLabel={null}
      hint="JPG, PNG or WebP, up to 8 MB each. The pictures show in this order." />;
  }
  if (field.type === 'list') return <List field={field} value={value} onChange={onChange} errors={errors} path={path} />;
  return (
    <label className="df cf-field"><span className="df-label">{field.label}</span>
      <input type={field.type === 'url' ? 'url' : 'text'} value={value} onChange={e => onChange(e.target.value)} placeholder={field.type === 'url' ? 'https://' : undefined} />
      {error && <small className="df-error">{error}</small>}
    </label>
  );
}
