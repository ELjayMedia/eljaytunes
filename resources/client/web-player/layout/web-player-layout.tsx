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
import clsx from 'clsx';

export function WebPlayerLayout() {
  const {player} = useSettings();
  const hideQueueSetting = player?.hide_queue;
  const isQueueEmpty = usePlayerStore(s => !s.shuffledQueue.length);
  const hideQueue = hideQueueSetting || isQueueEmpty;

  return (
    <PlayerContext id="web-player" options={playerStoreOptions}>
      <div className="flex min-h-screen flex-col px-16 md:px-24">
        <PlayerNavbar className="hidden md:block" />
        <div className="flex">
          <aside className="hidden md:flex">
            <Sidenav />
          </aside>
          <div className="flex-1">
            <Main />
          </div>
          <aside
            className={clsx('hidden md:flex', hideQueue && 'md:hidden')}
          >
            <QueueSidenav />
          </aside>
        </div>
        <div className="md:hidden">
          <MobilePlayerControls />
        </div>
        <div className="hidden md:block">
          <DesktopPlayerControls />
        </div>
      </div>
      <PlayerOverlay />
    </PlayerContext>
  );
}

function Main() {
  return (
    <main
      className="stable-scrollbar relative flex h-screen flex-col overflow-x-hidden pb-[124px] md:h-auto md:pb-0"
    >
      <div className="web-player-container mx-auto min-h-full w-full p-4 md:p-[30px]">
        <Outlet />
      </div>
    </main>
  );
}
