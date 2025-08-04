import {Outlet} from 'react-router';
import {PlayerContext} from '@common/player/player-context';
import {playerStoreOptions} from '@app/web-player/state/player-store-options';
import React from 'react';
import {useSettings} from '@ui/settings/use-settings';
import {Sidenav} from '@app/web-player/layout/sidenav';
import {QueueSidenav} from '@app/web-player/layout/queue/queue-sidenav';
import {usePlayerStore} from '@common/player/hooks/use-player-store';
import {MobilePlayerControls} from '@app/web-player/player-controls/mobile-player-controls';
import {DesktopPlayerControls} from '@app/web-player/player-controls/desktop-player-controls';
import {PlayerOverlay} from '@app/web-player/overlay/player-overlay';
import {PlayerNavbar} from '@app/web-player/layout/player-navbar';
import {Container, Flex, Grid} from '@heroui/react';

export function WebPlayerLayout() {
  const {player} = useSettings();
  const hideQueueSetting = player?.hide_queue;
  const isQueueEmpty = usePlayerStore(s => !s.shuffledQueue.length);
  const hideQueue = hideQueueSetting || isQueueEmpty;

  return (
    <PlayerContext id="web-player" options={playerStoreOptions}>
      <Container>
        <PlayerNavbar sm={{display: 'none'}} md={{display: 'block'}} />
        <Flex>
          <Flex as="aside" sm={{display: 'none'}} md={{display: 'flex'}}>
            <Sidenav />
          </Flex>
          <Grid as="div" flex="1">
            <Main />
          </Grid>
          <Flex
            as="aside"
            sm={{display: 'none'}}
            md={{display: hideQueue ? 'none' : 'flex'}}
          >
            <QueueSidenav />
          </Flex>
        </Flex>
        <MobilePlayerControls sm={{display: 'block'}} md={{display: 'none'}} />
        <DesktopPlayerControls sm={{display: 'none'}} md={{display: 'block'}} />
      </Container>
      <PlayerOverlay />
    </PlayerContext>
  );
}

function Main() {
  return (
    <Flex
      as="main"
      position="relative"
      overflowX="hidden"
      className="stable-scrollbar"
      h={{sm: '100vh', md: 'auto'}}
      pb={{sm: '124', md: '0'}}
    >
      <Container
        className="web-player-container"
        mx="auto"
        minH="100%"
        p={{sm: '16', md: '30'}}
      >
        <Outlet />
      </Container>
    </Flex>
  );
}
