import {apiClient} from '@common/http/query-client';
import {useQuery} from '@tanstack/react-query';
import React from 'react';

interface LiveStream {
  id: number;
  title: string;
  artist_id: number;
  stream_url: string;
}

interface Response {
  livestreams: LiveStream[];
}

export function LiveStreamsPage() {
  const {data, isLoading} = useQuery<Response>({
    queryKey: ['livestreams'],
    queryFn: () => apiClient.get<Response>('livestreams').then(r => r.data),
  });

  if (isLoading || !data) {
    return <div className="p-24">Loading...</div>;
  }

  return (
    <div className="space-y-24 p-24">
      {data.livestreams.map((stream: LiveStream) => (
        <div key={stream.id}>
          <h2 className="text-lg font-semibold mb-8">{stream.title}</h2>
          <video src={stream.stream_url} controls className="w-full" />
        </div>
      ))}
    </div>
  );
}

