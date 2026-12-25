import { Head, Link, useForm } from '@inertiajs/react';

const ROLES = {
  admin: { label: 'Admin', intro: 'Manage bookings, enquiries, coaches, news, prices and accounts.' },
  coach: { label: 'Coach', intro: 'Update your own profile and the hours you are available to teach.' },
};

export default function Login({ as }) {
  const form = useForm({ role: ROLES[as] ? as : 'admin', email: '', password: '', remember: false });
  const submit = e => { e.preventDefault(); form.post('/login', { onFinish: () => form.reset('password') }); };
  const role = ROLES[form.data.role];

  return (
    <div className="auth-page" data-no-i18n>
      <Head title={role.label + ' login | Aquaholic'} />
      <form className="auth-card" onSubmit={submit}>
        <Link href="/" className="auth-logo" aria-label="Back to the website"><img src="/assets/images/logo.png" alt="Aquaholic Swim Club" /></Link>
        <h1>{role.label} login</h1>
        <p>{role.intro}</p>
        <div className="role-switch" role="group" aria-label="Log in as">
          {Object.entries(ROLES).map(([key, r]) => (
            <button key={key} type="button" aria-pressed={form.data.role === key} onClick={() => { form.setData('role', key); form.clearErrors(); }}>{r.label}</button>
          ))}
        </div>
        <label className="df"><span className="df-label">Email</span>
          <input type="email" autoComplete="username" required autoFocus value={form.data.email} onChange={e => form.setData('email', e.target.value)} />
          {form.errors.email && <small className="df-error">{form.errors.email}</small>}
        </label>
        <label className="df"><span className="df-label">Password</span>
          <input type="password" autoComplete="current-password" required value={form.data.password} onChange={e => form.setData('password', e.target.value)} />
          {form.errors.password && <small className="df-error">{form.errors.password}</small>}
        </label>
        <label className="df-check"><input type="checkbox" checked={form.data.remember} onChange={e => form.setData('remember', e.target.checked)} /> Keep me signed in</label>
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Logging in…' : 'Log in as ' + role.label.toLowerCase()}</button>
        <p className="auth-help">Forgot your password? Ask an admin to set a new one.</p>
        <p className="auth-help"><Link href="/">← Back to the website</Link></p>
      </form>
    </div>
  );
}
