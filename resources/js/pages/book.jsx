import { Head } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { PageHero } from '@/components/page-parts';
import Booking from '@/components/booking';

export default function Book({ booking, content }) {
  return (
    <>
      <Head title="Book a Lesson | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / Book a lesson" content={content.hero} />
      <section className="section booking-sec"><div className="container">
        <Booking {...booking} />
      </div></section>
    </>
  );
}

Book.layout = page => <SiteLayout>{page}</SiteLayout>;
