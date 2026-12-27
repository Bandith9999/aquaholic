import { usePage } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CalendarView } from '@/components/dashboard/calendar-view';
import { CoachHours } from '@/components/dashboard/coach-hours';

export default function CoachSchedule({ coach, weekdays, calendar, timeOff }) {
  return (
    <>
      <CalendarView {...calendar} path={`/dashboard/coaches/${coach.slug}/schedule`} ownCoach />
      <CoachHours {...{ coach, weekdays, timeOff }} hours={calendar.hours} />
    </>
  );
}

function ScheduleLayout({ children }) {
  const { auth, coach } = usePage().props;
  return <DashboardLayout title={auth.user.coach?.slug === coach.slug ? 'My schedule' : 'Schedule: ' + coach.name}>{children}</DashboardLayout>;
}

CoachSchedule.layout = page => <ScheduleLayout>{page}</ScheduleLayout>;
