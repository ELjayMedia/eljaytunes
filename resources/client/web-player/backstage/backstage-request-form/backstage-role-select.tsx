import {Select, SelectItem} from '@heroui/react';
import {Controller, useFormContext} from 'react-hook-form';
import {Trans} from '@ui/i18n/trans';
import React from 'react';

export function BackstageRoleSelect() {
  const {control} = useFormContext();
  return (
    <Controller
      name="role"
      control={control}
      render={({field}) => (
        <Select
          label={<Trans message="Role" />}
          selectedKeys={field.value ? [field.value] : []}
          onSelectionChange={keys => {
            const value = Array.from(keys)[0] as string;
            field.onChange(value);
          }}
          className="mb-24"
        >
          <SelectItem key="artist">
            <Trans message="Artist" />
          </SelectItem>
          <SelectItem key="agent">
            <Trans message="Agent" />
          </SelectItem>
          <SelectItem key="composer">
            <Trans message="Composer" />
          </SelectItem>
          <SelectItem key="label">
            <Trans message="Label" />
          </SelectItem>
          <SelectItem key="manager">
            <Trans message="Manager" />
          </SelectItem>
          <SelectItem key="musician">
            <Trans message="Musician" />
          </SelectItem>
          <SelectItem key="producer">
            <Trans message="Producer" />
          </SelectItem>
          <SelectItem key="publisher">
            <Trans message="Publisher" />
          </SelectItem>
          <SelectItem key="songwriter">
            <Trans message="Songwriter" />
          </SelectItem>
        </Select>
      )}
    />
  );
}
