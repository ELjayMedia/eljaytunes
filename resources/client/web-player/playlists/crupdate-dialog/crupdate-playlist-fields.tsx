import {Input, Switch, Flex, Textarea} from '@heroui/react';
import {Controller, useFormContext} from 'react-hook-form';
import {Trans} from '@ui/i18n/trans';
import {FileUploadProvider} from '@common/uploads/uploader/file-upload-provider';
import {useTrans} from '@ui/i18n/use-trans';
import {message} from '@ui/i18n/message';
import {FormImageSelector} from '@common/uploads/components/image-selector';
import {ImageIcon} from '@ui/icons/material/Image';

export function CrupdatePlaylistFields() {
  const {trans} = useTrans();
  const {control} = useFormContext();
  return (
    <Flex direction="column" gap="24">
      <Flex gap="28" direction={{sm: 'column', md: 'row'}}>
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
        <Flex direction="column" flex="1" gap="24" mb="34">
          <Controller
            name="name"
            control={control}
            render={({field}) => (
              <Input {...field} autoFocus label={<Trans message="Name" />} />
            )}
          />
          <Controller
            name="collaborative"
            control={control}
            render={({field}) => (
              <Switch
                isSelected={field.value}
                onValueChange={field.onChange}
                description={<Trans message="Invite other users to add tracks." />}
              >
                <Trans message="Collaborative" />
              </Switch>
            )}
          />
          <Controller
            name="public"
            control={control}
            render={({field}) => (
              <Switch
                isSelected={field.value}
                onValueChange={field.onChange}
                description={<Trans message="Everyone can see public playlists." />}
              >
                <Trans message="Public" />
              </Switch>
            )}
          />
        </Flex>
      </Flex>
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
    </Flex>
  );
}
