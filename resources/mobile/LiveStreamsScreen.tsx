import React, {useEffect, useState} from 'react';
import {FlatList, View, Text} from 'react-native';
import Video from 'react-native-video';
import axios from 'axios';

interface LiveStream {
  id: number;
  title: string;
  artist_id: number;
  stream_url: string;
}

interface Response {
  pagination: {
    data: LiveStream[];
  };
}

export function LiveStreamsScreen() {
  const [streams, setStreams] = useState<LiveStream[]>([]);

  useEffect(() => {
    axios
      .get<Response>('/api/livestreams')
      .then(r => setStreams(r.data.pagination.data));
  }, []);

  return (
    <FlatList
      data={streams}
      keyExtractor={item => item.id.toString()}
      renderItem={({item}) => (
        <View style={{marginBottom: 20}}>
          <Text style={{fontSize: 16, fontWeight: 'bold', marginBottom: 10}}>
            {item.title}
          </Text>
          <Video
            source={{uri: item.stream_url}}
            controls
            style={{height: 200}}
            resizeMode="contain"
          />
        </View>
      )}
    />
  );
}

