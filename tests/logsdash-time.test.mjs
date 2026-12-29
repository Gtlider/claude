import test from 'node:test';
import assert from 'node:assert/strict';
import { formatLogTime } from '../public/js/logsdash-time.js';

const now = new Date('2026-10-23T12:00:00Z');
test('same event rendered in viewer time zone, not event/source offset', () => {
  const iso = '2026-10-23T13:10:05+03:00';
  assert.deepEqual(formatLogTime(iso, { now, timeZone: 'Europe/Moscow' }), {
    text: 'Bugun, 13:10:05', exact: '23.10.2026, 13:10:05',
  });
  assert.deepEqual(formatLogTime(iso, { now, timeZone: 'Europe/Berlin' }), {
    text: 'Bugun, 12:10:05', exact: '23.10.2026, 12:10:05',
  });
  assert.deepEqual(formatLogTime(iso, { now, timeZone: 'Asia/Tashkent' }), {
    text: 'Bugun, 15:10:05', exact: '23.10.2026, 15:10:05',
  });
});

test('local today and yesterday across a date boundary', () => {
  const date = '2026-10-22T22:55:00Z';
  assert.equal(formatLogTime(date, { now, timeZone: 'Europe/Moscow' }).text, 'Bugun, 01:55:00');
  assert.equal(formatLogTime(date, { now, timeZone: 'America/New_York' }).text, 'Kecha, 18:55:00');
});

test('DST transition uses device calendar not a fixed numeric offset', () => {
  const instant = '2026-10-25T01:30:00Z';
  const r = formatLogTime(instant, { now: '2026-10-25T12:00:00Z', timeZone: 'Europe/Berlin' });
  assert.equal(r.text, 'Bugun, 02:30:00');
});

test('rejects timestamps without an offset instead of guessing visitor time zone', () => {
  assert.equal(formatLogTime('2026-10-23 13:10:05', { now, timeZone: 'Europe/Moscow' }), null);
  assert.equal(formatLogTime('2026-10-23T13:10:05', { now, timeZone: 'Europe/Moscow' }), null);
  assert.equal(formatLogTime('not a date'), null);
});
