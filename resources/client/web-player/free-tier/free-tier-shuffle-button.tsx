import {ShuffleButton} from '@common/player/ui/controls/shuffle-button';
import {IconButton} from '@ui/buttons/icon-button';
import {ButtonProps} from '@ui/buttons/button';
import {MediaShuffleOnIcon} from '@ui/icons/media/media-shuffle-on';
import {Trans} from '@ui/i18n/trans';
import {Tooltip} from '@ui/tooltip/tooltip';
import {
  freeTierRules,
  showShuffleOnlyNudge,
} from '@app/web-player/free-tier/free-tier';

interface Props {
  iconSize?: ButtonProps['size'];
}

// TUNES-25: on the free plan shuffle stays on. The button shows it as on,
// and pressing it explains why and offers a subscription.
export function FreeTierShuffleButton({iconSize}: Props) {
  if (!freeTierRules().shuffleOnly) {
    return <ShuffleButton iconSize={iconSize} />;
  }

  return (
    <Tooltip label={<Trans message="Free plan plays on shuffle" />}>
      <IconButton
        iconSize={iconSize}
        color="primary"
        aria-label="Shuffle is on for the free plan"
        onClick={() => showShuffleOnlyNudge()}
      >
        <MediaShuffleOnIcon />
      </IconButton>
    </Tooltip>
  );
}
