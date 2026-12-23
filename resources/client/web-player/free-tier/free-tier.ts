import {getBootstrapData} from '@ui/bootstrap-data/bootstrap-data-store';
import {message} from '@ui/i18n/message';
import {toast} from '@ui/toast/toast';
import {decideSkip} from '@app/web-player/free-tier/free-tier-skips';

// TUNES-25: the free tier decided in TUNES-33. Free listeners hear music on
// shuffle only and get a set number of skips an hour; each limit comes with
// a nudge to subscribe. The limits only apply when billing is switched on,
// so nobody is limited before there is a plan they can buy.

const STORAGE_KEY = 'eljaytunes.free-tier.skips';
const PRICING_LINK = '/pricing';

export interface FreeTierRules {
  limited: boolean;
  shuffleOnly: boolean;
  skipsPerHour: number;
}

export function freeTierRules(): FreeTierRules {
  const data = getBootstrapData();
  const config = data.settings.free_tier;
  const billingOn = !!data.settings.billing?.enable;
  const permissions = data.user?.permissions || data.guest_role?.permissions;
  const isAdmin = permissions?.some(p => p.name === 'admin') ?? false;
  const isSubscribed =
    data.user?.subscriptions?.some(sub => sub.valid) ?? false;

  const limited =
    !!config?.enabled && billingOn && !isSubscribed && !isAdmin;

  return {
    limited,
    shuffleOnly: limited && (config?.shuffle_only ?? true),
    skipsPerHour: config?.skips_per_hour ?? 6,
  };
}

function readSkips(): number[] {
  try {
    const value = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
    return Array.isArray(value) ? value.filter(v => typeof v === 'number') : [];
  } catch {
    return [];
  }
}

function writeSkips(skips: number[]) {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(skips));
  } catch {
    // storage full or blocked: the limit then resets on reload, which is fine
  }
}

/**
 * Called before a listener skips forward or back. Returns false, and shows
 * the subscribe nudge, when a free listener has no skips left this hour.
 */
export function tryFreeTierSkip(): boolean {
  const rules = freeTierRules();
  if (!rules.limited) return true;

  const decision = decideSkip(
    true,
    readSkips(),
    Date.now(),
    rules.skipsPerHour,
  );
  writeSkips(decision.skips);

  if (!decision.allowed) {
    toast(
      message(
        "You've used your :count free skips this hour. Subscribe for unlimited skips.",
        {values: {count: rules.skipsPerHour}},
      ),
      {action: {label: message('Subscribe'), link: PRICING_LINK}},
    );
    return false;
  }

  if (decision.remaining === 1) {
    toast(message('One free skip left this hour.'));
  }
  return true;
}

export function showShuffleOnlyNudge() {
  toast(
    message(
      'The free plan plays on shuffle. Subscribe to choose what plays next.',
    ),
    {action: {label: message('Subscribe'), link: PRICING_LINK}},
  );
}
