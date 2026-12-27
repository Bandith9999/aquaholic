/* Dashboard: an admin or coach adds or edits a user's swimmer. */
import { useForm } from '@inertiajs/react';
import { Field, TextInput } from '@/components/dashboard/fields';

function LevelSelect({ value, levels, onChange }) {
  return (
    <select value={value} onChange={e => onChange(e.target.value)}>
      <option value="">Not sure yet</option>
      {levels.map(l => <option key={l} value={l}>{l}</option>)}
    </select>
  );
}

/* bookedAs: the name of a new swimmer a parent booked for; their lessons are added to the swimmer. isForOwner: the parent booked for themselves. age: what the parent typed.
   path: where to save. owner: the account owner's name. ownerTaken: the owner is already a swimmer. customer: the parent account's id. */
export function SwimmerForm({ path, swimmer, owner, ownerTaken, customer, levels, bookedAs = '', isForOwner = false, age = '', onDone }) {
  const canBeOwner = !ownerTaken || !!swimmer?.is_owner;
  const labels = ['Account owner', 'Their child'];
  const form = useForm({ is_owner: swimmer?.is_owner ?? (canBeOwner && isForOwner), name: swimmer?.name || bookedAs, age: swimmer?.age ?? String(age || '').match(/\d+/)?.[0] ?? '', start_level: swimmer?.start_level || '', current_level: swimmer?.current_level || '', notes: swimmer?.notes || '', customer, booked_as: bookedAs || null });
  // choosing the owner fills in their name; choosing a child clears it again
  const setOwner = is => form.setData(d => ({ ...d, is_owner: is, name: is ? d.name || owner : d.name === owner ? '' : d.name }));
  // a new swimmer is still at the level they start at
  const setStart = level => form.setData(d => ({ ...d, start_level: level, current_level: d.current_level === d.start_level ? level : d.current_level }));
  const submit = e => {
    e.preventDefault();
    const options = { preserveScroll: true, onSuccess: onDone };
    swimmer ? form.put(`${path}/${swimmer.id}`, options) : form.post(path, options);
  };
  return (
    <form className="sw-form" onSubmit={submit}>
      {canBeOwner && (
        <fieldset className="bd-choice">
          <legend className="df-label">Who is swimming?</legend>
          <div className="bd-pills">{[true, false].map((is, i) => (
            <label key={labels[i]}><input type="radio" name="is_owner" checked={form.data.is_owner === is} onChange={() => setOwner(is)} /><span>{labels[i]}</span></label>
          ))}</div>
          {form.errors.is_owner && <small className="df-error">{form.errors.is_owner}</small>}
        </fieldset>
      )}
      <Field label="Name" error={form.errors.name || form.errors.customer}><TextInput form={form} name="name" required maxLength={120} autoFocus /></Field>
      <Field label="Age (optional)" error={form.errors.age}><TextInput form={form} name="age" type="number" inputMode="numeric" min={0} max={110} /></Field>
      <Field label="Progress: started at" error={form.errors.start_level}>
        <LevelSelect value={form.data.start_level} levels={levels} onChange={setStart} />
      </Field>
      <Field label="Progress: now at" error={form.errors.current_level}>
        <LevelSelect value={form.data.current_level} levels={levels} onChange={level => form.setData('current_level', level)} />
      </Field>
      <Field label="Notes for staff (optional)" error={form.errors.notes}><TextInput form={form} name="notes" maxLength={1000} placeholder="Goals or anything the coach should know" /></Field>
      <div className="sw-actions">
        <button type="submit" className="d-btn" disabled={form.processing}>Save swimmer</button>
        <button type="button" className="d-btn ghost" onClick={onDone}>Cancel</button>
      </div>
    </form>
  );
}
