import { useForm, usePage } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Field, ImagePicker, ListEditor } from '@/components/dashboard/fields';

/* Each list on the profile: certificates (title) or gallery (caption). New ones are uploaded with the form. */
function ImageList({ label, items, newItems, textKey, onItems, onNew, errors }) {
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
      {Object.entries(errors).filter(([k]) => k.startsWith('new_')).slice(0, 1).map(([k, v]) => <small key={k} className="df-error">{v}</small>)}
    </div>
  );
}

export default function CoachProfile({ coach }) {
  const { auth } = usePage().props;
  const isAdmin = auth.user.role === 'admin';
  const form = useForm({
    name: coach.name, role: coach.role,
    bio: coach.bio.length ? coach.bio : [''],
    experience: coach.experience, background: coach.background, qualifications: coach.qualifications,
    face: coach.face || { x: 50, y: 35, zoom: 1.4 },
    cover_focus: coach.coverFocus || { x: 50, y: 30 },
    photo_file: null, remove_photo: false, cover_file: null, remove_cover: false,
    certificates: coach.certificates, gallery: coach.gallery, new_certificates: [], new_gallery: [],
    ...(isAdmin ? { is_active: coach.isActive, sort_order: coach.sortOrder } : {}),
  });
  const d = form.data;
  const set = (k, v) => form.setData(k, v);
  const submit = e => {
    e.preventDefault();
    form.post(`/dashboard/coaches/${coach.id}/profile`, {
      forceFormData: true, preserveScroll: true,
      onSuccess: page => form.setData(f => ({ ...f, certificates: page.props.coach.certificates, gallery: page.props.coach.gallery, photo_file: null, cover_file: null, remove_photo: false, remove_cover: false, new_certificates: [], new_gallery: [] })),
    });
  };
  const photoUrl = d.photo_file ? URL.createObjectURL(d.photo_file) : d.remove_photo ? null : coach.photo;
  const coverUrl = d.cover_file ? URL.createObjectURL(d.cover_file) : d.remove_cover ? null : coach.cover;

  return (
    <form className="dash-form" onSubmit={submit}>
      <div className="panel">
        <h2>Name and role</h2>
        <div className="df-grid">
          <Field label="Name" error={form.errors.name}><input value={d.name} onChange={e => set('name', e.target.value)} required /></Field>
          <Field label="Role" hint="e.g. Swimming coach, Founder" error={form.errors.role}><input value={d.role} onChange={e => set('role', e.target.value)} required /></Field>
        </div>
        {isAdmin && (
          <div className="df-grid">
            <label className="df-check"><input type="checkbox" checked={d.is_active} onChange={e => set('is_active', e.target.checked)} /> Show on the website</label>
            <Field label="Order on the Coaches page" hint="Lower numbers come first"><input type="number" min="0" value={d.sort_order} onChange={e => set('sort_order', e.target.value)} /></Field>
          </div>
        )}
      </div>

      <div className="panel">
        <h2>Photos</h2>
        <div className="df-grid">
          <div>
            <ImagePicker label="Profile photo (portrait)" current={coach.photo} file={d.photo_file} removed={d.remove_photo} error={form.errors.photo_file}
              onFile={f => form.setData(x => ({ ...x, photo_file: f, remove_photo: false }))}
              onRemove={() => form.setData(x => ({ ...x, photo_file: null, remove_photo: true }))} />
            {photoUrl && (
              <div className="face-tool">
                <span className="face-preview" style={{ '--fx': d.face.x + '%', '--fy': d.face.y + '%', '--zoom': d.face.zoom }}>
                  <img src={photoUrl} alt="" style={{ objectPosition: d.face.x + '% ' + d.face.y + '%' }} />
                </span>
                <div className="face-sliders">
                  <small>Move the sliders until the face is in the middle of the circle.</small>
                  <label>Left / right<input type="range" min="0" max="100" value={d.face.x} onChange={e => set('face', { ...d.face, x: +e.target.value })} /></label>
                  <label>Up / down<input type="range" min="0" max="100" value={d.face.y} onChange={e => set('face', { ...d.face, y: +e.target.value })} /></label>
                  <label>Zoom<input type="range" min="1" max="3" step="0.1" value={d.face.zoom} onChange={e => set('face', { ...d.face, zoom: +e.target.value })} /></label>
                </div>
              </div>
            )}
          </div>
          <div>
            <ImagePicker wide label="Cover photo (wide, top of the profile)" current={coach.cover} file={d.cover_file} removed={d.remove_cover} error={form.errors.cover_file}
              onFile={f => form.setData(x => ({ ...x, cover_file: f, remove_cover: false }))}
              onRemove={() => form.setData(x => ({ ...x, cover_file: null, remove_cover: true }))} />
            {coverUrl && (
              <div className="face-sliders">
                <small>Which part of the cover stays in view:</small>
                <label>Left / right<input type="range" min="0" max="100" value={d.cover_focus.x} onChange={e => set('cover_focus', { ...d.cover_focus, x: +e.target.value })} /></label>
                <label>Up / down<input type="range" min="0" max="100" value={d.cover_focus.y} onChange={e => set('cover_focus', { ...d.cover_focus, y: +e.target.value })} /></label>
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="panel">
        <h2>About</h2>
        <ListEditor multiline label="About me (one or two short paragraphs)" items={d.bio} onChange={v => set('bio', v)} placeholder="e.g. Teaches children and adult beginners." />
        <div className="df-grid three">
          <ListEditor label="Experience" items={d.experience} onChange={v => set('experience', v)} placeholder="e.g. 5 years teaching children" />
          <ListEditor label="Background" items={d.background} onChange={v => set('background', v)} placeholder="e.g. Former competitive swimmer" />
          <ListEditor label="Qualifications" items={d.qualifications} onChange={v => set('qualifications', v)} placeholder="e.g. Lifeguard certificate" />
        </div>
      </div>

      <div className="panel">
        <h2>Certificates and photos</h2>
        <ImageList label="Certificates" textKey="title" items={d.certificates} newItems={d.new_certificates}
          onItems={v => set('certificates', v)} onNew={v => set('new_certificates', v)} errors={form.errors} />
        <ImageList label="In action (photos at lessons and events)" textKey="caption" items={d.gallery} newItems={d.new_gallery}
          onItems={v => set('gallery', v)} onNew={v => set('new_gallery', v)} errors={form.errors} />
      </div>

      <div className="form-bar">
        {form.isDirty && <span className="muted">Unsaved changes</span>}
        {form.progress && <progress value={form.progress.percentage} max="100" />}
        <a className="d-btn ghost" href={`/coaches#coach-${coach.id}`} target="_blank" rel="noopener">Preview on website ↗</a>
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save profile'}</button>
      </div>
    </form>
  );
}

CoachProfile.layout = page => <DashboardLayout title={'Profile: ' + (page.props?.coach?.name ?? '')}>{page}</DashboardLayout>;
