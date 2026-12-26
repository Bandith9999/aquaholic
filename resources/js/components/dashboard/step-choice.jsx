/* In the lesson report: who swam (when the booking has no swimmer yet) and moving them one step up or back. */
import { Link, usePage } from '@inertiajs/react';

/* swimmers: the lesson's swimmer, or everyone on the account to choose from. moveTo: the chosen step, '' to stay. */
export function StepChoice({ swimmers, isLinked, swimmerId, onSwimmer, moveTo, onMove, customerId }) {
  const { swimLevels: levels, auth } = usePage().props;
  const swimmer = swimmers.find(s => s.id === swimmerId);
  const now = levels.indexOf(swimmer?.level);
  const shown = moveTo ? levels.indexOf(moveTo) : now;
  const options = [
    ...(now > 0 ? [[levels[now - 1], `← Back to step ${now}`]] : []),
    ['', now < 0 ? 'Not yet' : `Stay at step ${now + 1}`],
    ...(now < levels.length - 1 ? [[levels[now + 1], now < 0 ? 'Start at step 1' : `Move to step ${now + 2} →`]] : []),
  ];

  return (
    <section className="st-box">
      {!isLinked && (swimmers.length ? (
        <fieldset className="bd-choice">
          <legend className="df-label">Who swam?</legend>
          <div className="bd-pills">{swimmers.map(s => (
            <label key={s.id}><input type="radio" name="swimmer" checked={swimmerId === s.id} onChange={() => onSwimmer(s.id)} /><span>{s.name}</span></label>
          ))}</div>
        </fieldset>
      ) : <p className="st-none">This account has no swimmers yet. {auth.user.role === 'admin' ? <Link href={`/dashboard/customers/${customerId}`}>Add one</Link> : 'Ask an admin to add them.'}</p>)}

      {swimmer && (
        <fieldset className="bd-choice">
          <legend className="df-label">Swimming step</legend>
          <div className="st-now">
            <ol aria-hidden="true">{levels.map((level, i) => <li key={level} className={i === shown ? 'is-now' : i < shown ? 'is-past' : undefined}>{i < shown ? '✓' : i + 1}</li>)}</ol>
            <p aria-live="polite">{shown < 0 ? 'No step chosen yet' : levels[shown]}</p>
          </div>
          <div className="bd-pills st-move">{options.map(([level, label]) => (
            <label key={label}><input type="radio" name="step" checked={moveTo === level} onChange={() => onMove(level)} /><span>{label}</span></label>
          ))}</div>
        </fieldset>
      )}
    </section>
  );
}
