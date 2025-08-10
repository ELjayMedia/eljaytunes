import React from 'react';
import {CommonProvider} from '@common/core/common-provider';
import {appRouter} from '@app/app-router';

export function App() {
  return <CommonProvider router={appRouter} />;
}
