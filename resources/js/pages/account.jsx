import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useState } from 'react';
import SiteLayout from '@/layouts/site-layout';
import { AccountHead } from '@/components/account-head';
import { LessonDialog } from '@/components/lesson-dialog';
import { PayDialog } from '@/components/pay-dialog';
import { ReceiptDialog } from '@/components/receipt-dialog';
import { TelegramCard } from '@/components/telegram-card';
import { Place } from '@/components/dashboard/place';
import { fmtDate, STATUS } from '@/lib/lessons';

const REFRESH = 30000; // a lesson the club confirms shows up without reloading

function Lessons({ title, items, onOpen, onPay, onReceipt }) {
  if (!items.length) return null;
  return (
    <>
      <h2>{title}</h2>
      <ul className="acc-list">{items.map(b => {
        const mustPay = b.payment && b.payment.status !== 'review'; // then paying is the only thing to do
        return <li key={b.ref}>
          <div><b>{fmtDate(b.date)}</b><span>{b.start}</span></div>
          <div>{b.isMe ? <b>Me</b> : <b data-no-i18n>{b.swimmer}</b>}<span>{b.lesson + ' · ' + b.length + ' min'}</span></div>
          <div><b>{b.coach || 'Choosing your coach'}</b>{b.location && <span><Place location={b.location} name={b.placeName} /></span>}</div>
          <p className="acc-end">{mustPay ? <button type="button" className={'d-btn' + (b.payment.isTaken ? ' ghost' : '')} onClick={() => onPay(b.ref)}>{b.payment.isTaken ? 'Send receipt' : 'Pay to book'}</button> : <>
            <span className={'badge ' + b.status}>{b.payment ? 'Checking payment' : STATUS[b.status]}</span>
            <span className="acc-buttons">
              {b.receipt && <button type="button" className="d-btn ghost small" onClick={() => onReceipt(b)}>Receipt</button>}
              <button type="button" className="d-btn ghost small" onClick={() => onOpen(b.ref)}>Details</button>
            </span>
          </>}</p>
          {mustPay && <p className="acc-pay">{b.payment.isTaken ? 'This time was taken. Please book another time. Already paid? Send your receipt.' : 'Not booked yet. Pay to confirm this time.'}</p>}
          {b.note && <div className="acc-note"><span>Coach's note</span><p data-no-i18n>{b.note}</p></div>}
        </li>;
      })}</ul>
    </>
  );
}

export default function Account({ bookings, telegram }) {
  const [openRef, setOpenRef] = useState(null);
  usePoll(REFRESH, { only: ['bookings'] });
  const opened = bookings.find(b => b.ref === openRef);
  const [paying, setPaying] = useState(null);
  const [paid, setPaid] = useState(null); // the lesson whose receipt is open
  const isNext = b => ['unpaid', 'pending', 'confirmed'].includes(b.status) && new Date(b.endsAt) > new Date();
  return (
    <section className="section acc-sec">
      <Head title="My lessons | Aquaholic Swim Club" />
      <div className="container acc-page">
        <AccountHead />
        {telegram && !(telegram.isConnected && telegram.isOn) && <TelegramCard telegram={telegram} />}
        {!bookings.length && <p className="acc-empty">No lessons yet. Lessons you book while signed in show here.</p>}
        <Lessons title="Coming up" items={bookings.filter(isNext).reverse()} onOpen={setOpenRef} onPay={ref => setPaying(bookings.find(b => b.ref === ref).payment)} onReceipt={setPaid} />
        <Lessons title="Past and cancelled" items={bookings.filter(b => !isNext(b))} onOpen={setOpenRef} onReceipt={setPaid} />
        <Link className="d-btn acc-add" href="/book">Book a lesson</Link>
        {opened && <LessonDialog lesson={opened} onClose={() => setOpenRef(null)} />}
        {paid && <ReceiptDialog amount={paid.receipt.amount} image={paid.receipt.image} onClose={() => setPaid(null)} rows={[
          ['Paid on', <><span>{fmtDate(paid.receipt.paidAt.slice(0, 10))}</span> · {paid.receipt.paidAt.slice(11)}</>, true],
          ...(paid.receipt.number ? [['Transaction', paid.receipt.number]] : []),
          ['Swimmer', paid.isMe ? 'Me' : paid.swimmer, paid.isMe],
          ['Lesson', paid.lesson + ' · ' + paid.length + ' min', true],
          ['Date', <><span>{fmtDate(paid.date)}</span> · {paid.start}</>, true],
          ['Ref', paid.ref],
        ]} />}
        {paying && <PayDialog payment={paying} onChange={() => router.reload({ only: ['bookings'] })} onClose={() => setPaying(null)} />}
      </div>
    </section>
  );
}

Account.layout = page => <SiteLayout>{page}</SiteLayout>;
