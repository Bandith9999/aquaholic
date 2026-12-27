import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { AccountHead } from '@/components/account-head';
import { Place } from '@/components/dashboard/place';

const STATUS = { pending: 'Waiting for confirmation', confirmed: 'Confirmed', done: 'Done', cancelled: 'Cancelled' };
const fmtDate = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });

function Lessons({ title, items }) {
  if (!items.length) return null;
  return (
    <>
      <h2>{title}</h2>
      <ul className="acc-list">{items.map(b => (
        <li key={b.ref}>
          <div><b>{fmtDate(b.date)}</b><span>{b.start}</span></div>
          <div>{b.isMe ? <b>Me</b> : <b data-no-i18n>{b.swimmer}</b>}<span>{b.lesson + ' · ' + b.length + ' min'}</span></div>
          <div><b>{b.coach || 'Any available coach'}</b>{b.location && <span><Place location={b.location} name={b.placeName} /></span>}</div>
          <span className={'badge ' + b.status}>{STATUS[b.status]}</span>
          {b.note && <div className="acc-note"><span>Coach's note</span><p data-no-i18n>{b.note}</p></div>}
        </li>
      ))}</ul>
    </>
  );
}

export default function Account({ bookings }) {
  const isNext = b => (b.status === 'pending' || b.status === 'confirmed') && new Date(b.endsAt) > new Date();
  return (
    <section className="section acc-sec">
      <Head title="My lessons | Aquaholic Swim Club" />
      <div className="container acc-page">
        <AccountHead />
        {!bookings.length && <p className="acc-empty">No lessons yet. Lessons you book while signed in show here.</p>}
        <Lessons title="Coming up" items={bookings.filter(isNext).reverse()} />
        <Lessons title="Past and cancelled" items={bookings.filter(b => !isNext(b))} />
        <Link className="d-btn acc-add" href="/book">Book a lesson</Link>
      </div>
    </section>
  );
}

Account.layout = page => <SiteLayout>{page}</SiteLayout>;
