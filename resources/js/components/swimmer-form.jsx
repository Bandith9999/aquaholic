/* Add or edit a swimmer: used on the user's own page and by staff in the dashboard. */
import { useForm } from '@inertiajs/react';
import { Field, TextInput } from '@/components/dashboard/fields';

/* path: where to save. owner: the account owner's name. ownerTaken: the owner is already a swimmer.
   customer: the user account's id, when staff add a swimmer for them. */
export function SwimmerForm({ path, swimmer, owner, ownerTaken, customer, levels, onDone }) {
  const canBeOwner = !ownerTaken || !!swimmer?.is_owner;
  const labels = customer ? ['Account owner', 'Their child'] : ['Me', 'My child'];
  const form = useForm({ is_owner: swimmer?.is_owner ?? false, name: swimmer?.name || '', birth_year: swimmer?.birth_year || '', level: swimmer?.level || '', notes: swimmer?.notes || '', ...(customer ? { customer } : {}) });
  // choosing the owner fills in their name; choosing a child clears it again
  const setOwner = is => form.setData(d => ({ ...d, is_owner: is, name: is ? d.name || owner : d.name === owner ? '' : d.name }));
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
      <Field label="Birth year (optional)" error={form.errors.birth_year}><TextInput form={form} name="birth_year" type="number" inputMode="numeric" min={1920} max={new Date().getFullYear()} /></Field>
      <Field label="Level (optional)" error={form.errors.level}>
        <select value={form.data.level} onChange={e => form.setData('level', e.target.value)}>
          <option value="">Not sure yet</option>
          {levels.map(l => <option key={l} value={l}>{l}</option>)}
        </select>
      </Field>
      <Field label="Notes (optional)" error={form.errors.notes}><TextInput form={form} name="notes" maxLength={1000} placeholder="Goals or anything the coach should know" /></Field>
      <div className="sw-actions">
        <button type="submit" className="d-btn" disabled={form.processing}>Save swimmer</button>
        <button type="button" className="d-btn ghost" onClick={onDone}>Cancel</button>
      </div>
    </form>
  );
}
