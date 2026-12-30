/* Draws a booking confirmation or receipt as a picture, to send by hand. Returns a PNG blob. */
const W = 1080, PAD = 72, LABEL = 330;
const NAVY = '#0b2f63', MUTED = '#4b5d78', LINE = '#d5e8f5', BAND = '#eaf8ff';
const font = (weight, size, family = 'Nunito') => `${weight} ${size}px ${family}, 'DM Sans', 'Noto Sans Khmer', 'Khmer UI', sans-serif`;

const loadImage = src => new Promise((resolve, reject) => {
  const img = new Image();
  img.onload = () => resolve(img);
  img.onerror = reject;
  img.src = src;
});

/* Words go to the next line; a word that is too long is cut. */
function wrap(ctx, text, width) {
  const lines = [];
  let line = '';
  const pieces = String(text).split(/(\s+)/).flatMap(word => (ctx.measureText(word).width > width ? [...word] : [word]));
  for (const piece of pieces) {
    if (line && ctx.measureText(line + piece).width > width) { lines.push(line.trim()); line = piece.trimStart(); }
    else line += piece;
  }
  return [...lines, line.trim()].filter(Boolean);
}

/* title, code: at the top. big, small, badge: in the blue band. groups: lists of [label, value], with a line between them. note: small text at the end. */
export async function drawLessonImage({ title, code, big, small, badge, groups, note }) {
  await Promise.allSettled([font(600, 60, 'Fredoka'), font(600, 36), font(800, 36)].map(f => document.fonts.load(f)));
  const logo = await loadImage('/assets/images/logo.png');
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  ctx.font = font(700, 36);
  const rows = groups.map(rows => rows.filter(([, value]) => value).map(([label, value]) => [label, wrap(ctx, value, W - 2 * PAD - LABEL)]));
  const rowHeight = lines => lines.length * 48 + 26;
  ctx.font = font(600, 30);
  const noteLines = note ? wrap(ctx, note, W - 2 * PAD) : [];
  const noteHeight = noteLines.length ? noteLines.length * 42 + 50 : 0;
  const top = 640;
  canvas.width = W;
  canvas.height = top + rows.reduce((sum, group) => sum + 40 + group.reduce((s, [, lines]) => s + rowHeight(lines), 0), 0) + noteHeight + 40;

  const text = (value, x, y, style, color, align = 'left') => { ctx.font = style; ctx.fillStyle = color; ctx.textAlign = align; ctx.fillText(value, x, y); };
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, W, canvas.height);
  ctx.drawImage(logo, (W - 400) / 2, 50, 400, 200);
  text(title, W / 2, 336, font(600, 60, 'Fredoka'), NAVY, 'center');
  text(code, W / 2, 392, font(600, 32), MUTED, 'center');

  ctx.fillStyle = BAND;
  ctx.beginPath();
  ctx.roundRect(PAD - 22, 440, W - 2 * PAD + 44, 170, 30);
  ctx.fill();
  text(big, PAD + 14, small ? 518 : 544, font(600, 56, 'Fredoka'), NAVY);
  if (small) text(small, PAD + 14, 576, font(700, 38), NAVY);
  ctx.font = font(800, 34);
  const badgeWidth = ctx.measureText(badge).width + 56;
  ctx.fillStyle = '#d5f5e0';
  ctx.beginPath();
  ctx.roundRect(W - PAD - badgeWidth, 493, badgeWidth, 64, 32);
  ctx.fill();
  text(badge, W - PAD - badgeWidth / 2, 537, font(800, 34), '#12603a', 'center');

  let y = top;
  rows.forEach((group, i) => {
    if (i) { ctx.fillStyle = LINE; ctx.fillRect(PAD, y + 6, W - 2 * PAD, 3); }
    y += 40;
    for (const [label, lines] of group) {
      text(label, PAD, y + 34, font(600, 34), MUTED);
      lines.forEach((line, n) => text(line, PAD + LABEL, y + 34 + n * 48, font(700, 36), NAVY));
      y += rowHeight(lines);
    }
  });
  if (noteLines.length) {
    ctx.fillStyle = LINE;
    ctx.fillRect(PAD, y + 6, W - 2 * PAD, 3);
    noteLines.forEach((line, n) => text(line, W / 2, y + 68 + n * 42, font(600, 30), MUTED, 'center'));
  }
  return new Promise((resolve, reject) => canvas.toBlob(blob => (blob ? resolve(blob) : reject(new Error('No picture'))), 'image/png'));
}
