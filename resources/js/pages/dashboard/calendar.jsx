import DashboardLayout from '@/layouts/dashboard-layout';
import { CalendarView } from '@/components/dashboard/calendar-view';
import { CoachHours } from '@/components/dashboard/coach-hours';

/* schedule: only when one coach is picked */
export default function Calendar({ calendar, schedule }) {
  return (
    <>
      <CalendarView {...calendar} path="/dashboard/calendar" />
      {schedule && <CoachHours key={schedule.coach.slug} {...schedule} hours={calendar.hours} />}
    </>
  );
}

Calendar.layout = page => <DashboardLayout title="Calendar">{page}</DashboardLayout>;
