import { Head } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import Booking from '@/components/booking';

export default function Book({ booking }) {
  return (
    <>
      <Head title="Book a Lesson | Aquaholic Swim Club" />
      <section className="page-hero"><div className="container"><div className="breadcrumbs">Aquaholic / Book a lesson</div><h1>Book a lesson.</h1><p>Pick a time and coach, then send your request.</p></div></section>
      <section className="section booking-sec"><div className="container">
        <Booking {...booking} />
      </div></section>
    </>
  );
}

Book.layout = page => <SiteLayout>{page}</SiteLayout>;
