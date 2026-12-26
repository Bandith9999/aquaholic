import { Head, Link, usePage } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { TelegramIcon } from '@/components/icons';

const GoogleLogo = () => (
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.5 5.5 0 0 1-2.4 3.6v3h3.9c2.2-2.1 3.5-5.1 3.5-8.8z" />
    <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3a7.2 7.2 0 0 1-10.8-3.8h-4v3.1A12 12 0 0 0 12 24z" />
    <path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6h-4a12 12 0 0 0 0 10.8z" />
    <path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8L20 3.2A12 12 0 0 0 1.3 6.6l4 3.1A7.2 7.2 0 0 1 12 4.8z" />
  </svg>
);
const BUTTONS = { google: ['Continue with Google', GoogleLogo], telegram: ['Continue with Telegram', TelegramIcon] };

export default function SignIn() {
  const { errors, account } = usePage().props;
  const providers = account?.providers || [];
  return (
    <section className="section acc-sec">
      <Head title="Sign in | Aquaholic Swim Club" />
      <div className="acc-card">
        <h1>Sign in or sign up</h1>
        <p>See your lessons and book faster.</p>
        {errors.sign_in && <p className="acc-error" role="alert">{errors.sign_in}</p>}
        {/* plain links: these leave the site */}
        {providers.map(id => {
          const [label, Icon] = BUTTONS[id];
          return <a key={id} className={'acc-provider is-' + id} href={`/sign-in/${id}`}><Icon /><span>{label}</span></a>;
        })}
        {!providers.length && <p className="acc-error">Sign in is not available yet.</p>}
        <p className="acc-note"><Link href="/book">Book without an account</Link></p>
      </div>
    </section>
  );
}

SignIn.layout = page => <SiteLayout>{page}</SiteLayout>;
