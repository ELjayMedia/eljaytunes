import {apiClient} from '@common/http/query-client';
import {Button} from '@ui/buttons/button';
import {Trans} from '@ui/i18n/trans';
import useClipboard from '@ui/utils/hooks/use-clipboard';
import {useQuery} from '@tanstack/react-query';
import {ReactNode} from 'react';

// TUNES-27: an artist's referral link and the fans it brought in.

export interface FanGrowthStats {
  link: string;
  listeners: number;
  subscribers: number;
  earning_boost: number;
  months: {month: string; listeners: number; subscribers: number}[];
}

function useFanGrowth(artistId: string | number) {
  return useQuery({
    queryKey: ['artists', `${artistId}`, 'referrals'],
    queryFn: () =>
      apiClient
        .get<FanGrowthStats>(`artists/${artistId}/referrals`)
        .then(r => r.data),
    retry: false,
  });
}

interface Props {
  artistId: string | number;
}
export function FanGrowthPanel({artistId}: Props) {
  const {data} = useFanGrowth(artistId);
  // hidden for anyone who doesn't manage this artist (the API says no)
  if (!data) return null;

  const busiest = Math.max(1, ...data.months.map(m => m.listeners));

  return (
    <section className="mb-24 rounded-panel border bg p-16 md:p-20">
      <h2 className="text-lg font-semibold">
        <Trans message="Fans from your link" />
      </h2>
      <p className="mt-4 text-sm text-muted">
        <Trans message="Share this link. Listeners who sign up through it count as your fans, and you earn more from the ones who subscribe for their first 12 months." />
      </p>
      <ReferralLink link={data.link} />
      <div className="mt-16 grid grid-cols-3 gap-12">
        <Figure value={data.listeners} label={<Trans message="Listeners" />} />
        <Figure
          value={data.subscribers}
          label={<Trans message="Subscribers" />}
        />
        <Figure
          value={data.earning_boost}
          label={<Trans message="Earning you more now" />}
        />
      </div>
      <div className="mt-20 flex h-96 items-end gap-8" aria-hidden>
        {data.months.map(m => (
          <div key={m.month} className="flex flex-1 flex-col items-center">
            <div
              className="w-full rounded-t bg-primary/70"
              style={{height: `${(m.listeners / busiest) * 72}px`}}
              title={`${m.listeners} listeners, ${m.subscribers} subscribers`}
            />
            <div className="mt-4 text-xs text-muted">
              {monthLabel(m.month)}
            </div>
          </div>
        ))}
      </div>
    </section>
  );
}

function ReferralLink({link}: {link: string}) {
  const [isCopied, copy] = useClipboard(link);
  return (
    <div className="mt-12 flex items-center gap-8">
      <code className="min-w-0 flex-auto truncate rounded border px-10 py-6 text-sm">
        {link}
      </code>
      <Button variant="outline" size="sm" onClick={() => copy()}>
        {isCopied ? <Trans message="Copied" /> : <Trans message="Copy link" />}
      </Button>
    </div>
  );
}

function Figure({value, label}: {value: number; label: ReactNode}) {
  return (
    <div>
      <div className="text-2xl font-semibold">{value}</div>
      <div className="text-xs text-muted">{label}</div>
    </div>
  );
}

function monthLabel(month: string): string {
  const [year, m] = month.split('-').map(Number);
  return new Date(year, m - 1, 1).toLocaleDateString(undefined, {
    month: 'short',
  });
}
