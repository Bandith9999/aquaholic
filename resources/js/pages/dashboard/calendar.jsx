import DashboardLayout from '@/layouts/dashboard-layout';
import { CalendarView } from '@/components/dashboard/calendar-view';

export default function Calendar(props) {
  return <CalendarView {...props} path="/dashboard/calendar" />;
}

Calendar.layout = page => <DashboardLayout title="Calendar">{page}</DashboardLayout>;
