import {apiClient} from '@common/http/query-client';
import {useQuery} from '@tanstack/react-query';
import React from 'react';

interface LiveStream {
  id: number;
  title: string;
  artist_id: number;
  stream_url: string;
}

import {PaginatedBackendResponse} from '@common/http/backend-response/pagination-response';

interface Response extends PaginatedBackendResponse<LiveStream> {}

export function LiveStreamsPage() {
  const {data, isLoading} = useQuery(['livestreams'], () =>
    apiClient.get<Response>('livestreams').then(r => r.data)
  );

  if (isLoading || !data) {
    return <div className="p-24">Loading...</div>;
  }

  return (
    <div className="p-24 space-y-24">
      {data.pagination.data.map(stream => (
        <div key={stream.id}>
          <h2 className="text-lg font-semibold mb-8">{stream.title}</h2>
          <video src={stream.stream_url} controls className="w-full" />
        </div>
      ))}
    </div>
  );
}

