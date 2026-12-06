import {apiClient} from '@common/http/query-client';
import {useQuery} from '@tanstack/react-query';
import {Trans} from '@ui/i18n/trans';

interface TicketivShow {
  title: string;
  starts_at: string;
  ticket_url: string;
}

export function ArtistTicketivShows({artistId}: {artistId: number | string}) {
  const {data: shows} = useQuery({
    queryKey: ['artists', String(artistId), 'ticketiv-shows'],
    queryFn: ({signal}) =>
      apiClient
        .get<{shows: TicketivShow[]}>(`artists/${artistId}/ticketiv-shows`, {
          signal,
          timeout: 3500,
        })
        .then(({data}) => data.shows),
    retry: false,
    staleTime: 60_000,
  });

  if (!shows?.length) {
    return null;
  }

  const date = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
  });

  return (
    <section aria-label="Upcoming shows" className="mt-24 px-24">
      <h2 className="text-lg font-semibold">
        <Trans message="Upcoming shows" />
      </h2>
      <ul className="mt-12 flex flex-col gap-12">
        {shows.map(show => (
          <li key={show.ticket_url} className="rounded-md border p-12">
            <div className="font-medium">{show.title}</div>
            <time dateTime={show.starts_at} className="block text-sm text-muted">
              {date.format(new Date(show.starts_at))}
            </time>
            <a className="text-primary underline" href={show.ticket_url}>
              <Trans message="View event on Ticketiv" />
            </a>
          </li>
        ))}
      </ul>
    </section>
  );
}
