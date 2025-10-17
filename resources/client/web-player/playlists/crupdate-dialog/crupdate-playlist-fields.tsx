import {Input, Textarea} from '@heroui/react';
import {Controller, useFormContext} from 'react-hook-form';
import {Trans} from '@ui/i18n/trans';
import {FileUploadProvider} from '@common/uploads/uploader/file-upload-provider';
import {useTrans} from '@ui/i18n/use-trans';
import {message} from '@ui/i18n/message';
import {FormImageSelector} from '@common/uploads/components/image-selector';
import {ImageIcon} from '@ui/icons/material/Image';
import {FormSwitch} from '@ui/forms/toggle/switch';

export function CrupdatePlaylistFields() {
  const {trans} = useTrans();
  const {control} = useFormContext();
  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-col gap-7 md:flex-row">
        <FileUploadProvider>
          <FormImageSelector
            name="image"
            diskPrefix="playlist_media"
            variant="square"
            previewSize="w-160 h-160"
            placeholderIcon={<ImageIcon />}
            showRemoveButton
            stretchPreview
          />
        </FileUploadProvider>
        <div className="mb-[34px] flex flex-1 flex-col gap-6 md:mb-0">
          <Controller
            name="name"
            control={control}
            render={({field}) => (
              <Input {...field} autoFocus label={<Trans message="Name" />} />
            )}
          />
          <FormSwitch
            name="collaborative"
            description={<Trans message="Invite other users to add tracks." />}
          >
            <Trans message="Collaborative" />
          </FormSwitch>
          <FormSwitch
            name="public"
            description={<Trans message="Everyone can see public playlists." />}
          >
            <Trans message="Public" />
          </FormSwitch>
        </div>
      </div>
      <Controller
        name="description"
        control={control}
        render={({field}) => (
          <Textarea
            {...field}
            label={<Trans message="Description" />}
            placeholder={trans(
              message('Give your playlist a catchy description.'),
            )}
            minRows={4}
          />
        )}
      />
    </div>
  );
}
