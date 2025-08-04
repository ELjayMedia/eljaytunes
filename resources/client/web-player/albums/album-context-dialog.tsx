import {Album} from '@app/web-player/albums/album';
import {AlbumImage} from '@app/web-player/albums/album-image/album-image';
import {AlbumLink, getAlbumLink} from '@app/web-player/albums/album-link';
import {ArtistLinks} from '@app/web-player/artists/artist-links';
import {Trans} from '@ui/i18n/trans';
import {loadMediaItemTracks} from '@app/web-player/requests/load-media-item-tracks';
import {queueGroupId} from '@app/web-player/queue-group-id';
import {toast} from '@ui/toast/toast';
import {message} from '@ui/i18n/message';
import {Track} from '@app/web-player/tracks/track';
import {Dialog} from '@ui/overlays/dialog/dialog';
import {DialogBody} from '@ui/overlays/dialog/dialog-body';
import {Button} from '@heroui/react';
import {Link} from 'react-router';
import {useAlbumPermissions} from '@app/web-player/albums/use-album-permissions';
import React, {useCallback} from 'react';
import {AddToQueueButton} from '@app/web-player/context-dialog/add-to-queue-menu-button';
import {ToggleInLibraryMenuButton} from '@app/web-player/context-dialog/toggle-in-library-menu-button';
import {CopyLinkMenuButton} from '@app/web-player/context-dialog/copy-link-menu-button';
import {useDeleteAlbum} from '@app/web-player/albums/requests/use-delete-album';
import {useDialogContext} from '@ui/overlays/dialog/dialog-context';
import {openDialog} from '@ui/overlays/store/dialog-store';
import {ConfirmationDialog} from '@ui/overlays/dialog/confirmation-dialog';
import {ToggleRepostMenuButton} from '@app/web-player/context-dialog/toggle-repost-menu-button';
import {getArtistLink} from '@app/web-player/artists/artist-link';
import {useIsMobileMediaQuery} from '@ui/utils/hooks/is-mobile-media-query';
import {ShareMediaButton} from '@app/web-player/context-dialog/share-media-button';

interface AlbumContextMenuProps {
  album: Album;
}
export function AlbumContextDialog({album}: AlbumContextMenuProps) {
  const {canEdit} = useAlbumPermissions(album);
  const isMobile = useIsMobileMediaQuery();

  const loadTracks = useCallback(() => {
    return loadAlbumTracks(album);
  }, [album]);

  const header = (
    <div className="mb-10 flex items-center gap-14 border-b p-14">
      <AlbumImage album={album} className="w-44 h-44 rounded" />
      <div className="overflow-hidden overflow-ellipsis whitespace-nowrap">
        <AlbumLink album={album} />
        <div className="text-xs text-muted">
          <ArtistLinks artists={album.artists} />
        </div>
      </div>
    </div>
  );

  return (
    <Dialog size="xs">
      <DialogBody padding="p-0">
        <div className="pb-10" onContextMenu={e => e.preventDefault()}>
          {header}
          <ul className="text-base md:text-sm">
            <AddToQueueButton item={album} loadTracks={loadTracks} />
            <ToggleInLibraryMenuButton items={[album]} />
            {album.artists?.[0] && (
              <li>
                <Button
                  as={Link}
                  to={getArtistLink(album.artists[0])}
                  variant="light"
                  className="w-full justify-start md:hidden"
                >
                  <Trans message="Go to artist" />
                </Button>
              </li>
            )}
            {!isMobile && (
              <CopyLinkMenuButton link={getAlbumLink(album, {absolute: true})}>
                <Trans message="Copy album link" />
              </CopyLinkMenuButton>
            )}
            <ShareMediaButton item={album} />
            <ToggleRepostMenuButton item={album} />
            {canEdit && (
              <li>
                <Button
                  as={Link}
                  to={`/backstage/albums/${album.id}/insights`}
                  variant="light"
                  className="w-full justify-start"
                >
                  <Trans message="Insights" />
                </Button>
              </li>
            )}
            {canEdit && (
              <li>
                <Button
                  as={Link}
                  to={`/backstage/albums/${album.id}/edit`}
                  variant="light"
                  className="w-full justify-start"
                >
                  <Trans message="Edit" />
                </Button>
              </li>
            )}
            <DeleteButton album={album} />
          </ul>
        </div>
      </DialogBody>
    </Dialog>
  );
}

function DeleteButton({album}: AlbumContextMenuProps) {
  const {close: closeMenu} = useDialogContext();
  const deleteAlbum = useDeleteAlbum();
  const {canDelete} = useAlbumPermissions(album);

  if (!canDelete) {
    return null;
  }

  return (
    <li>
      <Button
        variant="light"
        className="w-full justify-start"
        isDisabled={deleteAlbum.isPending}
        onPress={() => {
          closeMenu();
          openDialog(ConfirmationDialog, {
            isDanger: true,
            title: <Trans message="Delete album" />,
            body: (
              <Trans message="Are you sure you want to delete this album?" />
            ),
            confirm: <Trans message="Delete" />,
            onConfirm: () => {
              deleteAlbum.mutate({albumId: album.id});
            },
          });
        }}
      >
        <Trans message="Delete" />
      </Button>
    </li>
  );
}

async function loadAlbumTracks(album: Album): Promise<Track[]> {
  // load album tracks if not loaded already
  if (typeof album.tracks === 'undefined') {
    const tracks = await loadMediaItemTracks(queueGroupId(album));
    if (!tracks.length) {
      toast(message('This album has no tracks yet.'));
    }
    return tracks;
  }
  return album.tracks;
}
