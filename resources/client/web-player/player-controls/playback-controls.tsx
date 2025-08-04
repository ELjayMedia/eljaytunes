import {MainSeekbar} from '@app/web-player/player-controls/seekbar/main-seekbar';
import {Button, Flex} from '@heroui/react';
import {usePlayerStore} from '@common/player/hooks/use-player-store';
import {usePlayerActions} from '@common/player/hooks/use-player-actions';
import {MediaPlayIcon} from '@ui/icons/media/media-play';
import {MediaPauseIcon} from '@ui/icons/media/media-pause';
import {MediaNextIcon} from '@ui/icons/media/media-next';
import {MediaPreviousIcon} from '@ui/icons/media/media-previous';
import {MediaShuffleIcon} from '@ui/icons/media/media-shuffle';
import {MediaShuffleOnIcon} from '@ui/icons/media/media-shuffle-on';
import {MediaRepeatIcon} from '@ui/icons/media/media-repeat';
import {MediaRepeatOnIcon} from '@ui/icons/media/media-repeat-on';
import {BufferingIndicator} from '@app/web-player/player-controls/buffering-indicator';
import {Tooltip} from '@ui/tooltip/tooltip';
import {Trans} from '@ui/i18n/trans';

interface Props {
  className?: string;
}
export function PlaybackControls({className}: Props) {
  return (
    <div className={className}>
      <PlaybackButtons />
      <MainSeekbar />
    </div>
  );
}

function PlaybackButtons() {
  const player = usePlayerActions();
  const playerReady = usePlayerStore(s => s.providerReady);
  const isPlaying = usePlayerStore(s => s.isPlaying);
  const isShuffling = usePlayerStore(s => s.shuffling);
  const repeating = usePlayerStore(s => s.repeat);

  return (
    <Flex
      gap={6}
      justify="center"
      align="center"
      mb={{'@initial': 20, '@md': 0}}
    >
      <Tooltip
        label={
          isShuffling ? (
            <Trans message="Disable shuffle" />
          ) : (
            <Trans message="Enable shuffle" />
          )
        }
        usePortal={false}
      >
        <Button
          isIconOnly
          variant="light"
          size={{'@initial': 'md', '@md': 'sm'}}
          color={isShuffling ? 'primary' : 'default'}
          disabled={!playerReady}
          onPress={() => player.toggleShuffling()}
        >
          {isShuffling ? <MediaShuffleOnIcon /> : <MediaShuffleIcon />}
        </Button>
      </Tooltip>
      <Tooltip label={<Trans message="Previous" />} usePortal={false}>
        <Button
          isIconOnly
          variant="light"
          size="md"
          disabled={!playerReady}
          onPress={() => player.playPrevious()}
        >
          <MediaPreviousIcon />
        </Button>
      </Tooltip>
      <div className="relative">
        <BufferingIndicator />
        <Tooltip
          label={
            isPlaying ? <Trans message="Pause (k)" /> : <Trans message="Play (k)" />
          }
          usePortal={false}
        >
          <Button
            isIconOnly
            color="primary"
            size={{'@initial': 'lg', '@md': 'md'}}
            disabled={!playerReady}
            onPress={() => {
              if (isPlaying) {
                player.pause();
              } else {
                player.play();
              }
            }}
          >
            {isPlaying ? <MediaPauseIcon /> : <MediaPlayIcon />}
          </Button>
        </Tooltip>
      </div>
      <Tooltip label={<Trans message="Next" />} usePortal={false}>
        <Button
          isIconOnly
          variant="light"
          size="md"
          disabled={!playerReady}
          onPress={() => player.playNext()}
        >
          <MediaNextIcon />
        </Button>
      </Tooltip>
      <Tooltip
        label={
          repeating === 'all'
            ? <Trans message="Enable repeat one" />
            : repeating === 'one'
            ? <Trans message="Disable repeat" />
            : <Trans message="Enable repeat" />
        }
        usePortal={false}
      >
        <Button
          isIconOnly
          variant="light"
          size={{'@initial': 'md', '@md': 'sm'}}
          color={repeating ? 'primary' : 'default'}
          disabled={!playerReady}
          onPress={() => player.toggleRepeatMode()}
        >
          {repeating === 'one' ? <MediaRepeatOnIcon /> : <MediaRepeatIcon />}
        </Button>
      </Tooltip>
    </Flex>
  );
}
