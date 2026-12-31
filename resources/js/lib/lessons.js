/* How lessons are written: the status for parents (staff see their own words), days and times. */
export const STATUS = { unpaid: 'Not paid', pending: 'Choosing your coach', confirmed: 'Confirmed', done: 'Finished', cancelled: 'Cancelled' };
export const fmtDate = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
export const endTime = (start, length) => {
  const [h, m] = start.split(':').map(Number);
  const end = h * 60 + m + length;
  return String(Math.floor(end / 60)).padStart(2, '0') + ':' + String(end % 60).padStart(2, '0');
};

/* $30, or $22.50 */
export const money = amount => '$' + (Number.isInteger(amount) ? amount : amount.toFixed(2));
