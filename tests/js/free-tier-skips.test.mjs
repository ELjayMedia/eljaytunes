import assert from 'node:assert/strict';
import test from 'node:test';
import {
  decideSkip,
  nextSkipAt,
  remainingSkips,
} from '../../resources/client/web-player/free-tier/free-tier-skips.ts';

const MIN = 60 * 1000;
const now = 10 * 60 * MIN;

test('counts only skips in the last rolling hour', () => {
  const skips = [now - 61 * MIN, now - 59 * MIN, now - 5 * MIN];
  assert.equal(remainingSkips(skips, now, 6), 4);
});

test('a free listener gets six skips, then the seventh is refused', () => {
  let skips = [];
  for (let i = 0; i < 6; i++) {
    const d = decideSkip(true, skips, now + i * MIN, 6);
    assert.equal(d.allowed, true);
    skips = d.skips;
  }
  const seventh = decideSkip(true, skips, now + 6 * MIN, 6);
  assert.equal(seventh.allowed, false);
  assert.equal(seventh.skips.length, 6);
});

test('a skip frees up an hour after the oldest one', () => {
  const skips = [0, 1, 2, 3, 4, 5].map(i => now + i * MIN);
  assert.equal(nextSkipAt(skips, now + 10 * MIN, 6), now + 60 * MIN);
  assert.equal(decideSkip(true, skips, now + 60 * MIN, 6).allowed, true);
});

test('paid listeners are never limited and nothing is recorded', () => {
  const skips = [0, 1, 2, 3, 4, 5].map(i => now + i * MIN);
  const d = decideSkip(false, skips, now + 10 * MIN, 6);
  assert.equal(d.allowed, true);
  assert.equal(d.skips.length, 6);
});
