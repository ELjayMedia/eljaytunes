# EljayTunes

This repository uses the [`@hero-ui/react`](https://www.npmjs.com/package/@hero-ui/react) component library.

## Installation

Install the library and its peer dependencies:

```bash
npm install @hero-ui/react
```

## Usage

Wrap your application in `HeroUIProvider` so that Hero UI components can access the theme and context. A minimal example is shown below:

```tsx
// resources/client/main.tsx
import {HeroUIProvider} from '@hero-ui/react';
import {createRoot} from 'react-dom/client';
import {App} from './App';

createRoot(document.getElementById('root')!).render(
  <HeroUIProvider>
    <App />
  </HeroUIProvider>,
);
```

## Breaking changes and migration

The project previously relied on the legacy component library `@nextui-org/react`. Migrating to `@hero-ui/react` introduces the following breaking changes:

- **Package rename**: imports switch from `@nextui-org/react` to `@hero-ui/react`.
- **Provider rename**: replace `NextUIProvider` with `HeroUIProvider`.
- **Theming**: theme configuration now lives on `HeroUIProvider` instead of the old provider API.

### Migration steps

1. Remove the old package:
   ```bash
   npm uninstall @nextui-org/react
   ```
2. Install the new package:
   ```bash
   npm install @hero-ui/react
   ```
3. Update all imports to use `@hero-ui/react` and replace `NextUIProvider` with `HeroUIProvider`.
4. Test the application locally:
   ```bash
   npm run dev
   ```
5. Create a production build:
   ```bash
   npm run build
   ```

These steps will ensure the application uses `@hero-ui/react` and compiles correctly after migration.
