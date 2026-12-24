// TUNES-25 / TUNES-33: free listeners get a set number of skips in any
// rolling hour. Mirrors App\Services\Royalties\FreeTierSkipLimiter so the
// player and the server count the same way. Kept free of imports so it can
// be tested with plain node.

const HOUR_MS = 60 * 60 * 1000;

/** Skips still left in the hour that ends at `now`. */
export function remainingSkips(
  recentSkips: number[],
  now: number,
  skipsPerHour: number,
): number {
  const used = recentSkips.filter(at => at > now - HOUR_MS && at <= now).length;
  return Math.max(0, skipsPerHour - used);
}

/** Drops skips older than an hour so stored history stays small. */
export function pruneSkips(recentSkips: number[], now: number): number[] {
  return recentSkips.filter(at => at > now - HOUR_MS && at <= now);
}

/** When the oldest skip in the window expires and a new skip frees up. */
export function nextSkipAt(
  recentSkips: number[],
  now: number,
  skipsPerHour: number,
): number | null {
  if (remainingSkips(recentSkips, now, skipsPerHour) > 0) return null;
  const inWindow = pruneSkips(recentSkips, now).sort((a, b) => a - b);
  const oldest = inWindow[inWindow.length - skipsPerHour];
  return oldest == null ? null : oldest + HOUR_MS;
}

export interface FreeTierSkipDecision {
  allowed: boolean;
  skips: number[];
  remaining: number;
}

/**
 * Decides whether a skip may go ahead and returns the history to store.
 * Paid listeners are never limited and their skips are not recorded.
 */
export function decideSkip(
  limited: boolean,
  recentSkips: number[],
  now: number,
  skipsPerHour: number,
): FreeTierSkipDecision {
  const skips = pruneSkips(recentSkips, now);
  if (!limited) {
    return {allowed: true, skips, remaining: Infinity};
  }
  const remaining = remainingSkips(skips, now, skipsPerHour);
  if (remaining <= 0) {
    return {allowed: false, skips, remaining: 0};
  }
  return {allowed: true, skips: [...skips, now], remaining: remaining - 1};
}
